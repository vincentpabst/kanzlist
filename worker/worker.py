"""
Kanzlist-Worker – Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.

Pollt /data/jobs nach Jobs mit status=queued und
transkribiert sie mit WhisperX (faster-whisper + Alignment + pyannote-Diarization).

Job-Verzeichnis:
  /data/jobs/<id>/meta.json        Status, Optionen (von PHP angelegt)
  /data/jobs/<id>/audio.<ext>      Original-Upload
  /data/jobs/<id>/transcript.json  Ergebnis (wird danach von PHP editiert)
"""
import gc
import json
import os
import sys
import time
import traceback
from pathlib import Path

DATA_DIR = Path(os.environ.get("DATA_DIR", "/data"))
JOBS_DIR = DATA_DIR / "jobs"
DEVICE = os.environ.get("DEVICE", "cuda")
COMPUTE_TYPE = os.environ.get("COMPUTE_TYPE", "float16" if DEVICE == "cuda" else "int8")
WHISPER_MODEL = os.environ.get("WHISPER_MODEL", "large-v3")
BATCH_SIZE = int(os.environ.get("BATCH_SIZE", "16"))
HF_TOKEN = os.environ.get("HF_TOKEN") or None
DIARIZATION_MODEL = os.environ.get("DIARIZATION_MODEL", "pyannote/speaker-diarization-community-1")
POLL_SECONDS = float(os.environ.get("POLL_SECONDS", "2"))
KEEP_MODEL_LOADED = os.environ.get("KEEP_MODEL_LOADED", "1") == "1"


def log(*args):
    print(time.strftime("[%H:%M:%S]"), *args, flush=True)


def read_json(path: Path):
    with path.open("r", encoding="utf-8") as f:
        return json.load(f)


def write_json(path: Path, data):
    tmp = path.with_suffix(path.suffix + ".tmp")
    with tmp.open("w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
    os.replace(tmp, path)


class Job:
    def __init__(self, job_dir: Path):
        self.dir = job_dir
        self.meta_path = job_dir / "meta.json"
        self.meta = read_json(self.meta_path)

    def update(self, **kwargs):
        # meta.json neu lesen, damit z. B. ein Titel-Update aus PHP nicht verloren geht
        try:
            self.meta = read_json(self.meta_path)
        except Exception:
            pass
        self.meta.update(kwargs)
        self.meta["updated"] = int(time.time())
        write_json(self.meta_path, self.meta)

    def progress(self, stage: str, pct: float, label: str):
        self.update(status="processing", stage=stage, progress=round(pct, 1), message=label)


# Fortschrittsbereiche der einzelnen Schritte (Summe = 100)
STAGES = {
    "load": (0, 5, "Modell wird geladen"),
    "transcribe": (5, 55, "Transkription läuft"),
    "align": (55, 70, "Wort-Zeitstempel werden ausgerichtet"),
    "diarize": (70, 97, "Sprecher werden erkannt"),
    "finish": (97, 100, "Ergebnis wird gespeichert"),
}


def stage_cb(job: Job, stage: str):
    lo, hi, label = STAGES[stage]
    last = [-1.0]

    def cb(pct):
        try:
            pct = float(pct)
        except Exception:
            return
        total = lo + (hi - lo) * max(0.0, min(pct, 100.0)) / 100.0
        if total - last[0] >= 0.5:
            last[0] = total
            job.progress(stage, total, label)

    job.progress(stage, lo, label)
    return cb


_whisper_cache = {}
_diarize_cache = {}


def get_whisper(whisperx, language):
    key = (WHISPER_MODEL, language)
    if key not in _whisper_cache:
        if not KEEP_MODEL_LOADED:
            _whisper_cache.clear()
        _whisper_cache[key] = whisperx.load_model(
            WHISPER_MODEL, DEVICE, compute_type=COMPUTE_TYPE, language=language
        )
    return _whisper_cache[key]


def get_diarizer():
    if "p" not in _diarize_cache:
        from whisperx.diarize import DiarizationPipeline
        _diarize_cache["p"] = DiarizationPipeline(
            model_name=DIARIZATION_MODEL, token=HF_TOKEN, device=DEVICE
        )
    return _diarize_cache["p"]


def resegment_by_speaker(segments):
    """WhisperX-Segmente an Sprecherwechseln innerhalb eines Segments aufteilen."""
    out = []
    for seg in segments:
        words = [w for w in seg.get("words", []) if "word" in w]
        seg_speaker = seg.get("speaker", "SPEAKER_00")
        if not words:
            out.append({
                "start": seg.get("start", 0.0), "end": seg.get("end", 0.0),
                "speaker": seg_speaker, "text": seg.get("text", "").strip(),
            })
            continue

        current = None
        last_speaker = seg_speaker
        for w in words:
            spk = w.get("speaker") or last_speaker
            last_speaker = spk
            ws = w.get("start")
            we = w.get("end")
            if current is None or current["speaker"] != spk:
                if current:
                    out.append(current)
                current = {
                    "start": ws if ws is not None else seg.get("start", 0.0),
                    "end": we if we is not None else seg.get("end", 0.0),
                    "speaker": spk,
                    "words": [],
                }
            current["words"].append(w["word"])
            if we is not None:
                current["end"] = we
        if current:
            out.append(current)

    result = []
    for s in out:
        text = s.pop("text", None)
        if text is None:
            text = " ".join(s.pop("words", [])).strip()
        s.pop("words", None)
        if not text:
            continue
        s["text"] = text
        s["start"] = round(float(s["start"]), 2)
        s["end"] = round(float(s["end"]), 2)
        result.append(s)
    return result


def process(job: Job):
    import whisperx  # spät importieren -> Worker startet schnell

    opts = job.meta.get("options", {})
    language = opts.get("language") or None
    if language == "auto":
        language = None
    diarize = bool(opts.get("diarize", True))

    audio_path = job.dir / job.meta["audio_file"]
    log(f"Job {job.meta['id']}: {audio_path.name} (lang={language or 'auto'}, diarize={diarize})")

    stage_cb(job, "load")
    audio = whisperx.load_audio(str(audio_path))
    duration = len(audio) / 16000.0
    model = get_whisper(whisperx, language)

    cb = stage_cb(job, "transcribe")
    result = model.transcribe(audio, batch_size=BATCH_SIZE, language=language, progress_callback=cb)
    detected_lang = result.get("language", language or "de")

    cb = stage_cb(job, "align")
    try:
        model_a, metadata = whisperx.load_align_model(language_code=detected_lang, device=DEVICE)
        result = whisperx.align(
            result["segments"], model_a, metadata, audio, DEVICE,
            return_char_alignments=False, progress_callback=cb,
        )
        del model_a
    except Exception as e:  # z. B. keine Align-Sprache verfügbar
        log("Alignment übersprungen:", e)

    warning = None
    if diarize:
        if not HF_TOKEN:
            warning = "Keine Sprechererkennung: HF_TOKEN fehlt in der .env."
            log(warning)
        else:
            cb = stage_cb(job, "diarize")
            kwargs = {}
            for k in ("num_speakers", "min_speakers", "max_speakers"):
                v = opts.get(k)
                if v:
                    kwargs[k] = int(v)
            diarize_df = get_diarizer()(audio, progress_callback=cb, **kwargs)
            result = whisperx.assign_word_speakers(diarize_df, result)

    stage_cb(job, "finish")
    segments = resegment_by_speaker(result["segments"])

    # Sprecher in Reihenfolge des ersten Auftretens nummerieren
    speakers = {}
    for s in segments:
        if s["speaker"] not in speakers:
            speakers[s["speaker"]] = f"Sprecher {len(speakers) + 1}"
    if not speakers:
        speakers["SPEAKER_00"] = "Sprecher 1"

    for i, s in enumerate(segments):
        s["id"] = f"s{i + 1}"

    transcript = {
        "language": detected_lang,
        "duration": round(duration, 2),
        "model": WHISPER_MODEL,
        "speakers": speakers,
        "segments": segments,
    }
    write_json(job.dir / "transcript.json", transcript)
    # Original sichern, damit man im Editor "zurücksetzen" kann
    write_json(job.dir / "transcript.original.json", transcript)

    job.update(status="done", stage="done", progress=100, message="Fertig",
               warning=warning, duration=round(duration, 2), language=detected_lang)
    log(f"Job {job.meta['id']} fertig: {len(segments)} Segmente, {len(speakers)} Sprecher")

    if DEVICE == "cuda":
        try:
            import torch
            gc.collect()
            torch.cuda.empty_cache()
        except Exception:
            pass


def next_job():
    queued = []
    for d in JOBS_DIR.iterdir() if JOBS_DIR.exists() else []:
        meta = d / "meta.json"
        if not meta.exists():
            continue
        try:
            m = read_json(meta)
        except Exception:
            continue
        if m.get("status") == "queued":
            queued.append((m.get("created", 0), d))
    queued.sort()
    return queued[0][1] if queued else None


def recover_stale():
    """Jobs, die beim letzten Absturz in 'processing' hängen geblieben sind, neu einreihen."""
    if not JOBS_DIR.exists():
        return
    for d in JOBS_DIR.iterdir():
        meta = d / "meta.json"
        if meta.exists():
            try:
                m = read_json(meta)
                if m.get("status") == "processing":
                    m["status"] = "queued"
                    m["message"] = "Neu eingereiht nach Worker-Neustart"
                    write_json(meta, m)
            except Exception:
                pass


def main():
    JOBS_DIR.mkdir(parents=True, exist_ok=True)
    log(f"Worker gestartet: model={WHISPER_MODEL} device={DEVICE} compute={COMPUTE_TYPE} "
        f"diarization={'an' if HF_TOKEN else 'AUS (kein HF_TOKEN)'}")
    recover_stale()
    while True:
        job_dir = next_job()
        if job_dir is None:
            time.sleep(POLL_SECONDS)
            continue
        job = Job(job_dir)
        try:
            job.update(status="processing", started=int(time.time()), error=None)
            process(job)
        except Exception as e:
            traceback.print_exc()
            job.update(status="error", message="Fehler bei der Verarbeitung", error=f"{type(e).__name__}: {e}")


if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        sys.exit(0)

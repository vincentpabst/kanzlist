<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Job;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Dateibasierter Job-Speicher. Jeder Job ist ein Verzeichnis unter <DATA_DIR>/jobs/<id>.
 * Der Python-Worker liest und schreibt dieselben Dateien:
 *
 *   meta.json                 Status, Optionen, Fortschritt
 *   audio.<ext>               Original-Upload
 *   transcript.json           aktuelles (bearbeitetes) Transkript
 *   transcript.original.json  Rohfassung des Workers (für "Änderungen verwerfen")
 */
final class JobStore
{
    public const AUDIO_EXT = ['mp3', 'wav', 'm4a', 'mp4', 'ogg', 'opus', 'webm', 'flac', 'aac', 'wma', 'mkv', 'mov'];

    private readonly string $dir;

    public function __construct(#[Autowire('%app.data_dir%')] string $dataDir)
    {
        $this->dir = rtrim($dataDir, '/\\') . '/jobs';
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    public static function validId(string $id): bool
    {
        return (bool) preg_match('/^[a-z0-9]{8,32}$/', $id);
    }

    public function path(string $id, string $file = ''): string
    {
        if (!self::validId($id)) {
            throw new \InvalidArgumentException('Ungültige Job-ID');
        }

        return $this->dir . '/' . $id . ('' !== $file ? '/' . basename($file) : '');
    }

    public function exists(string $id): bool
    {
        return self::validId($id) && is_file($this->path($id, 'meta.json'));
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $jobs = [];
        foreach (glob($this->dir . '/*/meta.json') ?: [] as $file) {
            if ($m = self::readJson($file)) {
                $jobs[] = $m;
            }
        }
        usort($jobs, static fn (array $a, array $b) => ($b['created'] ?? 0) <=> ($a['created'] ?? 0));

        return $jobs;
    }

    /** @param array<string, mixed> $options */
    public function create(UploadedFile $upload, string $title, array $options, ?string $owner = null): string
    {
        if (!$upload->isValid()) {
            throw new \RuntimeException(self::uploadError($upload->getError()));
        }
        $name = $upload->getClientOriginalName();
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!\in_array($ext, self::AUDIO_EXT, true)) {
            throw new \RuntimeException(\sprintf('Dateityp .%s wird nicht unterstützt.', $ext));
        }

        $id = bin2hex(random_bytes(6));
        $dir = $this->path($id);
        if (!@mkdir($dir, 0775, true)) {
            throw new \RuntimeException('Job-Verzeichnis konnte nicht angelegt werden (Schreibrechte auf das Datenverzeichnis prüfen).');
        }
        $audio = 'audio.' . $ext;
        $upload->move($dir, $audio);

        $this->writeMeta($id, [
            'id' => $id,
            'title' => '' !== $title ? $title : pathinfo($name, PATHINFO_FILENAME),
            'original_name' => $name,
            'audio_file' => $audio,
            'size' => filesize($dir . '/' . $audio),
            'status' => 'queued',
            'progress' => 0,
            'message' => 'Wartet auf den Worker',
            'options' => $options,
            'owner' => $owner,
            'created' => time(),
            'updated' => time(),
        ]);

        return $id;
    }

    /** @return array<string, mixed> */
    public function meta(string $id): array
    {
        return self::readJson($this->path($id, 'meta.json')) ?? [];
    }

    /** @param array<string, mixed> $meta */
    public function writeMeta(string $id, array $meta): void
    {
        self::writeJson($this->path($id, 'meta.json'), $meta);
    }

    /**
     * @param array<string, mixed> $patch
     *
     * @return array<string, mixed>
     */
    public function updateMeta(string $id, array $patch): array
    {
        $meta = array_merge($this->meta($id), $patch, ['updated' => time()]);
        $this->writeMeta($id, $meta);

        return $meta;
    }

    /** @return array<string, mixed>|null */
    public function transcript(string $id): ?array
    {
        $t = self::readJson($this->path($id, 'transcript.json'));
        if (null === $t) {
            return null;
        }
        $meta = $this->meta($id);
        $t['protocol'] = array_merge([
            'title' => $meta['title'] ?? '',
            'date' => date('Y-m-d', (int) ($meta['created'] ?? time())),
            'location' => '',
            'notes' => '',
        ], (array) ($t['protocol'] ?? []));
        // Bestätigung aus dem Upload; maßgeblich ist immer meta.json
        $t['legal_basis'] = $meta['legal_basis'] ?? null;

        return $t;
    }

    /**
     * Vom Editor gesendetes Transkript übernehmen. Alles wird bereinigt und begrenzt,
     * nichts wird ungeprüft gespeichert.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function saveTranscript(string $id, array $data): array
    {
        $current = $this->transcript($id) ?? [];

        $speakers = [];
        foreach ((array) ($data['speakers'] ?? []) as $key => $name) {
            $key = (string) preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $key);
            if ('' !== $key && \count($speakers) < 200) {
                $speakers[$key] = mb_substr(trim((string) $name), 0, 120);
            }
        }
        if (!$speakers) {
            $speakers['SPEAKER_00'] = 'Sprecher 1';
        }

        $segments = [];
        foreach (array_values((array) ($data['segments'] ?? [])) as $i => $s) {
            if (!\is_array($s)) {
                continue;
            }
            $spk = (string) ($s['speaker'] ?? '');
            $segId = (string) preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($s['id'] ?? ''));
            $segments[] = [
                'id' => '' !== $segId ? mb_substr($segId, 0, 32) : 's' . $i,
                'start' => round((float) ($s['start'] ?? 0), 2),
                'end' => round((float) ($s['end'] ?? 0), 2),
                'speaker' => isset($speakers[$spk]) ? $spk : (string) array_key_first($speakers),
                'text' => mb_substr(trim((string) ($s['text'] ?? '')), 0, 50000),
            ];
        }

        $p = (array) ($data['protocol'] ?? []);
        $protocol = [
            'title' => mb_substr(trim((string) ($p['title'] ?? '')), 0, 200),
            'date' => mb_substr(trim((string) ($p['date'] ?? '')), 0, 40),
            'location' => mb_substr(trim((string) ($p['location'] ?? '')), 0, 200),
            'notes' => mb_substr((string) ($p['notes'] ?? ''), 0, 20000),
        ];

        $t = array_merge($current, [
            'speakers' => $speakers,
            'segments' => $segments,
            'protocol' => $protocol,
            'edited' => time(),
        ]);
        self::writeJson($this->path($id, 'transcript.json'), $t);
        if ('' !== $protocol['title']) {
            $this->updateMeta($id, ['title' => $protocol['title']]);
        }

        return $t;
    }

    public function resetTranscript(string $id): void
    {
        $orig = $this->path($id, 'transcript.original.json');
        if (is_file($orig)) {
            copy($orig, $this->path($id, 'transcript.json'));
        }
    }

    public function requeue(string $id): void
    {
        $this->updateMeta($id, ['status' => 'queued', 'progress' => 0, 'message' => 'Erneut eingereiht', 'error' => null]);
    }

    public function delete(string $id): void
    {
        $dir = $this->path($id);
        foreach (glob($dir . '/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        @rmdir($dir);
    }

    /**
     * Jobs löschen, die älter als $days Tage sind (Löschfrist).
     * Laufende Jobs werden nicht angefasst.
     *
     * @return list<string> gelöschte IDs
     */
    public function purgeOlderThan(int $days): array
    {
        if ($days <= 0) {
            return [];
        }
        $limit = time() - $days * 86400;
        $deleted = [];
        foreach ($this->all() as $m) {
            $id = (string) ($m['id'] ?? '');
            if (!self::validId($id) || 'processing' === ($m['status'] ?? '')) {
                continue;
            }
            if ((int) ($m['created'] ?? time()) < $limit) {
                $this->delete($id);
                $deleted[] = $id;
            }
        }

        return $deleted;
    }

    /** @return array<string, mixed>|null */
    public static function readJson(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);

        return \is_array($data) ? $data : null;
    }

    /** @param array<string, mixed> $data */
    public static function writeJson(string $file, array $data): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(3)) . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        rename($tmp, $file);
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Datei ist zu groß.',
            UPLOAD_ERR_PARTIAL => 'Die Datei wurde nur teilweise hochgeladen.',
            UPLOAD_ERR_NO_FILE => 'Keine Datei ausgewählt.',
            default => 'Upload fehlgeschlagen (Code ' . $code . ').',
        };
    }
}

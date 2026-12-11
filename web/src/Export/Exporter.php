<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Export;

/**
 * Wandelt ein Transkript in die Download-Formate um.
 */
final class Exporter
{
    /** Format => [Bezeichnung, Content-Type] */
    public const FORMATS = [
        'docx' => ['Word-Protokoll', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'md' => ['Markdown-Protokoll', 'text/markdown; charset=utf-8'],
        'txt' => ['Text', 'text/plain; charset=utf-8'],
        'html' => ['Druckansicht / PDF', 'text/html; charset=utf-8'],
        'srt' => ['Untertitel SRT', 'application/x-subrip; charset=utf-8'],
        'vtt' => ['Untertitel WebVTT', 'text/vtt; charset=utf-8'],
        'json' => ['JSON (Rohdaten)', 'application/json; charset=utf-8'],
    ];

    /** @var array{merge: bool, timestamps: bool} */
    private array $opt;

    /**
     * @param array<string, mixed>                    $t
     * @param array{merge?: bool, timestamps?: bool} $opt
     */
    public function __construct(private readonly array $t, array $opt = [])
    {
        $this->opt = $opt + ['merge' => true, 'timestamps' => true];
    }

    public function render(string $format): string
    {
        return match ($format) {
            'md' => $this->markdown(),
            'txt' => $this->text(),
            'html' => $this->html(),
            'srt' => $this->srt(),
            'vtt' => $this->vtt(),
            'json' => json_encode($this->t, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'docx' => (new DocxWriter())->build($this->title(), $this->metaRows(), $this->notes(), $this->blocks(), $this->opt['timestamps']),
            default => throw new \InvalidArgumentException('Unbekanntes Format'),
        };
    }

    public function filename(string $format): string
    {
        $base = (string) preg_replace('/[^\pL\pN\-_ ]+/u', '', $this->title());
        $base = trim((string) preg_replace('/\s+/', '_', $base), '_');

        return ('' !== $base ? $base : 'transkript') . '.' . $format;
    }

    private function title(): string
    {
        $title = trim((string) ($this->t['protocol']['title'] ?? ''));

        return '' !== $title ? $title : 'Transkript';
    }

    private function notes(): string
    {
        return trim((string) ($this->t['protocol']['notes'] ?? ''));
    }

    private function name(string $key): string
    {
        return (string) ($this->t['speakers'][$key] ?? $key);
    }

    /** @return list<array{0: string, 1: string}> */
    private function metaRows(): array
    {
        $p = (array) ($this->t['protocol'] ?? []);
        $rows = [];
        if (!empty($p['date'])) {
            $ts = strtotime((string) $p['date']);
            $rows[] = ['Datum', $ts ? date('d.m.Y', $ts) : (string) $p['date']];
        }
        if (!empty($p['location'])) {
            $rows[] = ['Ort', (string) $p['location']];
        }
        if (!empty($this->t['duration'])) {
            $rows[] = ['Dauer', self::ts((float) $this->t['duration'])];
        }
        $used = array_unique(array_column($this->t['segments'] ?? [], 'speaker'));
        $names = [];
        foreach ((array) ($this->t['speakers'] ?? []) as $k => $n) {
            if (\in_array((string) $k, $used, true)) {
                $names[] = (string) $n;
            }
        }
        if ($names) {
            $rows[] = ['Teilnehmende', implode(', ', $names)];
        }
        $lb = $this->t['legal_basis'] ?? null;
        if (\is_array($lb) && !empty($lb['confirmed_at'])) {
            $rows[] = ['Information/Einwilligung', \sprintf(
                'vor Verarbeitung bestätigt durch %s am %s',
                (string) ($lb['confirmed_by'] ?? 'unbekannt'),
                date('d.m.Y, H:i', (int) $lb['confirmed_at']) . ' Uhr',
            )];
        }

        return $rows;
    }

    /**
     * Segmente; aufeinanderfolgende Beiträge desselben Sprechers optional zusammengefasst.
     *
     * @return list<array{speaker: string, name: string, start: float, end: float, text: string}>
     */
    public function blocks(): array
    {
        $blocks = [];
        foreach ($this->t['segments'] ?? [] as $s) {
            $text = trim((string) $s['text']);
            if ('' === $text) {
                continue;
            }
            $last = \count($blocks) - 1;
            if ($this->opt['merge'] && $last >= 0 && $blocks[$last]['speaker'] === (string) $s['speaker']) {
                $blocks[$last]['text'] .= ' ' . $text;
                $blocks[$last]['end'] = (float) $s['end'];
            } else {
                $blocks[] = [
                    'speaker' => (string) $s['speaker'],
                    'name' => $this->name((string) $s['speaker']),
                    'start' => (float) $s['start'],
                    'end' => (float) $s['end'],
                    'text' => $text,
                ];
            }
        }

        return $blocks;
    }

    private function markdown(): string
    {
        $out = '# ' . $this->title() . "\n\n";
        foreach ($this->metaRows() as [$k, $v]) {
            $out .= "**{$k}:** {$v}  \n";
        }
        if ('' !== $this->notes()) {
            $out .= "\n## Notizen\n\n" . $this->notes() . "\n";
        }
        $out .= "\n## Verlauf\n\n";
        foreach ($this->blocks() as $b) {
            $ts = $this->opt['timestamps'] ? '`' . self::ts($b['start']) . '` ' : '';
            $out .= $ts . '**' . $b['name'] . ':** ' . $b['text'] . "\n\n";
        }

        return $out;
    }

    private function text(): string
    {
        $out = $this->title() . "\n" . str_repeat('=', mb_strlen($this->title())) . "\n\n";
        foreach ($this->metaRows() as [$k, $v]) {
            $out .= "{$k}: {$v}\n";
        }
        if ('' !== $this->notes()) {
            $out .= "\nNotizen:\n" . $this->notes() . "\n";
        }
        $out .= "\n";
        foreach ($this->blocks() as $b) {
            $ts = $this->opt['timestamps'] ? '[' . self::ts($b['start']) . '] ' : '';
            $out .= $ts . $b['name'] . ":\n" . wordwrap($b['text'], 100) . "\n\n";
        }

        return $out;
    }

    private function srt(): string
    {
        $out = '';
        $i = 1;
        foreach ($this->t['segments'] ?? [] as $s) {
            $out .= $i++ . "\n" . self::ts((float) $s['start'], ',') . ' --> ' . self::ts((float) $s['end'], ',') . "\n"
                . $this->name((string) $s['speaker']) . ': ' . $s['text'] . "\n\n";
        }

        return $out;
    }

    private function vtt(): string
    {
        $out = "WEBVTT\n\n";
        foreach ($this->t['segments'] ?? [] as $s) {
            $out .= self::ts((float) $s['start'], '.') . ' --> ' . self::ts((float) $s['end'], '.') . "\n"
                . '<v ' . self::vttEscape($this->name((string) $s['speaker'])) . '>' . self::vttEscape((string) $s['text']) . "\n\n";
        }

        return $out;
    }

    /** Eigenständige Druckansicht ohne externe Ressourcen und ohne JavaScript. */
    private function html(): string
    {
        $e = static fn (mixed $s): string => htmlspecialchars((string) $s, ENT_QUOTES);
        $rows = '';
        foreach ($this->metaRows() as [$k, $v]) {
            $rows .= '<tr><th>' . $e($k) . '</th><td>' . $e($v) . '</td></tr>';
        }
        $notes = '' !== $this->notes() ? '<h2>Notizen</h2><p class="notes">' . nl2br($e($this->notes())) . '</p>' : '';
        $body = '';
        foreach ($this->blocks() as $b) {
            $ts = $this->opt['timestamps'] ? '<span class="ts">' . self::ts($b['start']) . '</span>' : '';
            $body .= '<div class="turn"><div class="who">' . $ts . '<strong>' . $e($b['name']) . '</strong></div><p>' . $e($b['text']) . '</p></div>';
        }
        $title = $e($this->title());

        return <<<HTML
            <!DOCTYPE html>
            <html lang="de"><head><meta charset="utf-8"><title>{$title}</title>
            <style>
              @page { margin: 2cm; }
              body { font: 11pt/1.5 "Segoe UI", system-ui, sans-serif; color: #111; max-width: 46rem; margin: 2rem auto; padding: 0 1rem; }
              h1 { font-size: 20pt; margin: 0 0 .75rem; }
              h2 { font-size: 13pt; margin: 1.5rem 0 .5rem; border-bottom: 1px solid #ccc; padding-bottom: .2rem; }
              table { border-collapse: collapse; } th { text-align: left; padding: .1rem 1rem .1rem 0; color: #555; font-weight: 600; }
              .turn { margin: 0 0 .8rem; break-inside: avoid; } .turn p { margin: .1rem 0 0; }
              .ts { color: #777; font-variant-numeric: tabular-nums; margin-right: .5rem; font-size: 9.5pt; }
              .hint { background: #f3f4f6; padding: .5rem .8rem; border-radius: 6px; font-size: 9.5pt; color: #555; }
              @media print { .hint { display: none; } }
            </style></head>
            <body>
            <p class="hint">Drucken oder als PDF speichern: <kbd>Strg</kbd>+<kbd>P</kbd></p>
            <h1>{$title}</h1><table>{$rows}</table>{$notes}
            <h2>Verlauf</h2>{$body}
            </body></html>
            HTML;
    }

    /** WebVTT-Cue-Text: &, < und > müssen maskiert werden. */
    private static function vttEscape(string $text): string
    {
        return str_replace(['&', '<', '>', "\n"], ['&amp;', '&lt;', '&gt;', ' '], $text);
    }

    public static function ts(float $sec, ?string $msSep = null): string
    {
        $sec = max(0.0, $sec);
        $h = (int) floor($sec / 3600);
        $m = (int) floor(fmod($sec, 3600) / 60);
        $s = (int) floor(fmod($sec, 60));
        $base = \sprintf('%02d:%02d:%02d', $h, $m, $s);
        if (null !== $msSep) {
            $base .= $msSep . \sprintf('%03d', (int) round(($sec - floor($sec)) * 1000) % 1000);
        }

        return $base;
    }
}

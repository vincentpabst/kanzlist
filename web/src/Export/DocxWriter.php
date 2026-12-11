<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Export;

/** Minimaler .docx-Writer ohne zusätzliche Abhängigkeiten (nur ext-zip). */
final class DocxWriter
{
    /**
     * @param list<array{0: string, 1: string}>                     $metaRows
     * @param list<array{name: string, start: float, text: string}> $blocks
     */
    public function build(string $title, array $metaRows, string $notes, array $blocks, bool $timestamps): string
    {
        $body = $this->p($title, 'Title');
        foreach ($metaRows as [$k, $v]) {
            $body .= '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr>' . $this->run($k . ': ', true, '555555') . $this->run($v) . '</w:p>';
        }
        if ($notes !== '') {
            $body .= $this->p('Notizen', 'Heading1');
            foreach (preg_split('/\R/', $notes) ?: [] as $line) {
                $body .= $this->p($line);
            }
        }
        $body .= $this->p('Verlauf', 'Heading1');
        foreach ($blocks as $b) {
            $head = '';
            if ($timestamps) {
                $head .= $this->run(Exporter::ts((float) $b['start']) . '  ', false, '888888', 18);
            }
            $head .= $this->run($b['name'], true);
            $body .= '<w:p><w:pPr><w:keepNext/><w:spacing w:before="160" w:after="0"/></w:pPr>' . $head . '</w:p>';
            $body .= '<w:p><w:pPr><w:spacing w:after="80"/></w:pPr>' . $this->run($b['text']) . '</w:p>';
        }

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1418" w:right="1418" w:bottom="1134" w:left="1418" w:header="709" w:footer="709" w:gutter="0"/></w:sectPr>'
            . '</w:body></w:document>';

        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/styles.xml', $this->styles());
        $zip->addFromString('word/document.xml', $document);
        $zip->close();
        $data = (string) file_get_contents($tmp);
        unlink($tmp);
        return $data;
    }

    private function p(string $text, ?string $style = null): string
    {
        $ppr = $style ? '<w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>' : '';
        return '<w:p>' . $ppr . $this->run($text) . '</w:p>';
    }

    private function run(string $text, bool $bold = false, ?string $color = null, ?int $size = null): string
    {
        $rpr = ($bold ? '<w:b/>' : '') . ($color ? '<w:color w:val="' . $color . '"/>' : '') . ($size ? '<w:sz w:val="' . $size . '"/>' : '');
        $text = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<w:r>' . ($rpr ? '<w:rPr>' . $rpr . '</w:rPr>' : '') . '<w:t xml:space="preserve">' . $text . '</w:t></w:r>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/><w:sz w:val="22"/><w:lang w:val="de-DE"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="200"/></w:pPr><w:rPr><w:b/><w:sz w:val="40"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:pPr><w:keepNext/><w:spacing w:before="360" w:after="120"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:sz w:val="28"/></w:rPr></w:style>'
            . '</w:styles>';
    }
}

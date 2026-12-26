<?php

declare(strict_types=1);

namespace App\Services\RAG;

use RuntimeException;
use ZipArchive;

/**
 * Pulls plain text out of the document formats teachers actually upload.
 *
 * Office formats (DOCX, PPTX, XLSX) are ZIP containers full of XML, so PHP's
 * bundled ZipArchive handles them with no external dependency.
 *
 * PDF is the exception: parsing it properly means dealing with compressed
 * content streams, font encodings and CID maps, which is not something to
 * hand-roll. We shell out to `pdftotext` (poppler-utils), the same tool most
 * search indexers use. If it is absent the extractor says so explicitly
 * rather than silently indexing an empty document — a silent failure here
 * would produce a chatbot that confidently knows nothing about the syllabus.
 *
 * Install on the university server with:  dnf install poppler-utils
 *                                    or:  apt install poppler-utils
 */
final class TextExtractor
{
    /** Extensions we can pull text from. */
    public const SUPPORTED = ['pdf', 'docx', 'pptx', 'txt', 'md', 'csv', 'html', 'htm'];

    /** Formats only readable via OCR. Accepted only when OCR is configured. */
    public const OCR_ONLY = ['png', 'jpg', 'jpeg', 'webp', 'tiff'];

    /**
     * Extract text, returning logical sections where the format provides them.
     *
     * PowerPoint slides and PDF pages are returned as separate sections so the
     * chunker can respect those boundaries — a slide is a coherent unit of
     * meaning, and splitting mid-slide produces chunks that read as nonsense.
     *
     * @return array{
     *     text: string,
     *     sections: array<int, array{label: string, text: string}>,
     *     meta: array<string, mixed>
     * }
     */
    public function extract(string $path, ?string $extension = null): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Cannot read file for indexing: {$path}");
        }

        $ext = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf'           => $this->fromPdf($path),
            'docx'          => $this->fromDocx($path),
            'pptx'          => $this->fromPptx($path),
            'html', 'htm'   => $this->fromHtml($path),
            'txt', 'md', 'csv' => $this->fromPlainText($path),
            'png', 'jpg', 'jpeg', 'webp', 'tiff' => $this->fromImage($path),
            default => throw new RuntimeException(
                "Unsupported file type '{$ext}'. Supported: " . implode(', ', self::SUPPORTED),
            ),
        };
    }

    public static function supports(string $extension): bool
    {
        $ext = strtolower($extension);
        if (in_array($ext, self::SUPPORTED, true)) {
            return true;
        }
        // A photographed whiteboard or handout is indexable, but only if there
        // is an OCR backend to read it.
        return in_array($ext, self::OCR_ONLY, true) && \App\Services\AI\AI::ocrAvailable();
    }

    /**
     * Extract plain text directly from a file path.
     * Uses Mistral OCR for PDFs and images when available.
     */
    public static function fromPath(string $path, ?string $extension = null): string
    {
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }
        $ext = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'tiff'], true) && \App\Services\AI\AI::ocrAvailable()) {
            try {
                $ocr = \App\Services\AI\AI::ocr();
                $result = $ocr->processFile($path);
                if (!empty($result['text'])) {
                    return trim((string) $result['text']);
                }
            } catch (\Throwable $e) {
                \App\Core\Logger::error("Mistral OCR extraction failed for {$path}", ['error' => $e->getMessage()]);
            }
        }

        try {
            $extractor = new self();
            $res = $extractor->extract($path, $ext);
            return trim((string) ($res['text'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Whether pdftotext binary is available on this host. */
    public static function pdfSupportAvailable(): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            @exec('where pdftotext 2>NUL', $out, $code);
        } else {
            @exec('command -v pdftotext 2>/dev/null', $out, $code);
        }
        return $code === 0;
    }

    /* ------------------------------------------------------------------ */

    private function fromPdf(string $path): array
    {
        if (!self::pdfSupportAvailable()) {
            if (\App\Services\AI\AI::ocrAvailable()) {
                try {
                    return \App\Services\AI\AI::ocr()->extract($path);
                } catch (\Throwable $e) {
                    throw new RuntimeException(
                        'PDF indexing using Mistral OCR failed: ' . $e->getMessage(),
                    );
                }
            }
            throw new RuntimeException(
                'PDF indexing requires the "pdftotext" binary (poppler-utils) or MISTRAL_API_KEY for OCR.',
            );
        }

        // -layout preserves column structure, which keeps table rows and
        // slide-style bullet lists readable instead of interleaving columns.
        // Page breaks (\f) are how we recover page boundaries below.
        $cmd = sprintf('pdftotext -layout -enc UTF-8 %s - 2>/dev/null', escapeshellarg($path));
        $raw = shell_exec($cmd);

        if (!is_string($raw) || trim($raw) === '') {
            /*
             * No text layer: this is a scan or a photograph of printed pages.
             * Previously that was a dead end and the document silently never
             * reached the subject chatbot. If OCR is configured, use it — this
             * is the single most common upload failure a lecturer hits.
             */
            if (\App\Services\AI\AI::ocrAvailable()) {
                try {
                    return \App\Services\AI\AI::ocr()->extract($path);
                } catch (\Throwable $e) {
                    throw new RuntimeException(
                        'This PDF has no text layer, and OCR could not read it either: '
                        . $e->getMessage(),
                    );
                }
            }

            throw new RuntimeException(
                'No text could be extracted from this PDF. It is most likely a scan of '
                . 'printed pages. Configure MISTRAL_API_KEY to enable OCR, which reads '
                . 'scanned documents.',
            );
        }

        $pages = explode("\f", $raw);
        $sections = [];
        foreach ($pages as $i => $page) {
            $page = $this->tidy($page);
            if ($page !== '') {
                $sections[] = ['label' => 'Page ' . ($i + 1), 'text' => $page];
            }
        }

        return [
            'text'     => $this->tidy($raw),
            'sections' => $sections,
            'meta'     => ['pages' => count($pages), 'extractor' => 'pdftotext'],
        ];
    }

    private function fromDocx(string $path): array
    {
        $xml = $this->readFromZip($path, 'word/document.xml');

        // Paragraph and line breaks must become real newlines before tags are
        // stripped, otherwise every paragraph runs into the next one.
        $xml = preg_replace('#</w:p>#', "\n", $xml) ?? $xml;
        $xml = preg_replace('#<w:br\s*/?>#', "\n", $xml) ?? $xml;
        $xml = preg_replace('#<w:tab\s*/?>#', "\t", $xml) ?? $xml;

        $text = $this->tidy($this->stripTags($xml));

        return [
            'text'     => $text,
            'sections' => $this->paragraphSections($text),
            'meta'     => ['extractor' => 'docx'],
        ];
    }

    private function fromPptx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open PPTX archive.');
        }

        // Slide files are not returned in numeric order by the archive, so
        // collect and sort by slide number before reading.
        $slideFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false && preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                $slideFiles[(int) $m[1]] = $name;
            }
        }
        ksort($slideFiles);

        $sections = [];
        $all = [];
        foreach ($slideFiles as $number => $name) {
            $xml = $zip->getFromName($name);
            if ($xml === false) {
                continue;
            }
            // <a:p> is a text paragraph within a shape.
            $xml  = preg_replace('#</a:p>#', "\n", $xml) ?? $xml;
            $text = $this->tidy($this->stripTags($xml));
            if ($text === '') {
                continue;
            }
            $sections[] = ['label' => "Slide {$number}", 'text' => $text];
            $all[] = $text;
        }
        $zip->close();

        if ($sections === []) {
            throw new RuntimeException('No text found in this presentation.');
        }

        return [
            'text'     => implode("\n\n", $all),
            'sections' => $sections,
            'meta'     => ['slides' => count($sections), 'extractor' => 'pptx'],
        ];
    }

    private function fromHtml(string $path): array
    {
        $html = (string) file_get_contents($path);
        // Drop script/style bodies before stripping tags, or their contents
        // land in the index as if they were prose.
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $html = preg_replace('#<(/p|/div|br|/h[1-6]|/li)\s*/?>#i', "\n", $html) ?? $html;

        $text = $this->tidy(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return [
            'text'     => $text,
            'sections' => $this->paragraphSections($text),
            'meta'     => ['extractor' => 'html'],
        ];
    }

    /**
     * Images have no text layer by definition, so OCR is the only path.
     */
    private function fromImage(string $path): array
    {
        if (!\App\Services\AI\AI::ocrAvailable()) {
            throw new RuntimeException(
                'Images can only be indexed with OCR enabled. Set MISTRAL_API_KEY to turn it on.',
            );
        }
        return \App\Services\AI\AI::ocr()->extract($path);
    }

    private function fromPlainText(string $path): array
    {
        $text = (string) file_get_contents($path);

        // Normalise encoding so non-UTF-8 uploads don't poison the index with
        // mojibake that will never match a query.
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }
        $text = $this->tidy($text);

        return [
            'text'     => $text,
            'sections' => $this->paragraphSections($text),
            'meta'     => ['extractor' => 'plain'],
        ];
    }

    /* ------------------------------------------------------------------ */

    private function readFromZip(string $path, string $entry): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open the document archive. The file may be corrupt.');
        }
        $contents = $zip->getFromName($entry);
        $zip->close();

        if ($contents === false) {
            throw new RuntimeException("Malformed document: missing '{$entry}'.");
        }
        return $contents;
    }

    /** Strip XML tags after tags have been converted to whitespace/newlines. */
    private function stripTags(string $xml): string
    {
        $text = strip_tags($xml);
        return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * Collapse extraction noise: stray carriage returns, runs of blank lines,
     * and trailing spaces that would otherwise inflate chunk sizes.
     */
    private function tidy(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        return trim($text);
    }

    /**
     * Fall back to blank-line paragraphs when a format has no inherent page or
     * slide structure.
     *
     * @return array<int, array{label: string, text: string}>
     */
    private function paragraphSections(string $text): array
    {
        $parts = preg_split('/\n{2,}/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sections = [];
        foreach ($parts as $i => $part) {
            $part = trim($part);
            if ($part !== '') {
                $sections[] = ['label' => 'Section ' . ($i + 1), 'text' => $part];
            }
        }
        return $sections !== [] ? $sections : [['label' => 'Document', 'text' => $text]];
    }
}

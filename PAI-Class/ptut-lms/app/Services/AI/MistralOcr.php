<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Logger;
use CURLFile;

/**
 * Mistral OCR — text extraction from scanned documents.
 *
 * This closes a real hole. `pdftotext` reads only PDFs that contain a text
 * layer; a photographed or scanned handout yields nothing, and the indexer
 * currently fails those with "this is most likely a scan, which needs OCR".
 * Which was accurate, and useless to a lecturer holding a scanned chapter.
 *
 * Unlike chat and embeddings, the OCR endpoint is NOT OpenAI-compatible, so
 * it does not go through OpenAICompatChatProvider. The flow is two steps:
 *
 *   1. POST /v1/files            (purpose=ocr)   -> file id
 *   2. GET  /v1/files/{id}/url                   -> signed url
 *   3. POST /v1/ocr              {document_url}  -> pages[].markdown
 *
 * A publicly reachable URL can skip straight to step 3, but a university
 * server's uploads are not public, so the upload path is the one that matters
 * here.
 *
 * NOTE ON VERIFICATION: this is written against Mistral's documented API but
 * has NOT been exercised against the live service, because no Mistral key was
 * available at build time. The request/response handling is therefore
 * defensive — it accepts several plausible response shapes and fails with a
 * clear message rather than a type error. Run tests/mistral_ocr_test.php once
 * a key is configured.
 */
final class MistralOcr
{
    private const UPLOAD_TIMEOUT = 120;
    private const OCR_TIMEOUT    = 180;

    public function __construct(
        private readonly string $apiKey = '',
        private readonly string $baseUrl = 'https://api.mistral.ai/v1',
        private readonly string $model = 'mistral-ocr-latest',
    ) {
    }

    public static function fromConfig(): self
    {
        $cfg = (array) config('ai.ocr', []);
        return new self(
            apiKey:  (string) ($cfg['apiKey'] ?? ''),
            baseUrl: rtrim((string) ($cfg['baseUrl'] ?? 'https://api.mistral.ai/v1'), '/'),
            model:   (string) ($cfg['model'] ?? 'mistral-ocr-latest'),
        );
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * OCR a local file.
     *
     * @return array{
     *     text: string,
     *     sections: array<int, array{label: string, text: string}>,
     *     meta: array<string, mixed>
     * } Same shape TextExtractor returns, so the indexer needs no special case.
     *
     * @throws AIException
     */
    public function extract(string $path): array
    {
        if (!$this->isConfigured()) {
            throw AIException::notConfigured('mistral-ocr');
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new AIException("Cannot read file for OCR: {$path}", 'mistral-ocr');
        }

        $fileId = $this->upload($path);
        $url    = $this->signedUrl($fileId);
        return $this->ocr($url);
    }

    /** OCR something already reachable by URL. */
    public function extractFromUrl(string $documentUrl): array
    {
        if (!$this->isConfigured()) {
            throw AIException::notConfigured('mistral-ocr');
        }
        return $this->ocr($documentUrl);
    }

    /* ------------------------------------------------------------------ */

    private function upload(string $path): string
    {
        $ch = curl_init($this->baseUrl . '/files');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            // Multipart, so no manual Content-Type — curl sets the boundary.
            CURLOPT_POSTFIELDS     => [
                'purpose' => 'ocr',
                'file'    => new CURLFile($path, mime_content_type($path) ?: 'application/octet-stream', basename($path)),
            ],
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $this->apiKey],
            CURLOPT_TIMEOUT        => self::UPLOAD_TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $err !== '') {
            throw new AIException("Could not upload to Mistral for OCR: {$err}", 'mistral-ocr', 0, true);
        }
        if ($status < 200 || $status >= 300) {
            throw AIException::fromHttp('mistral-ocr', $status, (string) $raw);
        }

        $data = json_decode((string) $raw, true);
        $id   = $data['id'] ?? null;
        if (!is_string($id) || $id === '') {
            throw new AIException('Mistral did not return a file id for the OCR upload.', 'mistral-ocr', $status);
        }

        return $id;
    }

    private function signedUrl(string $fileId): string
    {
        $response = $this->getJson($this->baseUrl . '/files/' . rawurlencode($fileId) . '/url?expiry=24');

        // The field has been documented as both `url` and `signed_url`.
        foreach (['url', 'signed_url', 'signedUrl'] as $key) {
            if (!empty($response[$key]) && is_string($response[$key])) {
                return $response[$key];
            }
        }

        throw new AIException('Mistral did not return a signed URL for the uploaded file.', 'mistral-ocr');
    }

    /** @return array{text: string, sections: array<int, array{label: string, text: string}>, meta: array<string, mixed>} */
    private function ocr(string $documentUrl): array
    {
        $payload = [
            'model'    => $this->model,
            'document' => ['type' => 'document_url', 'document_url' => $documentUrl],
        ];

        $response = $this->postJson($this->baseUrl . '/ocr', $payload, self::OCR_TIMEOUT);

        $pages = $response['pages'] ?? null;
        if (!is_array($pages) || $pages === []) {
            throw new AIException(
                'Mistral OCR returned no pages. The document may be empty, corrupt, or an unsupported type.',
                'mistral-ocr',
            );
        }

        $sections = [];
        $all = [];

        foreach ($pages as $i => $page) {
            // Documented as `markdown`; accept `text`/`content` defensively so
            // a field rename does not silently produce empty extractions.
            $text = '';
            foreach (['markdown', 'text', 'content'] as $key) {
                if (!empty($page[$key]) && is_string($page[$key])) {
                    $text = $page[$key];
                    break;
                }
            }

            $text = trim($this->tidy($text));
            if ($text === '') {
                continue;
            }

            $number = is_numeric($page['index'] ?? null) ? ((int) $page['index'] + 1) : ($i + 1);
            $sections[] = ['label' => 'Page ' . $number, 'text' => $text];
            $all[] = $text;
        }

        if ($sections === []) {
            throw new AIException(
                'Mistral OCR found no readable text in this document.',
                'mistral-ocr',
            );
        }

        Logger::info('Mistral OCR completed', ['pages' => count($sections)]);

        return [
            'text'     => implode("\n\n", $all),
            'sections' => $sections,
            'meta'     => [
                'extractor' => 'mistral-ocr',
                'model'     => $this->model,
                'pages'     => count($sections),
                'usage'     => $response['usage_info'] ?? $response['usage'] ?? null,
            ],
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @return array<mixed> */
    private function getJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $err !== '') {
            throw new AIException("Mistral request failed: {$err}", 'mistral-ocr', 0, true);
        }
        if ($status < 200 || $status >= 300) {
            throw AIException::fromHttp('mistral-ocr', $status, (string) $raw);
        }

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<mixed>
     */
    private function postJson(string $url, array $payload, int $timeout): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $err !== '') {
            throw new AIException("Mistral OCR request failed: {$err}", 'mistral-ocr', 0, true);
        }
        if ($status < 200 || $status >= 300) {
            throw AIException::fromHttp('mistral-ocr', $status, (string) $raw);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new AIException('Mistral OCR returned a non-JSON response.', 'mistral-ocr', $status);
        }
        return $decoded;
    }

    /** Collapse OCR whitespace noise so chunk sizes are not inflated. */
    private function tidy(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        return trim(preg_replace('/\n{3,}/', "\n\n", $text) ?? $text);
    }
}

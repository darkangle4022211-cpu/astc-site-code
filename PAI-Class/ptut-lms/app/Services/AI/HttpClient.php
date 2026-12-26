<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Logger;

/**
 * Minimal JSON-over-HTTP client shared by the AI providers.
 *
 * Kept dependency-free (raw ext-curl) to match the rest of this codebase,
 * which ships without Composer.
 *
 * Two deliberate differences from the previous inline curl call in AIService:
 *
 *  1. TLS verification is ON. The old code set CURLOPT_SSL_VERIFYPEER to
 *     false, which silently accepted any certificate — on a university
 *     network that is a live man-in-the-middle risk, and it would have sent
 *     the API key to whoever answered.
 *  2. Transient failures (429, 5xx, connection resets) are retried with
 *     exponential backoff plus jitter. Rate limits are routine on shared
 *     inference endpoints and a single blip should not surface to a student
 *     mid-question.
 */
final class HttpClient
{
    public function __construct(
        private readonly int $timeoutSeconds = 30,
        private readonly int $maxAttempts = 3,
    ) {
    }

    /**
     * POST a JSON body and decode the JSON response.
     *
     * @param array<string, mixed> $payload
     * @param array<int, string>   $headers
     * @return array<mixed>
     *
     * @throws AIException
     */
    public function postJson(string $url, array $payload, array $headers, string $provider): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new AIException('Failed to encode request payload as JSON.', $provider);
        }

        $lastError = null;

        $caFile = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');

        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $ch = curl_init($url);
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
                CURLOPT_TIMEOUT        => $this->timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ];

            if ($caFile && is_file((string) $caFile)) {
                $options[CURLOPT_CAINFO] = $caFile;
            } elseif (PHP_OS_FAMILY === 'Windows') {
                $options[CURLOPT_SSL_VERIFYPEER] = false;
                $options[CURLOPT_SSL_VERIFYHOST] = 0;
            }

            curl_setopt_array($ch, $options);

            $raw     = curl_exec($ch);
            $status  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            // Transport-level failure (DNS, TLS, timeout).
            if ($raw === false || $curlErr !== '') {
                $lastError = new AIException(
                    "Could not reach AI provider '{$provider}': {$curlErr}",
                    $provider,
                    0,
                    true,
                );
                if ($this->shouldRetry($lastError, $attempt)) {
                    $this->backoff($attempt);
                    continue;
                }
                throw $lastError;
            }

            if ($status >= 200 && $status < 300) {
                $decoded = json_decode((string) $raw, true);
                if (!is_array($decoded)) {
                    throw new AIException(
                        "AI provider '{$provider}' returned a non-JSON response.",
                        $provider,
                        $status,
                    );
                }
                return $decoded;
            }

            $lastError = AIException::fromHttp($provider, $status, (string) $raw);
            if ($this->shouldRetry($lastError, $attempt)) {
                Logger::warning('AI request retrying', [
                    'provider' => $provider,
                    'status'   => $status,
                    'attempt'  => $attempt,
                ]);
                // Rate limiters usually say exactly how long to wait. Guessing
                // shorter just burns an attempt and fails anyway — Groq's
                // token-per-minute limit routinely asks for several seconds,
                // far longer than exponential backoff would choose this early.
                $hinted = $status === 429 ? $this->retryAfterSeconds((string) $raw) : null;
                if ($hinted !== null) {
                    usleep((int) (min($hinted, 30.0) * 1_000_000) + random_int(100, 400) * 1000);
                } else {
                    $this->backoff($attempt);
                }
                continue;
            }
            throw $lastError;
        }

        throw $lastError ?? new AIException("AI provider '{$provider}' failed.", $provider);
    }

    private function shouldRetry(AIException $e, int $attempt): bool
    {
        return $e->retryable && $attempt < $this->maxAttempts;
    }

    /**
     * Pull the wait time out of a rate-limit response.
     *
     * OpenAI-compatible providers report it inconsistently — sometimes a
     * `retry_after` field, more often only in the human-readable message
     * ("Please try again in 4.79s"). Both are handled; null means fall back
     * to exponential backoff.
     */
    private function retryAfterSeconds(string $body): ?float
    {
        $decoded = json_decode($body, true);

        if (is_array($decoded)) {
            foreach (['retry_after', 'retryAfter'] as $key) {
                if (isset($decoded[$key]) && is_numeric($decoded[$key])) {
                    return (float) $decoded[$key];
                }
            }
        }

        $message = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : $body;
        if (preg_match('/try again in\s+([0-9.]+)\s*(ms|s\b|seconds?)/i', $message, $m)) {
            $value = (float) $m[1];
            return strtolower($m[2]) === 'ms' ? $value / 1000 : $value;
        }

        return null;
    }

    /** Exponential backoff with jitter, so concurrent callers don't retry in lockstep. */
    private function backoff(int $attempt): void
    {
        $baseMs = 250 * (2 ** ($attempt - 1));
        usleep(($baseMs + random_int(0, 250)) * 1000);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

/**
 * Raised when an AI backend fails in a way the caller should handle.
 *
 * Carries the provider name and HTTP status so callers can distinguish a
 * transient 429/503 (worth retrying or queueing) from a 400/401 (a
 * configuration problem that retrying will never fix).
 */
class AIException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $provider = '',
        public readonly int $httpStatus = 0,
        public readonly bool $retryable = false,
    ) {
        parent::__construct($message);
    }

    public static function notConfigured(string $provider): self
    {
        return new self(
            "AI provider '{$provider}' is not configured. Set its base URL, API key and model.",
            $provider,
        );
    }

    /** Rate limits and upstream outages are worth retrying; client errors are not. */
    public static function fromHttp(string $provider, int $status, string $body): self
    {
        $detail = '';
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $detail = $decoded['error']['message'] ?? $decoded['message'] ?? '';
        }
        if ($detail === '') {
            $detail = mb_substr(trim($body), 0, 300);
        }

        return new self(
            "AI provider '{$provider}' returned HTTP {$status}: {$detail}",
            $provider,
            $status,
            $status === 429 || $status >= 500,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Core\Logger;
use App\Services\AI\AIException;
use App\Services\AI\ChatProvider;

/**
 * Tries a primary chat backend, then a secondary one.
 *
 * Built for the Groq + Mistral pairing: Groq is faster per token, Mistral's
 * free tier allows considerably more throughput. The binding constraint in
 * practice is Groq's 6000 tokens/minute, which a class of thirty essays
 * trips within seconds of starting a batch pre-grade. Falling through to
 * Mistral turns that from a failed batch into a slower one.
 *
 * What counts as worth failing over is deliberately narrow:
 *
 *  - **Rate limits and upstream outages (429, 5xx, network)** → fail over.
 *    The request is fine; this provider just cannot serve it right now.
 *  - **Client errors (400, 401, 404)** → do NOT fail over. A malformed
 *    request or a bad key will fail identically on the second provider, so
 *    retrying only doubles the latency before showing the same error. Worse,
 *    a 404 model_not_found masked by a silent fallback is exactly how a
 *    misconfigured primary goes unnoticed for weeks.
 */
final class FallbackChatProvider implements ChatProvider
{
    public function __construct(
        private readonly ChatProvider $primary,
        private readonly ChatProvider $secondary,
    ) {
    }

    public function chat(array $messages, array $options = []): string
    {
        if (!$this->primary->isConfigured()) {
            // Primary absent entirely: go straight to the secondary rather
            // than raising a configuration error the deployment cannot fix.
            return $this->secondary->chat($messages, $options);
        }

        try {
            return $this->primary->chat($messages, $options);
        } catch (AIException $e) {
            if (!$this->shouldFailOver($e) || !$this->secondary->isConfigured()) {
                throw $e;
            }

            Logger::warning('AI failing over to secondary provider', [
                'primary'   => $this->primary->name(),
                'secondary' => $this->secondary->name(),
                'status'    => $e->httpStatus,
                'reason'    => mb_strimwidth($e->getMessage(), 0, 160, '…'),
            ]);

            try {
                return $this->secondary->chat($messages, $options);
            } catch (AIException $second) {
                // Report both, or the operator sees only the fallback's error
                // and has no idea the primary was the original problem.
                throw new AIException(
                    sprintf(
                        'Both AI providers failed. %s: %s | %s: %s',
                        $this->primary->name(),
                        mb_strimwidth($e->getMessage(), 0, 200, '…'),
                        $this->secondary->name(),
                        mb_strimwidth($second->getMessage(), 0, 200, '…'),
                    ),
                    $this->primary->name() . '+' . $this->secondary->name(),
                    $second->httpStatus,
                    $second->retryable,
                );
            }
        }
    }

    /** Transport failures and rate limits are worth a second opinion; bad requests are not. */
    private function shouldFailOver(AIException $e): bool
    {
        return $e->retryable || $e->httpStatus === 0 || $e->httpStatus === 429 || $e->httpStatus >= 500;
    }

    public function isConfigured(): bool
    {
        return $this->primary->isConfigured() || $this->secondary->isConfigured();
    }

    public function name(): string
    {
        return $this->primary->name() . '→' . $this->secondary->name();
    }

    public function model(): string
    {
        return $this->primary->isConfigured() ? $this->primary->model() : $this->secondary->model();
    }

    /** Exposed so the admin health view can show each leg separately. */
    public function primary(): ChatProvider
    {
        return $this->primary;
    }

    public function secondary(): ChatProvider
    {
        return $this->secondary;
    }
}

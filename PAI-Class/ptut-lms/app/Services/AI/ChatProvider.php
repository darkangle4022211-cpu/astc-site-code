<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Contract for any text-generation backend.
 *
 * Implementations must be swappable purely through configuration — no call
 * site should ever reference a concrete provider. This is what allows the
 * cloud backend used today to be replaced by an on-premise Ollama / vLLM
 * server later without touching feature code.
 */
interface ChatProvider
{
    /**
     * Generate a completion for a chat-style message list.
     *
     * @param array<int, array{role: string, content: string}> $messages
     * @param array{
     *     temperature?: float,
     *     maxTokens?: int,
     *     json?: bool,
     *     stop?: array<int, string>
     * } $options
     *
     * @throws AIException when the backend is unreachable or returns an error.
     */
    public function chat(array $messages, array $options = []): string;

    /**
     * True when the provider has everything it needs to serve requests.
     * Callers should check this before invoking chat() so features can
     * degrade gracefully instead of throwing.
     */
    public function isConfigured(): bool;

    /** Short identifier used in logs and the admin health view. */
    public function name(): string;

    /** The model this provider will use, for display and logging. */
    public function model(): string;
}

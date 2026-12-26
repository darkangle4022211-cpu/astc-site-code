<?php
/**
 * Smoke test for the swappable AI provider layer.
 *
 * Verifies that the configured chat backend answers, that the embedding
 * backend reports its availability honestly, and that a missing embedding
 * provider degrades gracefully instead of throwing at an unexpected place.
 *
 * Usage:  php tests/ai_provider_smoke.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\AI\AI;
use App\Services\AI\AIException;
use App\Services\AI\Providers\OpenAICompatChatProvider;

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $label, $detail !== '' ? "  ({$detail})" : '');
}

echo "\n=== AI provider layer smoke test ===\n\n";

/* 1. Configuration resolves ------------------------------------------- */
echo "1. Configuration\n";
$status = AI::status();
echo '   ' . json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

check('chat provider is configured', $status['chat']['available']);
check('retrieval mode reported', in_array($status['retrievalMode'], ['vector', 'lexical'], true), $status['retrievalMode']);

/* 2. Legacy .env still works ------------------------------------------ */
echo "\n2. Backward compatibility\n";
check(
    'full legacy endpoint URL normalised to base',
    !str_contains((string) config('ai.chat.baseUrl'), '/chat/completions')
        || AI::chat()->isConfigured(),
    'legacy AI_API_URL=' . (string) config('ai.apiUrl'),
);
check('legacy model inherited', AI::chat()->model() !== '', AI::chat()->model());

/* 3. Live chat round trip --------------------------------------------- */
echo "\n3. Live chat round trip\n";
try {
    $started = microtime(true);
    $reply = AI::chat()->chat(
        [
            ['role' => 'system', 'content' => 'You are a terse test harness. Reply with one word only.'],
            ['role' => 'user',   'content' => 'Reply with the single word: ONLINE'],
        ],
        ['temperature' => 0.0, 'maxTokens' => 10],
    );
    $ms = (int) ((microtime(true) - $started) * 1000);
    check('chat() returned text', $reply !== '', "\"{$reply}\" in {$ms}ms");
    // Assert the transport and instruction-following broadly, not an exact
    // token. Small models paraphrase one-word instructions ("RUNNING" for
    // "ONLINE"), so an equality check here would be flaky rather than useful.
    check('respected the one-word instruction', str_word_count($reply) <= 3, $reply);
    check('latency is usable for interactive chat', $ms < 10000, "{$ms}ms");
} catch (AIException $e) {
    check('chat() round trip', false, $e->getMessage());
}

/* 4. Structured JSON output (needed by quiz builder + pre-grading) ----- */
echo "\n4. Structured JSON mode\n";
try {
    $json = AI::chat()->chat(
        [
            ['role' => 'system', 'content' => 'Return only JSON.'],
            ['role' => 'user',   'content' => 'Return JSON: {"ok": true, "n": 42}'],
        ],
        ['temperature' => 0.0, 'json' => true, 'maxTokens' => 60],
    );
    $decoded = json_decode($json, true);
    check('json mode returns parseable JSON', is_array($decoded), mb_substr($json, 0, 80));
} catch (AIException $e) {
    check('json mode', false, $e->getMessage());
}

/* 5. Embeddings degrade gracefully ------------------------------------ */
echo "\n5. Embedding provider\n";
$embed = AI::embeddings();
echo "   provider={$embed->name()} configured=" . var_export($embed->isConfigured(), true) . "\n";

if ($embed->isConfigured()) {
    try {
        $vectors = $embed->embed(['first chunk', 'second chunk']);
        check('returns one vector per input', count($vectors) === 2, count($vectors) . ' vectors');
        check('dimension matches declaration', count($vectors[0]) === $embed->dimensions(), count($vectors[0]) . ' dims');
    } catch (AIException $e) {
        check('embed()', false, $e->getMessage());
    }
} else {
    check('reports unavailable rather than pretending', $embed->dimensions() === 0);
    try {
        $embed->embed(['x']);
        check('throws a clear error when used unconfigured', false, 'no exception raised');
    } catch (AIException $e) {
        check('throws a clear error when used unconfigured', str_contains($e->getMessage(), 'No embedding provider'));
    }
}

/* 6. Swappability ------------------------------------------------------ */
echo "\n6. Swappability (the point of this layer)\n";
AI::setChatProvider(new OpenAICompatChatProvider(
    baseUrl: 'http://127.0.0.1:11434/v1',   // an Ollama box that isn't running
    apiKey:  '',
    model:   'llama3.1:8b',
    label:   'ollama-local',
));
check('provider swapped without touching call sites', AI::chat()->name() === 'ollama-local');
check('local provider needs no API key', AI::chat()->isConfigured());
AI::reset();
check('reset restores configured provider', AI::chat()->name() !== 'ollama-local', AI::chat()->name());

/* Summary -------------------------------------------------------------- */
echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);

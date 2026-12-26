<?php
/**
 * Fallback chain, Mistral OCR wiring, vector/hybrid retrieval, and student
 * escalation.
 *
 * Runs without a Mistral key: the pieces that need one are asserted to
 * degrade correctly, and the fail-over logic is exercised with stub providers
 * so it is verified rather than assumed.
 *
 * Usage:  php tests/ai_pipeline_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Connection;
use App\Services\AI\AI;
use App\Services\AI\AIException;
use App\Services\AI\ChatProvider;
use App\Services\AI\MistralOcr;
use App\Services\AI\Providers\FallbackChatProvider;
use App\Services\RAG\HybridRetriever;
use App\Services\RAG\RetrievalProvider;
use App\Services\RAG\RetrieverFactory;
use App\Services\RAG\VectorRetriever;

$pass = 0; $fail = 0;
function check(string $l, bool $ok, string $d = ''): void {
    global $pass, $fail; $ok ? $pass++ : $fail++;
    printf("  [%s] %-54s %s\n", $ok ? 'PASS' : 'FAIL', $l, $d);
}

/** Stub that fails with a chosen HTTP status, to drive fail-over decisions. */
final class StubChat implements ChatProvider {
    public int $calls = 0;
    public function __construct(
        private string $name, private ?int $failStatus = null, private string $reply = 'ok',
        private bool $configured = true,
    ) {}
    public function chat(array $m, array $o = []): string {
        $this->calls++;
        if ($this->failStatus !== null) {
            throw AIException::fromHttp($this->name, $this->failStatus, '{"error":{"message":"stub"}}');
        }
        return $this->reply;
    }
    public function isConfigured(): bool { return $this->configured; }
    public function name(): string { return $this->name; }
    public function model(): string { return $this->name . '-model'; }
}

echo "\n=== AI pipeline: fallback, OCR, vector retrieval ===\n";

/* 1. Fail-over decisions --------------------------------------------- */
echo "\n1. Fallback chain\n";

$p = new StubChat('groq', 429);
$s = new StubChat('mistral', null, 'from-mistral');
check('429 fails over to secondary', (new FallbackChatProvider($p, $s))->chat([]) === 'from-mistral');
check('secondary was actually called', $s->calls === 1);

$p2 = new StubChat('groq', 503); $s2 = new StubChat('mistral', null, 'ok2');
check('5xx fails over', (new FallbackChatProvider($p2, $s2))->chat([]) === 'ok2');

// A 400/401 will fail identically on the second provider. Failing over would
// double the latency and hide a misconfigured primary.
$p3 = new StubChat('groq', 401); $s3 = new StubChat('mistral', null, 'should-not-happen');
try {
    (new FallbackChatProvider($p3, $s3))->chat([]);
    check('401 does NOT fail over', false, 'fell through');
} catch (AIException $e) {
    check('401 does NOT fail over', $s3->calls === 0, 'secondary untouched');
}

$p4 = new StubChat('groq', 404); $s4 = new StubChat('mistral', null, 'x');
try { (new FallbackChatProvider($p4, $s4))->chat([]); check('404 does NOT fail over', false); }
catch (AIException) { check('404 does NOT fail over', $s4->calls === 0); }

// Both down: the operator needs to see both causes, not just the last one.
$p5 = new StubChat('groq', 429); $s5 = new StubChat('mistral', 500);
try { (new FallbackChatProvider($p5, $s5))->chat([]); check('both failing raises', false); }
catch (AIException $e) {
    check('both failing raises', true);
    check('error names both providers', str_contains($e->getMessage(), 'groq') && str_contains($e->getMessage(), 'mistral'));
}

// Primary absent entirely: use the secondary rather than erroring.
$p6 = new StubChat('groq', null, 'x', false); $s6 = new StubChat('mistral', null, 'only-mistral');
check('unconfigured primary skips straight to secondary', (new FallbackChatProvider($p6, $s6))->chat([]) === 'only-mistral');
check('chain is configured if either leg is', (new FallbackChatProvider($p6, $s6))->isConfigured());

/* 2. Config resolution ------------------------------------------------ */
echo "\n2. Configuration\n";
$status = AI::status();
check('chat provider resolves', $status['chat']['available'], $status['chat']['provider']);
$hasMistral = (string) config('ai.fallback.apiKey') !== '';
if ($hasMistral) {
    check('fallback chain assembled from the configured key', str_contains($status['chat']['provider'], '→'), $status['chat']['provider']);
    check('OCR active with a key present', $status['ocr']['available'] === true);
} else {
    check('no fallback wrapper without a key', !str_contains($status['chat']['provider'], '→'), $status['chat']['provider']);
    check('OCR inactive without a key', $status['ocr']['available'] === false);
}
check('OCR model configured for when a key arrives', $status['ocr']['model'] === 'mistral-ocr-latest', $status['ocr']['model']);
check('embedding dimensions match the pgvector column', (int) config('ai.embeddings.dimensions') === 1024);
check('fallback base URL points at Mistral', str_contains((string) config('ai.fallback.baseUrl'), 'api.mistral.ai'));

// Simulate a key arriving: the chain must assemble itself from config alone.
$GLOBALS['ptut_config']['ai']['fallback']['apiKey'] = 'test-key';
AI::reset();
$withFallback = AI::status();
check('adding a key assembles the fallback chain', str_contains($withFallback['chat']['provider'], '→'), $withFallback['chat']['provider']);
$GLOBALS['ptut_config']['ai']['fallback']['apiKey'] = '';
AI::reset();

/* 3. OCR degradation -------------------------------------------------- */
echo "\n3. OCR\n";
$ocr = new MistralOcr('', 'https://api.mistral.ai/v1');
check('unconfigured OCR is not usable', !$ocr->isConfigured());
try { $ocr->extract(__FILE__); check('unconfigured OCR fails clearly', false); }
catch (AIException $e) { check('unconfigured OCR fails clearly', str_contains($e->getMessage(), 'not configured')); }

$configured = new MistralOcr('k', 'https://api.mistral.ai/v1');
try { $configured->extract('/nonexistent/file.pdf'); check('missing file rejected before any HTTP call', false); }
catch (AIException $e) { check('missing file rejected before any HTTP call', str_contains($e->getMessage(), 'Cannot read')); }

// Images are only indexable when OCR exists, and must not be advertised otherwise.
// Images are indexable only when OCR can read them, so the expectation
// tracks the configuration rather than being hard-coded either way.
check(
    $hasMistral ? 'images indexable once OCR is available' : 'images unsupported without OCR',
    \App\Services\RAG\TextExtractor::supports('png') === $hasMistral,
);
check('pdf still supported', \App\Services\RAG\TextExtractor::supports('pdf'));

/* 4. Vector literal formatting ---------------------------------------- */
echo "\n4. pgvector\n";
// json_encode/printf can emit scientific notation, which pgvector rejects.
$lit = VectorRetriever::toVectorLiteral([0.5, -0.25, 0.00001, 0.0, 1.0]);
check('vector literal is bracketed', str_starts_with($lit, '[') && str_ends_with($lit, ']'), $lit);
check('no scientific notation', !str_contains(strtolower($lit), 'e'), $lit);
check('no trailing-zero bloat', !str_contains($lit, '0.50000000'), $lit);

/* 5. Retrieval strategy selection ------------------------------------- */
echo "\n5. Retrieval strategy\n";
$hasEmbeddings = AI::embeddingsAvailable();
if ($hasEmbeddings) {
    // Embeddings present: semantic search runs, over pgvector when the SQL
    // layer is live and over the Mongo chunks in PHP until then.
    check('embeddings present -> hybrid retrieval', RetrieverFactory::make() instanceof HybridRetriever);
} else {
    check('no embeddings -> lexical', AI::retrievalMode() === 'lexical', AI::retrievalMode());
    check('factory returns lexical retriever', RetrieverFactory::make() instanceof \App\Services\RAG\LexicalRetriever);
}

$GLOBALS['ptut_config']['ai']['rag']['mode'] = 'lexical';
check('forced lexical overrides everything', RetrieverFactory::make() instanceof \App\Services\RAG\LexicalRetriever);
$GLOBALS['ptut_config']['ai']['rag']['mode'] = 'auto';

// Vector retrieval must no-op rather than throw when it cannot run.
check('vector retriever returns empty without embeddings', (new VectorRetriever())->retrieve('c1', 'anything', 5) === []);

/* 6. Hybrid fusion ---------------------------------------------------- */
echo "\n6. Hybrid fusion (RRF)\n";

$mk = fn(string $id, float $score): array => [
    'chunkId' => $id, 'text' => 'text ' . $id, 'score' => $score,
    'section' => '', 'resourceId' => 'r', 'resourceTitle' => 'Doc', 'language' => 'en',
];

final class StubRetriever implements RetrievalProvider {
    public function __construct(private array $hits, private string $m) {}
    public function retrieve(string $c, string $q, int $l = 6): array { return array_slice($this->hits, 0, $l); }
    public function mode(): string { return $this->m; }
}

// 'b' ranks well in both; RRF should lift it above either list's top-1.
$lex = new StubRetriever([$mk('a', 9.0), $mk('b', 4.0), $mk('c', 1.0)], 'lexical');
$vec = new StubRetriever([$mk('d', 0.9), $mk('b', 0.8)], 'vector');
$fused = (new HybridRetriever($lex, $vec))->retrieve('c1', 'q', 4);

check('fusion returns a merged list', count($fused) > 0, count($fused) . ' hits');
check('agreed-on chunk ranks first', ($fused[0]['chunkId'] ?? '') === 'b', 'top=' . ($fused[0]['chunkId'] ?? '?'));
check('agreement is flagged', ($fused[0]['agreement'] ?? false) === true);
check('records which retrievers matched', count($fused[0]['sources'] ?? []) === 2);
check('deduplicates across retrievers', count(array_unique(array_column($fused, 'chunkId'))) === count($fused));

// One side empty: return the other untouched rather than fusing with nothing.
$emptyVec = new StubRetriever([], 'vector');
$onlyLex = (new HybridRetriever($lex, $emptyVec))->retrieve('c1', 'q', 2);
check('empty vector side falls back to lexical', count($onlyLex) === 2 && $onlyLex[0]['chunkId'] === 'a');

/* 7. Student escalation ------------------------------------------------ */
echo "\n7. Student escalation\n";
$db = \App\Core\Database::instance();
$course = $db->findOne('courses', ['teacherIds' => ['$exists' => true]]);
if ($course) {
    $rag = new \App\Services\RAG\RagService(new StubRetriever([], 'lexical'));
    $out = $rag->ask((string) $course['_id'], 'Explain the Krebs cycle in detail please');

    check('unanswerable question is not grounded', $out['grounded'] === false);
    check('offers escalation to a teacher', ($out['escalation']['available'] ?? false) === true);
    check('names the teacher', ($out['escalation']['teachers'][0]['name'] ?? '') !== '', $out['escalation']['teachers'][0]['name'] ?? '');
    check('draft quotes the original question', str_contains($out['escalation']['draft'] ?? '', 'Krebs cycle'));
    check('draft asks for the teacher\'s view', str_contains($out['escalation']['draft'] ?? '', 'What do you think'));
    check('nothing is sent automatically', !isset($out['escalation']['sent']));
} else {
    check('escalation fixture available', false, 'no course with a teacher found');
}

echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);

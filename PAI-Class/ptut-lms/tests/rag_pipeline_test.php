<?php
/**
 * End-to-end test for the RAG pipeline.
 *
 * Indexes real PDF / DOCX / PPTX / TXT fixtures in English and Urdu, then
 * checks that retrieval surfaces the right passage for each query.
 *
 * Usage:  php tests/rag_pipeline_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\RAG\Indexer;
use App\Services\RAG\LexicalRetriever;
use App\Services\RAG\RagService;
use App\Services\RAG\TextExtractor;

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %-58s %s\n", $ok ? 'PASS' : 'FAIL', $label, $detail);
}

$COURSE = 'test-course-rag';
$FIX    = __DIR__ . '/fixtures';

echo "\n=== RAG pipeline test ===\n\n";

/* Clean slate ---------------------------------------------------------- */
$db = Database::instance();
$db->delete('rag_chunks', ['courseId' => $COURSE]);
$db->delete('rag_documents', ['courseId' => $COURSE]);
Indexer::ensureIndexes();

/* 1. Extraction across formats ----------------------------------------- */
echo "1. Text extraction\n";
$extractor = new TextExtractor();
check('pdftotext available', TextExtractor::pdfSupportAvailable());

$formats = [
    'operating_systems.pdf'   => 'pdf',
    'lecture_notes.docx'      => 'docx',
    'networks.pptx'           => 'pptx',
    'algorithms_en.txt'       => 'txt',
    'data_structures_ur.txt'  => 'txt',
];
foreach ($formats as $file => $ext) {
    try {
        $r = $extractor->extract("{$FIX}/{$file}", $ext);
        $words = str_word_count($r['text']) ?: mb_strlen($r['text']);
        check("extract {$file}", mb_strlen($r['text']) > 50, count($r['sections']) . ' sections');
    } catch (Throwable $e) {
        check("extract {$file}", false, $e->getMessage());
    }
}

// PPTX slide boundaries must survive — they drive chunking.
$ppt = $extractor->extract("{$FIX}/networks.pptx", 'pptx');
check('pptx keeps slide boundaries', count($ppt['sections']) === 3, count($ppt['sections']) . ' slides');
check('pptx labels slides', ($ppt['sections'][1]['label'] ?? '') === 'Slide 2', $ppt['sections'][1]['label'] ?? '-');

/* 2. Indexing ----------------------------------------------------------- */
echo "\n2. Indexing\n";
$indexer = new Indexer();
$resources = [
    ['r-os',    'Operating Systems Lecture',   'operating_systems.pdf',  'pdf'],
    ['r-db',    'Database Normalization Notes', 'lecture_notes.docx',     'docx'],
    ['r-net',   'Computer Networks Slides',     'networks.pptx',          'pptx'],
    ['r-algo',  'Sorting Algorithms',           'algorithms_en.txt',      'txt'],
    ['r-ds-ur', 'ڈیٹا سٹرکچرز نوٹس',            'data_structures_ur.txt', 'txt'],
];

$totalChunks = 0;
foreach ($resources as [$rid, $title, $file, $ext]) {
    $res = $indexer->indexResource($COURSE, $rid, "{$FIX}/{$file}", $title, $ext);
    $totalChunks += $res['chunks'];
    check(
        "index {$file}",
        $res['status'] === Indexer::STATUS_INDEXED,
        $res['status'] === 'indexed'
            ? "{$res['chunks']} chunks, {$res['words']} words, lang={$res['language']}"
            : ($res['error'] ?? ''),
    );
}

$stats = $indexer->courseStats($COURSE);
check('course reports indexed documents', $stats['documents'] === 5, json_encode($stats));
check('chunks stored', $stats['chunks'] === $totalChunks, "{$stats['chunks']} chunks");
check('courseHasIndex true', $indexer->courseHasIndex($COURSE));

/* 3. Lexical retrieval — English --------------------------------------- */
echo "\n3. Retrieval (English)\n";
$retriever = new LexicalRetriever();

$cases = [
    ['what is the average time complexity of quicksort', 'Sorting Algorithms'],
    ['how does round robin scheduling work',             'Operating Systems Lecture'],
    ['difference between TCP and UDP',                   'Computer Networks Slides'],
    ['explain third normal form',                        'Database Normalization Notes'],
    ['what causes a deadlock',                           'Operating Systems Lecture'],
];
foreach ($cases as [$q, $expectedDoc]) {
    $hits = $retriever->retrieve($COURSE, $q, 3);
    $top  = $hits[0]['resourceTitle'] ?? '(none)';
    check(
        '"' . mb_strimwidth($q, 0, 42, '…') . '"',
        $top === $expectedDoc,
        "top={$top} score=" . round($hits[0]['score'] ?? 0, 2),
    );
}

/* 4. Retrieval — Urdu (the reason we hand-rolled BM25) ------------------ */
echo "\n4. Retrieval (Urdu)\n";
$urduCases = [
    'سٹیک کیا ہے',                 // "what is a stack"
    'لنکڈ لسٹ میں نوڈ',            // "node in linked list"
    'کیو کا اصول',                 // "principle of queue"
];
foreach ($urduCases as $q) {
    $hits = $retriever->retrieve($COURSE, $q, 3);
    $top  = $hits[0]['resourceTitle'] ?? '(none)';
    check('"' . $q . '"', $top === 'ڈیٹا سٹرکچرز نوٹس', "top={$top} score=" . round($hits[0]['score'] ?? 0, 2));
}

// The specific failure this whole tokenizer exists to prevent: the same word
// typed with Arabic codepoints instead of Urdu ones.
$arabicKeyboardQuery = "\u{0644}\u{0646}\u{0643}\u{062F} \u{0644}\u{0633}\u{0679}"; // لنكد لسٹ with Arabic Kaf
$hits = $retriever->retrieve($COURSE, $arabicKeyboardQuery, 3);
check('Arabic-codepoint query still matches Urdu doc', ($hits[0]['resourceTitle'] ?? '') === 'ڈیٹا سٹرکچرز نوٹس', 'normalisation working');

/* 5. Subject scoping ---------------------------------------------------- */
echo "\n5. Subject scoping (must not leak across courses)\n";
$other = $retriever->retrieve('some-other-course', 'quicksort complexity', 3);
check('other course returns nothing', $other === []);
$none = $retriever->retrieve($COURSE, 'photosynthesis chlorophyll stomata', 3);
check('off-syllabus query returns nothing', $none === [], count($none) . ' hits');

/* 6. RagService grounding ---------------------------------------------- */
echo "\n6. Grounded answering\n";
$rag = new RagService($retriever);

$noMaterial = $rag->ask($COURSE, 'explain the Krebs cycle in detail');
check('refuses when material absent', $noMaterial['grounded'] === false);
check('explains why it cannot answer', str_contains($noMaterial['answer'], "uploaded material"));

$answer = $rag->ask($COURSE, 'What is the worst case complexity of quicksort and why?');
check('grounded answer produced', $answer['grounded'] === true, "mode={$answer['mode']}");
check('returns citable sources', count($answer['sources']) > 0, count($answer['sources']) . ' sources');
if (!empty($answer['answer'])) {
    echo "\n  --- model answer ---\n  "
        . str_replace("\n", "\n  ", mb_strimwidth(trim($answer['answer']), 0, 600, '…')) . "\n";
    echo "  --- sources ---\n";
    foreach ($answer['sources'] as $s) {
        echo "  [{$s['n']}] {$s['title']}"
            . ($s['section'] !== '' ? " — {$s['section']}" : '')
            . " (score {$s['score']})\n";
    }
}
check('answer is grounded in retrieved doc', stripos($answer['answer'], 'quicksort') !== false || stripos($answer['answer'], 'pivot') !== false);

/* 7. Re-index replaces rather than duplicates --------------------------- */
echo "\n7. Re-indexing\n";
$before = $db->count('rag_chunks', ['resourceId' => 'r-algo']);
$indexer->indexResource($COURSE, 'r-algo', "{$FIX}/algorithms_en.txt", 'Sorting Algorithms', 'txt');
$after = $db->count('rag_chunks', ['resourceId' => 'r-algo']);
check('re-index does not duplicate chunks', $before === $after, "{$before} -> {$after}");

$removed = $indexer->removeResource('r-algo');
check('remove drops chunks', $db->count('rag_chunks', ['resourceId' => 'r-algo']) === 0, "{$removed} removed");

/* 8. Failure surfaces clearly ------------------------------------------ */
echo "\n8. Error handling\n";
file_put_contents('/tmp/empty_scan.pdf', "%PDF-1.4\n%%EOF");
$bad = $indexer->indexResource($COURSE, 'r-bad', '/tmp/empty_scan.pdf', 'Scanned Handout', 'pdf');
check('unreadable PDF marked failed', $bad['status'] === Indexer::STATUS_FAILED);
check('failure message is actionable', str_contains(strtolower($bad['error'] ?? ''), 'ocr') || str_contains(strtolower($bad['error'] ?? ''), 'no text'), mb_strimwidth($bad['error'] ?? '', 0, 70, '…'));

$unsupported = $indexer->indexResource($COURSE, 'r-x', "{$FIX}/algorithms_en.txt", 'Video', 'mp4');
check('unsupported type rejected', $unsupported['status'] === Indexer::STATUS_FAILED);

/* Cleanup + summary ----------------------------------------------------- */
$db->delete('rag_chunks', ['courseId' => $COURSE]);
$db->delete('rag_documents', ['courseId' => $COURSE]);

echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);

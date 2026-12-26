<?php
/**
 * Verifies the relational schema builds and behaves identically on both
 * supported backends.
 *
 * Usage:  php tests/schema_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Connection;
use App\Database\Schema;

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("    [%s] %-50s %s\n", $ok ? 'PASS' : 'FAIL', $label, $detail);
}

/** Point the config at one backend and hand back a fresh connection. */
function useDriver(string $driver, array $overrides = []): Connection
{
    $GLOBALS['ptut_config']['database']['driver'] = $driver;
    foreach ($overrides as $k => $v) {
        $GLOBALS['ptut_config']['database'][$driver][$k] = $v;
    }
    Connection::reset();
    return Connection::instance();
}

$backends = [
    'sqlite' => ['path' => '/tmp/ptut_schema_test.sqlite'],
    'pgsql'  => ['host' => '127.0.0.1', 'port' => 5432, 'database' => 'ptut_lms', 'username' => 'ptut', 'password' => ''],
];

echo "\n=== Schema test (SQLite + PostgreSQL) ===\n";

foreach ($backends as $driver => $cfg) {
    echo "\n  --- {$driver} ---\n";

    if ($driver === 'sqlite') {
        @unlink($cfg['path']);
    }

    try {
        $db = useDriver($driver, $cfg);
        check('connects', true, $db->driver());
    } catch (Throwable $e) {
        check('connects', false, $e->getMessage());
        continue;
    }

    /* Build ------------------------------------------------------------ */
    try {
        Schema::drop($db);
        Schema::create($db);
        check('schema creates cleanly', true);
    } catch (Throwable $e) {
        check('schema creates cleanly', false, $e->getMessage());
        continue;
    }

    // Re-running must be a no-op, since setup scripts get run twice.
    try {
        Schema::create($db);
        check('re-running create is idempotent', true);
    } catch (Throwable $e) {
        check('re-running create is idempotent', false, $e->getMessage());
    }

    /* Every declared table exists -------------------------------------- */
    $expected = Schema::tableNames();
    $found = $db->isPgsql()
        ? array_column($db->select("SELECT tablename AS t FROM pg_tables WHERE schemaname='public'"), 't')
        : array_column($db->select("SELECT name AS t FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"), 't');

    $missing = array_diff($expected, $found);
    check('all ' . count($expected) . ' tables present', $missing === [], $missing ? 'missing: ' . implode(', ', $missing) : '');

    /* camelCase survives ----------------------------------------------- */
    // This is the PostgreSQL case-folding trap: unquoted "createdAt" becomes
    // "createdat" and every array key in the app stops matching.
    $cols = $db->isPgsql()
        ? array_column($db->select("SELECT column_name AS c FROM information_schema.columns WHERE table_name='rag_chunks'"), 'c')
        : array_column($db->select('PRAGMA table_info("rag_chunks")'), 'name');

    check('camelCase columns preserved', in_array('resourceTitle', $cols, true), implode(', ', array_slice($cols, 0, 5)) . '…');

    /* Parent rows -------------------------------------------------------
     * Foreign keys are real now, unlike under MongoDB, so children need
     * parents. Creating them here is itself a check that the FK graph is
     * satisfiable in dependency order.
     */
    $now = date('Y-m-d H:i:s');
    $deptId = bin2hex(random_bytes(12));
    $courseId = bin2hex(random_bytes(12));
    $studentId = bin2hex(random_bytes(12));
    try {
        $db->execute('INSERT INTO "departments" ("_id","name","code","createdAt","updatedAt") VALUES (:i,:n,:c,:a,:b)',
            [':i' => $deptId, ':n' => 'SCET', ':c' => 'SCET', ':a' => $now, ':b' => $now]);
        $db->execute('INSERT INTO "courses" ("_id","departmentId","courseCode","title","createdAt","updatedAt") VALUES (:i,:d,:cc,:t,:a,:b)',
            [':i' => $courseId, ':d' => $deptId, ':cc' => 'SE101', ':t' => 'Intro', ':a' => $now, ':b' => $now]);
        $db->execute('INSERT INTO "users" ("_id","email","passwordHash","role","createdAt","updatedAt") VALUES (:i,:e,:p,:r,:a,:b)',
            [':i' => $studentId, ':e' => 'x@test.local', ':p' => 'hash', ':r' => 'student', ':a' => $now, ':b' => $now]);
        check('foreign-key graph satisfiable in order', true);
    } catch (Throwable $e) {
        check('foreign-key graph satisfiable in order', false, $e->getMessage());
    }

    /* Round-trip a row -------------------------------------------------- */
    $id = bin2hex(random_bytes(12));
    try {
        $db->execute(
            'INSERT INTO "rag_chunks" ("_id","courseId","resourceId","resourceTitle","ordinal","section","language","text","length","createdAt","updatedAt")
             VALUES (:id,:c,:r,:t,:o,:s,:l,:x,:n,:ca,:ua)',
            [':id' => $id, ':c' => $courseId, ':r' => 'res1', ':t' => 'Slides',
             ':o' => 0, ':s' => 'Slide 1', ':l' => 'ur', ':x' => 'سٹیک ایک ڈیٹا سٹرکچر ہے',
             ':n' => 5, ':ca' => date('Y-m-d H:i:s'), ':ua' => date('Y-m-d H:i:s')],
        );
        $row = $db->selectOne('SELECT * FROM "rag_chunks" WHERE "_id" = :id', [':id' => $id]);
        check('row round-trips', $row !== null && $row['resourceTitle'] === 'Slides');
        // Urdu must survive the driver, not just the schema.
        check('UTF-8 Urdu preserved', ($row['text'] ?? '') === 'سٹیک ایک ڈیٹا سٹرکچر ہے', $row['text'] ?? '');
    } catch (Throwable $e) {
        check('row round-trips', false, $e->getMessage());
    }

    /* JSON column ------------------------------------------------------- */
    $qid = bin2hex(random_bytes(12));
    try {
        $questions = [['type' => 'mcq', 'question' => 'Q1?', 'options' => ['a', 'b'], 'correctIndex' => 1]];
        $db->execute(
            'INSERT INTO "quizzes" ("_id","courseId","teacherId","title","questions","settings","status","totalMarks","createdAt","updatedAt")
             VALUES (:id,:c,:t,:ti,:q,:s,:st,:m,:ca,:ua)',
            [':id' => $qid, ':c' => $courseId, ':t' => 'teacher1', ':ti' => 'Test',
             ':q' => $questions, ':s' => ['shuffleQuestions' => false],
             ':st' => 'draft', ':m' => 1, ':ca' => date('Y-m-d H:i:s'), ':ua' => date('Y-m-d H:i:s')],
        );
        $row = $db->selectOne('SELECT "questions" FROM "quizzes" WHERE "_id" = :id', [':id' => $qid]);
        $decoded = json_decode((string) $row['questions'], true);
        check('JSON column stores nested structures', is_array($decoded) && $decoded[0]['correctIndex'] === 1);
    } catch (Throwable $e) {
        check('JSON column stores nested structures', false, $e->getMessage());
    }

    /* Booleans ---------------------------------------------------------- */
    // Postgres has a real boolean; SQLite stores 0/1. Connection normalises
    // PHP bools on the way in, and both must read back as falsey/truthy.
    try {
        $aid = bin2hex(random_bytes(12));
        $db->execute(
            'INSERT INTO "quiz_attempts" ("_id","quizId","studentId","status","needsReview","timedOut","createdAt","updatedAt")
             VALUES (:id,:q,:s,:st,:nr,:to,:ca,:ua)',
            [':id' => $aid, ':q' => $qid, ':s' => $studentId, ':st' => 'submitted',
             ':nr' => true, ':to' => false, ':ca' => date('Y-m-d H:i:s'), ':ua' => date('Y-m-d H:i:s')],
        );
        $row = $db->selectOne('SELECT "needsReview","timedOut" FROM "quiz_attempts" WHERE "_id" = :id', [':id' => $aid]);
        $nr = $row['needsReview'];
        $to = $row['timedOut'];
        $truthy = $nr === true || $nr === 1 || $nr === '1' || $nr === 't';
        $falsy  = $to === false || $to === 0 || $to === '0' || $to === 'f';
        check('booleans round-trip on both drivers', $truthy && $falsy, 'needsReview=' . var_export($nr, true) . ' timedOut=' . var_export($to, true));
    } catch (Throwable $e) {
        check('booleans round-trip', false, $e->getMessage());
    }

    /* Constraints are real ---------------------------------------------- */
    try {
        $dup = bin2hex(random_bytes(12));
        $db->execute(
            'INSERT INTO "enrollments" ("_id","courseId","studentId","createdAt","updatedAt") VALUES (:i,:c,:s,:a,:b)',
            [':i' => $dup, ':c' => $courseId, ':s' => $studentId, ':a' => date('Y-m-d H:i:s'), ':b' => date('Y-m-d H:i:s')],
        );
        $threw = false;
        try {
            $db->execute(
                'INSERT INTO "enrollments" ("_id","courseId","studentId","createdAt","updatedAt") VALUES (:i,:c,:s,:a,:b)',
                [':i' => bin2hex(random_bytes(12)), ':c' => $courseId, ':s' => $studentId, ':a' => date('Y-m-d H:i:s'), ':b' => date('Y-m-d H:i:s')],
            );
        } catch (Throwable) {
            $threw = true;
        }
        // Mongo enforced this with a unique index; the database must still
        // refuse a duplicate enrolment rather than trusting application code.
        check('unique constraint enforced (duplicate enrolment)', $threw);
    } catch (Throwable $e) {
        check('unique constraint enforced', false, $e->getMessage());
    }

    /* Inverted index shape ---------------------------------------------- */
    try {
        $db->execute('INSERT INTO "rag_chunk_terms" ("chunkId","courseId","term","tf") VALUES (:c,:co,:t,:f)',
            [':c' => $id, ':co' => $courseId, ':t' => 'stack', ':f' => 3]);
        $db->execute('INSERT INTO "rag_chunk_terms" ("chunkId","courseId","term","tf") VALUES (:c,:co,:t,:f)',
            [':c' => $id, ':co' => $courseId, ':t' => 'queue', ':f' => 1]);

        // Document frequency: a GROUP BY over an indexed column, replacing the
        // $unwind/$group aggregation MongoDB required.
        $df = $db->select(
            'SELECT "term", COUNT(*) AS df FROM "rag_chunk_terms" WHERE "courseId" = :c AND "term" IN (:t1, :t2) GROUP BY "term"',
            [':c' => $courseId, ':t1' => 'stack', ':t2' => 'queue'],
        );
        check('inverted index supports document-frequency query', count($df) === 2, json_encode($df));

        // Deleting a chunk must clear its postings, or the index silently rots.
        $db->execute('DELETE FROM "rag_chunks" WHERE "_id" = :id', [':id' => $id]);
        $left = (int) $db->scalar('SELECT COUNT(*) FROM "rag_chunk_terms" WHERE "chunkId" = :c', [':c' => $id]);
        check('cascade removes orphaned postings', $left === 0, "{$left} left");
    } catch (Throwable $e) {
        check('inverted index', false, $e->getMessage());
    }

    /* Transactions ------------------------------------------------------ */
    try {
        $before = (int) $db->scalar('SELECT COUNT(*) FROM "departments"');
        try {
            $db->transaction(function (Connection $c) {
                $c->execute('INSERT INTO "departments" ("_id","name","code","createdAt","updatedAt") VALUES (:i,:n,:c,:a,:b)',
                    [':i' => bin2hex(random_bytes(12)), ':n' => 'Temp', ':c' => 'TMP', ':a' => date('Y-m-d H:i:s'), ':b' => date('Y-m-d H:i:s')]);
                throw new RuntimeException('forced rollback');
            });
        } catch (RuntimeException) { /* expected */ }
        $after = (int) $db->scalar('SELECT COUNT(*) FROM "departments"');
        check('transaction rolls back on failure', $before === $after, "{$before} -> {$after}");
    } catch (Throwable $e) {
        check('transaction rolls back', false, $e->getMessage());
    }

    Schema::drop($db);
}

echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);

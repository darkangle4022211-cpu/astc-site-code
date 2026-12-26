<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Course;
use App\Services\AI\AI;
use App\Services\RAG\Indexer;
use App\Services\RAG\RetrieverFactory;
use App\Services\RAG\RagService;
use App\Services\RAG\TextExtractor;
use Throwable;

/**
 * Subject-scoped RAG: teachers upload and index material, students query it.
 */
class RagController
{
    /* ------------------------------ Student ----------------------------- */

    /**
     * Ask a question about one subject. Answers come only from that subject's
     * indexed documents.
     */
    public function ask(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $data = $request->only(['message']);

        $v = Validator::make($data, ['message' => 'required|max:2000']);
        if ($v->fails()) {
            Response::error('Please enter a question.', 422, $v->errors());
        }

        $this->assertCanAccessCourse($courseId);

        $question = trim((string) $data['message']);
        $userId   = (string) Auth::id();

        // Conversation is stored per user per subject, so switching subjects
        // does not carry irrelevant context across.
        $history = $this->history($userId, $courseId);

        $result = (new RagService())->ask($courseId, $question, $history);

        $this->appendHistory($userId, $courseId, 'user', $question);
        $this->appendHistory($userId, $courseId, 'assistant', $result['answer']);

        Response::success($result);
    }

    public function summarize(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertCanAccessCourse($courseId);
        $topic = trim((string) $request->input('topic', ''));

        Response::success((new RagService())->summarize($courseId, $topic));
    }

    public function conversation(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertCanAccessCourse($courseId);
        Response::success($this->history((string) Auth::id(), $courseId, 50));
    }

    public function clearConversation(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        Database::instance()->delete('rag_conversations', [
            'userId'   => Auth::id(),
            'courseId' => $courseId,
        ]);
        Response::success(null, 'Conversation cleared.');
    }

    /**
     * What the subject bot can actually see. Surfacing this prevents the
     * "why doesn't it know about lecture 5" support ticket — the student can
     * see for themselves that lecture 5 was never uploaded.
     */
    public function status(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertCanAccessCourse($courseId);

        $indexer = new Indexer();
        $documents = $indexer->documentsForCourse($courseId);

        Response::success(normalize([
            'stats'     => $indexer->courseStats($courseId),
            'documents' => array_map(static fn(array $d): array => [
                'title'      => $d['title'] ?? '',
                'status'     => $d['status'] ?? '',
                'chunkCount' => $d['chunkCount'] ?? 0,
                'language'   => $d['language'] ?? 'en',
                'error'      => $d['error'] ?? null,
                'indexedAt'  => $d['indexedAt'] ?? null,
            ], $documents),
            'retrieval' => AI::status()['retrievalMode'],
            'ready'     => $indexer->courseHasIndex($courseId),
        ]));
    }

    /* ------------------------------ Teacher ----------------------------- */

    /**
     * Upload a document and index it for the subject chatbot.
     *
     * Indexing runs inline. For the document sizes in play (lecture decks and
     * chapter PDFs) that is a second or two; if the university starts loading
     * whole textbooks this should move to a queued worker.
     */
    public function upload(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertTeachesCourse($courseId);

        // Request::file() always returns a *list* of uploads, even for a
        // single-file field, so take the first entry rather than treating the
        // return value as one file.
        $files = $request->file('file') ?? [];
        $file  = $files[0] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Response::error('No file was uploaded.', 422);
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!TextExtractor::supports($extension)) {
            Response::error(
                'That file type cannot be indexed. Supported: ' . implode(', ', TextExtractor::SUPPORTED) . '.',
                422,
            );
        }
        if ($extension === 'pdf' && !TextExtractor::pdfSupportAvailable() && !\App\Services\AI\AI::ocrAvailable()) {
            Response::error(
                'PDF indexing needs the "pdftotext" tool (poppler-utils) or MISTRAL_API_KEY for OCR enabled on the server.',
                422,
            );
        }

        $upload = Uploader::handle($file, 'resources');
        if (!($upload['ok'] ?? false)) {
            Response::error('Upload failed: ' . ($upload['error'] ?? 'unknown error'), 422);
        }
        $stored = $upload['file'];

        $title = trim((string) $request->input('title', '')) ?: (string) ($stored['name'] ?? 'Document');
        $resourceId = bin2hex(random_bytes(12));

        // Uploader returns a path relative to the upload root; the indexer
        // needs an absolute path to read the bytes.
        $absolutePath = UPLOAD_PATH . '/' . ltrim((string) $stored['path'], '/');

        $db = Database::instance();
        $db->update('courses', ['_id' => Database::objectId($courseId)], [
            '$push' => ['resources' => [
                'id'         => $resourceId,
                'title'      => $title,
                'type'       => $extension,
                'link'       => $stored['url'] ?? '',
                'path'       => $stored['path'] ?? '',
                'uploadedBy' => Auth::id(),
                'uploadedAt' => Database::now(),
            ]],
        ]);

        $result = (new Indexer())->indexResource(
            $courseId,
            $resourceId,
            $absolutePath,
            $title,
            $extension,
        );

        if ($result['status'] === Indexer::STATUS_FAILED) {
            // The file is kept and listed as a resource — students can still
            // download it. Only the AI indexing failed, and saying so plainly
            // is better than implying the upload was lost.
            Response::success([
                'resourceId' => $resourceId,
                'indexed'    => false,
                'error'      => $result['error'] ?? 'Indexing failed.',
            ], 'File uploaded, but it could not be indexed for the AI assistant: ' . ($result['error'] ?? ''));
        }

        Response::success([
            'resourceId' => $resourceId,
            'indexed'    => true,
            'chunks'     => $result['chunks'],
            'words'      => $result['words'],
            'language'   => $result['language'] ?? 'en',
        ], "Uploaded and indexed — {$result['chunks']} passages are now searchable by students.");
    }

    /** Re-index an existing resource, e.g. after installing poppler-utils. */
    public function reindex(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertTeachesCourse($courseId);

        $resourceId = trim((string) $request->input('resourceId', ''));
        if ($resourceId === '') {
            Response::error('Which resource should be re-indexed?', 422);
        }

        $course = Course::findById($courseId);
        $resource = null;
        foreach ((array) ($course['resources'] ?? []) as $r) {
            if ((string) ($r['id'] ?? '') === $resourceId) {
                $resource = $r;
                break;
            }
        }
        if (!$resource || empty($resource['path'])) {
            Response::notFound('Resource not found, or it has no stored file to index.');
        }

        $result = (new Indexer())->indexResource(
            $courseId,
            $resourceId,
            UPLOAD_PATH . '/' . ltrim((string) $resource['path'], '/'),
            (string) ($resource['title'] ?? 'Document'),
            strtolower((string) ($resource['type'] ?? '')),
        );

        if ($result['status'] === Indexer::STATUS_FAILED) {
            Response::error($result['error'] ?? 'Indexing failed.', 422);
        }

        Response::success($result, "Re-indexed — {$result['chunks']} passages.");
    }

    public function removeFromIndex(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertTeachesCourse($courseId);

        $resourceId = trim((string) $request->input('resourceId', ''));
        if ($resourceId === '') {
            Response::error('Which resource should be removed?', 422);
        }

        $removed = (new Indexer())->removeResource($resourceId);
        Response::success(['removed' => $removed], 'Removed from the AI index.');
    }

    /**
     * Preview what retrieval returns for a query, without generating an
     * answer. Lets a teacher check coverage before telling students to use
     * the bot.
     */
    public function preview(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $courseId = (string) ($params['id'] ?? '');
        $this->assertTeachesCourse($courseId);

        $query = trim((string) $request->input('query', ''));
        if ($query === '') {
            Response::error('Enter a query to preview.', 422);
        }

        Response::success([
            'query'   => $query,
            'results' => RetrieverFactory::make()->retrieve($courseId, $query, 8),
            'mode'    => AI::status()['retrievalMode'],
        ]);
    }

    /* ------------------------------ Helpers ----------------------------- */

    /** @return array<int, array{role: string, content: string}> */
    private function history(string $userId, string $courseId, int $limit = 8): array
    {
        $doc = Database::instance()->findOne('rag_conversations', [
            'userId'   => $userId,
            'courseId' => $courseId,
        ]);

        $messages = (array) ($doc['messages'] ?? []);
        return array_slice($messages, -$limit);
    }

    private function appendHistory(string $userId, string $courseId, string $role, string $content): void
    {
        Database::instance()->update(
            'rag_conversations',
            ['userId' => $userId, 'courseId' => $courseId],
            [
                '$push' => ['messages' => ['role' => $role, 'content' => $content, 'at' => Database::now()]],
                '$set'  => ['updatedAt' => Database::now()],
                '$setOnInsert' => ['createdAt' => Database::now()],
            ],
            ['upsert' => true],
        );
    }

    private function assertCanAccessCourse(string $courseId): void
    {
        $course = Course::findById($courseId);
        if (!$course) {
            Response::notFound('Subject not found.');
        }

        if (Auth::role() === 'student') {
            $enrolled = Database::instance()->count('enrollments', [
                'courseId'  => $courseId,
                'studentId' => Auth::id(),
            ]);
            if ($enrolled === 0) {
                Response::forbidden('You are not enrolled in this subject.');
            }
        }
    }

    private function assertTeachesCourse(string $courseId): void
    {
        $course = Course::findById($courseId);
        if (!$course) {
            Response::notFound('Subject not found.');
        }

        if (Auth::role() === 'admin') {
            return;
        }

        $teacherIds = array_map(
            static fn($t): string => is_array($t) ? (string) ($t['_id'] ?? $t['id'] ?? '') : (string) $t,
            (array) ($course['teacherIds'] ?? $course['teachers'] ?? []),
        );

        if ($teacherIds !== [] && !in_array((string) Auth::id(), $teacherIds, true)) {
            Response::forbidden('You do not teach this subject.');
        }
    }
}

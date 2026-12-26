<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Connection;

/**
 * Relational schema for the LMS, generated for SQLite or PostgreSQL.
 *
 * Design notes that matter when reading this:
 *
 * IDs stay 24-character hex strings. MongoDB used ObjectIds, and those ids
 * are embedded in URLs, session data, existing rows and roughly every
 * controller. Keeping the same shape means the port does not have to rewrite
 * identifier handling, and Database::isObjectId() still validates correctly.
 * They are generated in PHP (see Database::newId()).
 *
 * Identifiers are quoted, so camelCase column names survive PostgreSQL's
 * case folding and continue to match the array keys the application reads.
 *
 * Genuinely document-shaped data stays in JSON columns: a user's profile, a
 * quiz's question list, an attendance sheet's per-student rows. Exploding
 * every one of those into child tables would be a much larger rewrite for
 * little gain, and PostgreSQL indexes jsonb well.
 *
 * The one deliberate exception is the RAG inverted index. Under MongoDB a
 * chunk carried a `terms` array with a multikey index and scoring needed an
 * $unwind/$group pipeline. In SQL the natural form is a (term, chunk, tf)
 * table, which is both faster to query and simpler to reason about — this is
 * the part of the migration that actively improves on what it replaces.
 */
final class Schema
{
    /**
     * Create every table and index. Safe to run repeatedly.
     */
    public static function create(Connection $db): void
    {
        // pgvector must exist before a vector column can be declared.
        $db->enableVectors();

        foreach (self::tables($db) as $sql) {
            $db->pdo()->exec($sql);
        }
        foreach (self::indexes() as $sql) {
            $db->pdo()->exec($sql);
        }
        foreach (self::vectorIndexes($db) as $sql) {
            $db->pdo()->exec($sql);
        }
    }

    /** Drop everything. Used by the seeder's --fresh flag and by tests. */
    public static function drop(Connection $db): void
    {
        $tables = array_reverse(self::tableNames());
        foreach ($tables as $t) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->quote($t) . ($db->isPgsql() ? ' CASCADE' : ''));
        }
    }

    /** @return array<int, string> */
    public static function tableNames(): array
    {
        return [
            'settings', 'departments', 'programs', 'courses', 'users',
            'course_teachers', 'course_resources', 'enrollments', 'timetables',
            'assignments', 'assignment_files', 'submissions',
            'attendance', 'leave_requests', 'attendance_appeals',
            'results', 'announcements', 'notifications',
            'chats', 'messages', 'tickets', 'ticket_replies', 'emails',
            'ai_knowledge', 'ai_conversations', 'activity_logs', 'rate_limits',
            'rag_documents', 'rag_chunks', 'rag_chunk_terms', 'rag_conversations',
            'quizzes', 'quiz_attempts',
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function tables(Connection $db): array
    {
        $id   = 'VARCHAR(24)';
        $json = $db->jsonType();
        $ts   = $db->timestampType();
        $bool = $db->booleanType();
        // PostgreSQL rejects `BOOLEAN DEFAULT 0`; SQLite wants 0 not FALSE.
        $false = $db->boolDefault(false);
        // Width follows the configured embedding model: mistral-embed is 1024.
        $vector = $db->vectorType((int) config('ai.embeddings.dimensions', 1024));
        $q    = fn(string $s): string => $db->quote($s);

        // Every table carries createdAt/updatedAt, matching what the
        // application already writes and reads.
        $stamps = "{$q('createdAt')} {$ts}, {$q('updatedAt')} {$ts}";

        return [
            // ---------- Configuration ----------
            "CREATE TABLE IF NOT EXISTS {$q('settings')} (
                {$q('key')} VARCHAR(64) PRIMARY KEY,
                {$q('value')} {$json},
                {$stamps}
            )",

            // ---------- Org structure ----------
            "CREATE TABLE IF NOT EXISTS {$q('departments')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('name')} VARCHAR(191) NOT NULL,
                {$q('code')} VARCHAR(32) NOT NULL,
                {$q('description')} TEXT,
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('programs')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('departmentId')} {$id} REFERENCES {$q('departments')}({$q('_id')}) ON DELETE CASCADE,
                {$q('name')} VARCHAR(191) NOT NULL,
                {$q('code')} VARCHAR(32) NOT NULL,
                {$q('durationYears')} INTEGER DEFAULT 4,
                {$q('semesters')} INTEGER DEFAULT 8,
                {$q('description')} TEXT,
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('courses')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('departmentId')} {$id} REFERENCES {$q('departments')}({$q('_id')}) ON DELETE SET NULL,
                {$q('programId')} {$id} REFERENCES {$q('programs')}({$q('_id')}) ON DELETE SET NULL,
                {$q('courseCode')} VARCHAR(32) NOT NULL UNIQUE,
                {$q('title')} VARCHAR(191) NOT NULL,
                {$q('description')} TEXT,
                {$q('syllabus')} TEXT,
                {$q('creditHours')} INTEGER DEFAULT 3,
                {$q('semester')} INTEGER DEFAULT 1,
                {$q('level')} VARCHAR(32),
                {$stamps}
            )",

            // Many-to-many rather than an array column: teachers are queried
            // in both directions ("courses I teach", "who teaches this").
            "CREATE TABLE IF NOT EXISTS {$q('course_teachers')} (
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('teacherId')} {$id} NOT NULL,
                PRIMARY KEY ({$q('courseId')}, {$q('teacherId')})
            )",

            "CREATE TABLE IF NOT EXISTS {$q('course_resources')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('title')} VARCHAR(255) NOT NULL,
                {$q('type')} VARCHAR(32),
                {$q('link')} TEXT,
                {$q('path')} TEXT,
                {$q('uploadedBy')} {$id},
                {$stamps}
            )",

            // ---------- People ----------
            "CREATE TABLE IF NOT EXISTS {$q('users')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('email')} VARCHAR(191) NOT NULL UNIQUE,
                {$q('passwordHash')} VARCHAR(255) NOT NULL,
                {$q('role')} VARCHAR(16) NOT NULL,
                {$q('rollNumber')} VARCHAR(64),
                {$q('employeeId')} VARCHAR(64),
                {$q('departmentId')} {$id},
                {$q('programId')} {$id},
                {$q('semester')} INTEGER,
                {$q('status')} VARCHAR(16) DEFAULT 'active',
                {$q('profile')} {$json},
                {$q('resetToken')} VARCHAR(128),
                {$q('resetExpires')} {$ts},
                {$q('lastLoginAt')} {$ts},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('enrollments')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('studentId')} {$id} NOT NULL REFERENCES {$q('users')}({$q('_id')}) ON DELETE CASCADE,
                {$q('departmentId')} {$id},
                {$q('semester')} INTEGER,
                {$q('status')} VARCHAR(16) DEFAULT 'active',
                {$q('enrolledAt')} {$ts},
                {$stamps},
                UNIQUE ({$q('courseId')}, {$q('studentId')})
            )",

            "CREATE TABLE IF NOT EXISTS {$q('timetables')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('day')} INTEGER NOT NULL,
                {$q('startTime')} VARCHAR(8),
                {$q('endTime')} VARCHAR(8),
                {$q('room')} VARCHAR(64),
                {$stamps}
            )",

            // ---------- Coursework ----------
            "CREATE TABLE IF NOT EXISTS {$q('assignments')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('teacherId')} {$id},
                {$q('title')} VARCHAR(255) NOT NULL,
                {$q('description')} TEXT,
                {$q('instructions')} TEXT,
                {$q('maxMarks')} NUMERIC(8,2) DEFAULT 100,
                {$q('deadline')} {$ts},
                {$q('status')} VARCHAR(16) DEFAULT 'published',
                {$q('allowLate')} {$bool} DEFAULT {$false},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('assignment_files')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('assignmentId')} {$id} NOT NULL REFERENCES {$q('assignments')}({$q('_id')}) ON DELETE CASCADE,
                {$q('name')} VARCHAR(255),
                {$q('path')} TEXT,
                {$q('url')} TEXT,
                {$q('size')} INTEGER,
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('submissions')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('assignmentId')} {$id} NOT NULL REFERENCES {$q('assignments')}({$q('_id')}) ON DELETE CASCADE,
                {$q('studentId')} {$id} NOT NULL REFERENCES {$q('users')}({$q('_id')}) ON DELETE CASCADE,
                {$q('courseId')} {$id},
                {$q('text')} TEXT,
                {$q('attachments')} {$json},
                {$q('submittedAt')} {$ts},
                {$q('isLate')} {$bool} DEFAULT {$false},
                {$q('marks')} NUMERIC(8,2),
                {$q('feedback')} TEXT,
                {$q('gradedBy')} {$id},
                {$q('gradedAt')} {$ts},
                {$q('status')} VARCHAR(24) DEFAULT 'submitted',
                {$stamps},
                UNIQUE ({$q('assignmentId')}, {$q('studentId')})
            )",

            // ---------- Attendance ----------
            // The per-student rows stay JSON: a sheet is read and written as a
            // unit, and the alternative is a row per student per lecture.
            "CREATE TABLE IF NOT EXISTS {$q('attendance')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('teacherId')} {$id},
                {$q('date')} VARCHAR(10) NOT NULL,
                {$q('status')} VARCHAR(16) DEFAULT 'draft',
                {$q('records')} {$json},
                {$q('submittedAt')} {$ts},
                {$stamps},
                UNIQUE ({$q('courseId')}, {$q('date')})
            )",

            "CREATE TABLE IF NOT EXISTS {$q('leave_requests')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('studentId')} {$id} NOT NULL,
                {$q('date')} VARCHAR(10),
                {$q('reason')} TEXT,
                {$q('attachments')} {$json},
                {$q('status')} VARCHAR(16) DEFAULT 'pending',
                {$q('reviewedBy')} {$id},
                {$q('reviewedAt')} {$ts},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('attendance_appeals')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('studentId')} {$id} NOT NULL,
                {$q('courseId')} {$id} NOT NULL,
                {$q('sessionId')} {$id},
                {$q('date')} VARCHAR(10),
                {$q('currentStatus')} VARCHAR(16),
                {$q('requestedStatus')} VARCHAR(16),
                {$q('reason')} TEXT,
                {$q('attachments')} {$json},
                {$q('status')} VARCHAR(16) DEFAULT 'pending',
                {$q('decidedBy')} {$id},
                {$q('decidedAt')} {$ts},
                {$q('decisionNote')} TEXT,
                {$stamps}
            )",

            // ---------- Results ----------
            "CREATE TABLE IF NOT EXISTS {$q('results')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('studentId')} {$id} NOT NULL REFERENCES {$q('users')}({$q('_id')}) ON DELETE CASCADE,
                {$q('components')} {$json},
                {$q('totalMarks')} NUMERIC(8,2),
                {$q('maxMarks')} NUMERIC(8,2),
                {$q('percentage')} NUMERIC(6,2),
                {$q('grade')} VARCHAR(4),
                {$q('gpa')} NUMERIC(4,2),
                {$q('status')} VARCHAR(16) DEFAULT 'draft',
                {$q('publishedAt')} {$ts},
                {$stamps},
                UNIQUE ({$q('courseId')}, {$q('studentId')})
            )",

            // ---------- Communication ----------
            "CREATE TABLE IF NOT EXISTS {$q('announcements')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('title')} VARCHAR(255) NOT NULL,
                {$q('body')} TEXT,
                {$q('audience')} VARCHAR(32) DEFAULT 'all',
                {$q('courseId')} {$id},
                {$q('createdBy')} {$id},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('notifications')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('userId')} {$id} NOT NULL,
                {$q('title')} VARCHAR(255),
                {$q('body')} TEXT,
                {$q('type')} VARCHAR(32),
                {$q('link')} TEXT,
                {$q('read')} {$bool} DEFAULT {$false},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('chats')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('participants')} {$json},
                {$q('lastMessage')} TEXT,
                {$q('lastMessageAt')} {$ts},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('messages')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('chatId')} {$id} NOT NULL REFERENCES {$q('chats')}({$q('_id')}) ON DELETE CASCADE,
                {$q('senderId')} {$id} NOT NULL,
                {$q('body')} TEXT,
                {$q('attachments')} {$json},
                {$q('read')} {$bool} DEFAULT {$false},
                {$stamps}
            )",

            // ---------- Support ----------
            "CREATE TABLE IF NOT EXISTS {$q('tickets')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('userId')} {$id} NOT NULL,
                {$q('userRole')} VARCHAR(16),
                {$q('assignedTo')} {$id},
                {$q('category')} VARCHAR(32),
                {$q('title')} VARCHAR(255),
                {$q('description')} TEXT,
                {$q('priority')} VARCHAR(16) DEFAULT 'low',
                {$q('status')} VARCHAR(16) DEFAULT 'open',
                {$q('source')} VARCHAR(16),
                {$q('aiContext')} {$json},
                {$q('attachments')} {$json},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('ticket_replies')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('ticketId')} {$id} NOT NULL REFERENCES {$q('tickets')}({$q('_id')}) ON DELETE CASCADE,
                {$q('userId')} {$id} NOT NULL,
                {$q('body')} TEXT,
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('emails')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('studentId')} {$id},
                {$q('courseId')} {$id},
                {$q('to')} VARCHAR(191),
                {$q('subject')} VARCHAR(255),
                {$q('body')} TEXT,
                {$q('type')} VARCHAR(32),
                {$q('status')} VARCHAR(16),
                {$q('sentAt')} {$ts},
                {$stamps}
            )",

            // ---------- Assistant ----------
            "CREATE TABLE IF NOT EXISTS {$q('ai_knowledge')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('category')} VARCHAR(48),
                {$q('audience')} VARCHAR(16) DEFAULT 'all',
                {$q('keywords')} {$json},
                {$q('answer')} TEXT,
                {$q('quickActions')} {$json},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('ai_conversations')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('userId')} {$id} NOT NULL,
                {$q('role')} VARCHAR(16),
                {$q('messages')} {$json},
                {$stamps}
            )",

            // ---------- Operations ----------
            "CREATE TABLE IF NOT EXISTS {$q('activity_logs')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('userId')} {$id},
                {$q('role')} VARCHAR(16),
                {$q('action')} VARCHAR(64),
                {$q('meta')} {$json},
                {$q('ip')} VARCHAR(45),
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('rate_limits')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('bucket')} VARCHAR(32) NOT NULL,
                {$q('key')} VARCHAR(191) NOT NULL,
                {$q('hits')} INTEGER DEFAULT 0,
                {$q('expiresAt')} {$ts},
                {$stamps},
                UNIQUE ({$q('bucket')}, {$q('key')})
            )",

            // ---------- RAG ----------
            "CREATE TABLE IF NOT EXISTS {$q('rag_documents')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL,
                {$q('resourceId')} VARCHAR(48) NOT NULL UNIQUE,
                {$q('title')} VARCHAR(255),
                {$q('status')} VARCHAR(16) DEFAULT 'pending',
                {$q('chunkCount')} INTEGER DEFAULT 0,
                {$q('wordCount')} INTEGER DEFAULT 0,
                {$q('language')} VARCHAR(8),
                {$q('meta')} {$json},
                {$q('error')} TEXT,
                {$q('indexedAt')} {$ts},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('rag_chunks')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL,
                {$q('resourceId')} VARCHAR(48) NOT NULL,
                {$q('resourceTitle')} VARCHAR(255),
                {$q('ordinal')} INTEGER DEFAULT 0,
                {$q('section')} VARCHAR(191),
                {$q('language')} VARCHAR(8) DEFAULT 'en',
                {$q('text')} TEXT NOT NULL,
                {$q('length')} INTEGER DEFAULT 0,
                /*
                 * Embedding for vector retrieval.
                 *
                 * On PostgreSQL with pgvector this is a real vector(n) that an
                 * HNSW index can search with cosine distance. On SQLite it
                 * degrades to JSON — stored, portable, but not searchable by
                 * the database, which is why lexical BM25 remains the fallback
                 * rather than a legacy path.
                 */
                {$q('embedding')} {$vector},
                {$q('embeddingModel')} VARCHAR(64),
                {$q('embeddingDims')} INTEGER,
                {$stamps}
            )",

            /*
             * The inverted index, as a real table.
             *
             * Under MongoDB this was a `terms` array plus a `termFreq` map on
             * each chunk, and BM25 needed an $unwind/$group aggregation to
             * recover document frequencies. Here document frequency is a
             * GROUP BY over an indexed column, and candidate lookup is a
             * single indexed join — the query the data always wanted to be.
             */
            "CREATE TABLE IF NOT EXISTS {$q('rag_chunk_terms')} (
                {$q('chunkId')} {$id} NOT NULL REFERENCES {$q('rag_chunks')}({$q('_id')}) ON DELETE CASCADE,
                {$q('courseId')} {$id} NOT NULL,
                {$q('term')} VARCHAR(96) NOT NULL,
                {$q('tf')} INTEGER NOT NULL DEFAULT 1,
                PRIMARY KEY ({$q('chunkId')}, {$q('term')})
            )",

            "CREATE TABLE IF NOT EXISTS {$q('rag_conversations')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('userId')} {$id} NOT NULL,
                {$q('courseId')} {$id} NOT NULL,
                {$q('messages')} {$json},
                {$stamps},
                UNIQUE ({$q('userId')}, {$q('courseId')})
            )",

            // ---------- Quizzes ----------
            "CREATE TABLE IF NOT EXISTS {$q('quizzes')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('courseId')} {$id} NOT NULL REFERENCES {$q('courses')}({$q('_id')}) ON DELETE CASCADE,
                {$q('teacherId')} {$id} NOT NULL,
                {$q('title')} VARCHAR(255) NOT NULL,
                {$q('description')} TEXT,
                {$q('questions')} {$json},
                {$q('settings')} {$json},
                {$q('status')} VARCHAR(16) DEFAULT 'draft',
                {$q('totalMarks')} NUMERIC(8,2) DEFAULT 0,
                {$q('dueAt')} {$ts},
                {$q('publishedAt')} {$ts},
                {$stamps}
            )",

            "CREATE TABLE IF NOT EXISTS {$q('quiz_attempts')} (
                {$q('_id')} {$id} PRIMARY KEY,
                {$q('quizId')} {$id} NOT NULL REFERENCES {$q('quizzes')}({$q('_id')}) ON DELETE CASCADE,
                {$q('courseId')} {$id},
                {$q('studentId')} {$id} NOT NULL,
                {$q('status')} VARCHAR(16) DEFAULT 'in_progress',
                {$q('questionOrder')} {$json},
                {$q('answers')} {$json},
                {$q('breakdown')} {$json},
                {$q('score')} NUMERIC(8,2),
                {$q('maxScore')} NUMERIC(8,2),
                {$q('percentage')} NUMERIC(6,2),
                {$q('needsReview')} {$bool} DEFAULT {$false},
                {$q('timedOut')} {$bool} DEFAULT {$false},
                {$q('startedAt')} {$ts},
                {$q('expiresAt')} {$ts},
                {$q('submittedAt')} {$ts},
                {$stamps},
                UNIQUE ({$q('quizId')}, {$q('studentId')})
            )",
        ];
    }

    /**
     * Vector index. Separate from indexes() because it only applies when
     * pgvector is present, and because HNSW build parameters are worth stating
     * explicitly rather than inheriting defaults silently.
     *
     * @return array<int, string>
     */
    private static function vectorIndexes(Connection $db): array
    {
        if (!$db->supportsVectors()) {
            return [];
        }

        return [
            // Cosine distance matches how the embeddings are normalised.
            // m=16 / ef_construction=64 are pgvector's defaults: good recall
            // at a course-sized corpus without a slow build.
            'CREATE INDEX IF NOT EXISTS "ix_chunks_embedding" ON "rag_chunks"
                USING hnsw ("embedding" vector_cosine_ops) WITH (m = 16, ef_construction = 64)',
        ];
    }

    /** @return array<int, string> */
    private static function indexes(): array
    {
        $ix = fn(string $name, string $table, string $cols): string =>
            "CREATE INDEX IF NOT EXISTS \"{$name}\" ON \"{$table}\" ({$cols})";

        return [
            $ix('ix_users_role', 'users', '"role"'),
            $ix('ix_users_department', 'users', '"departmentId"'),
            $ix('ix_users_roll', 'users', '"rollNumber"'),
            $ix('ix_courses_department', 'courses', '"departmentId"'),
            $ix('ix_course_teachers_teacher', 'course_teachers', '"teacherId"'),
            $ix('ix_resources_course', 'course_resources', '"courseId"'),
            $ix('ix_enrollments_student', 'enrollments', '"studentId"'),
            $ix('ix_timetables_course', 'timetables', '"courseId"'),
            $ix('ix_assignments_course', 'assignments', '"courseId"'),
            $ix('ix_submissions_student', 'submissions', '"studentId"'),
            $ix('ix_attendance_course_date', 'attendance', '"courseId", "date"'),
            $ix('ix_results_student', 'results', '"studentId"'),
            $ix('ix_notifications_user_read', 'notifications', '"userId", "read"'),
            $ix('ix_messages_chat', 'messages', '"chatId", "createdAt"'),
            $ix('ix_tickets_status', 'tickets', '"status"'),
            $ix('ix_tickets_user', 'tickets', '"userId"'),
            $ix('ix_emails_student', 'emails', '"studentId"'),
            $ix('ix_logs_user', 'activity_logs', '"userId"'),

            // RAG retrieval path: filter by subject, join candidates by term.
            $ix('ix_chunks_course', 'rag_chunks', '"courseId"'),
            $ix('ix_chunks_resource', 'rag_chunks', '"resourceId"'),
            $ix('ix_chunk_terms_lookup', 'rag_chunk_terms', '"courseId", "term"'),
            $ix('ix_chunk_terms_chunk', 'rag_chunk_terms', '"chunkId"'),
            $ix('ix_ragdocs_course', 'rag_documents', '"courseId"'),

            $ix('ix_quizzes_course_status', 'quizzes', '"courseId", "status"'),
            $ix('ix_quizzes_teacher', 'quizzes', '"teacherId"'),
            $ix('ix_attempts_student', 'quiz_attempts', '"studentId"'),
            $ix('ix_attempts_quiz', 'quiz_attempts', '"quizId"'),
        ];
    }
}

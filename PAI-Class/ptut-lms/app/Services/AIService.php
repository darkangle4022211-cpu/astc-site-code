<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Ticket;
use App\Models\User;

/**
 * AI Assistant Engine.
 *
 * The engine combines:
 *  1. A persistent knowledge base stored in MongoDB (`ai_knowledge`) covering
 *     courses, university info, LMS guidance, academic policy and technical help.
 *  2. Personal-context intents that answer questions using the user's real data
 *     (attendance, assignments, results, schedule).
 *  3. An optional external LLM (e.g. Grok) when AI_API_KEY is configured.
 *  4. Automatic support-ticket generation when the engine cannot answer.
 */
class AIService
{
    private array $user;
    private string $role;

    public function __construct(array $user)
    {
        $this->user = $user;
        $this->role = $user['role'] ?? 'student';
    }

    public function role(): string
    {
        return $this->role;
    }

    public function conversationHistory(string $userId, int $limit = 12): array
    {
        $db = Database::instance();
        $doc = $db->findOne('ai_conversations', ['userId' => $userId]);
        if (!$doc) {
            return [];
        }
        return array_slice($doc['messages'] ?? [], -$limit);
    }

    public function saveMessage(string $userId, string $role, string $content): void
    {
        $db = Database::instance();
        $doc = $db->findOne('ai_conversations', ['userId' => $userId]);
        $msg = ['role' => $role, 'content' => $content, 'at' => Database::now()];
        if ($doc) {
            $db->updateById('ai_conversations', $doc['_id'], ['$push' => ['messages' => $msg], '$set' => ['updatedAt' => Database::now()]]);
        } else {
            $db->insert('ai_conversations', ['userId' => $userId, 'role' => $this->role, 'messages' => [$msg]]);
        }
    }

    /**
     * Main entry point. Returns ['type' => 'answer'|'ticket'|'external', 'message'=>..., 'ticket'=>?]
     */
    public function respond(string $input, array $context = []): array
    {
        $input = trim($input);
        if ($input === '') {
            return ['type' => 'answer', 'message' => 'Please type a question so I can assist you.'];
        }

        // 1. Check personal / teacher live database context FIRST so live teaching records are never shadowed by static generic KB!
        $personalAnswer = $this->personalContextAnswer($input);
        if ($personalAnswer) {
            return ['type' => 'answer', 'message' => $personalAnswer, 'source' => 'context'];
        }

        // 2. Knowledge base fallback for general university policy / platform guidance
        $kbAnswer = $this->knowledgeBaseAnswer($input);
        if ($kbAnswer) {
            return ['type' => 'answer', 'message' => $kbAnswer, 'source' => 'knowledge'];
        }

        // 3. LLM call enriched with live Teacher/Student database snapshot
        $external = $this->externalAnswer($input, $context);
        if ($external !== null) {
            return ['type' => 'answer', 'message' => $external, 'source' => 'external'];
        }

        return $this->escalate($input);
    }

    /* ---------------- Knowledge base ---------------- */

    private function knowledgeBaseAnswer(string $input): ?string
    {
        $db = Database::instance();
        $entries = $db->find('ai_knowledge', [
            'audience' => ['$in' => [$this->role, 'all']],
        ]);

        $best = null;
        $bestScore = 0;
        $normalized = mb_strtolower($input);
        $tokens = array_filter(preg_split('/[^a-z0-9]+/i', $normalized), fn($t) => mb_strlen($t) >= 3);

        foreach ($entries as $entry) {
            $score = 0;
            $keywords = $entry['keywords'] ?? [];
            foreach ($keywords as $kw) {
                $kw = mb_strtolower(trim($kw));
                if ($kw === '') {
                    continue;
                }
                $kwTokens = array_filter(preg_split('/[^a-z0-9]+/i', $kw), fn($t) => mb_strlen($t) >= 3);
                $missing = array_diff($kwTokens, $tokens);
                if (count($missing) === 0 && count($kwTokens) > 0) {
                    // Whole keyword phrase present
                    $score += 3 * count($kwTokens);
                } elseif (str_contains($normalized, $kw)) {
                    $score += 2;
                } else {
                    // Partial word overlap
                    foreach ($kwTokens as $kwToken) {
                        foreach ($tokens as $token) {
                            if ($token === $kwToken) {
                                $score += 1;
                            }
                        }
                    }
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $entry;
            }
        }

        if ($best && $bestScore >= 3) {
            $answer = $best['answer'] ?? '';
            if (!empty($best['quickActions'])) {
                $answer .= "\n\n" . implode("\n", array_map(fn($a) => "• " . $a, $best['quickActions']));
            }
            return $answer;
        }
        return null;
    }

    /* ---------------- Personal context ---------------- */

    private function personalContextAnswer(string $input): ?string
    {
        $q = mb_strtolower($input);
        $userId = (string)($this->user['_id'] ?? $this->user['id'] ?? '');

        if ($this->role === 'teacher') {
            // Teacher: Student count & list
            if (preg_match('/(how many students|total students|students am i teaching|students in my|my students|student count|number of students)/i', $q)) {
                return $this->teacherStudentSummary($userId);
            }
            // Teacher: At risk students
            if (preg_match('/(at risk|low attendance|warning|attendance warning)/i', $q)) {
                return $this->teacherAtRiskSummary($userId);
            }
            // Teacher: Assigned courses
            if (preg_match('/(my courses|my classes|what (courses|classes)|subjects am i teaching|my subjects)/i', $q)) {
                return $this->teacherCourseSummary($userId);
            }
            // Teacher: Pending grading
            if (preg_match('/(pending|ungraded|need grading|to grade|grading queue)/i', $q)) {
                return $this->teacherPendingGradingSummary($userId);
            }
        }

        // Attendance (Student)
        if (preg_match('/(attendance|absent|present|absen|attendance percent)/', $q) && preg_match('/(my|mine|i have|overall|subject)/', $q)) {
            return $this->attendanceSummary($userId);
        }

        // Assignments / deadlines (Student)
        if (preg_match('/(assignment|homework|deadline|due|task|submission|submit)/', $q) && preg_match('/(my|mine|upcoming|pending|due|deadline)/', $q)) {
            return $this->assignmentSummary($userId);
        }

        // Results / GPA (Student)
        if (preg_match('/(result|gpa|cgpa|grade|marks|score|percentage)/', $q) && preg_match('/(my|mine|semester|overall)/', $q)) {
            return $this->resultSummary($userId);
        }

        // Schedule / timetable / classes
        if (preg_match('/(schedule|timetable|class|classes|lecture|today)/', $q)) {
            return $this->scheduleSummary($userId);
        }

        // Course / subject list
        if (preg_match('/(subjects?|courses?|what (am|do) i study|my classes)/', $q)) {
            return $this->courseSummary($userId);
        }

        // Profile
        if (preg_match('/(my (name|email|profile|roll|id|phone)|who am i|account)/', $q)) {
            $user = User::findById($userId);
            $profile = $user['profile'] ?? [];
            return "Here is your profile:\n• Name: " . ($profile['fullName'] ?? '') . "\n• Email: " . ($user['email'] ?? '') . "\n• Role: " . ucfirst($user['role'] ?? '') . ($user['rollNumber'] ? "\n• Roll No: " . $user['rollNumber'] : '');
        }

        return null;
    }

    private function teacherStudentSummary(string $teacherId): string
    {
        $db = Database::instance();
        $courses = $db->find('courses', [
            '$or' => [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ]
        ]);

        if (empty($courses)) {
            return "You are currently not assigned to teach any courses.";
        }

        $allStudentIds = [];
        $courseDetails = [];

        foreach ($courses as $c) {
            $cId = (string)$c['_id'];
            $enrollments = $db->find('enrollments', ['courseId' => $cId]);
            $studentNames = [];
            foreach ($enrollments as $e) {
                $sId = (string)$e['studentId'];
                $allStudentIds[] = $sId;
                $sUser = User::findById($sId);
                if ($sUser) {
                    $studentNames[] = ($sUser['profile']['fullName'] ?? 'Student') . " (" . ($sUser['rollNumber'] ?? 'ST') . ")";
                }
            }
            $courseDetails[] = "• " . ($c['courseCode'] ?? 'Course') . " — " . ($c['title'] ?? '') . ": " . count($enrollments) . " student(s)" . ($studentNames ? " [" . implode(', ', $studentNames) . "]" : "");
        }

        $uniqueStudents = array_values(array_unique($allStudentIds));
        $count = count($uniqueStudents);

        return "You are currently teaching " . $count . " student" . ($count === 1 ? '' : 's') . " across " . count($courses) . " course" . (count($courses) === 1 ? '' : 's') . ":\n\n" . implode("\n", $courseDetails);
    }

    private function teacherAtRiskSummary(string $teacherId): string
    {
        $db = Database::instance();
        $courses = $db->find('courses', [
            '$or' => [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ]
        ]);

        $atRisk = [];
        foreach ($courses as $c) {
            $cId = (string)$c['_id'];
            $enrollments = $db->find('enrollments', ['courseId' => $cId]);
            foreach ($enrollments as $e) {
                $sId = (string)$e['studentId'];
                $pct = AttendanceWarningService::percentage($sId, $cId);
                if ($pct !== null && $pct < 70) {
                    $sUser = User::findById($sId);
                    $atRisk[] = "• " . ($sUser['profile']['fullName'] ?? 'Student') . " (" . ($sUser['rollNumber'] ?? '') . ") in " . ($c['courseCode'] ?? 'Course') . ": " . round($pct) . "% attendance";
                }
            }
        }

        if (empty($atRisk)) {
            return "Good news! None of your students are currently at risk of low attendance (all are above 70%).";
        }

        return "Here are the students at risk (<70% attendance):\n" . implode("\n", $atRisk);
    }

    private function teacherCourseSummary(string $teacherId): string
    {
        $db = Database::instance();
        $courses = $db->find('courses', [
            '$or' => [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ]
        ]);

        if (empty($courses)) {
            return "You are not assigned to teach any courses.";
        }

        $lines = [];
        foreach ($courses as $c) {
            $cId = (string)$c['_id'];
            $enrolled = $db->count('enrollments', ['courseId' => $cId]);
            $lines[] = "• " . ($c['courseCode'] ?? '') . " — " . ($c['title'] ?? '') . " (" . $enrolled . " enrolled student" . ($enrolled === 1 ? '' : 's') . ")";
        }

        return "Your assigned courses:\n" . implode("\n", $lines);
    }

    private function teacherPendingGradingSummary(string $teacherId): string
    {
        $db = Database::instance();
        $courses = $db->find('courses', [
            '$or' => [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ]
        ]);
        $courseIds = array_map(fn($c) => (string)$c['_id'], $courses);

        $assignments = $db->find('assignments', ['courseId' => ['$in' => $courseIds]]);
        $assIds = array_map(fn($a) => (string)$a['_id'], $assignments);

        $ungraded = $db->find('submissions', [
            'assignmentId' => ['$in' => $assIds],
            'graded' => false
        ]);

        if (empty($ungraded)) {
            return "All assignment submissions for your courses have been graded! Nothing is pending in your grading queue.";
        }

        return "You have " . count($ungraded) . " submission(s) pending grading in your queue.";
    }

    private function attendanceSummary(string $userId): string
    {
        $db = Database::instance();
        $courses = Course::forStudent($userId);
        $lines = [];
        $totals = ['present' => 0, 'total' => 0];
        foreach ($courses as $course) {
            $pct = AttendanceWarningService::percentage($userId, $course['_id']);
            if ($pct === null) {
                continue;
            }
            $lines[] = "• {$course['title']} ({$course['courseCode']}): {$pct}%";
            $totals['total'] += 1;
        }
        if (!$lines) {
            return "You don't have any attendance records yet. Once your teachers mark attendance, I can summarise it here.";
        }
        $overall = $this->overallPercentage($userId);
        return "Here is your attendance summary:\n" . implode("\n", $lines) . "\n\nOverall attendance: {$overall}%. " . ($overall >= 70 ? "You're above the 70% minimum — keep it up!" : "Note: your overall attendance is below the 70% minimum. Please attend classes regularly.");
    }

    private function overallPercentage(string $userId): float
    {
        $db = Database::instance();
        $records = $db->find('attendance', ['status' => 'submitted']);
        $total = 0;
        $present = 0;
        foreach ($records as $rec) {
            foreach ($rec['records'] ?? [] as $r) {
                if (($r['studentId'] ?? null) === $userId) {
                    $total++;
                    if (in_array($r['status'] ?? '', ['present', 'leave'], true)) {
                        $present++;
                    }
                }
            }
        }
        return $total === 0 ? 0 : round(($present / $total) * 100, 2);
    }

    private function assignmentSummary(string $userId): string
    {
        $db = Database::instance();
        $courses = Course::forStudent($userId);
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        if (!$courseIds) {
            return "You are not enrolled in any courses yet.";
        }
        $assignments = Assignment::find(
            ['courseId' => ['$in' => $courseIds], 'status' => ['$ne' => 'draft']],
            ['sort' => ['deadline' => 1], 'limit' => 20]
        );
        $lines = [];
        $now = time();
        foreach ($assignments as $a) {
            $deadline = $a['deadline'];
            $submitted = $db->findOne('submissions', ['assignmentId' => $a['_id'], 'studentId' => $userId]);
            $deadlineTs = $deadline instanceof \DateTimeInterface ? $deadline->getTimestamp() : (int)(is_numeric($deadline) ? $deadline : strtotime((string)$deadline));
            $due = $deadlineTs < $now ? 'OVERDUE' : 'due ' . date('M j', $deadlineTs);
            $state = $submitted ? 'submitted' : 'pending';
            $lines[] = "• " . ($a['title'] ?? 'Assignment') . " — $due ($state)";
        }
        if (!$lines) {
            return "You have no pending or upcoming assignments at the moment. Check back later.";
        }
        return "Your assignments:\n" . implode("\n", $lines);
    }

    private function resultSummary(string $userId): string
    {
        $db = Database::instance();
        $results = $db->find('results', ['studentId' => $userId, 'status' => 'published'], ['sort' => ['createdAt' => -1], 'limit' => 20]);
        if (!$results) {
            return "No published results are available yet. Once your teachers publish results they will appear here.";
        }
        $lines = [];
        $totalPoints = 0;
        $totalCredit = 0;
        foreach ($results as $r) {
            $course = Course::findById($r['courseId']);
            $title = $course['title'] ?? 'Course';
            $lines[] = "• $title — Marks: {$r['totalMarks']}/{$r['maxMarks']} — Grade: {$r['grade']} — GPA: {$r['gpa']}";
            $credit = (float)($course['creditHours'] ?? 3);
            $totalPoints += (float)($r['gpa'] ?? 0) * $credit;
            $totalCredit += $credit;
        }
        $cgpa = $totalCredit ? round($totalPoints / $totalCredit, 2) : 0;
        return "Your results:\n" . implode("\n", $lines) . "\n\nEstimated CGPA: $cgpa";
    }

    private function scheduleSummary(string $userId): string
    {
        $db = Database::instance();
        $courses = Course::forStudent($userId);
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        if (!$courseIds) {
            return "No timetable found. You are not enrolled in any courses.";
        }
        $slots = $db->find('timetables', ['courseId' => ['$in' => $courseIds]], ['sort' => ['day' => 1, 'startTime' => 1]]);
        if (!$slots) {
            return "Your timetable is empty.";
        }
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $lines = [];
        foreach ($slots as $slot) {
            $course = Course::findById($slot['courseId']);
            $lines[] = "• " . ($days[$slot['day']] ?? $slot['day']) . " " . ($slot['startTime'] ?? '') . "–" . ($slot['endTime'] ?? '') . " — " . ($course['title'] ?? '') . " (" . ($slot['room'] ?? '') . ")";
        }
        return "Your weekly timetable:\n" . implode("\n", $lines);
    }

    private function courseSummary(string $userId): string
    {
        $courses = Course::forStudent($userId);
        if (!$courses) {
            return "You are not enrolled in any courses yet.";
        }
        $lines = [];
        foreach ($courses as $c) {
            $lines[] = "• {$c['title']} ({$c['courseCode']}) — {$c['creditHours']} credit hrs, Semester {$c['semester']}";
        }
        return "Your enrolled subjects:\n" . implode("\n", $lines);
    }

    private function buildTeacherLiveSnapshot(string $teacherId): string
    {
        $db = Database::instance();
        $courses = $db->find('courses', [
            '$or' => [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ]
        ]);

        $courseLines = [];
        $studentList = [];
        $uniqueStudentIds = [];

        foreach ($courses as $c) {
            $cId = (string)$c['_id'];
            $enrollments = $db->find('enrollments', ['courseId' => $cId]);
            $cStudents = [];
            foreach ($enrollments as $e) {
                $sId = (string)$e['studentId'];
                $uniqueStudentIds[] = $sId;
                $sUser = User::findById($sId);
                if ($sUser) {
                    $cStudents[] = ($sUser['profile']['fullName'] ?? 'Student') . " (Roll: " . ($sUser['rollNumber'] ?? 'N/A') . ")";
                    $studentList[$sId] = ($sUser['profile']['fullName'] ?? 'Student') . " (Roll: " . ($sUser['rollNumber'] ?? 'N/A') . ", Email: " . ($sUser['email'] ?? '') . ")";
                }
            }
            $courseLines[] = "Course: " . ($c['courseCode'] ?? '') . " — " . ($c['title'] ?? '') . " (" . count($enrollments) . " enrolled student(s): " . implode(', ', $cStudents) . ")";
        }

        $uniqueCount = count(array_unique($uniqueStudentIds));

        $snapshot = "ACTUAL LIVE TEACHER DATABASE RECORDS:\n";
        $snapshot .= "- Teacher Name: " . ($this->user['profile']['fullName'] ?? 'Teacher') . "\n";
        $snapshot .= "- Total Courses Taught: " . count($courses) . "\n";
        $snapshot .= "- Total Unique Students Taught Across All Courses: " . $uniqueCount . " student(s)\n";
        $snapshot .= "- Assigned Courses Breakdown:\n  " . implode("\n  ", $courseLines) . "\n";
        $snapshot .= "- Complete Student Roster Taught by Teacher:\n  " . implode("\n  ", array_values($studentList)) . "\n";

        return $snapshot;
    }

    /* ---------------- External LLM (optional) ---------------- */

    private function externalAnswer(string $input, array $context): ?string
    {
        $userId = (string)($this->user['_id'] ?? $this->user['id'] ?? '');
        $liveSnapshot = '';
        if ($this->role === 'teacher') {
            $liveSnapshot = $this->buildTeacherLiveSnapshot($userId);
        }

        $systemPrompt = "You are a helpful AI assistant for " . config('app.university') . " assisting a " . $this->role . " user.\n";
        if ($liveSnapshot !== '') {
            $systemPrompt .= "\n" . $liveSnapshot . "\nCRITICAL INSTRUCTION: Always use the above ACTUAL LIVE TEACHER DATABASE RECORDS as ground truth. Never hallucinate or use generic campus stats when asked about this teacher's students, courses, or numbers. Answer concisely.";
        }

        if (\App\Services\AI\AI::chatAvailable()) {
            try {
                $history = array_map(fn($m) => ['role' => $m['role'] ?? 'user', 'content' => $m['content'] ?? ''], $context['history'] ?? []);
                return \App\Services\AI\AI::chat()->chat([
                    ['role' => 'system', 'content' => $systemPrompt],
                    ...$history,
                    ['role' => 'user', 'content' => $input],
                ]);
            } catch (\Throwable $e) {
                \App\Core\Logger::warning('AI chat call failed', ['error' => $e->getMessage()]);
            }
        }

        $engine = config('ai.engine');
        $apiKey = config('ai.apiKey');
        $apiUrl = config('ai.apiUrl');
        if ($engine !== 'external' || !$apiKey || !$apiUrl) {
            return null;
        }
        try {
            $payload = [
                'model' => config('ai.model'),
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a helpful assistant for ' . config('app.university') . ' assisting a ' . $this->role . ' user. Answer concisely.'],
                    ...$context['history'] ?? [],
                    ['role' => 'user', 'content' => $input],
                ],
                'temperature' => 0.4,
            ];
            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code !== 200 || !$res) {
                return null;
            }
            $data = json_decode($res, true);
            return $data['choices'][0]['message']['content'] ?? $data['message']['content'] ?? null;
        } catch (\Throwable $e) {
            \App\Core\Logger::error("AI External Error: " . $e->getMessage());
            return null;
        }
    }

    /* ---------------- Escalation to ticket ---------------- */

    private function escalate(string $input): array
    {
        $db = Database::instance();
        $userId = $this->user['id'];

        $ticketData = [
            'userId' => $userId,
            'userRole' => $this->role,
            'category' => 'ai_assistant',
            'title' => 'AI Assistant could not answer',
            'description' => $input,
            'priority' => 'low',
            'source' => 'ai',
            'aiContext' => ['question' => $input],
        ];

        if ($this->role === 'student') {
            $student = User::findById($userId);
            $teacher = TicketService::relevantTeacher($student ?? []);
            $ticketData['assignedTo'] = $teacher['_id'] ?? null;
        } elseif ($this->role === 'teacher') {
            $admins = TicketService::adminIds();
            $ticketData['assignedTo'] = $admins[0] ?? null;
        }

        $ticket = TicketService::create($ticketData, $this->user);

        $message = "I'm sorry, I couldn't find an answer to that question in my knowledge base yet.\n\nI've automatically created a support ticket (#" . substr($ticket['_id'], -6) . ") and forwarded it to the relevant " . ($this->role === 'student' ? 'teacher' : 'administrator') . ". They will get back to you as soon as possible. You can also track the status of your ticket under Support in your dashboard.";
        return ['type' => 'ticket', 'message' => $message, 'ticket' => $ticket];
    }
}

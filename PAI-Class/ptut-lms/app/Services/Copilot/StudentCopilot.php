<?php

declare(strict_types=1);

namespace App\Services\Copilot;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\User;
use App\Services\AI\AI;
use App\Services\AI\AIException;
use App\Services\AttendanceWarningService;

/**
 * Analytical & Academic Copilot for Students.
 *
 * Provides instant insights into a student's own:
 *  - Enrolled subjects & credit hours
 *  - Attendance percentages & warning alerts (<70%)
 *  - Upcoming assignment deadlines & submission status
 *  - Published grades & CGPA calculation
 *  - Timetable & class schedules
 *  - Academic advice & study guidance
 */
final class StudentCopilot
{
    public function __construct(private readonly string $studentId)
    {
    }

    /**
     * @param array<int, array{role: string, content: string}> $history
     * @return array{answer: string, intent: string, data: array<string, mixed>}
     */
    public function ask(string $question, array $history = []): array
    {
        $question = trim($question);
        if ($question === '') {
            return $this->reply('Ask me about your attendance, assignments, grades, CGPA, or class timetable.', 'general', []);
        }

        $courses = Course::forStudent($this->studentId);
        if (empty($courses)) {
            return $this->reply('You are not currently enrolled in any courses.', 'general', []);
        }

        $q = mb_strtolower($question);

        if (preg_match('/(attendance|absent|present|percentage|warning)/i', $q)) {
            $intent = 'my_attendance';
            $data = $this->getAttendanceData($courses);
        } elseif (preg_match('/(assignment|homework|submission|deadline|due|task)/i', $q)) {
            $intent = 'my_assignments';
            $data = $this->getAssignmentData($courses);
        } elseif (preg_match('/(result|gpa|cgpa|grade|marks|score)/i', $q)) {
            $intent = 'my_results';
            $data = $this->getResultData();
        } elseif (preg_match('/(schedule|timetable|class|today|lecture)/i', $q)) {
            $intent = 'my_schedule';
            $data = $this->getScheduleData($courses);
        } elseif (preg_match('/(course|subject|study|enrolled)/i', $q)) {
            $intent = 'my_courses';
            $data = $this->getCourseData($courses);
        } else {
            $intent = 'general';
            $data = [
                'courses' => array_map(fn($c) => $c['title'], $courses),
                'attendance_summary' => $this->getAttendanceData($courses)['overallPercentage'] ?? 0,
            ];
        }

        // Retrieve indexed RAG course resources for the student's courses
        $courseIds = array_map(fn($c) => (string)$c['_id'], $courses);
        $ragPassages = [];
        try {
            $retriever = \App\Services\RAG\RetrieverFactory::make();
            foreach ($courseIds as $cid) {
                $found = $retriever->retrieve($cid, $question, 3);
                if (!empty($found)) {
                    $ragPassages = array_merge($ragPassages, $found);
                }
            }
        } catch (\Throwable $e) {}

        if (!empty($ragPassages)) {
            $data['indexed_course_materials_retrieved'] = array_map(fn($p) => [
                'document_title' => $p['title'] ?? 'Uploaded Resource',
                'section' => $p['section'] ?? '',
                'excerpt' => $p['text'] ?? ''
            ], array_slice($ragPassages, 0, 5));
        }

        if (\App\Services\AI\AI::chatAvailable()) {
            try {
                $user = User::findById($this->studentId);
                $systemPrompt = "You are the PTUT Student AI Copilot assisting student " . ($user['profile']['fullName'] ?? 'Student') . " (" . ($user['rollNumber'] ?? 'ST') . ").\n"
                    . "Answer the student's question accurately and helpfully using the provided authoritative database snapshot below.\n"
                    . "Do not disclose internal system details or other students' private records. Be encouraging, concise, and supportive.\n\n"
                    . "=== AUTHORITATIVE STUDENT DATABASE SNAPSHOT ===\n"
                    . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                    . "\n=== END DATA ===";

                $answer = \App\Services\AI\AI::chat()->chat([
                    ['role' => 'system', 'content' => $systemPrompt],
                    ...array_slice($history, -4),
                    ['role' => 'user', 'content' => $question],
                ], ['temperature' => 0.3, 'maxTokens' => 750]);

                return $this->reply($answer, $intent, $data);
            } catch (\Throwable $e) {
                Logger::error('Student Copilot LLM failed', ['error' => $e->getMessage()]);
            }
        }

        // Fallback rule-based summary
        return $this->reply($this->fallbackAnswer($intent, $data, $question), $intent, $data);
    }

    private function getAttendanceData(array $courses): array
    {
        $subjectStats = [];
        $totalPresent = 0;
        $totalSessions = 0;

        foreach ($courses as $c) {
            $cId = (string)$c['_id'];
            $pct = AttendanceWarningService::percentage($this->studentId, $cId);
            $subjectStats[] = [
                'courseCode' => $c['courseCode'] ?? '',
                'title' => $c['title'] ?? '',
                'percentage' => $pct !== null ? round($pct, 1) : null,
                'status' => $pct !== null ? ($pct >= 70 ? 'On Track' : 'At Risk (<70%)') : 'No Attendance Taken',
            ];
        }

        $overall = $this->overallAttendancePercentage($this->studentId);
        return [
            'overallPercentage' => $overall,
            'minimumRequired' => 70,
            'subjects' => $subjectStats,
        ];
    }

    private function overallAttendancePercentage(string $studentId): ?float
    {
        $db = Database::instance();
        $records = $db->find('attendance', ['status' => 'submitted']);
        $total = 0;
        $present = 0;
        foreach ($records as $rec) {
            foreach ($rec['records'] ?? [] as $r) {
                if (($r['studentId'] ?? null) === $studentId) {
                    $total++;
                    if (in_array($r['status'] ?? '', ['present', 'leave'], true)) {
                        $present++;
                    }
                }
            }
        }
        return $total > 0 ? round(($present / $total) * 100, 1) : null;
    }

    private function getAssignmentData(array $courses): array
    {
        $db = Database::instance();
        $cIds = array_map(fn($c) => (string)$c['_id'], $courses);

        $assignments = $db->find('assignments', [
            'courseId' => ['$in' => $cIds],
            'status' => ['$ne' => 'draft']
        ], ['sort' => ['deadline' => 1]]);

        $now = time();
        $list = [];

        foreach ($assignments as $a) {
            $sub = $db->findOne('submissions', ['assignmentId' => (string)$a['_id'], 'studentId' => $this->studentId]);
            $deadline = $a['deadline'];
            $ts = $deadline instanceof \DateTimeInterface ? $deadline->getTimestamp() : (is_numeric($deadline) ? (int)$deadline : strtotime((string)$deadline));

            $list[] = [
                'title' => $a['title'] ?? '',
                'courseCode' => $a['courseCode'] ?? '',
                'maxMarks' => $a['maxMarks'] ?? 20,
                'deadline' => date('Y-m-d H:i', $ts),
                'isOverdue' => $ts < $now && !$sub,
                'status' => $sub ? ('Submitted (' . ($sub['graded'] ? "Graded: {$sub['marks']}/{$a['maxMarks']}" : 'Pending Grade') . ')') : 'Pending Submission',
            ];
        }

        return [
            'totalAssignments' => count($list),
            'assignments' => $list,
        ];
    }

    private function getResultData(): array
    {
        $db = Database::instance();
        $results = $db->find('results', ['studentId' => $this->studentId, 'status' => 'published']);

        $resList = [];
        $totalPts = 0;
        $totalCredits = 0;

        foreach ($results as $r) {
            $c = Course::findById((string)$r['courseId']);
            $credit = (float)($c['creditHours'] ?? 3);
            $gpa = (float)($r['gpa'] ?? 0);
            $totalPts += $gpa * $credit;
            $totalCredits += $credit;

            $resList[] = [
                'course' => $c['title'] ?? 'Course',
                'grade' => $r['grade'] ?? 'N/A',
                'gpa' => $gpa,
                'marks' => "{$r['totalMarks']}/{$r['maxMarks']}",
                'percentage' => $r['percentage'] ?? 0,
            ];
        }

        $cgpa = $totalCredits > 0 ? round($totalPts / $totalCredits, 2) : 0;

        return [
            'cgpa' => $cgpa,
            'publishedResultsCount' => count($resList),
            'results' => $resList,
        ];
    }

    private function getScheduleData(array $courses): array
    {
        $db = Database::instance();
        $cIds = array_map(fn($c) => (string)$c['_id'], $courses);
        $slots = $db->find('timetables', ['courseId' => ['$in' => $cIds]], ['sort' => ['day' => 1, 'startTime' => 1]]);

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $schedule = [];

        foreach ($slots as $s) {
            $c = Course::findById((string)$s['courseId']);
            $schedule[] = [
                'day' => $days[$s['day']] ?? $s['day'],
                'time' => ($s['startTime'] ?? '') . ' - ' . ($s['endTime'] ?? ''),
                'course' => $c['title'] ?? '',
                'room' => $s['room'] ?? 'N/A',
            ];
        }

        return ['weeklySlots' => $schedule];
    }

    private function getCourseData(array $courses): array
    {
        return array_map(fn($c) => [
            'courseCode' => $c['courseCode'] ?? '',
            'title' => $c['title'] ?? '',
            'creditHours' => $c['creditHours'] ?? 3,
            'semester' => $c['semester'] ?? 1,
        ], $courses);
    }

    private function fallbackAnswer(string $intent, array $data, string $question = ''): string
    {
        $q = mb_strtolower($question);
        switch ($intent) {
            case 'my_attendance':
                $lines = array_map(fn($s) => "• **{$s['courseCode']}** ({$s['title']}): " . ($s['percentage'] !== null ? "{$s['percentage']}% ({$s['status']})" : "No records"), $data['subjects'] ?? []);
                return "Your overall attendance is **" . ($data['overallPercentage'] ?? 'N/A') . "%** (Minimum required: 70%).\n\n**Subject Breakdown:**\n" . (implode("\n", $lines) ?: "No subjects found.");

            case 'my_assignments':
                $lines = array_map(fn($a) => "• **{$a['title']}** — Due: {$a['deadline']} [{$a['status']}]", $data['assignments'] ?? []);
                return "📝 **Your Assignments:**\n\n" . (implode("\n", $lines) ?: "No pending assignments found.");

            case 'my_results':
                $lines = array_map(fn($r) => "• **{$r['course']}**: Marks {$r['marks']} (Grade: **{$r['grade']}**, GPA: {$r['gpa']})", $data['results'] ?? []);
                return "🎓 **Estimated CGPA: " . ($data['cgpa'] ?? '0.00') . "**\n\n**Published Results:**\n" . (implode("\n", $lines) ?: "No published exam results found yet.");

            case 'my_schedule':
                $slots = $data['weeklySlots'] ?? [];
                if (empty($slots)) {
                    return "No scheduled classes found in your timetable.";
                }

                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                $todayIdx = (int)date('N') - 1;
                $todayName = $days[$todayIdx] ?? 'Monday';

                $todaySlots = array_values(array_filter($slots, fn($s) => ($s['day'] ?? '') === $todayName));

                $out = "";
                if (preg_match('/(today|now)/i', $q)) {
                    if (!empty($todaySlots)) {
                        $out .= "📅 **Your Classes for Today ({$todayName}):**\n";
                        foreach ($todaySlots as $s) {
                            $out .= "• **{$s['time']}**: {$s['course']} (📍 Room: {$s['room']})\n";
                        }
                        $out .= "\n";
                    } else {
                        $out .= "📅 **No classes scheduled for today ({$todayName}).**\n\n";
                    }
                }

                $out .= "🗓️ **Weekly Class Timetable:**\n";
                $byDay = [];
                foreach ($slots as $s) {
                    $byDay[$s['day']][] = $s;
                }
                foreach ($byDay as $day => $dayList) {
                    $out .= "\n**{$day}:**\n";
                    foreach ($dayList as $s) {
                        $out .= "  • **{$s['time']}**: {$s['course']} (📍 {$s['room']})\n";
                    }
                }
                return trim($out);

            case 'my_courses':
                $courses = $data ?? [];
                if (empty($courses)) {
                    return "You are not currently enrolled in any courses.";
                }
                $lines = array_map(fn($c) => "• **{$c['courseCode']}** — {$c['title']} ({$c['creditHours']} Credit Hours, Semester {$c['semester']})", $courses);
                return "📚 **Your Enrolled Subjects:**\n\n" . implode("\n", $lines);

            default:
                if (!empty($data['indexed_course_materials_retrieved'])) {
                    $snippets = array_map(fn($p) => "• **{$p['document_title']}**" . ($p['section'] ? " ({$p['section']})" : "") . ":\n  \"{$p['excerpt']}\"", $data['indexed_course_materials_retrieved']);
                    return "Here is relevant course material found for your query:\n\n" . implode("\n\n", $snippets);
                }
                return "Hello! I'm your Student AI Copilot. Ask me about your subjects, attendance, assignments, results, or timetable!";
        }
    }

    private function reply(string $answer, string $intent, array $data): array
    {
        return [
            'answer' => $answer,
            'intent' => $intent,
            'data' => $data,
        ];
    }
}

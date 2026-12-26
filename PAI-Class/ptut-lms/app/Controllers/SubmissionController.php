<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;

class SubmissionController
{
    /**
     * Student submits or replaces a submission before the deadline.
     */
    public function submit(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment) {
            Response::notFound('Assignment not found.');
        }
        $db = Database::instance();
        $enrolled = $db->findOne('enrollments', ['studentId' => Auth::id(), 'courseId' => $assignment['courseId']]);
        if (!$enrolled) {
            Response::forbidden('You are not enrolled in this course.');
        }

        $deadline = $assignment['deadline'];
        $ts = $deadline instanceof \DateTimeInterface ? $deadline->getTimestamp() : strtotime((string)$deadline);
        if ($ts < time()) {
            Response::error('The deadline for this assignment has passed. You can no longer submit.', 422);
        }

        $text = trim((string)$request->input('content', ''));
        $files = $request->files('files');
        if ($text === '' && !$files) {
            Response::error('Please provide either a text answer or a file to submit.', 422);
        }

        $uploaded = [];
        if ($files) {
            $res = Uploader::handleMany($files, 'submissions/' . date('Y/m'));
            if (!$res['ok']) {
                Response::error($res['error'], 422);
            }
            $uploaded = $res['files'];
        }

        $existing = $db->findOne('submissions', ['assignmentId' => $params['id'], 'studentId' => Auth::id()]);
        if ($existing && ($existing['graded'] ?? false)) {
            Response::error('This assignment has already been graded and can no longer be replaced. Contact your teacher for assistance.', 422);
        }

        // Run Mistral OCR / Text Extraction on uploaded document files
        $ocrText = $text;
        if (!empty($uploaded)) {
            foreach ($uploaded as $upFile) {
                $upPath = UPLOAD_PATH . '/' . ltrim((string) ($upFile['path'] ?? ''), '/');
                if (file_exists($upPath)) {
                    $extracted = \App\Services\RAG\TextExtractor::fromPath($upPath);
                    if ($extracted !== '') {
                        $ocrText .= "\n" . $extracted;
                    }
                }
            }
        } elseif ($existing && !empty($existing['files'])) {
            foreach ($existing['files'] as $upFile) {
                $upPath = UPLOAD_PATH . '/' . ltrim((string) ($upFile['path'] ?? ''), '/');
                if (file_exists($upPath)) {
                    $extracted = \App\Services\RAG\TextExtractor::fromPath($upPath);
                    if ($extracted !== '') {
                        $ocrText .= "\n" . $extracted;
                    }
                }
            }
        }

        // Run AI Auto-Grading with Mistral AI
        $suggestedScore = null;
        $aiFeedback = '';
        $aiGraded = false;
        if (\App\Services\AI\AI::chatAvailable() && trim($ocrText) !== '') {
            try {
                $hasSample = !empty($assignment['sampleSolutionText']);
                $systemPrompt = $hasSample
                    ? "You are an objective AI assistant grading a student assignment submission. Compare the student's submission against the teacher's official Sample Solution / Answer Key."
                    : "You are an objective AI assistant grading a student assignment submission based on assignment instructions and rubric using domain knowledge.";

                $userPrompt = "Assignment Title: " . ($assignment['title'] ?? '') . "\n"
                    . "Max Marks: " . ($assignment['maxMarks'] ?? 10) . "\n"
                    . "Instructions: " . ($assignment['instructions'] ?? $assignment['description'] ?? '') . "\n"
                    . "Rubric / Criteria: " . ($assignment['rubric'] ?? '') . "\n";

                if ($hasSample) {
                    $userPrompt .= "Teacher Official Sample Solution / Answer Key:\n" . $assignment['sampleSolutionText'] . "\n\n";
                }

                $userPrompt .= "Student Submission (OCR Extracted Content):\n" . trim($ocrText) . "\n\n"
                    . "Grade the submission objectively. Return ONLY a JSON object formatted as:\n"
                    . "{\"score\": <float between 0 and maxMarks>, \"feedback\": \"<concise feedback summary>\", \"strengths\": [\"point1\"], \"improvements\": [\"point1\"]}";

                $reply = \App\Services\AI\AI::chat()->chat([
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ], ['temperature' => 0.1, 'maxTokens' => 400]);

                $clean = preg_replace('/```json\s*|\s*```/', '', trim($reply));
                $decoded = json_decode($clean, true);
                if (is_array($decoded) && isset($decoded['score'])) {
                    $suggestedScore = round(max(0.0, min((float) $assignment['maxMarks'], (float) $decoded['score'])), 2);
                    $aiFeedback = (string) ($decoded['feedback'] ?? '');
                    $aiGraded = true;
                }
            } catch (\Throwable $e) {
                \App\Core\Logger::error('Assignment AI grading failed', ['error' => $e->getMessage()]);
            }
        }

        // Run AI Content Detection Pipeline
        $aiDetection = \App\Services\AI\AIDetector::analyze($ocrText);

        if ($existing) {
            $history = $existing['history'] ?? [];
            $history[] = [
                'version' => (int)($existing['version'] ?? 1),
                'content' => $existing['content'] ?? '',
                'files' => $existing['files'] ?? [],
                'submittedAt' => $existing['submittedAt'],
            ];
            
            $finalFiles = !empty($uploaded) ? $uploaded : ($existing['files'] ?? []);

            Submission::updateById((string)$existing['_id'], ['$set' => [
                'content' => $text,
                'files' => $finalFiles,
                'ocrText' => trim($ocrText),
                'submittedAt' => Database::now(),
                'version' => count($history) + 1,
                'history' => $history,
                'marks' => $suggestedScore,
                'feedback' => $aiFeedback,
                'aiGraded' => $aiGraded,
                'graded' => ($suggestedScore !== null),
                'gradedBy' => $aiGraded ? 'AI (Mistral OCR)' : null,
                'gradedAt' => $aiGraded ? Database::now() : null,
                'aiDetected' => $aiDetection['isAiGenerated'],
                'aiProbability' => $aiDetection['aiScore'],
                'aiDetectionLabel' => $aiDetection['label'],
                'aiDetectionReasons' => $aiDetection['reasons'],
            ]]);
            Response::success(Submission::findById((string)$existing['_id']), 'Submission updated successfully.');
            return;
        }

        $id = Submission::create([
            'assignmentId' => $params['id'],
            'studentId' => Auth::id(),
            'courseId' => $assignment['courseId'],
            'content' => $text,
            'files' => $uploaded,
            'ocrText' => trim($ocrText),
            'submittedAt' => Database::now(),
            'version' => 1,
            'history' => [],
            'marks' => $suggestedScore,
            'feedback' => $aiFeedback,
            'aiGraded' => $aiGraded,
            'graded' => ($suggestedScore !== null),
            'gradedBy' => $aiGraded ? 'AI (Mistral OCR)' : null,
            'gradedAt' => $aiGraded ? Database::now() : null,
            'aiDetected' => $aiDetection['isAiGenerated'],
            'aiProbability' => $aiDetection['aiScore'],
            'aiDetectionLabel' => $aiDetection['label'],
            'aiDetectionReasons' => $aiDetection['reasons'],
        ]);

        \App\Services\NotificationService::create(
            $assignment['teacherId'] ?? '',
            'submission',
            'New submission',
            (Auth::user()['fullName'] ?? 'A student') . " submitted \"{$assignment['title']}\".",
            ['assignmentId' => $params['id']]
        );

        Response::success(Submission::findById($id), 'Assignment submitted successfully.');
    }

    /**
     * Get details of a single submission for teacher review.
     */
    public function show(Request $request, array $params): void
    {
        $submission = Submission::findById($params['id']);
        if (!$submission) {
            Response::notFound('Submission not found.');
        }
        $assignment = Assignment::findById($submission['assignmentId']);
        if (!$assignment) {
            Response::notFound('Assignment not found.');
        }

        $student = \App\Models\User::findById($submission['studentId']);

        Response::success([
            'submission' => $submission,
            'assignment' => $assignment,
            'student' => $student ? [
                'id' => $student['_id'],
                'fullName' => $student['profile']['fullName'] ?? '',
                'rollNumber' => $student['rollNumber'] ?? '',
            ] : null,
        ]);
    }

    /**
     * Teacher downloads a submission (streams the file).
     */
    public function download(Request $request, array $params): void
    {
        $submission = Submission::findById($params['id']);
        if (!$submission) {
            Response::notFound('Submission not found.');
        }
        $assignment = Assignment::findById($submission['assignmentId']);
        if (Auth::role() === 'teacher') {
            $course = Course::findById($assignment['courseId']);
            if (!Course::isTeacher($course, Auth::id())) {
                Response::forbidden();
            }
        } elseif (Auth::role() === 'student') {
            if ($submission['studentId'] !== Auth::id()) {
                Response::forbidden();
            }
        }

        $index = (int)$request->query('index', 0);
        $files = $submission['files'] ?? [];
        if (!isset($files[$index])) {
            Response::notFound('File not found.');
        }
        $file = $files[$index];
        $path = UPLOAD_PATH . '/' . ltrim($file['path'] ?? '', '/');
        if (!is_file($path)) {
            Response::notFound('File no longer exists on disk.');
        }
        http_response_code(200);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file['name'] . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}

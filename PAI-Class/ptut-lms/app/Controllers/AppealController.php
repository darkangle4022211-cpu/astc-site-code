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
use App\Services\Attendance\AppealService;
use Throwable;

/**
 * Attendance appeals: students contest a specific day's mark with proof, and
 * teachers approve — which rewrites the attendance record — or reject.
 */
class AppealController
{
    /* ------------------------------ Student ---------------------------- */

    /**
     * Raise an appeal, optionally with proof (a medical certificate, a letter).
     */
    public function create(Request $request): void
    {
        $data = $request->only(['courseId', 'date', 'reason', 'requestedStatus']);

        $v = Validator::make($data, [
            'courseId' => 'required',
            'date'     => 'required',
            'reason'   => 'required|max:1000',
        ]);
        if ($v->fails()) {
            Response::error('Please complete every field.', 422, $v->errors());
        }

        $studentId = (string) Auth::id();
        $courseId = (string) $data['courseId'];

        // Appealing a subject you are not enrolled in makes no sense and would
        // leak the existence of other cohorts' sessions.
        if (Database::instance()->count('enrollments', ['courseId' => $courseId, 'studentId' => $studentId]) === 0) {
            Response::forbidden('You are not enrolled in this subject.');
        }

        // Proof is optional — a student may simply be reporting a marking
        // error — but when supplied it is stored with the appeal.
        $attachments = [];
        foreach ($request->files('proof') as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $upload = Uploader::handle($file, 'appeals');
            if (!($upload['ok'] ?? false)) {
                Response::error('Proof upload failed: ' . ($upload['error'] ?? 'unknown error'), 422);
            }
            $attachments[] = $upload['file'];
        }

        try {
            $appeal = (new AppealService())->create(
                $studentId,
                $courseId,
                (string) $data['date'],
                (string) $data['reason'],
                (string) ($data['requestedStatus'] ?? 'present'),
                $attachments,
            );
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($appeal), 'Appeal submitted. Your teacher will review it.');
    }

    /** The student's own appeals. */
    public function mine(Request $request): void
    {
        Response::success(normalize((new AppealService())->forStudent((string) Auth::id())));
    }

    /**
     * Dates the student could appeal: sessions where they were marked absent
     * and have no appeal already open.
     */
    public function appealable(Request $request, array $params): void
    {
        $courseId = (string) ($params['id'] ?? '');
        $studentId = (string) Auth::id();
        $db = Database::instance();

        if ($db->count('enrollments', ['courseId' => $courseId, 'studentId' => $studentId]) === 0) {
            Response::forbidden('You are not enrolled in this subject.');
        }

        $existing = array_column(
            $db->find('attendance_appeals', ['studentId' => $studentId, 'courseId' => $courseId]),
            'date',
        );

        $out = [];
        foreach ($db->find('attendance', ['courseId' => $courseId, 'status' => 'submitted'], ['sort' => ['date' => -1]]) as $session) {
            foreach ((array) ($session['records'] ?? []) as $record) {
                if ((string) ($record['studentId'] ?? '') !== $studentId) {
                    continue;
                }
                $status = (string) ($record['status'] ?? '');
                if (in_array($status, ['present', 'leave'], true)) {
                    break;
                }
                $out[] = [
                    'date'      => $session['date'] ?? '',
                    'status'    => $status,
                    'appealed'  => in_array($session['date'] ?? '', $existing, true),
                ];
                break;
            }
        }

        Response::success(normalize($out));
    }

    /* ------------------------------ Teacher ---------------------------- */

    public function pending(Request $request): void
    {
        $all = $request->query('all') === '1';
        Response::success(normalize((new AppealService())->forTeacher((string) Auth::id(), !$all)));
    }

    public function decide(Request $request, array $params): void
    {
        $id = (string) ($params['id'] ?? '');
        $decision = (string) $request->input('decision', '');

        if (!in_array($decision, ['approve', 'reject'], true)) {
            Response::error('Decision must be approve or reject.', 422);
        }

        try {
            $result = (new AppealService())->decide(
                $id,
                (string) Auth::id(),
                $decision === 'approve',
                (string) $request->input('note', ''),
            );
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($result), $decision === 'approve'
            ? 'Approved — the attendance record has been corrected.'
            : 'Appeal rejected.');
    }
}

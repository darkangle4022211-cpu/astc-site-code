<?php

declare(strict_types=1);

namespace App\Services;

class EmailTemplateService
{
    public static function attendanceWarning(array $student, array $course, float $percentage): array
    {
        $uni = \App\Core\Setting::university();
        $studentName = $student['profile']['fullName'] ?? 'Student';
        $roll = $student['rollNumber'] ?? '';
        $subject = sprintf('Attendance Warning — %s (%s)', $course['title'] ?? 'Course', $course['courseCode'] ?? '');
        $rollLine = $roll ? " (Roll No. {$roll})" : '';

        $body = <<<HTML
<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#f4f4f5;font-family:Segoe UI,Arial,sans-serif;">
  <div style="max-width:600px;margin:24px auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e4e4e7;">
    <div style="background:linear-gradient(135deg,#7c3aed,#4f46e5);padding:28px 32px;color:#fff;">
      <h2 style="margin:0;font-size:20px;">Attendance Warning Notice</h2>
      <div style="opacity:.85;font-size:13px;margin-top:4px;">{$uni['name']}</div>
    </div>
    <div style="padding:28px 32px;color:#18181b;line-height:1.65;font-size:14px;">
      <p>Dear <strong>{$studentName}</strong>{$rollLine},</p>
      <p>This is a professional notification from the Academic Affairs Office. Your attendance in the course
      <strong>{$course['title']}</strong> ({$course['courseCode']}) has fallen below the required minimum of
      <strong>70%</strong>.</p>
      <div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:14px 18px;margin:16px 0;">
        <strong>Current attendance: {$percentage}%</strong>
      </div>
      <p>Regular class attendance is essential for academic success. Please review your attendance record and contact your
      instructor immediately to discuss your situation and avoid further academic consequences.</p>
      <p>If you believe this notice is issued in error, please contact your course instructor.</p>
      <p>Best regards,<br/>Academic Affairs Office<br/>{$uni['name']}</p>
    </div>
  </div>
</body>
</html>
HTML;

        return ['subject' => $subject, 'body' => $body];
    }
}

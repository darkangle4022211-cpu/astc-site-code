<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AssignmentController;
use App\Controllers\AssistantController;
use App\Controllers\AppealController;
use App\Controllers\AttendanceController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\DashboardController;
use App\Controllers\GradingController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\QuizController;
use App\Controllers\RagController;
use App\Controllers\ResultController;
use App\Controllers\SettingsController;
use App\Controllers\SubmissionController;
use App\Controllers\TicketController;
use App\Controllers\UploadController;
use App\Controllers\UserManagementController;
use App\Controllers\WarningController;
use App\Core\Router;

$router = new Router();

$roleStudent = ['roles' => ['student']];
$roleTeacher = ['roles' => ['teacher']];
$roleAdmin = ['roles' => ['admin']];
$roleStudentTeacher = ['roles' => ['student', 'teacher']];
$roleTeacherAdmin = ['roles' => ['teacher', 'admin']];
$roleAll = ['roles' => ['student', 'teacher', 'admin']];

/* ------------------------- Auth ------------------------- */

$router->get('/api/auth/me', [AuthController::class, 'me'], $roleAll);
$router->post('/api/auth/login', [AuthController::class, 'login'], ['csrf' => false, 'rate' => ['bucket' => 'login', 'max' => 10, 'window' => 60]]);
$router->post('/api/auth/logout', [AuthController::class, 'logout'], $roleAll);
$router->post('/api/auth/forgot', [AuthController::class, 'forgot'], ['csrf' => false, 'rate' => ['bucket' => 'forgot', 'max' => 5, 'window' => 300]]);
$router->post('/api/auth/reset', [AuthController::class, 'reset'], ['csrf' => false, 'rate' => ['bucket' => 'reset', 'max' => 5, 'window' => 300]]);
$router->post('/api/auth/change-password', [AuthController::class, 'changePassword'], $roleAll);
$router->post('/api/admin/users/{id}/reset-password', [AuthController::class, 'adminResetPassword'], $roleAdmin);

/* ------------------------- Dashboard ------------------------- */

$router->get('/api/dashboard', [DashboardController::class, 'overview'], $roleAll);
$router->get('/api/dashboard/teacher-attendance', [DashboardController::class, 'teacherAttendanceOverview'], $roleTeacher);

/* ------------------------- Departments / Programs / Courses ------------------------- */

$router->get('/api/departments', [AdminController::class, 'listDepartments'], $roleAll);
$router->post('/api/departments', [AdminController::class, 'createDepartment'], $roleAdmin);
$router->put('/api/departments/{id}', [AdminController::class, 'updateDepartment'], $roleAdmin);
$router->delete('/api/departments/{id}', [AdminController::class, 'deleteDepartment'], $roleAdmin);

$router->get('/api/programs', [AdminController::class, 'listPrograms'], $roleAll);
$router->post('/api/programs', [AdminController::class, 'createProgram'], $roleAdmin);
$router->put('/api/programs/{id}', [AdminController::class, 'updateProgram'], $roleAdmin);
$router->delete('/api/programs/{id}', [AdminController::class, 'deleteProgram'], $roleAdmin);

$router->get('/api/courses', [AdminController::class, 'listCourses'], $roleAll);
$router->post('/api/courses', [AdminController::class, 'createCourse'], $roleAdmin);
$router->put('/api/courses/{id}', [AdminController::class, 'updateCourse'], $roleAdmin);
$router->delete('/api/courses/{id}', [AdminController::class, 'deleteCourse'], $roleAdmin);
$router->post('/api/courses/{id}/resources', [AdminController::class, 'addCourseResource'], $roleTeacherAdmin);
$router->delete('/api/courses/{id}/resources', [AdminController::class, 'deleteCourseResource'], $roleTeacherAdmin);

$router->get('/api/courses/{id}/enrollments', [AdminController::class, 'listEnrollments'], $roleTeacherAdmin);
$router->post('/api/courses/{id}/enroll', [AdminController::class, 'enrollStudent'], $roleAdmin);
$router->delete('/api/courses/{id}/enroll', [AdminController::class, 'unenrollStudent'], $roleAdmin);

/* ------------------------- Students / Teachers (admin) ------------------------- */

$router->get('/api/students', [UserManagementController::class, 'listStudents'], $roleTeacherAdmin);
$router->post('/api/students', [UserManagementController::class, 'createStudent'], $roleAdmin);
$router->put('/api/students/{id}', [UserManagementController::class, 'updateStudent'], $roleAdmin);
$router->delete('/api/students/{id}', [UserManagementController::class, 'deleteStudent'], $roleAdmin);
$router->patch('/api/students/{id}/toggle-status', [UserManagementController::class, 'toggleStudentStatus'], $roleAdmin);
$router->get('/api/students/{id}/profile', [UserManagementController::class, 'studentProfile'], $roleTeacherAdmin);
$router->post('/api/students/import', [UserManagementController::class, 'importStudents'], $roleAdmin);
$router->get('/api/students/export', [UserManagementController::class, 'exportStudents'], $roleAdmin);

$router->get('/api/teachers', [UserManagementController::class, 'listTeachers'], $roleAdmin);
$router->post('/api/teachers', [UserManagementController::class, 'createTeacher'], $roleAdmin);
$router->put('/api/teachers/{id}', [UserManagementController::class, 'updateTeacher'], $roleAdmin);
$router->delete('/api/teachers/{id}', [UserManagementController::class, 'deleteTeacher'], $roleAdmin);
$router->patch('/api/teachers/{id}/toggle-status', [UserManagementController::class, 'toggleTeacherStatus'], $roleAdmin);

/* ------------------------- Assignments & Submissions ------------------------- */

$router->get('/api/assignments', [AssignmentController::class, 'studentAssignments'], $roleStudent);
$router->get('/api/assignments/teacher', [AssignmentController::class, 'teacherAssignments'], $roleTeacher);
$router->post('/api/assignments', [AssignmentController::class, 'createAssignment'], $roleTeacher);
$router->get('/api/assignments/{id}', [AssignmentController::class, 'assignmentDetail'], $roleStudentTeacher);
$router->put('/api/assignments/{id}', [AssignmentController::class, 'updateAssignment'], $roleTeacher);
$router->delete('/api/assignments/{id}', [AssignmentController::class, 'deleteAssignment'], $roleTeacher);
$router->post('/api/assignments/{id}/files', [AssignmentController::class, 'addAssignmentFiles'], $roleTeacher);
$router->delete('/api/assignments/{id}/files', [AssignmentController::class, 'removeAssignmentFile'], $roleTeacher);

$router->get('/api/assignments/{id}/submissions', [AssignmentController::class, 'submissions'], $roleTeacher);
$router->post('/api/assignments/{id}/submit', [SubmissionController::class, 'submit'], $roleStudent);
$router->get('/api/submissions/{id}', [SubmissionController::class, 'show'], $roleStudentTeacher);
$router->post('/api/submissions/{id}/grade', [AssignmentController::class, 'gradeSubmission'], $roleTeacher);
$router->get('/api/submissions/{id}/download', [SubmissionController::class, 'download'], $roleStudentTeacher);

/* ------------------------- Attendance ------------------------- */

$router->get('/api/courses/{id}/attendance/mark', [AttendanceController::class, 'markSheet'], $roleTeacher);
$router->post('/api/attendance/save', [AttendanceController::class, 'saveSession'], $roleTeacher);
$router->post('/api/attendance/{id}/submit', [AttendanceController::class, 'submitSession'], $roleTeacher);
$router->get('/api/courses/{id}/attendance/sessions', [AttendanceController::class, 'sessions'], $roleTeacher);
$router->get('/api/attendance/my', [AttendanceController::class, 'myAttendance'], $roleStudent);

$router->get('/api/attendance/{id}', [AttendanceController::class, 'sessionDetail'], $roleTeacher);

$router->post('/api/courses/{id}/leave', [AttendanceController::class, 'requestLeave'], $roleStudent);
$router->get('/api/leaves', [AttendanceController::class, 'teacherLeaves'], $roleTeacher);
$router->put('/api/leaves/{id}', [AttendanceController::class, 'updateLeave'], $roleTeacher);

/* ------------------------- Results ------------------------- */

$router->get('/api/results/teacher', [ResultController::class, 'teacherResults'], $roleTeacher);
$router->get('/api/courses/{id}/results', [ResultController::class, 'courseResults'], $roleTeacher);
$router->post('/api/courses/{id}/results', [ResultController::class, 'upsertResult'], $roleTeacher);
$router->post('/api/results/{id}/publish', [ResultController::class, 'publishResult'], $roleTeacher);
$router->post('/api/results/{id}/unpublish', [ResultController::class, 'unpublishResult'], $roleTeacher);
$router->delete('/api/results/{id}', [ResultController::class, 'deleteResult'], $roleTeacher);

$router->get('/api/results/my', [ResultController::class, 'myResults'], $roleStudent);

/* ------------------------- Chat ------------------------- */

$router->get('/api/chat/contacts', [NotificationController::class, 'contacts'], $roleAll);
$router->get('/api/chat', [ChatController::class, 'listConversations'], $roleAll);
$router->get('/api/chat/users/{id}', [ChatController::class, 'openConversation'], $roleAll);
$router->get('/api/chat/{id}/messages', [ChatController::class, 'messages'], $roleAll);
$router->post('/api/chat/{id}/send', [ChatController::class, 'send'], $roleAll);
$router->post('/api/chat/{id}/read', [ChatController::class, 'markRead'], $roleAll);
$router->get('/api/chat/poll', [ChatController::class, 'poll'], $roleAll);

/* ------------------------- Notifications ------------------------- */

$router->get('/api/notifications', [NotificationController::class, 'index'], $roleAll);
$router->get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'], $roleAll);
$router->post('/api/notifications/{id}/read', [NotificationController::class, 'markRead'], $roleAll);
$router->post('/api/notifications/read-all', [NotificationController::class, 'markAllRead'], $roleAll);

/* ------------------------- Announcements ------------------------- */

$router->get('/api/announcements', [AdminController::class, 'listAnnouncements'], $roleAll);
$router->post('/api/announcements', [AdminController::class, 'createAnnouncement'], $roleTeacherAdmin);
$router->delete('/api/announcements/{id}', [AdminController::class, 'deleteAnnouncement'], $roleAdmin);


/* ------------------------- Warnings ------------------------- */

$router->get('/api/warnings/at-risk', [WarningController::class, 'atRisk'], $roleTeacher);
$router->get('/api/warnings/{id}/preview', [WarningController::class, 'preview'], $roleTeacher);
$router->post('/api/warnings/{id}/send', [WarningController::class, 'send'], $roleTeacher);
$router->post('/api/warnings/send-all', [WarningController::class, 'sendAll'], $roleTeacher);
$router->get('/api/warnings/history', [WarningController::class, 'history'], $roleTeacher);
$router->post('/api/warnings/{id}/resend', [WarningController::class, 'resend'], $roleTeacher);

/* ------------------------- AI Assistant ------------------------- */

$router->post('/api/ai/chat', [AssistantController::class, 'chat'], $roleAll);
$router->get('/api/ai/history', [AssistantController::class, 'history'], $roleAll);
$router->delete('/api/ai/history', [AssistantController::class, 'clear'], $roleAll);

/* ------------------------- Subject RAG chatbot ------------------------- */

// Student-facing: answers drawn only from this subject's indexed material.
$router->post('/api/courses/{id}/ai/ask', [RagController::class, 'ask'], $roleAll);
$router->post('/api/courses/{id}/ai/summarize', [RagController::class, 'summarize'], $roleAll);
$router->get('/api/courses/{id}/ai/conversation', [RagController::class, 'conversation'], $roleAll);
$router->delete('/api/courses/{id}/ai/conversation', [RagController::class, 'clearConversation'], $roleAll);
// What the bot can see — drives the "no material yet" empty state.
$router->get('/api/courses/{id}/ai/status', [RagController::class, 'status'], $roleAll);

// Teacher-facing: upload, index, and inspect retrieval quality.
$router->post('/api/courses/{id}/ai/upload', [RagController::class, 'upload'], $roleTeacherAdmin);
$router->post('/api/courses/{id}/ai/reindex', [RagController::class, 'reindex'], $roleTeacherAdmin);
$router->delete('/api/courses/{id}/ai/index', [RagController::class, 'removeFromIndex'], $roleTeacherAdmin);
$router->post('/api/courses/{id}/ai/preview', [RagController::class, 'preview'], $roleTeacherAdmin);

/* ------------------------- Quizzes ------------------------- */

// Teacher — AI builder and authoring.
$router->post('/api/quizzes/generate', [QuizController::class, 'generate'], $roleTeacher);
$router->get('/api/quizzes/teacher', [QuizController::class, 'teacherIndex'], $roleTeacher);
$router->post('/api/quizzes', [QuizController::class, 'create'], $roleTeacher);
$router->put('/api/quizzes/{id}', [QuizController::class, 'update'], $roleTeacher);
$router->delete('/api/quizzes/{id}', [QuizController::class, 'destroy'], $roleTeacher);
$router->post('/api/quizzes/{id}/publish', [QuizController::class, 'publish'], $roleTeacher);
$router->post('/api/quizzes/{id}/close', [QuizController::class, 'close'], $roleTeacher);
$router->get('/api/quizzes/{id}/results', [QuizController::class, 'results'], $roleTeacher);
$router->post('/api/quizzes/attempts/{id}/grade', [QuizController::class, 'gradeAttempt'], $roleTeacher);

// Student — attempt flow. Timing is enforced server-side.
$router->get('/api/quizzes', [QuizController::class, 'studentIndex'], $roleStudent);
$router->post('/api/quizzes/{id}/start', [QuizController::class, 'start'], $roleStudent);
$router->post('/api/attempts/{id}/answer', [QuizController::class, 'answer'], $roleStudent);
$router->post('/api/attempts/{id}/submit', [QuizController::class, 'submit'], $roleStudent);

// Registered last: this literal-looking path must not shadow the more
// specific /api/quizzes/teacher and /api/quizzes/generate routes above.
$router->get('/api/quizzes/{id}', [QuizController::class, 'show'], $roleStudentTeacher);

/* ------------------------- Support tickets ------------------------- */

/*
 * TicketController and TicketService already existed but had no routes
 * registered, so the student portal's "Support Tickets" nav item called an
 * endpoint that did not exist. The AI assistant also creates tickets when it
 * escalates, and those were invisible to everyone. Wiring them up.
 */
$router->get('/api/tickets', [TicketController::class, 'index'], $roleAll);
$router->post('/api/tickets', [TicketController::class, 'create'], $roleAll);
$router->get('/api/tickets/{id}', [TicketController::class, 'show'], $roleAll);
$router->post('/api/tickets/{id}/reply', [TicketController::class, 'reply'], $roleAll);
$router->post('/api/tickets/{id}/status', [TicketController::class, 'setStatus'], $roleTeacherAdmin);


/* ------------------------- AI pre-grading (HITL) ------------------------- */

/*
 * Nothing here makes a mark visible to a student except `release`, which only
 * a teacher can call. Pre-grading writes a draft onto the submission and the
 * teacher approves or overrides it.
 */
$router->get('/api/grading/queue', [GradingController::class, 'queue'], $roleTeacher);
$router->get('/api/grading/{id}', [GradingController::class, 'review'], $roleTeacher);
$router->post('/api/grading/{id}/pre-grade', [GradingController::class, 'preGrade'], $roleTeacher);
$router->post('/api/grading/{id}/release', [GradingController::class, 'release'], $roleTeacher);
$router->get('/api/grading/{id}/integrity', [GradingController::class, 'integrity'], $roleTeacher);
$router->post('/api/assignments/{id}/pre-grade-all', [GradingController::class, 'preGradeAll'], $roleTeacher);

/* ------------------------- Urgent Action Center ------------------------- */

$router->get('/api/teacher/action-center', [GradingController::class, 'actionCenter'], $roleTeacher);

/* ------------------------- Executive & Student Copilot ------------------------- */

$router->post('/api/teacher/copilot', [GradingController::class, 'copilot'], $roleTeacher);
$router->post('/api/student/copilot', [GradingController::class, 'studentCopilot'], $roleStudent);
$router->get('/api/copilot/history', [GradingController::class, 'copilotHistory'], $roleStudentTeacher);
$router->get('/api/teacher/copilot/history', [GradingController::class, 'copilotHistory'], $roleStudentTeacher);
$router->delete('/api/copilot/history', [GradingController::class, 'clearCopilot'], $roleStudentTeacher);
$router->delete('/api/teacher/copilot/history', [GradingController::class, 'clearCopilot'], $roleStudentTeacher);

/* ------------------------- Attendance appeals ------------------------- */

$router->post('/api/appeals', [AppealController::class, 'create'], $roleStudent);
$router->get('/api/appeals/mine', [AppealController::class, 'mine'], $roleStudent);
$router->get('/api/courses/{id}/appealable', [AppealController::class, 'appealable'], $roleStudent);
$router->get('/api/appeals/pending', [AppealController::class, 'pending'], $roleTeacher);
$router->post('/api/appeals/{id}/decide', [AppealController::class, 'decide'], $roleTeacher);

/* ------------------------- Profile & Uploads ------------------------- */

$router->post('/api/profile', [ProfileController::class, 'update'], $roleAll);
$router->post('/api/profile/avatar', [ProfileController::class, 'avatar'], $roleAll);
$router->post('/api/upload', [UploadController::class, 'upload'], $roleAll);

/* ------------------------- Settings ------------------------- */

$router->get('/api/settings', [SettingsController::class, 'get'], $roleAll);
$router->put('/api/settings', [SettingsController::class, 'update'], $roleAdmin);

return $router;

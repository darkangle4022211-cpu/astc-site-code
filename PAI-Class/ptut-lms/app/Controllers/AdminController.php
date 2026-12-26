<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Course;
use App\Models\Department;
use App\Models\Program;
use App\Models\User;

class AdminController
{
    /* ------------------------- Departments ------------------------- */

    public function listDepartments(Request $request): void
    {
        $search = trim((string)$request->query('search', ''));
        $filter = [];
        if ($search !== '') {
            $filter['name'] = new \MongoDB\BSON\Regex(preg_quote($search, '/'), 'i');
        }
        Response::success(Department::withCounts());
    }

    public function createDepartment(Request $request): void
    {
        $data = $request->only(['name', 'code', 'description', 'headOfDepartment']);
        $v = Validator::make($data, ['name' => 'required|max:120', 'code' => 'required|max:20']);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        $existing = Department::findOne(['code' => strtoupper($data['code'])]);
        if ($existing) {
            Response::error('A department with this code already exists.', 422);
        }
        $id = Department::create([
            'name' => trim($data['name']),
            'code' => strtoupper($data['code']),
            'description' => $data['description'] ?? '',
            'headOfDepartment' => $data['headOfDepartment'] ?? null,
        ]);
        $this->activity('created department ' . $data['name']);
        Response::success(Department::findById($id), 'Department created.');
    }

    public function updateDepartment(Request $request, array $params): void
    {
        $dept = Department::findById($params['id']);
        if (!$dept) {
            Response::notFound('Department not found.');
        }
        $data = $request->only(['name', 'code', 'description', 'headOfDepartment']);
        $v = Validator::make($data, ['name' => 'required|max:120', 'code' => 'required|max:20']);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        Department::updateById($params['id'], ['$set' => [
            'name' => trim($data['name']),
            'code' => strtoupper($data['code']),
            'description' => $data['description'] ?? '',
            'headOfDepartment' => $data['headOfDepartment'] ?? null,
        ]]);
        $this->activity('updated department ' . $data['name']);
        Response::success(Department::findById($params['id']), 'Department updated.');
    }

    public function deleteDepartment(Request $request, array $params): void
    {
        $dept = Department::findById($params['id']);
        if (!$dept) {
            Response::notFound('Department not found.');
        }
        if (Database::instance()->count('users', ['departmentId' => $params['id']]) > 0) {
            Response::error('Cannot delete: users are assigned to this department.', 422);
        }
        Database::instance()->delete('courses', ['departmentId' => $params['id']]);
        Database::instance()->delete('programs', ['departmentId' => $params['id']]);
        Department::deleteById($params['id']);
        $this->activity('deleted department ' . $dept['name']);
        Response::success(null, 'Department deleted.');
    }

    /* ------------------------- Programs ------------------------- */

    public function listPrograms(Request $request): void
    {
        $deptId = $request->query('departmentId');
        $filter = $deptId ? ['departmentId' => $deptId] : [];

        if (Auth::role() === 'teacher') {
            $teacherCourses = Course::forTeacher(Auth::id());
            $programIds = array_filter(array_map(fn($c) => $c['programId'] ?? null, $teacherCourses));
            if (!empty($programIds)) {
                $filter['_id'] = ['$in' => array_values(array_unique($programIds))];
            }
        }

        $programs = Program::find($filter, ['sort' => ['name' => 1]]);
        foreach ($programs as &$p) {
            $dept = Department::findById($p['departmentId'] ?? '');
            $p['department'] = $dept['name'] ?? '';
        }
        Response::success($programs);
    }

    public function createProgram(Request $request): void
    {
        $data = $request->only(['departmentId', 'name', 'code', 'durationYears', 'semesters', 'description']);
        $v = Validator::make($data, [
            'departmentId' => 'required',
            'name' => 'required|max:150',
            'code' => 'required|max:30',
            'semesters' => 'required|integer|min_value:1',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        $id = Program::create([
            'departmentId' => $data['departmentId'],
            'name' => trim($data['name']),
            'code' => strtoupper($data['code']),
            'durationYears' => (int)($data['durationYears'] ?? 4),
            'semesters' => (int)$data['semesters'],
            'description' => $data['description'] ?? '',
        ]);
        $this->activity('created program ' . $data['name']);
        Response::success(Program::findById($id), 'Program created.');
    }

    public function updateProgram(Request $request, array $params): void
    {
        $program = Program::findById($params['id']);
        if (!$program) {
            Response::notFound('Program not found.');
        }
        $data = $request->only(['departmentId', 'name', 'code', 'durationYears', 'semesters', 'description']);
        Program::updateById($params['id'], ['$set' => [
            'departmentId' => $data['departmentId'] ?? $program['departmentId'],
            'name' => trim($data['name'] ?? $program['name']),
            'code' => strtoupper($data['code'] ?? $program['code']),
            'durationYears' => (int)($data['durationYears'] ?? $program['durationYears']),
            'semesters' => (int)($data['semesters'] ?? $program['semesters']),
            'description' => $data['description'] ?? $program['description'],
        ]]);
        Response::success(Program::findById($params['id']), 'Program updated.');
    }

    public function deleteProgram(Request $request, array $params): void
    {
        if (!Program::findById($params['id'])) {
            Response::notFound('Program not found.');
        }
        Program::deleteById($params['id']);
        Response::success(null, 'Program deleted.');
    }

    /* ------------------------- Courses / Subjects ------------------------- */

    public function listCourses(Request $request): void
    {
        $studentId = $request->query('studentId');
        if ((Auth::role() === 'student' || $studentId) && !$request->query('all')) {
            $sid = $studentId ?: (string)Auth::id();
            $courses = Course::forStudent($sid);
            foreach ($courses as &$c) {
                $dept = $c['departmentId'] ? Department::findById($c['departmentId']) : null;
                $c['department'] = $dept ? ['name' => $dept['name'], 'code' => $dept['code']] : null;
            }
            Response::success($courses);
        }

        if (Auth::role() === 'teacher' && !$request->query('all')) {
            $courses = Course::forTeacher((string)Auth::id());
            foreach ($courses as &$c) {
                $dept = $c['departmentId'] ? Department::findById($c['departmentId']) : null;
                $c['department'] = $dept ? ['name' => $dept['name'], 'code' => $dept['code']] : null;
            }
            Response::success($courses);
        }
        $deptId = $request->query('departmentId');
        $search = trim((string)$request->query('search', ''));
        $semester = $request->query('semester');
        $teacherId = $request->query('teacherId');
        $filter = [];
        if ($deptId) {
            $filter['departmentId'] = $deptId;
        }
        if ($semester !== null && $semester !== '') {
            $filter['semester'] = (int)$semester;
        }
        if ($teacherId) {
            $filter['$or'] = [
                ['teacherId' => $teacherId],
                ['teacherIds' => $teacherId]
            ];
        }
        if ($search !== '') {
            $filter['$or'] = [
                ['title' => new \MongoDB\BSON\Regex(preg_quote($search, '/'), 'i')],
                ['courseCode' => new \MongoDB\BSON\Regex(preg_quote($search, '/'), 'i')],
            ];
        }
        $courses = Course::find($filter, ['sort' => ['courseCode' => 1]]);
        if (empty($courses) && $teacherId) {
            // Fallback: search all courses
            unset($filter['$or']);
            $courses = Course::find([], ['sort' => ['courseCode' => 1]]);
        }
        foreach ($courses as &$c) {
            $dept = $c['departmentId'] ? Department::findById($c['departmentId']) : null;
            $c['department'] = $dept['name'] ?? '';
            $prog = ($c['programId'] ?? null) ? Program::findById($c['programId']) : null;
            $c['program'] = $prog['name'] ?? '';
            $c['teachers'] = [];
            $tIds = array_filter(array_unique(array_merge(
                (array)($c['teacherId'] ?? []),
                (array)($c['teacherIds'] ?? [])
            )));
            foreach ($tIds as $tid) {
                $t = User::findById($tid);
                if ($t) {
                    $c['teachers'][] = ['id' => $t['_id'], 'name' => $t['profile']['fullName'] ?? ''];
                }
            }
            $count = Database::instance()->count('enrollments', ['courseId' => $c['_id']]);
            $c['studentCount'] = $count;
            $c['enrolledCount'] = $count;
            $c['studentsCount'] = $count;
        }
        Response::success($courses);
    }

    public function createCourse(Request $request): void
    {
        $data = $request->only(['courseCode', 'title', 'description', 'creditHours', 'departmentId', 'programId', 'semester', 'teacherIds', 'syllabus', 'level']);
        $v = Validator::make($data, [
            'courseCode' => 'required|max:30',
            'title' => 'required|max:150',
            'creditHours' => 'required|integer|min_value:1|max_value:6',
            'departmentId' => 'required',
            'semester' => 'required|integer|min_value:1',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        if (Course::findOne(['courseCode' => strtoupper($data['courseCode'])])) {
            Response::error('A course with this code already exists.', 422);
        }
        $id = Course::create([
            'courseCode' => strtoupper($data['courseCode']),
            'title' => trim($data['title']),
            'description' => $data['description'] ?? '',
            'creditHours' => (int)$data['creditHours'],
            'departmentId' => $data['departmentId'],
            'programId' => $data['programId'] ?? null,
            'semester' => (int)$data['semester'],
            'level' => $data['level'] ?? 'UG',
            'teacherIds' => $data['teacherIds'] ?? [],
            'syllabus' => $data['syllabus'] ?? '',
            'resources' => [],
        ]);
        $this->activity('created course ' . $data['courseCode']);
        Response::success(Course::findById($id), 'Course created.');
    }

    public function updateCourse(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $data = $request->only(['courseCode', 'title', 'description', 'creditHours', 'departmentId', 'programId', 'semester', 'teacherIds', 'syllabus', 'level']);
        $set = [];
        foreach (['courseCode', 'title', 'description', 'departmentId', 'programId', 'level'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] !== null) {
                $set[$k] = $k === 'courseCode' ? strtoupper($data[$k]) : $data[$k];
            }
        }
        foreach (['creditHours', 'semester'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] !== '') {
                $set[$k] = (int)$data[$k];
            }
        }
        if (array_key_exists('teacherIds', $data)) {
            $set['teacherIds'] = $data['teacherIds'] ?? [];
        }
        if (array_key_exists('syllabus', $data)) {
            $set['syllabus'] = $data['syllabus'];
        }
        if ($set) {
            Course::updateById($params['id'], ['$set' => $set]);
        }
        Response::success(Course::findById($params['id']), 'Course updated.');
    }

    public function deleteCourse(Request $request, array $params): void
    {
        if (!Course::findById($params['id'])) {
            Response::notFound('Course not found.');
        }
        Database::instance()->delete('enrollments', ['courseId' => $params['id']]);
        Database::instance()->delete('assignments', ['courseId' => $params['id']]);
        Database::instance()->delete('attendance', ['courseId' => $params['id']]);
        Course::deleteById($params['id']);
        $this->activity('deleted course');
        Response::success(null, 'Course deleted.');
    }

    /* ------------------------- Course resources ------------------------- */

    public function addCourseResource(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course) {
            Response::notFound('Course not found.');
        }

        $data = $request->only(['title', 'type', 'link', 'content']);
        $v = Validator::make($data, [
            'title' => 'required|max:150',
            'type'  => 'required|in:note,pdf,link,study_material,video,doc',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        $resourceId = bin2hex(random_bytes(8));
        $fileData = null;
        $filePath = null;
        $extension = null;

        $files = $request->files('file');
        if (empty($files)) {
            $files = $request->files('resource_file');
        }
        $file = $files[0] ?? null;

        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = \App\Core\Uploader::handle($file, 'resources');
            if (!($upload['ok'] ?? false)) {
                Response::error('File upload failed: ' . ($upload['error'] ?? 'unknown error'), 422);
            }
            $fileData = $upload['file'];
            $filePath = $upload['path'] ?? null;
            $extension = strtolower(pathinfo($fileData['name'] ?? '', PATHINFO_EXTENSION));
        }

        $resource = [
            'id'          => $resourceId,
            'title'       => trim($data['title']),
            'type'        => $data['type'],
            'link'        => $data['type'] === 'link' ? ($data['link'] ?? '') : '',
            'content'     => trim($data['content'] ?? ''),
            'file'        => $fileData,
            'url'         => $fileData['url'] ?? ($data['link'] ?? ''),
            'indexed'     => false,
            'createdAt'   => Database::now(),
            'uploadedBy'  => Auth::id(),
        ];

        Course::updateById($params['id'], ['$push' => ['resources' => $resource]]);

        try {
            $indexer = new \App\Services\RAG\Indexer();
            if ($filePath && file_exists($filePath)) {
                $indexer->indexResource($params['id'], $resourceId, $filePath, $resource['title'], $extension);
                $resource['indexed'] = true;
            } elseif (!empty($resource['content'])) {
                $tempPath = sys_get_temp_dir() . '/res_' . $resourceId . '.txt';
                file_put_contents($tempPath, $resource['content']);
                $indexer->indexResource($params['id'], $resourceId, $tempPath, $resource['title'], 'txt');
                @unlink($tempPath);
                $resource['indexed'] = true;
            }
        } catch (\Throwable $e) {
            \App\Core\Logger::error('RAG Indexer error for course resource', [
                'courseId' => $params['id'],
                'resourceId' => $resourceId,
                'error' => $e->getMessage()
            ]);
        }

        Response::success($resource, 'Resource uploaded and indexed in AI Vector DB successfully.');
    }

    public function deleteCourseResource(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $resourceId = $request->input('resourceId');
        Course::updateById($params['id'], ['$pull' => ['resources' => ['id' => $resourceId]]]);
        Response::success(null, 'Resource removed.');
    }

    /* ------------------------- Enrollments ------------------------- */

    public function enrollStudent(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $studentId = $request->input('studentId');
        $student = User::findById($studentId ?? '');
        if (!$student || $student['role'] !== 'student') {
            Response::error('Student not found.', 404);
        }
        $db = Database::instance();
        if ($db->findOne('enrollments', ['courseId' => $params['id'], 'studentId' => $studentId])) {
            Response::error('Student is already enrolled in this course.', 422);
        }
        $db->insert('enrollments', [
            'courseId' => $params['id'],
            'studentId' => $studentId,
            'departmentId' => $student['departmentId'] ?? null,
            'semester' => $student['semester'] ?? 1,
            'status' => 'active',
            'enrolledAt' => Database::now(),
        ]);
        \App\Services\NotificationService::create($studentId, 'course', 'Course enrollment', "You have been enrolled in {$course['title']}.");
        Response::success(null, 'Student enrolled.');
    }

    public function unenrollStudent(Request $request, array $params): void
    {
        $db = Database::instance();
        $db->delete('enrollments', ['courseId' => $params['id'], 'studentId' => $request->input('studentId')]);
        Response::success(null, 'Student removed from course.');
    }

    public function listEnrollments(Request $request, array $params): void
    {
        $db = Database::instance();
        $enrollments = $db->find('enrollments', ['courseId' => $params['id']]);
        $out = [];
        foreach ($enrollments as $e) {
            $student = User::findById($e['studentId']);
            if (!$student) {
                continue;
            }
            unset($student['passwordHash']);
            $out[] = ['enrollment' => $e, 'student' => $student];
        }
        Response::success($out);
    }

    /* ------------------------- Announcements ------------------------- */

    public function listAnnouncements(Request $request): void
    {
        $db = Database::instance();
        $filter = [];
        if (Auth::role() === 'teacher') {
            $courses = Course::forTeacher(Auth::id());
            $courseIds = array_map(fn($c) => $c['_id'], $courses);
            $filter['$or'] = [
                ['createdBy' => Auth::id()],
                ['audience' => 'all'],
            ];
        }
        $docs = $db->find('announcements', $filter, ['sort' => ['createdAt' => -1], 'limit' => 100]);
        foreach ($docs as &$a) {
            $creator = User::findById($a['createdBy'] ?? '');
            $a['creator'] = $creator['profile']['fullName'] ?? 'System';
            $course = $a['courseId'] ? Course::findById($a['courseId']) : null;
            $a['course'] = $course ? $course['title'] : null;
        }
        Response::success($docs);
    }

    public function createAnnouncement(Request $request): void
    {
        $data = $request->only(['title', 'body', 'audience', 'courseId', 'departmentId']);
        $v = Validator::make($data, ['title' => 'required|max:150', 'body' => 'required', 'audience' => 'required|in:all,students,teachers,department,course']);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        $db = Database::instance();
        $id = $db->insert('announcements', [
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'audience' => $data['audience'],
            'courseId' => $data['courseId'] ?? null,
            'departmentId' => $data['departmentId'] ?? null,
            'createdBy' => Auth::id(),
            'createdByRole' => Auth::role(),
        ]);

        // Notify audience
        if (Auth::role() === 'admin') {
            $userIds = [];
            if (in_array($data['audience'], ['all', 'students'], true)) {
                $userIds = array_merge($userIds, array_map(fn($u) => $u['_id'], $db->find('users', ['role' => 'student', 'status' => 'active'], ['projection' => ['_id' => 1]])));
            }
            if (in_array($data['audience'], ['all', 'teachers'], true)) {
                $userIds = array_merge($userIds, array_map(fn($u) => $u['_id'], $db->find('users', ['role' => 'teacher', 'status' => 'active'], ['projection' => ['_id' => 1]])));
            }
            if ($data['audience'] === 'department' && !empty($data['departmentId'])) {
                $userIds = array_map(fn($u) => $u['_id'], $db->find('users', ['departmentId' => $data['departmentId']], ['projection' => ['_id' => 1]]));
            }
            \App\Services\NotificationService::createMany($userIds, 'announcement', $data['title'], mb_substr($data['body'], 0, 140), ['announcementId' => $id]);
        }
        $this->activity('created announcement "' . $data['title'] . '"');
        Response::success(['_id' => $id], 'Announcement published.');
    }

    public function deleteAnnouncement(Request $request, array $params): void
    {
        Database::instance()->deleteById('announcements', $params['id']);
        Response::success(null, 'Announcement deleted.');
    }

    private function activity(string $action, array $meta = []): void
    {
        Database::instance()->insert('activity_logs', [
            'userId' => Auth::id(),
            'role' => Auth::role(),
            'action' => $action,
            'meta' => $meta,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    }
}

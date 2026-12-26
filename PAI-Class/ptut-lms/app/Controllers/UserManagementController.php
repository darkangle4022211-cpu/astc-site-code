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
use App\Models\User;
use App\Services\NotificationService;

class UserManagementController
{
    /* ------------------------- Students ------------------------- */

    public function listStudents(Request $request): void
    {
        $filter = ['role' => 'student'];
        $search = trim((string)$request->query('search', ''));
        $departmentId = $request->query('departmentId');
        $semester = $request->query('semester');
        $status = $request->query('status');
        $courseId = $request->query('courseId');

        if ($departmentId) {
            $filter['departmentId'] = $departmentId;
        }
        if ($semester !== null && $semester !== '') {
            $filter['semester'] = (int)$semester;
        }
        if ($status && $status !== 'all') {
            $filter['status'] = $status;
        }
        if ($courseId) {
            $enrolled = Database::instance()->distinct('enrollments', 'studentId', ['courseId' => $courseId]);
            $filter['_id'] = ['$in' => $enrolled];
        }

        $students = User::find($filter, ['sort' => ['profile.fullName' => 1]]);

        if ($search !== '') {
            $q = strtolower($search);
            $students = array_values(array_filter($students, function ($s) use ($q) {
                $email = strtolower($s['email'] ?? '');
                $roll = strtolower($s['rollNumber'] ?? '');
                $name = strtolower($s['profile']['fullName'] ?? ($s['fullName'] ?? ''));
                return str_contains($email, $q) || str_contains($roll, $q) || str_contains($name, $q);
            }));
        }

        $this->hydrate($students);
        Response::success(['items' => $students, 'total' => count($students), 'page' => 1, 'perPage' => count($students)]);
    }

    public function createStudent(Request $request): void
    {
        $data = $request->only(['fullName', 'email', 'password', 'rollNumber', 'departmentId', 'programId', 'semester', 'phone', 'address', 'status']);
        $v = Validator::make($data, [
            'fullName' => 'required|min:3|max:120',
            'email' => 'required|email|max:191',
            'password' => 'required|min:8',
            'rollNumber' => 'required|max:40',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        if (User::findOne(['email' => strtolower($data['email'])])) {
            Response::error('A user with this email address already exists.', 422);
        }

        $id = User::create([
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'fullName' => $data['fullName'],
            'rollNumber' => $data['rollNumber'],
            'departmentId' => $data['departmentId'] ?? null,
            'programId' => $data['programId'] ?? null,
            'semester' => (int)($data['semester'] ?? 1),
            'profile' => [
                'fullName' => $data['fullName'],
                'phone' => $data['phone'] ?? '',
                'address' => $data['address'] ?? '',
                'gender' => 'Male',
            ],
            'status' => $data['status'] ?? 'active',
        ], 'student');

        $this->activity('created student ' . $data['fullName'], ['studentId' => $id]);
        Response::success(['id' => $id], 'Student account created successfully.');
    }

    public function updateStudent(Request $request, array $params): void
    {
        $student = User::findById($params['id']);
        if (!$student || $student['role'] !== 'student') {
            Response::notFound('Student not found.');
        }

        $data = $request->only(['fullName', 'email', 'rollNumber', 'departmentId', 'programId', 'semester', 'phone', 'address', 'status', 'password']);
        $v = Validator::make($data, [
            'fullName' => 'required|min:3|max:120',
            'email' => 'required|email|max:191',
            'rollNumber' => 'required|max:40',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        $dup = User::findOne(['email' => strtolower($data['email'])]);
        if ($dup && (string)$dup['_id'] !== (string)$params['id']) {
            Response::error('Email address is used by another account.', 422);
        }

        $set = [
            'email' => strtolower($data['email']),
            'rollNumber' => $data['rollNumber'],
            'departmentId' => $data['departmentId'] ?? null,
            'programId' => $data['programId'] ?? null,
            'semester' => (int)($data['semester'] ?? 1),
            'status' => $data['status'] ?? 'active',
            'profile.fullName' => $data['fullName'],
            'profile.phone' => $data['phone'] ?? '',
            'profile.address' => $data['address'] ?? '',
        ];

        if (!empty($data['password'])) {
            $set['passwordHash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => config('security.passwordCost', 12)]);
        }

        User::updateById($params['id'], ['$set' => $set]);
        $this->activity('updated student ' . $data['fullName'], ['studentId' => $params['id']]);
        Response::success(null, 'Student details updated.');
    }

    public function deleteStudent(Request $request, array $params): void
    {
        $student = User::findById($params['id']);
        if (!$student || $student['role'] !== 'student') {
            Response::notFound('Student not found.');
        }
        $db = Database::instance();
        $db->delete('enrollments', ['studentId' => $params['id']]);
        $db->delete('submissions', ['studentId' => $params['id']]);
        $db->delete('notifications', ['userId' => $params['id']]);
        User::deleteById($params['id']);
        $this->activity('deleted student ' . ($student['profile']['fullName'] ?? ''));
        Response::success(null, 'Student deleted.');
    }

    public function toggleStudentStatus(Request $request, array $params): void
    {
        $student = User::findById($params['id']);
        if (!$student || $student['role'] !== 'student') {
            Response::notFound('Student not found.');
        }
        $newStatus = ($student['status'] ?? 'active') === 'active' ? 'suspended' : 'active';
        User::updateById($params['id'], ['$set' => ['status' => $newStatus]]);
        NotificationService::create($params['id'], 'account', 'Account ' . $newStatus, 'Your account has been ' . $newStatus . ' by an administrator.');
        Response::success(['status' => $newStatus], 'Student status updated.');
    }

    public function importStudents(Request $request): void
    {
        $files = $request->files('file');
        if (!$files) {
            Response::error('Please provide a CSV file.', 422);
        }
        $file = $files[0];
        $content = file_get_contents($file['tmp_name']);

        $rows = $this->parseCsv($content);
        if (empty($rows)) {
            Response::error('The uploaded CSV file is empty.', 422);
        }

        $rawHeaders = array_shift($rows) ?? [];
        if (empty($rawHeaders)) {
            Response::error('CSV header row is missing.', 422);
        }

        $mappedKeys = $this->smartMapHeaders($rawHeaders);
        $db = Database::instance();
        $allDepts = $db->find('departments');
        $allProgs = $db->find('programs');

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $row) {
            if (empty(array_filter($row))) {
                continue;
            }

            $data = [];
            foreach ($row as $colIdx => $val) {
                $key = $mappedKeys[$colIdx] ?? null;
                if ($key) {
                    $data[$key] = trim((string)$val);
                }
            }

            $name = $data['fullName'] ?? '';
            $email = strtolower($data['email'] ?? '');
            $roll = $data['rollNumber'] ?? '';

            if (!$name && !$email) {
                $skipped++;
                continue;
            }

            if (!$email && $name) {
                $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '.', trim($name)));
                $email = $slug . rand(10, 99) . '@student.ptut.edu.pk';
            }

            if (!$name && $email) {
                $name = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0]));
            }

            $dept = $this->resolveDepartment($data['department'] ?? '', $allDepts);
            $program = $this->resolveProgram($data['program'] ?? '', $allProgs, $dept);

            if (!$roll) {
                $deptCode = strtoupper($dept['code'] ?? 'STU');
                $roll = $deptCode . '-' . rand(1000, 9999);
            }

            $semester = max(1, min(8, (int)($data['semester'] ?? 1)));
            $password = !empty($data['password']) ? $data['password'] : 'Student@123';

            try {
                $existing = User::findOne(['email' => $email]);
                if ($existing) {
                    $set = [
                        'fullName' => $name,
                        'rollNumber' => $roll,
                        'departmentId' => (string)($dept['_id'] ?? ''),
                        'programId' => $program ? (string)$program['_id'] : ($existing['programId'] ?? null),
                        'semester' => $semester,
                        'profile' => array_merge($existing['profile'] ?? [], ['fullName' => $name]),
                    ];
                    if (!empty($data['phone'])) {
                        $set['profile']['phone'] = $data['phone'];
                    }
                    if (!empty($data['password'])) {
                        $set['passwordHash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => config('security.passwordCost', 12)]);
                    }
                    $db->updateById('users', (string)$existing['_id'], ['$set' => $set]);
                    $updated++;
                } else {
                    User::create([
                        'email' => $email,
                        'password' => $password,
                        'fullName' => $name,
                        'rollNumber' => $roll,
                        'departmentId' => (string)($dept['_id'] ?? ''),
                        'programId' => $program ? (string)$program['_id'] : null,
                        'semester' => $semester,
                        'profile' => [
                            'fullName' => $name,
                            'phone' => $data['phone'] ?? '',
                            'address' => 'Lahore, Pakistan',
                            'gender' => 'Male',
                        ],
                    ], 'student');
                    $created++;
                }
            } catch (\Throwable $e) {
                $errors[] = $name . ': ' . $e->getMessage();
                $skipped++;
            }
        }

        $this->activity('imported students (' . $created . ' created, ' . $updated . ' updated, ' . $skipped . ' skipped)');
        Response::success([
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 20)
        ], "Smart AI CSV Import complete: $created created, $updated updated, $skipped skipped.");
    }

    private function smartMapHeaders(array $rawHeaders): array
    {
        $map = [];
        $rules = [
            'fullName'   => ['fullname', 'full_name', 'name', 'student_name', 'student name', 'user_name', 'username', 'student', 'first_name'],
            'email'      => ['email', 'email_address', 'email address', 'user_email', 'mail', 'emailid'],
            'rollNumber' => ['rollnumber', 'roll_number', 'roll_no', 'roll no', 'roll', 'reg_no', 'registration_no', 'student_id', 'id', 'roll#'],
            'department' => ['department', 'dept', 'department_name', 'dept_name', 'discipline', 'major', 'branch'],
            'program'    => ['program', 'program_code', 'degree', 'course_program', 'degree_program'],
            'semester'   => ['semester', 'sem', 'term', 'year', 'class_year'],
            'password'   => ['password', 'pass', 'pwd'],
            'phone'      => ['phone', 'mobile', 'contact', 'phone_number'],
        ];

        foreach ($rawHeaders as $idx => $rawHeader) {
            $h = strtolower(trim((string)$rawHeader));
            $hClean = str_replace(['_', '-', '.', '#'], '', $h);
            $foundKey = null;

            foreach ($rules as $key => $synonyms) {
                foreach ($synonyms as $syn) {
                    $synClean = str_replace(['_', '-', '.', '#'], '', $syn);
                    if ($h === $syn || $hClean === $synClean || str_contains($h, $syn)) {
                        $foundKey = $key;
                        break 2;
                    }
                }
            }
            if ($foundKey) {
                $map[$idx] = $foundKey;
            }
        }
        return $map;
    }

    private function resolveDepartment(string $deptInput, array $allDepts): ?array
    {
        $clean = strtolower(trim($deptInput));
        if ($clean !== '') {
            foreach ($allDepts as $d) {
                $code = strtolower($d['code'] ?? '');
                $name = strtolower($d['name'] ?? '');
                if ($code === $clean || $name === $clean || str_contains($name, $clean) || (strlen($clean) >= 2 && str_contains($code, $clean))) {
                    return $d;
                }
            }
        }
        return $allDepts[0] ?? null;
    }

    private function resolveProgram(string $progInput, array $allProgs, ?array $dept): ?array
    {
        $clean = strtolower(trim($progInput));
        if ($clean !== '') {
            foreach ($allProgs as $p) {
                $code = strtolower($p['code'] ?? '');
                $name = strtolower($p['name'] ?? '');
                if ($code === $clean || $name === $clean || str_contains($name, $clean)) {
                    return $p;
                }
            }
        }
        if ($dept) {
            foreach ($allProgs as $p) {
                if (($p['departmentId'] ?? '') === ($dept['_id'] ?? '')) {
                    return $p;
                }
            }
        }
        return $allProgs[0] ?? null;
    }

    public function exportStudents(Request $request): void
    {
        $students = User::find(['role' => 'student'], ['sort' => ['rollNumber' => 1]]);
        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['fullName', 'email', 'rollNumber', 'department', 'semester', 'password']);
        foreach ($students as $s) {
            $dept = Database::instance()->findById('departments', $s['departmentId'] ?? '');
            fputcsv($csv, [
                $s['profile']['fullName'] ?? '',
                $s['email'] ?? '',
                $s['rollNumber'] ?? '',
                $dept['name'] ?? '',
                $s['semester'] ?? '',
                '',
            ]);
        }
        rewind($csv);
        $data = stream_get_contents($csv);
        fclose($csv);
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="students-' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF" . $data;
        exit;
    }

    /* ------------------------- Teachers ------------------------- */

    public function listTeachers(Request $request): void
    {
        $filter = ['role' => 'teacher'];
        $search = trim((string)$request->query('search', ''));
        $departmentId = $request->query('departmentId');
        if ($departmentId) {
            $filter['departmentId'] = $departmentId;
        }

        $teachers = User::find($filter, ['sort' => ['profile.fullName' => 1], 'projection' => ['passwordHash' => 0, 'resetToken' => 0, 'resetExpiresAt' => 0]]);

        if ($search !== '') {
            $q = strtolower($search);
            $teachers = array_values(array_filter($teachers, function ($t) use ($q) {
                $email = strtolower($t['email'] ?? '');
                $emp = strtolower($t['employeeId'] ?? '');
                $name = strtolower($t['profile']['fullName'] ?? ($t['fullName'] ?? ''));
                return str_contains($email, $q) || str_contains($emp, $q) || str_contains($name, $q);
            }));
        }

        foreach ($teachers as &$t) {
            $dept = $t['departmentId'] ? Database::instance()->findById('departments', $t['departmentId']) : null;
            $t['department'] = $dept['name'] ?? '';
            $t['courseCount'] = Database::instance()->count('courses', ['teacherIds' => $t['_id']]);
        }
        Response::success($teachers);
    }

    public function createTeacher(Request $request): void
    {
        $data = $request->only(['fullName', 'email', 'password', 'employeeId', 'designation', 'qualification', 'departmentId', 'phone', 'address', 'status', 'courseIds']);
        $v = Validator::make($data, [
            'fullName' => 'required|min:3|max:120',
            'email' => 'required|email|max:191',
            'password' => 'required|min:8',
            'employeeId' => 'required|max:40',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        if (User::findOne(['email' => strtolower($data['email'])])) {
            Response::error('A user with this email already exists.', 422);
        }
        $teacher = User::create([
            'email' => $data['email'],
            'password' => $data['password'],
            'fullName' => $data['fullName'],
            'departmentId' => $data['departmentId'] ?? null,
            'status' => $data['status'] ?? 'active',
            'employeeId' => strtoupper($data['employeeId']),
            'designation' => $data['designation'] ?? 'Lecturer',
            'qualification' => $data['qualification'] ?? '',
            'profile' => [
                'fullName' => $data['fullName'],
                'phone' => $data['phone'] ?? '',
                'address' => $data['address'] ?? '',
            ],
        ], 'teacher');

        $this->syncTeacherCourses($teacher['_id'], $data['courseIds'] ?? []);
        $this->activity('created teacher ' . $data['fullName']);
        Response::success(User::findById($teacher['_id']), 'Teacher created.');
    }

    public function updateTeacher(Request $request, array $params): void
    {
        $teacher = User::findById($params['id']);
        if (!$teacher || $teacher['role'] !== 'teacher') {
            Response::notFound('Teacher not found.');
        }
        $data = $request->only(['fullName', 'email', 'employeeId', 'designation', 'qualification', 'departmentId', 'phone', 'address', 'status', 'courseIds']);
        $profile = $teacher['profile'] ?? [];
        foreach (['fullName', 'phone', 'address'] as $k) {
            if (array_key_exists($k, $data)) {
                $profile[$k] = $data[$k];
            }
        }
        $set = ['profile' => $profile];
        if (isset($data['email'])) {
            $set['email'] = strtolower($data['email']);
        }
        if (isset($data['employeeId'])) {
            $set['employeeId'] = strtoupper($data['employeeId']);
        }
        foreach (['designation', 'qualification', 'departmentId', 'status'] as $k) {
            if (array_key_exists($k, $data)) {
                $set[$k] = $data[$k];
            }
        }
        User::updateById($params['id'], ['$set' => $set]);
        if (isset($data['courseIds'])) {
            $this->syncTeacherCourses($params['id'], $data['courseIds']);
        }
        $this->activity('updated teacher ' . ($profile['fullName'] ?? ''));
        Response::success(User::findById($params['id']), 'Teacher updated.');
    }

    public function deleteTeacher(Request $request, array $params): void
    {
        $teacher = User::findById($params['id']);
        if (!$teacher || $teacher['role'] !== 'teacher') {
            Response::notFound('Teacher not found.');
        }
        $db = Database::instance();
        $db->update('courses', ['teacherIds' => $params['id']], ['$pull' => ['teacherIds' => $params['id']]], ['multi' => true]);
        $db->delete('notifications', ['userId' => $params['id']]);
        User::deleteById($params['id']);
        $this->activity('deleted teacher ' . ($teacher['profile']['fullName'] ?? ''));
        Response::success(null, 'Teacher deleted.');
    }

    public function toggleTeacherStatus(Request $request, array $params): void
    {
        $teacher = User::findById($params['id']);
        if (!$teacher || $teacher['role'] !== 'teacher') {
            Response::notFound('Teacher not found.');
        }
        $newStatus = ($teacher['status'] ?? 'active') === 'active' ? 'suspended' : 'active';
        User::updateById($params['id'], ['$set' => ['status' => $newStatus]]);
        NotificationService::create($params['id'], 'account', 'Account ' . $newStatus, 'Your account has been ' . $newStatus . ' by an administrator.');
        Response::success(['status' => $newStatus], 'Teacher status updated.');
    }

    private function syncTeacherCourses(string $teacherId, array $courseIds): void
    {
        $db = Database::instance();
        $db->update('courses', ['teacherIds' => $teacherId], ['$pull' => ['teacherIds' => $teacherId]], ['multi' => true]);
        foreach ($courseIds as $cid) {
            if (Course::findById($cid)) {
                $db->update('courses', ['_id' => new \MongoDB\BSON\ObjectId($cid)], ['$addToSet' => ['teacherIds' => $teacherId]]);
            }
        }
    }

    private function parseCsv(string $content): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            $rows[] = array_map('trim', $row);
        }
        fclose($handle);
        return $rows;
    }

    private function hydrate(array &$students): void
    {
        $db = Database::instance();
        foreach ($students as &$s) {
            $dept = $s['departmentId'] ? $db->findById('departments', $s['departmentId']) : null;
            $s['department'] = $dept['name'] ?? '';
            $s['courseCount'] = $db->count('enrollments', ['studentId' => $s['_id']]);
            $s['attendance'] = $this->studentAttendance($s['_id']);
        }
    }

    public function studentAttendance(string $studentId): ?float
    {
        $courses = Course::forStudent($studentId);
        if (!$courses) {
            return null;
        }
        $total = 0;
        $present = 0;
        $db = Database::instance();
        foreach ($courses as $course) {
            foreach ($db->find('attendance', ['courseId' => $course['_id'], 'status' => 'submitted']) as $rec) {
                foreach ($rec['records'] ?? [] as $r) {
                    if (($r['studentId'] ?? null) === $studentId) {
                        $total++;
                        if (in_array($r['status'] ?? '', ['present', 'leave'], true)) {
                            $present++;
                        }
                    }
                }
            }
        }
        return $total ? round(($present / $total) * 100, 2) : null;
    }

    public function studentProfile(Request $request, array $params): void
    {
        $student = User::findById($params['id']);
        if (!$student || $student['role'] !== 'student') {
            Response::notFound('Student not found.');
        }
        unset($student['passwordHash'], $student['resetToken'], $student['resetExpiresAt']);
        $db = Database::instance();
        $student['department'] = $student['departmentId'] ? ($db->findById('departments', $student['departmentId'])['name'] ?? '') : '';
        $student['program'] = $student['programId'] ? ($db->findById('programs', $student['programId'])['name'] ?? '') : '';

        $courses = Course::forStudent($params['id']);
        $subjects = [];
        foreach ($courses as $course) {
            $subjects[] = [
                'course' => $course,
                'attendance' => \App\Services\AttendanceWarningService::percentage($params['id'], $course['_id']),
            ];
        }
        $student['subjects'] = $subjects;
        $student['attendance'] = $this->studentAttendance($params['id']);

        $results = $db->find('results', ['studentId' => $params['id'], 'status' => 'published']);
        $gpaSum = 0;
        $creditSum = 0;
        foreach ($results as $r) {
            $course = Course::findById($r['courseId']);
            $gpaSum += (float)($r['gpa'] ?? 0) * (float)($course['creditHours'] ?? 3);
            $creditSum += (float)($course['creditHours'] ?? 3);
        }
        $student['cgpa'] = $creditSum ? round($gpaSum / $creditSum, 2) : null;
        Response::success($student);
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

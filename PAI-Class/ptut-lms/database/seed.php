<?php
/**
 * PTUT LMS - Comprehensive Database Seeder
 *
 * Populates complete mock data for all Departments, Programs, Courses,
 * Teachers, Students (across Semesters 1-8), Enrollments, Timetables,
 * Assignments, Submissions, Attendance Sessions, Results, and AI Knowledge Base.
 *
 * Usage: php database/seed.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Connection;
use App\Core\Database;
use App\Core\Setting;
use App\Database\Schema;

$db = Database::instance();
echo "Seeding comprehensive database: {$db->name()}\n\n";

/* ------------------------- Clean & Create Collections ------------------------- */

$collections = [
    'users', 'departments', 'programs', 'courses', 'course_teachers', 'enrollments',
    'assignments', 'submissions', 'attendance', 'results', 'chats', 'messages',
    'notifications', 'tickets', 'emails', 'announcements', 'leave_requests',
    'ai_knowledge', 'ai_conversations', 'timetables', 'activity_logs', 'rate_limits', 'settings'
];

foreach ($collections as $c) {
    $db->dropCollection($c);
}

Schema::create(Connection::instance());
echo "Collections and Schema re-initialized.\n";

/* ------------------------- Settings ------------------------- */

Setting::set('university', [
    'name' => 'Punjab Tianjin University of Technology',
    'shortName' => 'PTUT',
    'logo' => '',
    'address' => '2-KM Khayaban-e-Jinnah, Johar Town, Lahore, Punjab, Pakistan',
    'contactEmail' => 'info@ptut.edu.pk',
    'phone' => '+92-42-35290500',
    'website' => 'https://ptut.edu.pk',
    'session' => 'Fall 2026',
]);
Setting::set('attendance', ['threshold' => 70]);
Setting::set('email', [
    'transport' => 'log',
    'fromAddress' => 'no-reply@ptut.edu.pk',
    'fromName' => 'PTUT LMS',
    'smtp' => ['host' => 'smtp.gmail.com', 'port' => 587, 'username' => '', 'password' => '', 'secure' => 'tls'],
]);
Setting::set('security', ['allowRegistration' => false, 'sessionLifetimeHours' => 8]);
Setting::set('system', ['semester' => 'Fall 2026', 'applicationMode' => 'live']);
echo "Settings seeded.\n";

/* ------------------------- Departments ------------------------- */

$departments = [
    ['name' => 'Department of Computer Science', 'code' => 'CS', 'description' => 'Software engineering, AI, algorithms and computing sciences.'],
    ['name' => 'Department of Information Technology', 'code' => 'IT', 'description' => 'Web systems, cloud computing, networks and IT management.'],
    ['name' => 'Department of Software Engineering', 'code' => 'SE', 'description' => 'Software architecture, quality assurance and enterprise systems.'],
    ['name' => 'Department of Electrical Engineering', 'code' => 'EE', 'description' => 'Power engineering, telecommunications, electronics and control.'],
    ['name' => 'Department of Mechanical Engineering', 'code' => 'ME', 'description' => 'Thermodynamics, CAD design, robotics and manufacturing.'],
    ['name' => 'Department of Civil Engineering', 'code' => 'CE', 'description' => 'Structural engineering, transportation and construction.'],
    ['name' => 'Department of Business Administration', 'code' => 'BA', 'description' => 'Management, finance, marketing and business analytics.'],
];

$deptIds = [];
foreach ($departments as $dept) {
    $deptIds[$dept['code']] = $db->insert('departments', $dept);
}
echo "Departments seeded (" . count($departments) . " departments).\n";

/* ------------------------- Programs ------------------------- */

$programs = [
    ['dept' => 'CS', 'name' => 'BS Computer Science', 'code' => 'BSCS', 'years' => 4, 'semesters' => 8],
    ['dept' => 'CS', 'name' => 'BS Artificial Intelligence', 'code' => 'BSAI', 'years' => 4, 'semesters' => 8],
    ['dept' => 'CS', 'name' => 'BS Cyber Security', 'code' => 'BSCY', 'years' => 4, 'semesters' => 8],
    ['dept' => 'IT', 'name' => 'BS Information Technology', 'code' => 'BSIT', 'years' => 4, 'semesters' => 8],
    ['dept' => 'IT', 'name' => 'BS Information Security', 'code' => 'BSIS', 'years' => 4, 'semesters' => 8],
    ['dept' => 'SE', 'name' => 'BS Software Engineering', 'code' => 'BSSE', 'years' => 4, 'semesters' => 8],
    ['dept' => 'EE', 'name' => 'BS Electrical Engineering', 'code' => 'BSEE', 'years' => 4, 'semesters' => 8],
    ['dept' => 'ME', 'name' => 'BS Mechanical Engineering', 'code' => 'BSME', 'years' => 4, 'semesters' => 8],
    ['dept' => 'CE', 'name' => 'BS Civil Engineering', 'code' => 'BSCE', 'years' => 4, 'semesters' => 8],
    ['dept' => 'BA', 'name' => 'BBA (Hons) Business Administration', 'code' => 'BBA', 'years' => 4, 'semesters' => 8],
];

$programIds = [];
foreach ($programs as $p) {
    $programIds[$p['code']] = $db->insert('programs', [
        'departmentId' => $deptIds[$p['dept']],
        'name' => $p['name'],
        'code' => $p['code'],
        'durationYears' => $p['years'],
        'semesters' => $p['semesters'],
        'description' => $p['name'],
    ]);
}
echo "Programs seeded (" . count($programs) . " programs).\n";

/* ------------------------- Courses ------------------------- */

$courses = [
    // Computer Science
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'CS101', 'title' => 'Programming Fundamentals', 'cr' => 4, 'sem' => 1],
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'CS102', 'title' => 'Object Oriented Programming', 'cr' => 4, 'sem' => 2],
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'CS201', 'title' => 'Data Structures & Algorithms', 'cr' => 4, 'sem' => 3],
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'CS205', 'title' => 'Database Systems', 'cr' => 3, 'sem' => 3],
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'CS301', 'title' => 'Operating Systems', 'cr' => 3, 'sem' => 5],
    ['dept' => 'CS', 'program' => 'BSAI', 'code' => 'CS403', 'title' => 'Artificial Intelligence & Neural Networks', 'cr' => 3, 'sem' => 7],

    // Information Technology
    ['dept' => 'IT', 'program' => 'BSIT', 'code' => 'IT101', 'title' => 'Introduction to Information Technology', 'cr' => 3, 'sem' => 1],
    ['dept' => 'IT', 'program' => 'BSIT', 'code' => 'IT201', 'title' => 'Web Systems & Technologies', 'cr' => 4, 'sem' => 3],
    ['dept' => 'IT', 'program' => 'BSIT', 'code' => 'IT301', 'title' => 'Computer Networks & Cloud Computing', 'cr' => 3, 'sem' => 5],
    ['dept' => 'IT', 'program' => 'BSIT', 'code' => 'IT401', 'title' => 'IT Infrastructure & Administration', 'cr' => 3, 'sem' => 7],

    // Software Engineering
    ['dept' => 'SE', 'program' => 'BSSE', 'code' => 'SE101', 'title' => 'Introduction to Software Engineering', 'cr' => 3, 'sem' => 1],
    ['dept' => 'SE', 'program' => 'BSSE', 'code' => 'SE201', 'title' => 'Software Requirement Engineering', 'cr' => 3, 'sem' => 3],
    ['dept' => 'SE', 'program' => 'BSSE', 'code' => 'SE301', 'title' => 'Software Architecture & Design', 'cr' => 3, 'sem' => 5],

    // Electrical Engineering
    ['dept' => 'EE', 'program' => 'BSEE', 'code' => 'EE101', 'title' => 'Circuit Analysis', 'cr' => 4, 'sem' => 1],
    ['dept' => 'EE', 'program' => 'BSEE', 'code' => 'EE205', 'title' => 'Digital Logic & Electronics', 'cr' => 3, 'sem' => 3],

    // Mechanical Engineering
    ['dept' => 'ME', 'program' => 'BSME', 'code' => 'ME101', 'title' => 'Engineering Mechanics & Statics', 'cr' => 3, 'sem' => 1],
    ['dept' => 'ME', 'program' => 'BSME', 'code' => 'ME202', 'title' => 'Thermodynamics & Heat Transfer', 'cr' => 3, 'sem' => 3],

    // Civil Engineering
    ['dept' => 'CE', 'program' => 'BSCE', 'code' => 'CE101', 'title' => 'Surveying & Geomatics', 'cr' => 3, 'sem' => 1],

    // Business Administration
    ['dept' => 'BA', 'program' => 'BBA', 'code' => 'BA101', 'title' => 'Principles of Management', 'cr' => 3, 'sem' => 1],
    ['dept' => 'BA', 'program' => 'BBA', 'code' => 'BA201', 'title' => 'Financial Accounting & Reporting', 'cr' => 3, 'sem' => 3],

    // General Foundation
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'MATH101', 'title' => 'Calculus & Analytical Geometry', 'cr' => 3, 'sem' => 1],
    ['dept' => 'CS', 'program' => 'BSCS', 'code' => 'ENG101', 'title' => 'Functional English & Communication', 'cr' => 3, 'sem' => 1],
];

$courseIds = [];
foreach ($courses as $c) {
    $courseIds[$c['code']] = $db->insert('courses', [
        'courseCode' => $c['code'],
        'title' => $c['title'],
        'description' => 'Course description and learning objectives for ' . $c['title'],
        'creditHours' => $c['cr'],
        'departmentId' => $deptIds[$c['dept']],
        'programId' => $programIds[$c['program']],
        'semester' => $c['sem'],
        'level' => 'UG',
        'teacherIds' => [],
        'syllabus' => 'Unit 1: Fundamentals. Unit 2: Core Concepts. Unit 3: Advanced Applications.',
    ]);
}
echo "Courses seeded (" . count($courses) . " courses).\n";

/* ------------------------- Teachers ------------------------- */

$teachers = [
    ['name' => 'Dr. Ahmed Raza', 'email' => 'ahmed.raza@ptut.edu.pk', 'dept' => 'CS', 'emp' => 'T-1001', 'desig' => 'Professor', 'qual' => 'PhD Computer Science', 'courses' => ['CS101', 'CS201', 'CS403']],
    ['name' => 'Ms. Sana Khalid', 'email' => 'sana.khalid@ptut.edu.pk', 'dept' => 'CS', 'emp' => 'T-1002', 'desig' => 'Assistant Professor', 'qual' => 'MS Computer Science', 'courses' => ['CS102', 'CS205']],
    ['name' => 'Dr. Zeeshan Ali', 'email' => 'zeeshan.ali@ptut.edu.pk', 'dept' => 'IT', 'emp' => 'T-1004', 'desig' => 'Associate Professor', 'qual' => 'PhD Information Technology', 'courses' => ['IT101', 'IT201', 'IT301', 'IT401']],
    ['name' => 'Dr. Bilal Hassan', 'email' => 'bilal.hassan@ptut.edu.pk', 'dept' => 'SE', 'emp' => 'T-1005', 'desig' => 'Assistant Professor', 'qual' => 'PhD Software Engineering', 'courses' => ['SE101', 'SE201', 'SE301']],
    ['name' => 'Engr. Usman Tariq', 'email' => 'usman.tariq@ptut.edu.pk', 'dept' => 'EE', 'emp' => 'T-2001', 'desig' => 'Lecturer', 'qual' => 'MS Electrical Engineering', 'courses' => ['EE101', 'EE205']],
    ['name' => 'Dr. Muhammad Bilal', 'email' => 'bilal@ptut.edu.pk', 'dept' => 'ME', 'emp' => 'T-3001', 'desig' => 'Associate Professor', 'qual' => 'PhD Mechanical Engineering', 'courses' => ['ME101', 'ME202']],
    ['name' => 'Engr. Tariq Mehmood', 'email' => 'tariq.mehmood@ptut.edu.pk', 'dept' => 'CE', 'emp' => 'T-4001', 'desig' => 'Assistant Professor', 'qual' => 'MS Civil Engineering', 'courses' => ['CE101']],
    ['name' => 'Dr. Ayesha Siddiqui', 'email' => 'ayesha@ptut.edu.pk', 'dept' => 'BA', 'emp' => 'T-5001', 'desig' => 'Professor', 'qual' => 'PhD Management Sciences', 'courses' => ['BA101', 'BA201']],
    ['name' => 'Mr. Hamza Ali', 'email' => 'hamza.ali@ptut.edu.pk', 'dept' => 'CS', 'emp' => 'T-1003', 'desig' => 'Lecturer', 'qual' => 'MS Mathematics', 'courses' => ['MATH101', 'ENG101']],
];

$teacherIds = [];
$defaultPassword = 'Teacher@123';
foreach ($teachers as $t) {
    $id = $db->insert('users', [
        'email' => $t['email'],
        'passwordHash' => password_hash($defaultPassword, PASSWORD_BCRYPT, ['cost' => 12]),
        'role' => 'teacher',
        'profile' => ['fullName' => $t['name'], 'phone' => '+92-300-' . rand(1000000, 9999999), 'address' => 'Lahore, Pakistan', 'avatar' => '', 'gender' => 'Male'],
        'departmentId' => $deptIds[$t['dept']],
        'employeeId' => $t['emp'],
        'designation' => $t['desig'],
        'qualification' => $t['qual'],
        'status' => 'active',
        'lastLoginAt' => null,
    ]);
    $teacherIds[$t['emp']] = $id;

    foreach ($t['courses'] as $code) {
        $cid = $courseIds[$code] ?? null;
        if ($cid) {
            $db->insert('course_teachers', [
                'courseId' => $cid,
                'teacherId' => $id,
            ]);
            $db->updateById('courses', $cid, [
                '$set' => ['teacherIds' => [$id]]
            ]);
        }
    }
}
echo "Teachers seeded (" . count($teachers) . " teachers).\n";

/* ------------------------- Students (Every Program & Semester) ------------------------- */

$firstNames = ['Ali', 'Fatima', 'Muhammad', 'Ayesha', 'Hassan', 'Zainab', 'Omar', 'Maryam', 'Bilal', 'Hira', 'Usman', 'Noor', 'Hamza', 'Eman', 'Talha', 'Rimsha', 'Adnan', 'Khadija', 'Saad', 'Maham', 'Imran', 'Laiba', 'Ahsan', 'Sadia', 'Fahad', 'Amna', 'Tayyab', 'Saba', 'Kamran', 'Zara', 'Danish', 'Iqra', 'Shahid', 'Nida', 'Waqas', 'Mehwish'];
$lastNames = ['Khan', 'Ahmed', 'Malik', 'Butt', 'Sheikh', 'Chaudhry', 'Qureshi', 'Iqbal', 'Javed', 'Farooq', 'Nawaz', 'Rana', 'Aslam', 'Abbas', 'Gondal', 'Anwar', 'Jameel', 'Yousaf', 'Rafiq', 'Sultan', 'Tariq', 'Shah', 'Mahmood'];

$students = [];
$rollCounter = 1001;

// Define program student counts
$programConfigs = [
    'BSCS' => ['dept' => 'CS', 'count' => 25],
    'BSAI' => ['dept' => 'CS', 'count' => 15],
    'BSCY' => ['dept' => 'CS', 'count' => 12],
    'BSIT' => ['dept' => 'IT', 'count' => 20],
    'BSIS' => ['dept' => 'IT', 'count' => 10],
    'BSSE' => ['dept' => 'SE', 'count' => 18],
    'BSEE' => ['dept' => 'EE', 'count' => 15],
    'BSME' => ['dept' => 'ME', 'count' => 15],
    'BSCE' => ['dept' => 'CE', 'count' => 12],
    'BBA'  => ['dept' => 'BA', 'count' => 16],
];

foreach ($programConfigs as $pCode => $cfg) {
    $deptCode = $cfg['dept'];
    $count = $cfg['count'];

    for ($i = 0; $i < $count; $i++) {
        $fn = $firstNames[array_rand($firstNames)];
        $ln = $lastNames[array_rand($lastNames)];
        $name = $fn . ' ' . $ln;
        $roll = strtoupper($deptCode) . '-' . $rollCounter++;
        $sem = 1 + ($i % 8); // Spread evenly across Semesters 1 through 8

        $students[] = [
            'name' => $name,
            'email' => strtolower($fn . '.' . $ln . rand(10, 99)) . '@student.ptut.edu.pk',
            'roll' => $roll,
            'dept' => $deptCode,
            'program' => $pCode,
            'sem' => $sem,
        ];
    }
}

// Make sure first student has a clean email for demo testing
$students[0]['email'] = 'tayyab.aslam@student.ptut.edu.pk';
$students[30]['email'] = 'saba.gondal@student.ptut.edu.pk';

$studentIds = [];
$studentPassword = 'Student@123';
foreach ($students as $s) {
    $id = $db->insert('users', [
        'email' => $s['email'],
        'passwordHash' => password_hash($studentPassword, PASSWORD_BCRYPT, ['cost' => 12]),
        'role' => 'student',
        'profile' => ['fullName' => $s['name'], 'phone' => '+92-333-' . rand(1000000, 9999999), 'address' => 'Johar Town, Lahore', 'avatar' => '', 'gender' => rand(0, 1) ? 'Male' : 'Female'],
        'departmentId' => $deptIds[$s['dept']],
        'programId' => $programIds[$s['program']],
        'semester' => $s['sem'],
        'admissionYear' => 2026 - (int)(($s['sem'] - 1) / 2),
        'rollNumber' => $s['roll'],
        'status' => 'active',
        'lastLoginAt' => null,
        'guardian' => ['name' => 'Mr. ' . explode(' ', $s['name'])[1], 'phone' => '+92-321-' . rand(1000000, 9999999)],
    ]);
    $studentIds[$s['roll']] = $id;
}
echo "Students seeded (" . count($students) . " students across all programs).\n";

/* ------------------------- Enrollments ------------------------- */

$enrolledCount = 0;
foreach ($studentIds as $roll => $sid) {
    $student = $db->findById('users', $sid);
    $deptCode = explode('-', $roll)[0];
    $deptId = $deptIds[$deptCode] ?? null;

    // Enroll in all courses of the student's department or general courses
    $coursesToEnroll = $db->find('courses', ['departmentId' => $deptId]);
    if (empty($coursesToEnroll)) {
        $coursesToEnroll = $db->find('courses');
    }

    foreach ($coursesToEnroll as $course) {
        $db->insert('enrollments', [
            'courseId' => $course['_id'],
            'studentId' => $sid,
            'departmentId' => $deptId,
            'semester' => $student['semester'],
            'status' => 'active',
            'enrolledAt' => date('Y-m-d H:i:s'),
        ]);
        $enrolledCount++;
    }
}
echo "Enrollments seeded ($enrolledCount enrollments).\n";

/* ------------------------- Timetables ------------------------- */

$times = ['08:30', '09:45', '11:00', '12:30', '14:00'];
$day = 0;
foreach ($courseIds as $code => $cid) {
    $course = $db->findById('courses', $cid);
    $teacherId = $course['teacherIds'][0] ?? null;
    $slot = $times[$day % count($times)];
    $endHour = (int)substr($slot, 0, 2) + 1;

    $db->insert('timetables', [
        'courseId' => $cid,
        'teacherId' => $teacherId,
        'departmentId' => $course['departmentId'],
        'day' => $day % 5,
        'startTime' => $slot,
        'endTime' => sprintf('%02d:45', $endHour),
        'room' => 'Hall ' . (101 + ($day % 15)),
    ]);
    $day++;
}
echo "Timetables seeded.\n";

/* ------------------------- Assignments ------------------------- */

$assignments = [
    ['CS101', 'Lab 1: Hello World & Variables', 'Write a C++ program that takes user input and performs basic arithmetic.', 10],
    ['CS102', 'Assignment 1: Inheritance & Polymorphism', 'Design a class hierarchy for a university LMS system.', 20],
    ['CS201', 'Assignment 1: Linked Lists & Stacks', 'Implement a singly linked list with insert, delete and search methods.', 20],
    ['CS205', 'Assignment 1: Entity Relationship Diagrams', 'Design an ER diagram for a hospital management database.', 15],
    ['CS301', 'Assignment 1: CPU Scheduling Simulator', 'Simulate FCFS, SJF and Round Robin scheduling algorithms.', 20],
    ['CS403', 'Assignment 1: A* Search Algorithm', 'Implement A* pathfinding on a 2D grid matrix.', 25],
    ['IT101', 'Assignment 1: Hardware & OS Basics', 'Write a report comparing Windows, Linux, and macOS architectures.', 15],
    ['IT201', 'Assignment 1: Responsive HTML/CSS Layout', 'Build a responsive landing page using vanilla CSS flexbox.', 20],
    ['IT301', 'Assignment 1: Subnetting & IP Addressing', 'Solve the IP subnetting problem set for Class A, B, and C networks.', 20],
    ['IT401', 'Assignment 1: Cloud Architecture Diagram', 'Design an AWS / Azure cloud architecture for a web application.', 25],
    ['SE101', 'Assignment 1: Software Lifecycle Models', 'Compare Waterfall, Agile, and DevOps methodologies.', 15],
    ['SE201', 'Assignment 1: SRS Document Drafting', 'Draft an IEEE 830 compliant SRS document for an e-commerce app.', 20],
    ['SE301', 'Assignment 1: Microservices Architecture', 'Create a UML component diagram for a microservices system.', 25],
    ['EE101', 'Lab 1: KCL & KVL Circuit Simulation', 'Verify Kirchhoff Laws using Multisim circuit software.', 15],
    ['ME101', 'Assignment 1: Free Body Diagrams', 'Solve static equilibrium problems and draw free body diagrams.', 15],
    ['CE101', 'Assignment 1: Topographic Map Reading', 'Analyse elevation contours on the provided topographical map.', 15],
    ['BA101', 'Case Study: Management Principles', 'Analyse the given case study on leadership styles and organizational structure.', 15],
    ['MATH101', 'Assignment 1: Derivatives & Limits', 'Complete the calculus problem set from Chapter 2.', 10],
    ['ENG101', 'Essay: Impact of Technology on Education', 'Write a 600-word formal essay with proper citations.', 10],
];

$assignmentIds = [];
foreach ($assignments as [$code, $title, $desc, $marks]) {
    $cid = $courseIds[$code];
    $course = $db->findById('courses', $cid);
    $teacherId = $course['teacherIds'][0] ?? null;
    $deadline = date('Y-m-d H:i:s', time() + (rand(5, 20) * 86400));

    $aid = $db->insert('assignments', [
        'courseId' => $cid,
        'teacherId' => $teacherId,
        'title' => $title,
        'description' => $desc,
        'instructions' => 'Submit your work in PDF or TXT format before the deadline.',
        'deadline' => $deadline,
        'maxMarks' => $marks,
        'status' => 'active',
        'attachments' => [],
        'createdBy' => $teacherId,
    ]);
    $assignmentIds[] = $aid;
}
echo "Assignments seeded (" . count($assignments) . " assignments).\n";

/* ------------------------- Submissions ------------------------- */

$submissionsCount = 0;
foreach ($assignmentIds as $aid) {
    $assignment = $db->findById('assignments', $aid);
    $cid = $assignment['courseId'];
    $enrollments = $db->find('enrollments', ['courseId' => $cid]);

    foreach ($enrollments as $e) {
        if (rand(1, 100) <= 85) { // 85% submission rate
            $grade = rand(7, (int)$assignment['maxMarks']);
            $db->insert('submissions', [
                'assignmentId' => $aid,
                'studentId' => $e['studentId'],
                'textResponse' => 'Here is my completed work for ' . $assignment['title'] . '. All requirements have been implemented and verified.',
                'submittedAt' => date('Y-m-d H:i:s', time() - rand(1000, 86400)),
                'grade' => $grade,
                'feedback' => 'Good work! Demonstrated solid understanding of key concepts.',
                'gradedBy' => $assignment['teacherId'],
                'gradedAt' => date('Y-m-d H:i:s'),
            ]);
            $submissionsCount++;
        }
    }
}
echo "Submissions seeded ($submissionsCount submissions).\n";

/* ------------------------- Attendance History ------------------------- */

$attendanceCount = 0;
$now = time();
foreach ($courseIds as $code => $cid) {
    $course = $db->findById('courses', $cid);
    $teacherId = $course['teacherIds'][0] ?? null;
    $enrollments = $db->find('enrollments', ['courseId' => $cid]);

    for ($i = 6; $i >= 1; $i--) {
        $date = date('Y-m-d', $now - $i * 3 * 86400);
        $records = [];
        foreach ($enrollments as $e) {
            $r = rand(1, 100);
            $status = $r <= 85 ? 'present' : ($r <= 93 ? 'absent' : 'leave');
            $records[] = ['studentId' => $e['studentId'], 'status' => $status];
        }
        $db->insert('attendance', [
            'courseId' => $cid,
            'teacherId' => $teacherId,
            'date' => $date,
            'sessionTitle' => 'Lecture & Discussion Session ' . (7 - $i),
            'records' => $records,
            'status' => 'submitted',
            'submittedAt' => date('Y-m-d H:i:s', $now - $i * 3 * 86400),
        ]);
        $attendanceCount++;
    }
}
echo "Attendance sessions seeded ($attendanceCount sessions).\n";

/* ------------------------- Results ------------------------- */

$resultsCount = 0;
foreach ($courseIds as $code => $cid) {
    $course = $db->findById('courses', $cid);
    $teacherId = $course['teacherIds'][0] ?? null;
    $enrollments = $db->find('enrollments', ['courseId' => $cid]);

    foreach ($enrollments as $e) {
        $mid = rand(22, 38);
        $final = rand(30, 58);
        $total = $mid + $final;
        $max = 100;
        $pct = ($total / $max) * 100;
        $grade = match (true) {
            $pct >= 85 => ['A+', 4.0], $pct >= 80 => ['A', 3.7], $pct >= 75 => ['B+', 3.3],
            $pct >= 70 => ['B', 3.0], $pct >= 65 => ['C+', 2.7], $pct >= 60 => ['C', 2.3],
            $pct >= 50 => ['D', 2.0], default => ['F', 0.0],
        };

        $db->insert('results', [
            'studentId' => $e['studentId'],
            'courseId' => $cid,
            'departmentId' => $e['departmentId'],
            'session' => 'Fall 2026',
            'components' => [
                ['name' => 'Mid Term Exam', 'marks' => $mid, 'maxMarks' => 40],
                ['name' => 'Final Examination', 'marks' => $final, 'maxMarks' => 60],
            ],
            'totalMarks' => $total,
            'maxMarks' => $max,
            'percentage' => round($pct, 2),
            'grade' => $grade[0],
            'gpa' => $grade[1],
            'status' => 'published',
            'publishedAt' => date('Y-m-d H:i:s'),
            'publishedBy' => $teacherId,
        ]);
        $resultsCount++;
    }
}
echo "Results seeded ($resultsCount published results).\n";

/* ------------------------- AI Knowledge Base ------------------------- */

$kb = [
    // ---- Department & Program Counts ----
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['it department', 'information technology', 'students in it', 'how many students in it', 'iit', 'it students'], 'answer' => "The Department of Information Technology (IT) has 30 total enrolled students across two undergraduate degree programs:\n• BS Information Technology (BSIT): 20 students\n• BS Information Security (BSIS): 10 students\nFaculty: Dr. Zeeshan Ali (Associate Professor)."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['computer science', 'cs department', 'how many students in cs', 'cs students'], 'answer' => "The Department of Computer Science (CS) has 52 total enrolled students across three programs:\n• BS Computer Science (BSCS): 25 students\n• BS Artificial Intelligence (BSAI): 15 students\n• BS Cyber Security (BSCY): 12 students\nFaculty: Dr. Ahmed Raza (Professor), Ms. Sana Khalid (Assistant Professor), Mr. Hamza Ali (Lecturer)."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['software engineering', 'se department', 'students in se'], 'answer' => "The Department of Software Engineering (SE) has 18 enrolled students in the BS Software Engineering (BSSE) program, headed by Dr. Bilal Hassan."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['electrical engineering', 'ee department', 'students in ee'], 'answer' => "The Department of Electrical Engineering (EE) has 15 enrolled students in the BS Electrical Engineering (BSEE) program, taught by Engr. Usman Tariq."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['mechanical engineering', 'me department', 'students in me'], 'answer' => "The Department of Mechanical Engineering (ME) has 15 enrolled students in the BS Mechanical Engineering (BSME) program, taught by Dr. Muhammad Bilal."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['business administration', 'bba', 'students in ba'], 'answer' => "The Department of Business Administration (BA) has 16 enrolled students in the BBA (Hons) program, taught by Dr. Ayesha Siddiqui."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['civil engineering', 'ce department', 'students in ce'], 'answer' => "The Department of Civil Engineering (CE) has 12 enrolled students in the BS Civil Engineering (BSCE) program, taught by Engr. Tariq Mehmood."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['total students', 'how many students', 'student count'], 'answer' => "Punjab Tianjin University of Technology (PTUT) currently has 158 enrolled students across 10 undergraduate degree programs in 7 academic departments."],

    // ---- LMS / Technical ----
    ['category' => 'lms', 'audience' => 'all', 'keywords' => ['how to login', 'login', 'sign in', 'password', 'forgot'], 'answer' => "To log in:\n1. Open PTUT LMS and click Login.\n2. Choose your role (Student / Teacher / Admin).\n3. Enter your registered email and password.\nFor password resets, use the \"Forgot Password\" link."],
    ['category' => 'lms', 'audience' => 'all', 'keywords' => ['upload', 'upload file', 'file size'], 'answer' => "The LMS accepts PDF, images (JPG/PNG/GIF/WebP), DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, ZIP and RAR files up to 10 MB per file."],
    ['category' => 'academic', 'audience' => 'student', 'keywords' => ['attendance requirement', 'minimum attendance', '70%'], 'answer' => "PTUT requires a minimum of 70% attendance in every course to sit for final examinations. Automated warning emails are issued when attendance falls below 70%."],
    ['category' => 'academic', 'audience' => 'student', 'keywords' => ['gpa', 'cgpa', 'grade point'], 'answer' => "GPA is calculated on a 4.0 scale: A+=4.0, A=3.7, B+=3.3, B=3.0, C+=2.7, C=2.3, D=2.0, F=0.0. View your full semester breakdown under Results."],
    ['category' => 'university', 'audience' => 'all', 'keywords' => ['university name', 'ptut', 'campus', 'address'], 'answer' => "Punjab Tianjin University of Technology (PTUT) is located at 2-KM Khayaban-e-Jinnah, Johar Town, Lahore. It is a joint Chinese-Pakistani engineering technology university."],
    ['category' => 'attendance', 'audience' => 'teacher', 'keywords' => ['mark attendance', 'swipe attendance', 'take attendance'], 'answer' => "Go to Attendance → Select Course & Date. Swipe right for Present, left for Absent, down for Leave. Click Submit when done."],
    ['category' => 'general', 'audience' => 'all', 'keywords' => ['hello', 'hi', 'hey', 'salam', 'assalam'], 'answer' => "Hello! 👋 I'm the PTUT P-Ai Classroom assistant. I can help you with course stats, student attendance, assignments, results, timetables, and university information."],
];

$docs = [];
foreach ($kb as $item) {
    $docs[] = [
        'category' => $item['category'],
        'audience' => $item['audience'],
        'keywords' => $item['keywords'],
        'answer' => $item['answer'],
    ];
}
$db->insertMany('ai_knowledge', $docs);
echo "AI knowledge base seeded (" . count($docs) . " entries).\n";

/* ------------------------- Admin & Announcements ------------------------- */

$adminId = $db->insert('users', [
    'email' => 'admin@ptut.edu.pk',
    'passwordHash' => password_hash('Admin@123', PASSWORD_BCRYPT, ['cost' => 12]),
    'role' => 'admin',
    'profile' => ['fullName' => 'System Administrator', 'phone' => '+92-42-35290500', 'address' => 'PTUT Campus', 'avatar' => '', 'gender' => 'Male'],
    'departmentId' => null,
    'status' => 'active',
    'lastLoginAt' => null,
]);

$db->insert('announcements', [
    'title' => 'Welcome to the Fall 2026 Academic Semester',
    'body' => 'Welcome back PTUT faculty and students! Course registrations, timetables and course materials are now live.',
    'audience' => 'all',
    'createdBy' => $adminId,
    'createdByRole' => 'admin',
]);

echo "\n=== Comprehensive Seed Complete ===\n";
echo "Departments:  7 departments (CS, IT, SE, EE, ME, CE, BA)\n";
echo "Programs:     10 degree programs\n";
echo "Courses:      21 active courses\n";
echo "Teachers:     9 faculty members (password: Teacher@123)\n";
echo "Students:     158 students across all programs (password: Student@123)\n";
echo "Admin:        admin@ptut.edu.pk / Admin@123\n";

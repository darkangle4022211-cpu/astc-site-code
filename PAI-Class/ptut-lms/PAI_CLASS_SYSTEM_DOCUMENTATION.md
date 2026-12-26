# PAI Class (PTUT LMS) — Complete System & Feature Documentation

> **PAI Class** is an enterprise-grade, AI-native Learning Management System (LMS) and Academic Operating System designed for the Punjab Tianjin University of Technology (PTUT). It integrates state-of-the-art AI intelligence, Retrieval-Augmented Generation (RAG) subject tutors, mobile-first touch/swipe attendance, automated assignment grading, integrity detection, and institutional administration.

---

## 📑 Table of Contents

1. [Executive Summary & Product Vision](#1-executive-summary--product-vision)
2. [Complete Technology Stack](#2-complete-technology-stack)
3. [System Architecture & Directory Structure](#3-system-architecture--directory-structure)
4. [Security, Authentication & Role-Based Access (RBAC)](#4-security-authentication--role-based-access-rbac)
5. [Public Web Pages & Onboarding](#5-public-web-pages--onboarding)
6. [Administrator Portal (`/admin`)](#6-administrator-portal-admin)
   - 6.1 [Executive Dashboard & Campus KPI Analytics](#61-executive-dashboard--campus-kpi-analytics)
   - 6.2 [Department Management](#62-department-management)
   - 6.3 [Degree Programs Management](#63-degree-programs-management)
   - 6.4 [Course Catalog & Curriculum Management](#64-course-catalog--curriculum-management)
   - 6.5 [Student Directory & Smart AI Bulk CSV Importer](#65-student-directory--smart-ai-bulk-csv-importer)
   - 6.6 [Faculty & Teacher Directory Management](#66-faculty--teacher-directory-management)
   - 6.7 [Campus Broadcast Announcements](#67-campus-broadcast-announcements)
   - 6.8 [Helpdesk & Support Ticketing](#68-helpdesk--support-ticketing)
   - 6.9 [Executive AI Assistant](#69-executive-ai-assistant)
   - 6.10 [University Settings & Custom Branding](#610-university-settings--custom-branding)
7. [Teacher Portal (`/teacher`)](#7-teacher-portal-teacher)
   - 7.1 [Teacher Dashboard & Urgent Action Center](#71-teacher-dashboard--urgent-action-center)
   - 7.2 [My Allocated Courses & Syllabus Hub](#72-my-allocated-courses--syllabus-hub)
   - 7.3 [Course Resources & Live RAG AI Indexing](#73-course-resources--live-rag-ai-indexing)
   - 7.4 [Smart Attendance System (Swipe & 1-Tap Touch)](#74-smart-attendance-system-swipe--1-tap-touch)
   - 7.5 [Attendance Appeals Resolution Center](#75-attendance-appeals-resolution-center)
   - 7.6 [Assignment Creation & Management](#76-assignment-creation--management)
   - 7.7 [AI-Assisted Submission Grading & OCR Verification](#77-ai-assisted-submission-grading--ocr-verification)
   - 7.8 [AI Quiz Builder & Question Canvas](#78-ai-quiz-builder--question-canvas)
   - 7.9 [Academic Results Entry & Gradebook Publishing](#79-academic-results-entry--gradebook-publishing)
   - 7.10 [Direct Student Messaging](#710-direct-student-messaging)
   - 7.11 [Teacher Executive Copilot](#711-teacher-executive-copilot)
8. [Student Portal (`/student`)](#8-student-portal-student)
   - 8.1 [Academic Health Dashboard & Attendance Gauges](#81-academic-health-dashboard--attendance-gauges)
   - 8.2 [My Enrolled Subjects Hub](#82-my-enrolled-subjects-hub)
   - 8.3 [Subject AI Tutor (Bilingual RAG Chatbot)](#83-subject-ai-tutor-bilingual-rag-chatbot)
   - 8.4 [Attendance Tracking & Low-Attendance Alerts](#84-attendance-tracking--low-attendance-alerts)
   - 8.5 [Attendance Appeal Submission](#85-attendance-appeal-submission)
   - 8.6 [Assignment Submissions & History](#86-assignment-submissions--history)
   - 8.7 [Interactive Timed Quiz Canvas](#87-interactive-timed-quiz-canvas)
   - 8.8 [Academic Transcripts, GPA & Results Breakdown](#88-academic-transcripts-gpa--results-breakdown)
   - 8.9 [Teacher Direct Messaging](#89-teacher-direct-messaging)
   - 8.10 [Helpdesk Support Ticket Submission](#810-helpdesk-support-ticket-submission)
   - 8.11 [24/7 Student AI Copilot](#811-247-student-ai-copilot)
9. [Deep Dive: AI, RAG & Document Processing Engine](#9-deep-dive-ai-rag--document-processing-engine)
10. [Deep Dive: Attendance & Warning Pipeline](#10-deep-dive-attendance--warning-pipeline)
11. [Deep Dive: Academic Result & GPA/CGPA Formula Engine](#11-deep-dive-academic-result--gpacgpa-formula-engine)
12. [Complete API Route Directory](#12-complete-api-route-directory)
13. [Installation, Configuration & Operations Guide](#13-installation-configuration--operations-guide)

---

## 1. Executive Summary & Product Vision

Traditional Higher Education LMS systems suffer from bloated architectures, disconnected attendance workflows, clunky interfaces, and lack of intelligent contextual assistance.

**PAI Class** redefines academic management by combining:
1. **Zero-overhead, micro-MVC Architecture**: Delivers ultra-responsive page loads without heavy framework overhead.
2. **Context-Aware Subject AI (RAG)**: Automatically transforms instructor-uploaded lecture slides and PDFs into an interactive course tutor in both English and Urdu.
3. **Frictionless Swipe Attendance**: Replaces tedious paper-based roll calls with swipe gestures, automated policy warnings, and a student dispute/appeal workflow.
4. **AI-Assisted Grading & Integrity Intelligence**: Extracts text from scanned assignment PDFs via OCR, flags AI-generated submissions, and pre-grades student work against teacher rubrics.
5. **Unified Communication**: Direct 1:1 student-teacher messaging, campus announcements, and support ticketing.

---

## 2. Complete Technology Stack

| Layer | Technology | Description & Role |
| :--- | :--- | :--- |
| **Backend Language** | **PHP 8.3 / 8.4+** | Strict types, native typed properties, lightweight PSR-4 autoloader. |
| **Backend Pattern** | **Custom Micro-MVC** | Minimalist router, controller layer, models, services, and middlewares. |
| **Database Engines** | **SQLite 3 / MongoDB** | Dual-engine persistence layer. SQLite (WAL mode) for single-file, zero-dependency deployment, with MongoDB compatibility. |
| **Frontend Runtime** | **Vanilla ES6+ JavaScript** | SPA hash routing (`#dashboard`, `#attendance`), reactive state management, asynchronous polling, modal rendering. |
| **Design & UI** | **Vanilla CSS3 Tokens** | Modern glassmorphism, responsive flex/grid layouts, micro-animations, WCAG 4.5:1 accessible color contrast. |
| **AI LLM & Embeddings**| **Mistral AI / OpenAI API** | `mistral-small-latest` for chat/grading, `mistral-embed` (1024-dim) for vector RAG, `mistral-ocr-latest` for document scans. |
| **Document Processing**| **Poppler Utils (`pdftotext`)** | Fast text extraction from lecture PDFs, syllabi, and student documents. |
| **Security & Crypto** | **Bcrypt / OpenSSL / CSP** | Password hashing (cost 12), HttpOnly SameSite session cookies, strict CSRF token validation. |

---

## 3. System Architecture & Directory Structure

```
ptut-lms/
├── app/
│   ├── Controllers/            # HTTP Request Handlers
│   │   ├── AdminController.php         # Admin resources, announcements, system overview
│   │   ├── AppealController.php        # Attendance dispute appeal workflow
│   │   ├── AssignmentController.php    # Assignment CRUD, attachments, weightage
│   │   ├── AssistantController.php     # Global AI copilot query endpoint
│   │   ├── AttendanceController.php    # Roll-call sessions, swipe marking, draft/publish
│   │   ├── AuthController.php          # Session start, login, logout, password recovery
│   │   ├── ChatController.php          # 1:1 Direct student-teacher messaging
│   │   ├── DashboardController.php     # Role-aware statistics & metrics
│   │   ├── GradingController.php       # Assignment submission grading & AI review
│   │   ├── NotificationController.php  # Notifications & user contacts
│   │   ├── ProfileController.php       # User profiles & password change
│   │   ├── QuizController.php          # Quiz builder, questions, student attempts
│   │   ├── RagController.php           # RAG document indexing & course tutor chat
│   │   ├── ResultController.php        # Result entry, component grading, GPA calculation
│   │   ├── SettingsController.php      # University metadata & attendance thresholds
│   │   ├── SubmissionController.php    # Student assignment submissions
│   │   ├── TicketController.php        # Helpdesk support ticketing
│   │   ├── UploadController.php        # Secure multi-format file uploads
│   │   ├── UserManagementController.php# CRUD for users, AI CSV import/export
│   │   └── WarningController.php       # Low-attendance warning triggers
│   ├── Core/                   # Foundation Framework
│   │   ├── Database.php        # Database abstraction layer (SQLite / MongoDB)
│   │   ├── Logger.php          # Application error & audit logging
│   │   ├── Request.php         # HTTP request encapsulation & input sanitization
│   │   ├── Response.php        # JSON & file response formatting
│   │   ├── Router.php          # Dynamic URI regex routing & middleware pipeline
│   │   └── Session.php         # Encrypted session handler & CSRF guard
│   ├── Middleware/             # Request Interceptors
│   │   ├── AuthMiddleware.php  # Login enforcement
│   │   ├── CsrfMiddleware.php  # CSRF token validation on POST/PUT/DELETE
│   │   └── RoleMiddleware.php  # Role-Based Access Control (Admin/Teacher/Student)
│   ├── Models/                 # Data Access Objects & Schema Entities
│   │   ├── Announcement.php, Assignment.php, Attendance.php, Course.php,
│   │   ├── Department.php, Enrollment.php, Message.php, Notification.php,
│   │   ├── Program.php, Result.php, Submission.php, Ticket.php, User.php, etc.
│   │   └── Model.php           # Base Active-Record / Data Mapper model
│   └── Services/               # Domain Business Logic
│       ├── AI/                 # AI client, OCR engine, AI detector, embedding provider
│       ├── Attendance/         # Attendance appeal service
│       ├── Copilot/            # Teacher & Student AI copilot logic
│       ├── Grading/            # Assignment pre-grader & integrity checker
│       ├── Quiz/               # AI quiz generator & grading engine
│       ├── RAG/                # Text extractors, chunkers, lexical/vector retrievers
│       ├── AttendanceWarningService.php # Policy alert generator
│       └── StatsService.php    # Institutional metric aggregators
├── config/
│   ├── config.php              # Global configuration & environment loader
│   └── routes.php              # RESTful API route definitions
├── database/
│   └── seed.php                # Database initialisation & comprehensive demo data seeder
├── public/                     # Web Server Document Root
│   ├── index.php               # Front controller & static file handler
│   ├── landing.php             # Public homepage & feature showcase
│   ├── login.php               # Unified login interface
│   ├── how-to-use.php          # Interactive user guide
│   ├── forgot-password.php     # Password reset request
│   ├── reset-password.php      # Password reset confirmation
│   ├── admin/index.php         # Admin Single Page Application entry
│   ├── teacher/index.php       # Teacher Single Page Application entry
│   ├── student/index.php       # Student Single Page Application entry
│   └── assets/                 # CSS stylesheets, JS modules, icons, logos
└── storage/
    ├── database/ptut.sqlite    # SQLite database file (WAL mode)
    ├── logs/                   # System error and audit trail logs
    ├── sessions/               # Secure server-side session files
    └── uploads/                # Protected course documents, submissions, avatars
```

---

## 4. Security, Authentication & Role-Based Access (RBAC)

### 4.1 Authentication Engine
- **Password Security**: Passwords are saved with PHP `password_hash()` utilizing the **Bcrypt** algorithm (cost factor 12).
- **Session Protection**: Sessions feature `HttpOnly`, `SameSite=Lax`, and strict cookie hijacking prevention with regenerative IDs on authentication state change.
- **Brute-Force Shield**: Prevents credential stuffing by tracking failed login attempts per IP and locking accounts after 5 sequential failures for 15 minutes.
- **Password Recovery**: Secure, cryptographically random reset tokens with a 30-minute time-to-live (TTL).

### 4.2 Role-Based Access Control (RBAC) Matrix

```mermaid
graph TD
    User([User Request]) --> Router{Auth & Role Guard}
    Router -->|Role: admin| AdminOnly[Admin Endpoints & UI]
    Router -->|Role: teacher| TeacherOnly[Teacher Endpoints & UI]
    Router -->|Role: student| StudentOnly[Student Endpoints & UI]
    Router -->|Unauthenticated| LoginRedirect[Redirect to /login]
```

| Capability / Resource | Administrator | Teacher | Student |
| :--- | :---: | :---: | :---: |
| **University Settings & Departments** | ✅ Full Access | ❌ Forbidden | ❌ Forbidden |
| **Degree Programs & Course Catalogs** | ✅ Full Access | ❌ Forbidden | ❌ Forbidden |
| **User Management & AI CSV Import** | ✅ Full Access | ❌ Forbidden | ❌ Forbidden |
| **Campus Broadcast Announcements** | ✅ Full Access | ❌ Read Only | ❌ Read Only |
| **Take Attendance & Modify Records** | ❌ Audit View | ✅ Full Access | ❌ Forbidden |
| **File Attendance Appeal** | ❌ Forbidden | ❌ Review Only | ✅ Full Access |
| **Resolve Attendance Appeal** | ❌ Audit View | ✅ Full Access | ❌ Forbidden |
| **Upload Lecture Slides & Index RAG** | ✅ Override | ✅ Full Access | ❌ Forbidden |
| **Query Subject AI Tutor** | ❌ Forbidden | ❌ Forbidden | ✅ Full Access |
| **Create Assignments & Build Quizzes**| ❌ Forbidden | ✅ Full Access | ❌ Forbidden |
| **Submit Assignments & Attempt Quizzes**| ❌ Forbidden | ❌ Forbidden | ✅ Full Access |
| **AI Pre-Grading & Authenticity Checks**| ❌ Forbidden | ✅ Full Access | ❌ Forbidden |
| **Gradebook Entry & GPA Publishing** | ❌ Audit View | ✅ Full Access | ❌ Read Only (Own) |
| **1:1 Direct Messaging** | ❌ System View | ✅ With Students| ✅ With Teachers |
| **Support Helpdesk Tickets** | ✅ Manage/Close| ❌ Forbidden | ✅ Submit/Track |

### 4.3 CSRF & Upload Hardening
- **CSRF Tokens**: Every state-altering HTTP request (`POST`, `PUT`, `DELETE`) requires a valid CSRF token matched against the user's active session.
- **Upload Inspection**: Files are validated against a strict MIME whitelist (PDF, DOCX, PPTX, JPG, PNG, WEBP). Files are stored outside direct web execution paths and served exclusively via the protected `/uploads/` stream controller with access controls.

---

## 5. Public Web Pages & Onboarding

### 5.1 Landing Page (`/` or `/landing`)
- **Modern Hero Section**: Highlights the mission of PTUT's AI-native education management platform.
- **Interactive Role Feature Switcher**: Showcases the value proposition for Students, Teachers, and Administrators with animated UI previews.
- **Live Statistics Banner**: Displays real-time counts of active students, verified instructors, managed courses, and processed AI interactions.
- **Direct Navigation**: Fast links to the Login Portal and the Interactive User Guide.

### 5.2 User Onboarding & Interactive Guide (`/how-to-use`)
- **Step-by-Step Interactive Walkthrough**: Role-specific tabbed guides (Student, Teacher, Admin) detailing initial setup, navigation, and key daily actions.
- **Feature Spotlights**: Visual breakdowns of the Subject AI Tutor, Swipe Attendance, and AI Pre-Grading.
- **Troubleshooting & FAQ**: Common questions regarding credentials, attendance thresholds, and file upload formats.

### 5.3 Authentication Portal (`/login`)
- **Role Tabs**: Quick-switch tabs for Student, Teacher, and Administrator.
- **Demo Autofill**: Helper buttons that populate demo credentials for testing with a single click.
- **Security Check**: Dynamic error messages for rate limits, lockouts, or invalid credentials.

### 5.4 Password Recovery (`/forgot-password` & `/reset-password`)
- Generates secure, temporary reset links sent to verified institutional email addresses.
- Validates token validity, enforces strong password constraints (minimum length, mixed case, numbers), and invalidates used tokens immediately upon completion.

---

## 6. Administrator Portal (`/admin`)

```
┌────────────────────────────────────────────────────────────────────────┐
│  PAI Class — Administrator Command Center                       Admin  │
├──────────────┬──────────────┬──────────────┬───────────────────────────┤
│ 🧑‍🎓 Students │ 👩‍🏫 Faculty  │ 🏛️ Depts     │ 📚 Courses                │
│    199       │     9        │     6        │    16                     │
└──────────────┴──────────────┴──────────────┴───────────────────────────┘
```

### 6.1 Executive Dashboard & Campus KPI Analytics
- **Live Campus KPI Cards**: Real-time aggregated metric totals for enrolled students, active faculty, academic departments, and registered courses.
- **Attendance Risk Watchlist**: Identifies students with attendance falling below the institutional minimum (< 70% / 75%) across all cohorts.
- **Institutional Audit Log**: Chronological trail of administrative actions (account creations, syllabus updates, announcements broadcast).

### 6.2 Department Management (`#departments`)
- **Department Creation**: Add departments with Department Name, Department Code (e.g., `AI`, `CS`, `EE`), Head of Department (HOD), and Academic Description.
- **Editing & Deletion**: Update department leadership or remove obsolete academic departments.

### 6.3 Degree Programs Management (`#programs`)
- **Program Configuration**: Define degree programs associated with parent departments (e.g., *Bachelor of Science in Artificial Intelligence* - `BSAI`).
- **Curriculum Duration**: Configure program duration in years and total academic semesters (e.g., 4 Years, 8 Semesters).

### 6.4 Course Catalog & Curriculum Management (`#courses`)
- **Course Creation & Allocation**: Create course offerings with Course Code (e.g., `CS101`), Title, Credit Hours, Target Semester, Department, and Program.
- **Instructor Assignment**: Assign faculty members to courses.
- **Student Enrollment Center**: Bulk or individually enroll students into relevant semester courses.

### 6.5 Student Directory & Smart AI Bulk CSV Importer (`#students`)
- **Student Directory Table**: Searchable, filterable list of all enrolled students with Roll Number, Name, Program, Semester, Status, and Email.
- **Individual Student CRUD**: Create, edit profile information, change status (active/suspended), or reset credentials.
- **Smart AI CSV Importer**:
  - **Fuzzy Header Mapping**: Intelligently detects diverse CSV column headers (e.g., `Student Name`, `Full Name`, `Roll No`, `Reg Number`, `Email Address`).
  - **Validation & Pre-Flight Review**: Validates row data before database ingestion, highlighting duplicate roll numbers or invalid emails.
  - **Automated Account Provisioning**: Generates student accounts, assigns default passwords, and links students to programs in bulk.

### 6.6 Faculty & Teacher Directory Management (`#teachers`)
- **Teacher Directory**: Comprehensive registry of faculty members, employee IDs, designated departments, assigned courses, and contact information.
- **Faculty Onboarding**: Add new instructors, assign teaching loads, and manage account statuses.

### 6.7 Campus Broadcast Announcements (`#announcements`)
- **Global Broadcast Tool**: Create campus-wide announcements visible on Student and Teacher dashboards.
- **Priority Categorization**: Tag notices as `Urgent`, `Academic`, `General`, or `Event`.
- **Target Audience Filtering**: Broadcast to all roles, students only, or faculty only.

### 6.8 Helpdesk & Support Ticketing (`#tickets`)
- **Institutional Support Queue**: Review and manage support tickets submitted by students.
- **Ticket Lifecycle**: Filter by status (`Open`, `In Progress`, `Resolved`, `Closed`) and priority (`Low`, `Medium`, `High`, `Critical`).
- **Staff Resolution Notes**: Post official administrative replies and resolve issues directly in the portal.

### 6.9 Executive AI Assistant
- **Natural Language Administrative Copilot**: Query campus-wide statistics, attendance summaries, department student counts, and course rosters using natural language.
- **Data Insights Generator**: Provides instant summaries of at-risk students, faculty workload distribution, and enrollment trends.

### 6.10 University Settings & Custom Branding (`#settings`)
- **Institution Identity**: Customize University Name, Portal Title, Campus Address, and Official Contact Email.
- **Attendance Policy Thresholds**: Set institutional warning thresholds (e.g., 70% or 75%) that drive automated alert triggers.
- **Maintenance Controls**: View system database status, disk usage, and session health.

---

## 7. Teacher Portal (`/teacher`)

```
┌─────────────────────────────────────────────────────────────┐
│  PAI Class — Teacher Portal                     Dr. Raza 👩‍🏫│
├─────────────────────────────────────────────────────────────┤
│  📚 Active Courses: 3    │  ⏳ Pending Submissions: 12      │
│  📅 Today's Classes: 2   │  ⚠️ Attendance Appeals: 1        │
└─────────────────────────────────────────────────────────────┘
```

### 7.1 Teacher Dashboard & Urgent Action Center
- **Urgent Action Center**: Immediate alert cards highlighting pending attendance appeals, ungraded assignment submissions, and upcoming deadlines.
- **Course Quick Access**: Fast jump cards to allocated courses with enrolled student counters and attendance averages.

### 7.2 My Allocated Courses & Syllabus Hub (`#courses`)
- **Subject Overview**: Displays courses specifically assigned to the logged-in instructor.
- **Course Syllabus & Unit Planner**: Define week-by-week curriculum topics, course outlines, and learning objectives.
- **Enrolled Student Roster**: View all students enrolled in the class with their current attendance percentages.

### 7.3 Course Resources & Live RAG AI Indexing (`#resources`)
- **Resource Publishing**: Upload lecture slides, lab manuals, syllabi, reading packets, and notes (PDF, PPTX, DOCX, TXT).
- **Automated RAG Indexing Pipeline**:
  - Text extraction occurs in real time via Poppler `pdftotext` and Mistral OCR for scans.
  - Generates semantic chunks and calculates vector embeddings.
  - Updates the **Subject AI Tutor**, making the newly uploaded content immediately searchable by enrolled students.
- **Resource Management**: Download, update, or remove existing course materials.

### 7.4 Smart Attendance System (Swipe & 1-Tap Touch) (`#attendance`)
- **Swipe-Based Roll Call Interface**:
  - **Swipe Right / Press [1]**: Mark **Present** (✓)
  - **Swipe Left / Press [2]**: Mark **Absent** (✗)
  - **Swipe Up / Press [3]**: Mark **Leave** (🌴)
- **Batch Quick Actions**: "Mark All Present" button for rapid roll calling.
- **Draft & Final Submit Flow**:
  - **Save Draft**: Saves session state locally without impacting official student percentages.
  - **Submit Attendance**: Finalizes the session, recalculates overall student percentages, and triggers automated low-attendance warnings if applicable.
- **Historical Session Browser**: Review, inspect, and adjust past attendance sessions with full audit trails.

### 7.5 Attendance Appeals Resolution Center (`#appeals`)
- **Dispute Review Queue**: View attendance appeals filed by students claiming wrongful absence.
- **Evidence Verification**: Inspect student-submitted notes, medical certificates, and official university leave slips.
- **Approve / Reject Action**:
  - **Approve**: Automatically updates the specific attendance session record from *Absent* to *Present* or *Leave*, recalculating the student's attendance percentage instantly.
  - **Reject**: Closes the dispute with an explanatory note to the student.

### 7.6 Assignment Creation & Management (`#assignments`)
- **Assignment Builder**: Set Title, Course, Due Date, Total Marks, Weightage Percentage, and detailed Instructions.
- **File Attachments**: Attach reference problem sheets, starter code archives, or guidelines.
- **Submission Tracking**: Real-time counters showing total submissions, on-time submissions, late submissions, and graded status.

### 7.7 AI-Assisted Submission Grading & OCR Verification (`#grading`)
- **AI Pre-Grading Engine**:
  - Automatically runs OCR on student PDF uploads.
  - Evaluates student answers against the instructor's rubric and assignment criteria.
  - Generates suggested marks, strength summaries, and constructive improvement feedback.
- **Integrity & Authenticity Inspection**:
  - **AI Probability Score**: Analyzes student text for patterns indicative of AI-generated content (ChatGPT, etc.).
  - **Similarity Checks**: Flags high lexical overlap with other submissions or reference keys.
- **Teacher Review & Release**: Teachers inspect the AI's pre-grade, adjust marks or feedback, and click **Approve & Release** to publish the score to the student.

### 7.8 AI Quiz Builder & Question Canvas (`#quizzes`)
- **Automated AI Quiz Generation**: Select a course topic or resource to automatically generate balanced quizzes with Multiple Choice Questions (MCQs), True/False, and Short Answer questions.
- **Manual Question Editor**: Customise question prompts, options, correct keys, explanation notes, and mark allocations.
- **Quiz Scheduling**: Set start times, expiry deadlines, and time limits in minutes.

### 7.9 Academic Results Entry & Gradebook Publishing (`#results`)
- **Component-Based Grading**: Enter marks for distinct academic components:
  - *Midterm Exam*
  - *Final Exam*
  - *Lab / Practical Work*
  - *Assignments Aggregate*
  - *Quizzes Aggregate*
- **Live Formula Calculations**: Automatically calculates total percentage, letter grade (A, B+, B, C, F), and Grade Point (4.00 scale).
- **Publish / Unpublish Controls**: Keep grades hidden in draft mode during marking; publish to students once approved by the department.

### 7.10 Direct Student Messaging (`#chat`)
- **1:1 Communication**: Real-time chat channel with enrolled students for office hours, coursework clarification, and project guidance.
- **Unread Message Indicators**: Visual counter badges on student conversation threads.

### 7.11 Teacher Executive Copilot
- **Classroom AI Assistant**: Instructors can query class trends ("Which students failed the last assignment?", "List students with attendance below 75%", "Draft an announcement about tomorrow's lab").

---

## 8. Student Portal (`/student`)

```
┌─────────────────────────────────────────────────────────────┐
│  PAI Class — Student Portal                   Tayyab Aslam 🧑‍🎓│
├──────────────┬──────────────┬──────────────┬────────────────┤
│ 📅 Attendance│ 📝 Deadlines │ 🎓 CGPA      │ 📚 Enrolled    │
│    86.4%     │  2 Pending   │    3.65      │   5 Courses    │
└──────────────┴──────────────┴──────────────┴────────────────┘
```

### 8.1 Academic Health Dashboard & Attendance Gauges
- **Overall Attendance Gauge**: Visual progress ring illustrating institutional attendance compliance (target: >= 75%).
- **Upcoming Deadlines Tracker**: Live countdown to pending assignments and scheduled quizzes.
- **Recent Grades Feed**: Instant notification of newly published assignment scores and exam results.
- **Campus Announcements Feed**: Prominent display of urgent university broadcasts.

### 8.2 My Enrolled Subjects Hub (`#subjects`)
- **Course Grid**: Displays all registered subjects for the active semester with course code, instructor name, and credit hours.
- **Subject Hub View**:
  - **Syllabus & Units**: Access course outlines and weekly lecture schedules.
  - **Resource Downloads**: 1-click download of lecture PDFs, slides, and handouts.
  - **Instructor Contact**: Teacher office hours and direct messaging link.

### 8.3 Subject AI Tutor (Bilingual RAG Chatbot)
- **Course-Grounded RAG Assistant**: A dedicated AI tutor for each subject, grounded strictly in the instructor's uploaded lecture materials.
- **Bilingual Understanding**: Ask questions in **English** or **Urdu** (`اردو`) and receive structured answers citing specific slide numbers and lecture documents.
- **Teacher Escalation Workflow**: If the AI cannot locate the answer in the uploaded material with high confidence, it offers a "Ask My Teacher" button, pre-populating an editable inquiry sent directly to the instructor's chat.

### 8.4 Attendance Tracking & Low-Attendance Alerts (`#attendance`)
- **Per-Course Attendance Breakdown**: View attendance percentage, total classes conducted, classes attended, and classes missed.
- **Session History**: Detailed session log showing date, topic, and status (*Present*, *Absent*, *Leave*).
- **Automated Warning Banners**: Visual alert badges if attendance drops below the 75% threshold, warning students of potential exam debarment.

### 8.5 Attendance Appeal Submission
- **File a Dispute**: If marked absent unfairly, students can click **Appeal** on any missed session.
- **Supporting Proof Attachment**: Upload medical certificates, university event letters, or transport slips with an explanatory statement.
- **Live Status Tracking**: Track appeal status (*Pending Review*, *Approved*, *Rejected*) with instructor feedback.

### 8.6 Assignment Submissions & History (`#assignments`)
- **Assignment Detail View**: Read instructions, view total marks, and download reference files.
- **File Upload Submission**: Upload completed assignment solutions (PDF, DOCX, ZIP, etc.).
- **Grading & Feedback View**: Once graded, view earned marks, instructor feedback, AI pre-grade analysis, and rubric breakdown.

### 8.7 Interactive Timed Quiz Canvas (`#quizzes`)
- **Online Quiz Engine**: Take scheduled quizzes in a distraction-free interface.
- **Live Countdown Timer**: Visual timer alerting students to remaining time, with automated submission upon expiry.
- **Instant Result Feedback**: Displays scored results and question-by-question answer reviews (if enabled by instructor).

### 8.8 Academic Transcripts, GPA & Results Breakdown (`#results`)
- **Semester Grade Report**: View published scores for Midterm, Final, Lab, Assignments, and Quizzes.
- **GPA / CGPA Computation**: View calculated Semester GPA and Cumulative CGPA on a standard 4.00 scale.
- **Official Transcript View**: Clean, printable summary of completed courses, earned credits, and final letter grades.

### 8.9 Teacher Direct Messaging (`#chat`)
- **Direct Chat**: Message course instructors directly for academic support and project questions.

### 8.10 Helpdesk Support Ticket Submission (`#tickets`)
- **Submit Inquiries**: Open helpdesk tickets for IT issues, fee inquiries, enrollment corrections, or general campus concerns.
- **Track Resolutions**: Receive administrative responses and track ticket lifecycle through to resolution.

### 8.11 24/7 Student AI Copilot
- **Personal Academic Assistant**: Students can query their overall timetable, upcoming deadlines ("What homework is due this week?"), attendance status ("Which classes am I at risk in?"), and study planning tips.

---

## 9. Deep Dive: AI, RAG & Document Processing Engine

```mermaid
flowchart TD
    Doc[Teacher Uploads PDF / PPTX] --> Extract[Text Extraction / OCR]
    Extract --> Chunk[Semantic Chunker 512 tokens]
    Chunk --> Embed[Mistral Vector Embeddings 1024-dim]
    Embed --> Store[(Knowledge Store / Vectors)]
    
    Student[Student Query] --> Ret{Hybrid Retrieval}
    Store --> Ret
    BM25[BM25 Lexical Keyword Search] --> Ret
    Ret --> Context[Fused Relevant Passages + Citations]
    Context --> LLM[LLM Synthesis Mistral-Small]
    LLM --> Answer[Structured Answer with Slide Reference]
```

### 9.1 Document Ingestion & Text Extraction
1. **Direct Digital Documents**: Handled via Poppler `pdftotext` (PDF) and native XML parsers (DOCX, PPTX), preserving heading hierarchies and page markers.
2. **Scanned Images & Documents**: Processed through **Mistral OCR** (`mistral-ocr-latest`), converting image-based notes and handwritten forms into markdown text.

### 9.2 Semantic Chunking & Urdu Normalization
- **Chunk Sizing**: Fixed 512-token chunks with 50-token overlap, respecting slide, section, and page boundaries.
- **Urdu Language Normalizer**: Folds Unicode variants of Urdu characters (Yeh `ی/ي`, Heh `ہ/ه`, Kaf `ک/ك`), strips vowel diacritics (Zabar, Zer, Pesh), and unifies Eastern Arabic and Western digits.

### 9.3 Hybrid Retrieval (BM25 + Vector Embeddings)
- **BM25 Lexical Engine**: Evaluates exact term frequencies with an **IDF-coverage gate** to immediately detect and reject out-of-syllabus queries.
- **Dense Vector Search**: Computes 1024-dimensional embeddings via `mistral-embed`, calculating cosine similarity against chunk vectors.
- **Reciprocal Rank Fusion (RRF)**: Fuses lexical and vector results to ensure relevant retrieval even for paraphrased questions.

---

## 10. Deep Dive: Attendance & Warning Pipeline

### 10.1 Percentage Calculation
For any enrolled student in course $C$:

$$\text{Attendance Percentage} = \left( \frac{\text{Sessions Marked Present} + \text{Sessions Marked Leave}}{\text{Total Finalized Sessions}} \right) \times 100$$

### 10.2 Automated Warning Trigger
```mermaid
stateDiagram-v2
    [*] --> SessionSubmitted: Teacher Submits Attendance
    SessionSubmitted --> CalculatePercentages: Recalculate Course %
    CalculatePercentages --> CheckThreshold: Percentage < Threshold (75%)?
    CheckThreshold --> TriggerWarning: Yes
    CheckThreshold --> Compliant: No
    TriggerWarning --> CreateNotification: In-App Notification Sent
    TriggerWarning --> AddWatchlist: Added to Admin/Teacher Risk Watchlist
    TriggerWarning --> EmailLog: Dispatched to Warning Logs
```

---

## 11. Deep Dive: Academic Result & GPA/CGPA Formula Engine

### 11.1 Component Marks Weighted Sum
$$\text{Total Weighted Score} = \sum (\text{Component Score} \times \text{Weightage})$$

### 11.2 Standard Grading Scale Matrix

| Percentage Range | Letter Grade | Grade Point (GP) | Remarks |
| :---: | :---: | :---: | :--- |
| **85% – 100%** | **A** | **4.00** | Exceptional |
| **80% – 84%** | **A-** | **3.67** | Excellent |
| **75% – 79%** | **B+** | **3.33** | Very Good |
| **70% – 74%** | **B** | **3.00** | Good |
| **65% – 69%** | **B-** | **2.67** | Above Average |
| **60% – 64%** | **C+** | **2.33** | Average |
| **55% – 59%** | **C** | **2.00** | Satisfactory |
| **50% – 54%** | **D** | **1.00** | Minimum Pass |
| **0% – 49%** | **F** | **0.00** | Fail |

### 11.3 Semester GPA and CGPA Formula
$$\text{Semester GPA} = \frac{\sum (\text{Course Grade Point} \times \text{Credit Hours})}{\sum \text{Total Credit Hours}}$$

$$\text{Cumulative CGPA} = \frac{\sum_{\text{all terms}} (\text{Grade Point} \times \text{Credit Hours})}{\sum_{\text{all terms}} \text{Credit Hours}}$$

---

## 12. Complete API Route Directory

### 12.1 Authentication & Profile
- `POST /api/auth/login` — User authentication & session generation
- `POST /api/auth/logout` — Terminate session & clear cookies
- `GET  /api/auth/me` — Retrieve active authenticated user session
- `POST /api/auth/forgot-password` — Dispatch password reset token
- `POST /api/auth/reset-password` — Finalize password reset
- `GET  /api/profile` — Fetch user profile details
- `POST /api/profile` — Update phone, address, avatar, or password

### 12.2 Dashboard & Statistics
- `GET  /api/dashboard` — Role-aware dashboard KPI metrics and activity feeds
- `GET  /api/admin/stats` — Campus-wide institutional analytics

### 12.3 Academic Structure & Administration
- `GET  /api/admin/departments` — List all academic departments
- `POST /api/admin/departments` — Create new department
- `PUT  /api/admin/departments/{id}` — Update department details
- `DELETE /api/admin/departments/{id}` — Delete department
- `GET  /api/admin/programs` — List degree programs
- `POST /api/admin/programs` — Create new degree program
- `GET  /api/courses` — List courses (filtered by user role)
- `POST /api/courses` — Create new course offering
- `GET  /api/admin/users` — Search, filter, and paginate user accounts
- `POST /api/admin/users` — Create individual user account
- `POST /api/admin/users/import-csv` — Smart AI CSV bulk user import

### 12.4 Attendance & Appeals
- `GET  /api/attendance/sessions` — Fetch course attendance session history
- `POST /api/attendance/sessions` — Record new attendance roll-call (Draft/Final)
- `GET  /api/attendance/student/{id}` — Fetch student attendance breakdown
- `POST /api/appeals` — Submit an attendance dispute appeal with evidence
- `GET  /api/appeals` — List pending appeals (teacher/student view)
- `POST /api/appeals/{id}/resolve` — Approve or reject an attendance appeal

### 12.5 RAG Knowledge Base & AI Chat
- `POST /api/rag/upload` — Upload and index course document into RAG
- `POST /api/rag/chat` — Query Subject AI Tutor with course context
- `POST /api/assistant/ask` — Query General System/Role AI Copilot

### 12.6 Assignments, Grading & Quizzes
- `GET  /api/assignments` — List course assignments
- `POST /api/assignments` — Create new course assignment
- `POST /api/submissions` — Submit assignment solution file
- `GET  /api/submissions/{id}/pregrade` — Run AI Pre-Grading & Integrity Check
- `POST /api/submissions/{id}/grade` — Finalize and release grade to student
- `GET  /api/quizzes` — List active and upcoming quizzes
- `POST /api/quizzes` — Create/Generate quiz via AI
- `POST /api/quizzes/{id}/submit` — Submit quiz answers for scoring

### 12.7 Results & Transcripts
- `GET  /api/results` — Fetch student gradebook results
- `POST /api/results` — Save/Update component scores
- `POST /api/results/publish` — Publish course grades to student transcripts

### 12.8 Communications & Support
- `GET  /api/chat/messages` — Fetch 1:1 conversation thread
- `POST /api/chat/messages` — Send direct message
- `GET  /api/notifications` — Fetch in-app notifications
- `POST /api/notifications/read` — Mark notification as read
- `GET  /api/announcements` — List campus broadcasts
- `POST /api/announcements` — Broadcast new announcement
- `GET  /api/tickets` — List support tickets
- `POST /api/tickets` — Open new support ticket
- `POST /api/tickets/{id}/reply` — Post staff resolution response

---

## 13. Installation, Configuration & Operations Guide

### 13.1 Server Prerequisites
- **PHP**: PHP 8.3 or PHP 8.4+ with extensions: `pdo_sqlite`, `intl`, `mbstring`, `curl`, `openssl`, `fileinfo` (and optionally `mongodb`).
- **Poppler Utils**: Required for PDF text extraction (`pdftotext`).
  - *Windows*: Pre-bundled or install via Chocolatey/Scoop: `choco install poppler`
  - *Ubuntu/Debian*: `sudo apt install poppler-utils`
  - *RHEL/Fedora*: `sudo dnf install poppler-utils`

### 13.2 Environment Configuration (`.env`)
Create a `.env` file in the project root:

```ini
APP_ENV=development
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

# Database Selection: sqlite (default, zero setup) or mongodb
DB_DRIVER=sqlite
DB_SQLITE_PATH=storage/database/ptut.sqlite

# Mistral AI API Configuration
MISTRAL_API_KEY=your_mistral_api_key_here
AI_CHAT_BASE_URL=https://api.mistral.ai/v1
AI_CHAT_API_KEY=your_mistral_api_key_here
AI_CHAT_MODEL=mistral-small-latest

# Embeddings & OCR Configuration
AI_EMBED_BASE_URL=https://api.mistral.ai/v1
AI_EMBED_API_KEY=your_mistral_api_key_here
AI_EMBED_MODEL=mistral-embed
AI_OCR_ENABLED=true
AI_OCR_BASE_URL=https://api.mistral.ai/v1
AI_OCR_API_KEY=your_mistral_api_key_here
AI_OCR_MODEL=mistral-ocr-latest
```

### 13.3 Database Seeding & Setup
Run the database seeder to initialize tables, indexes, and full demo data:

```bash
php database/seed.php
```

### 13.4 Running the Application
Start the built-in development server:

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Access the application in your browser at: **`http://127.0.0.1:8000`**

### 13.5 Default Demo Credentials

| Role | Email Address | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@ptut.edu.pk` | `Admin@123` |
| **Teacher** | `ahmed.raza@ptut.edu.pk` | `Teacher@123` |
| **Student** | `tayyab.aslam@student.ptut.edu.pk` | `Student@123` |

---

*PAI Class — Punjab Tianjin University of Technology Learning Management System.*

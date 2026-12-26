# Complete Technical Audit & Teacher Presentation Guide
## Project: PAI Class (PTUT LMS & Academic Operating System)

---

## 📑 Table of Contents

1. [Project Overview](#1-project-overview)
2. [Technology Stack](#2-technology-stack)
3. [Complete Folder & File Structure](#3-complete-folder--file-structure)
4. [Frontend Architecture](#4-frontend-architecture)
5. [Backend Architecture](#5-backend-architecture)
6. [Database (Deep Technical Breakdown)](#6-database-deep-technical-breakdown)
7. [Data Flow (5 End-to-End Traced Features)](#7-data-flow-5-end-to-end-traced-features)
8. [Authentication & Security](#8-authentication--security)
9. [AI Features Deep Dive](#9-ai-features-deep-dive)
10. [RAG, Embeddings & Vector Search (Step-by-Step)](#10-rag-embeddings--vector-search-step-by-step)
11. [Complete RESTful API Directory](#11-complete-restful-api-directory)
12. [Packages & Dependencies](#12-packages--dependencies)
13. [Configuration & Environment Variables](#13-configuration--environment-variables)
14. [Error Handling & Resilience](#14-error-handling--resilience)
15. [Complete Architecture Diagram](#15-complete-architecture-diagram)
16. [Important Code Explanation (Top 15 Files)](#16-important-code-explanation-top-15-files)
17. [Teacher Presentation Preparation (40 Questions & Answers)](#17-teacher-presentation-preparation-40-questions--answers)
18. ["Why Did You Use This?" Design Decisions](#18-why-did-you-use-this-design-decisions)
19. [Project Limitations & Honest Weaknesses](#19-project-limitations--honest-weaknesses)
20. [Final "Teach Me My Project" Summary & Presentation Scripts](#20-final-teach-me-my-project-summary--presentation-scripts)
21. [RED FLAGS / Things You Should NOT Claim in Your Presentation](#21-red-flags--things-you-should-not-claim-in-your-presentation)

---

## 1. Project Overview

### What this project does
**PAI Class** is an AI-native Learning Management System (LMS) and Academic Operating System designed specifically for university education (Punjab Tianjin University of Technology). It handles everything a university needs daily: taking attendance, submitting assignments, conducting online quizzes, grading, managing degree programs and student enrollments, campus announcements, and support tickets.

What makes it unique compared to traditional LMS platforms (like Moodle or Canvas) is its **deep, built-in Artificial Intelligence (AI)**:
- It transforms lecture slides and notes into an **AI Subject Tutor** that answers student questions in English and Urdu, citing exact slides.
- It includes a **mobile-first Swipe Attendance** system with touch gestures and student absence appeals.
- It provides **AI Pre-Grading** and **Academic Integrity Analysis** (checking student-to-student similarity and AI-generated text likelihood).
- It gives teachers and students **AI Copilots** to query attendance risks, deadlines, and grade statistics using natural language.

### Main Purpose
To solve the biggest pain points in university administration:
1. **Teacher Administrative Burden**: Eliminates manual paper roll calls, repetitive grading, and manual quiz creation.
2. **Student Learning Gaps**: Gives students a 24/7 personal tutor strictly grounded in their instructor's uploaded slides, preventing hallucinations.
3. **Institutional Visibility**: Provides administrators and department heads with real-time analytics on attendance compliance and at-risk students before exams.

### Main Features by Role
- **For Students (`/student`)**:
  - Academic Health Dashboard (attendance percentage gauge, countdown to deadlines, CGPA).
  - Enrolled Courses Hub with lecture slide downloads.
  - **Subject AI Tutor**: Grounded lecture assistant with slide citations in English & Urdu.
  - Attendance Tracking with low-attendance warnings (< 75%).
  - **Attendance Appeals**: Dispute an absence with uploaded medical/official evidence.
  - Assignment Submissions with feedback viewing.
  - **Interactive Timed Quiz Canvas** with automatic grading.
  - Academic Results & Transcripts breakdown (Midterm, Final, Lab, GPA).
  - 1:1 Direct Teacher Messaging and Support Helpdesk Ticketing.
  - **Student AI Copilot**: Ask about upcoming deadlines, attendance risk, and timetables.

- **For Teachers (`/teacher`)**:
  - Urgent Action Center (pending grading, attendance appeals, today's classes).
  - Course Management & Syllabus Publishing.
  - Course Resource Publishing with **Automated AI RAG Vector Indexing**.
  - **Swipe Attendance**: Swipe Right for Present, Swipe Left for Absent, Swipe Up for Leave.
  - Attendance Appeals Resolution Center.
  - Assignment Creation with file attachments and rubrics.
  - **AI Pre-Grading Queue (Human-in-the-Loop)** with OCR and Integrity Checking.
  - **AI Quiz Question Generator** (creates MCQs, True/False, and Short Answers from slides).
  - Component-Based Gradebook Entry & GPA Publishing.
  - 1:1 Direct Student Messaging and **Teacher Executive Copilot**.

- **For Administrators (`/admin`)**:
  - Executive Dashboard with institutional KPIs and Attendance Watchlist.
  - Department, Degree Program, and Curriculum Management.
  - Student & Teacher Directory Management.
  - **Smart AI Bulk CSV Importer** with fuzzy column matching.
  - Campus-wide Broadcast Announcements with audience targeting.
  - Institutional Support Helpdesk Ticket Resolution.
  - University Branding and Attendance Policy Threshold configuration.

### Overall Architecture
The project follows a **Custom Micro-MVC (Model-View-Controller)** pattern with a **Single Page Application (SPA)** frontend:
1. **Frontend**: Pure Vanilla HTML5, CSS3, and JavaScript (ES6+). No npm build step, React, or Vue. Routes are handled via URL hashes (e.g., `#dashboard`, `#attendance`).
2. **Backend**: Pure Native PHP 8.4+ structured with clean OOP classes (Controllers, Models, Services, Middlewares, Core framework).
3. **Database**: **SQLite 3** via PHP PDO (stored in a single file `storage/database/ptut.sqlite` with WAL mode enabled). It also contains a database abstraction layer compatible with MongoDB.
4. **AI & RAG Engine**: Mistral AI API (`mistral-small-latest` for chat/grading, `mistral-embed` for 1024-dim vector embeddings, `mistral-ocr-latest` for document scans) and Poppler `pdftotext` for local PDF parsing.

### Why Each Technology Was Used
- **PHP 8.4 (Native Typed PHP)**: Universal availability on university servers, zero-compilation speed, built-in session handling, and sub-millisecond execution without node server overhead.
- **Custom Micro-MVC (No Laravel / No Symfony)**: Eliminates thousands of bloated third-party vendor dependencies, ensuring the app runs instantly and cleanly on any basic web host.
- **Vanilla JavaScript (ES6+)**: Zero build steps (`npm run build` is not required). Files are loaded directly by the browser, making debugging and maintenance straightforward.
- **SQLite (via PDO)**: Single-file database (`ptut.sqlite`) that requires zero database server configuration (no MySQL/PostgreSQL service to install or crash), perfect for local university departmental servers.
- **Mistral AI**: Provides state-of-the-art chat models, native document OCR, and multilingual vector embeddings that natively understand both English and Urdu.
- **Poppler `pdftotext`**: Fast, lightweight Linux/Windows binary utility that extracts plain text and page boundaries from lecture PDFs without needing heavy Python libraries.

---

## 2. Technology Stack

| Technology Category | Exact Technology / Tool | Where It Is Used in Project | Why It Is Needed |
| :--- | :--- | :--- | :--- |
| **Frontend Language** | **Vanilla JavaScript (ES6+)** | `public/assets/js/` (`app.js`, `portal.js`, `teacher.js`, `student.js`, `admin.js`, etc.) | Runs the interactive Single Page Application (SPA), handles hash routing, DOM manipulation, and asynchronous API communication (`fetch`). |
| **Frontend Styling** | **Vanilla CSS3 (Design Tokens)** | `public/assets/css/` (`app.css`, `landing.css`, `login.css`, `how-to-use.css`) | Custom design system using CSS custom properties (variables), glassmorphism, responsive flex/grid layouts, and dark/light themes. |
| **Backend Language** | **PHP 8.4 / 8.3** | `app/`, `config/`, `public/index.php` | Handles HTTP routing, business logic, session security, database operations, and AI API orchestration. |
| **Backend Architecture**| **Custom Micro-MVC** | `app/Controllers/`, `app/Models/`, `app/Services/`, `app/Core/` | Provides clean code separation (Controller handles requests, Service handles logic, Model/Database handles storage). |
| **Active Database** | **SQLite 3 (via PHP PDO)** | `storage/database/ptut.sqlite`, `app/Core/Database.php`, `app/Database/Schema.php` | Zero-configuration file-based relational database running with Write-Ahead Logging (WAL) for concurrent reads/writes. |
| **Secondary DB Layer** | **MongoDB / BSON Driver** | `app/Core/Database.php`, `app/Core/bootstrap.php` (polyfilled) | Code includes compatibility polyfills so the system can transition between SQL and MongoDB document structures. |
| **Authentication** | **PHP Native Sessions & Bcrypt** | `app/Core/Session.php`, `app/Controllers/AuthController.php` | Secure login state via `HttpOnly` and `SameSite=Lax` cookies; passwords hashed with Bcrypt (cost 12). |
| **Security Layer** | **Custom CSRF & RBAC Middleware**| `app/Middleware/CsrfMiddleware.php`, `RoleMiddleware.php`, `AuthMiddleware.php` | Prevents Cross-Site Request Forgery on all POST/PUT/DELETE requests; restricts access strictly by role (`admin`, `teacher`, `student`). |
| **AI LLM Provider** | **Mistral AI API** (`mistral-small-latest`)| `app/Services/AI/Providers/MistralProvider.php`, `AIService.php` | Generates grounded answers for Subject AI Tutor, pre-grades assignments, and powers Teacher/Student Copilots. |
| **Vector Embeddings**| **Mistral Embeddings** (`mistral-embed`)| `app/Services/AI/Providers/MistralEmbeddingProvider.php`, `app/Services/RAG/` | Converts text chunks into 1024-dimensional floating-point vectors for semantic similarity search. |
| **AI Document OCR** | **Mistral OCR** (`mistral-ocr-latest`)| `app/Services/AI/MistralOcr.php` | Extracts text and structure from scanned PDF handouts and handwritten assignment submissions. |
| **Document Processing**| **Poppler Utils (`pdftotext`)** | `app/Services/RAG/TextExtractor.php` | Extracts clean raw text from instructor-uploaded lecture slides and syllabus PDFs. |
| **Text Algorithms** | **BM25 & Shingled Jaccard** | `app/Services/RAG/LexicalRetriever.php`, `app/Services/Grading/IntegrityChecker.php` | BM25 ranks keyword relevance for RAG search; Jaccard n-gram shingling detects peer-to-peer plagiarism. |
| **Build Tools / Bundler**| **None (Zero Build Step)** | Project Root | Browser natively executes standard ES modules and CSS files. No Webpack, Vite, or Babel needed. |

---

## 3. Complete Folder & File Structure

```
ptut-lms/
├── .env                        # Environment variables (DB driver, AI keys, App settings)
├── .env.example                # Template for environment configuration
├── README.md                   # Project overview and quick start guide
├── PAI_CLASS_SYSTEM_DOCUMENTATION.md # Complete system technical documentation
│
├── app/                        # Main backend application source code
│   ├── bootstrap.php           # Initializes environment, error handlers, autoloader, and polyfills
│   │
│   ├── Controllers/            # 20 HTTP Controller classes (Handles incoming HTTP requests)
│   │   ├── AdminController.php         # Departments, programs, courses, announcements, resources
│   │   ├── AppealController.php        # Student attendance dispute creation & teacher decisions
│   │   ├── AssignmentController.php    # Assignment CRUD, file attachments, and submission listing
│   │   ├── AssistantController.php     # Global AI copilot chat endpoints
│   │   ├── AttendanceController.php    # Swipe attendance roll-call, session draft/submit, leave requests
│   │   ├── AuthController.php          # Login, logout, session check (`/me`), password reset
│   │   ├── ChatController.php          # 1:1 Direct messaging, history, unread counters, message polling
│   │   ├── DashboardController.php     # Role-specific KPI metrics and recent activity feeds
│   │   ├── GradingController.php       # AI pre-grading, human review, and integrity verification
│   │   ├── NotificationController.php  # User in-app notifications and contact directory
│   │   ├── ProfileController.php       # Profile updates, password changes, avatar uploads
│   │   ├── QuizController.php          # AI quiz generation, question authoring, student attempts
│   │   ├── RagController.php           # Document indexing, RAG status, and course AI tutor queries
│   │   ├── ResultController.php        # Component marks entry, GPA computation, gradebook publishing
│   │   ├── SettingsController.php      # System branding, attendance thresholds (<75%)
│   │   ├── SubmissionController.php    # Student assignment file uploads and history
│   │   ├── TicketController.php        # Helpdesk support ticketing and admin replies
│   │   ├── UploadController.php        # Secure multi-format file upload handler
│   │   ├── UserManagementController.php# Admin user CRUD, status toggles, AI CSV bulk importer
│   │   └── WarningController.php       # Automated low-attendance warning dispatch
│   │
│   ├── Core/                   # Core Framework Engine
│   │   ├── Connection.php      # Low-level PDO wrapper with connection pooling & transaction helpers
│   │   ├── Database.php        # Unified DataMapper & query builder for SQLite & MongoDB
│   │   ├── Logger.php          # Structured application and error logging
│   │   ├── Request.php         # Encapsulates HTTP method, URI, headers, JSON body, and uploads
│   │   ├── Response.php        # Formats JSON responses, HTTP status codes, and file downloads
│   │   ├── Router.php          # Fast regex-based URI router with middleware pipeline execution
│   │   └── Session.php         # Session lifecycle, regeneration, and CSRF token generation
│   │
│   ├── Database/               # Database Schema & Definitions
│   │   └── Schema.php          # Complete DDL creating all 34 relational tables and indexes
│   │
│   ├── Middleware/             # Request Interceptors
│   │   ├── AuthMiddleware.php  # Verifies active user session
│   │   ├── CsrfMiddleware.php  # Validates CSRF tokens on mutating requests (POST/PUT/DELETE)
│   │   └── RoleMiddleware.php  # Enforces RBAC permissions (Admin, Teacher, Student)
│   │
│   ├── Models/                 # 17 Data Models (Interacts with database tables)
│   │   ├── Model.php           # Abstract base Active-Record / DataMapper model
│   │   ├── User.php            # User authentication, profiles, role properties
│   │   ├── Course.php          # Course metadata, assigned teachers, enrollments
│   │   ├── Attendance.php      # Roll call sheets and student records
│   │   ├── Assignment.php      # Homework details, deadlines, rubrics
│   │   ├── Submission.php      # Student submitted solutions, grades, AI feedback
│   │   └── (Department, Program, Enrollment, Result, Ticket, Chat, Message, etc.)
│   │
│   └── Services/               # Domain Business Logic Services
│       ├── AIService.php       # Top-level AI orchestration service
│       ├── AttendanceWarningService.php # Computes attendance % and triggers policy warnings
│       ├── StatsService.php    # Calculates campus and course analytics
│       ├── TicketService.php   # Helpdesk ticketing business rules
│       ├── EmailTemplateService.php # Formats notification emails and alerts
│       │
│       ├── AI/                 # AI Provider Clients
│       │   ├── AI.php                  # Static AI factory & gateway
│       │   ├── AIDetector.php          # Lexical & burstiness heuristic AI text scoring
│       │   ├── MistralOcr.php          # Document scanning & OCR via Mistral API
│       │   ├── HttpClient.php          # Native cURL HTTP client for external AI APIs
│       │   └── Providers/              # Mistral & OpenAI compatible API connectors
│       │
│       ├── Attendance/         # Attendance Domain Services
│       │   └── AppealService.php       # Manages attendance disputes and decision state machine
│       │
│       ├── Copilot/            # AI Copilot Engines
│       │   ├── ExecutiveCopilot.php    # Teacher analytical query assistant
│       │   └── StudentCopilot.php      # Student schedule, deadline, and attendance assistant
│       │
│       ├── Grading/            # Grading & Integrity Services
│       │   ├── PreGrader.php           # AI rubric evaluation & draft mark generator
│       │   └── IntegrityChecker.php    # Plagiarism shingling and similarity detector
│       │
│       ├── Quiz/               # Quiz Management Services
│       │   ├── QuizGenerator.php       # AI question generator (MCQs, True/False, Short)
│       │   └── QuizService.php         # Quiz attempt lifecycle, timer checks, auto-grading
│       │
│       └── RAG/                # Retrieval-Augmented Generation Engine
│           ├── RagService.php          # Orchestrates retrieval, context assembly, and answering
│           ├── Indexer.php             # Extracts, chunks, embeds, and stores documents
│           ├── Chunker.php             # Splits text into 512-token semantic chunks
│           ├── TextExtractor.php       # Extracts text from PDF, DOCX, PPTX, TXT, MD
│           ├── Tokenizer.php           # Normalizes English & Urdu Unicode text
│           ├── LexicalRetriever.php    # BM25 keyword search engine
│           ├── VectorRetriever.php     # Dense vector cosine similarity search engine
│           ├── HybridRetriever.php     # Reciprocal Rank Fusion (RRF) combining BM25 + Vectors
│           └── RetrieverFactory.php    # Dynamically selects Hybrid or Lexical retrieval
│
├── config/                     # Application Configuration
│   ├── config.php              # Global settings (database, session, uploads, AI model configs)
│   └── routes.php              # Complete RESTful API route registry (maps URLs to Controllers)
│
├── database/                   # Database Seeders
│   └── seed.php                # Database initialization script with realistic university demo data
│
├── public/                     # Public Document Root (Web server points here)
│   ├── index.php               # Front Controller: Routes all HTTP requests through the app
│   ├── landing.php             # Public homepage & feature showcase
│   ├── login.php               # Unified login interface for Admin, Teacher, and Student
│   ├── how-to-use.php          # Interactive user guide and documentation page
│   ├── forgot-password.php     # Password reset request screen
│   ├── reset-password.php      # Password reset confirmation screen
│   │
│   ├── admin/index.php         # Admin Single Page Application entry
│   ├── teacher/index.php       # Teacher Single Page Application entry
│   ├── student/index.php       # Student Single Page Application entry
│   │
│   └── assets/                 # Client Static Assets
│       ├── css/                # Stylesheets (`app.css`, `landing.css`, `login.css`, etc.)
│       └── js/                 # Frontend JavaScript Modules
│           ├── app.js                  # Core frontend framework, API client (`App.api`), toast alerts
│           ├── portal.js               # Shell layout, sidebar navigation, profile dropdown, notifications
│           ├── components.js           # Reusable UI widgets (modals, data tables, confirm dialogs)
│           ├── admin.js                # Admin portal views & CRUD logic (Departments, Users, CSV Import)
│           ├── teacher.js              # Teacher portal views & logic (Swipe Attendance, Courses, Results)
│           ├── teacher-grading.js      # AI Pre-Grading review queue & human approval interface
│           ├── teacher-quiz.js         # AI Quiz Builder & question editor canvas
│           ├── student.js              # Student portal views (Dashboard, Attendance, Assignments, Results)
│           ├── student-quiz.js         # Interactive timed quiz canvas for students
│           ├── student-appeals.js      # Student attendance dispute submission modal & history
│           └── subject-ai.js           # Subject AI Tutor chatbot UI with citations & teacher escalation
│
└── storage/                    # Server-side Storage
    ├── database/ptut.sqlite    # The active SQLite relational database file
    ├── logs/                   # System runtime logs and error logs
    ├── sessions/               # Encrypted PHP session files
    └── uploads/                # Protected directory for PDFs, slides, assignments, and avatars
```

---

## 4. Frontend Architecture

### How the Frontend Starts
1. When a user opens `http://127.0.0.1:8000/student` (or `/teacher` or `/admin`), the PHP entry point (`public/student/index.php`) loads the HTML shell containing `<div id="app"></div>`.
2. The browser loads `app.css`, `app.js`, `portal.js`, and role-specific scripts (`student.js`, `subject-ai.js`, etc.).
3. `App.init()` runs on `DOMContentLoaded`:
   - It issues an asynchronous request to `GET /api/auth/me` to verify the user's logged-in session and fetch user info.
   - It calls `Shell.renderShell()`, which generates the responsive sidebar, topbar, search bar, notification panel, and content container `<main id="view"></main>`.
   - It reads the current URL hash (e.g., `#attendance` or `#dashboard`) and invokes the corresponding view rendering function.

### Routing Mechanism
The frontend uses **Hash-Based Client-Side Routing** (`window.location.hash`).
- When a user clicks a sidebar link, `App.navigate('attendance')` changes the URL to `#attendance`.
- A `hashchange` event listener catches the transition, updates the active link styles in the sidebar, and renders the target view into `#view` without a full page reload.

### State Management
State is managed cleanly in JavaScript objects:
- `App.user()` stores the logged-in user profile in memory.
- `App.state` holds view-specific state (e.g., active course ID, selected filter, current quiz question).
- `localStorage` is used only for UI preferences (such as remembering whether the sidebar is collapsed: `ptut_sidebar`).

### Frontend-to-Backend Communication
All communication happens through the custom wrapper function `App.api(endpoint, options)` defined in `public/assets/js/app.js`:
```javascript
// Example of how frontend talks to backend:
const response = await App.api('/api/courses/123/attendance/sessions');
if (response.success) {
    renderAttendanceTable(response.data);
} else {
    App.toast(response.message, 'error');
}
```
- It automatically handles headers (`Content-Type: application/json`).
- It automatically injects the CSRF token (`X-CSRF-Token`) on `POST`, `PUT`, and `DELETE` requests.
- It handles 401 Unauthorized responses by redirecting to `/login`.

---

## 5. Backend Architecture

### How the Backend Server Starts
1. All web traffic is directed to the Front Controller `public/index.php`.
2. `public/index.php` requires `app/bootstrap.php`:
   - Loads `.env` variables using `load_env_file()`.
   - Loads configuration settings from `config/config.php`.
   - Configures the PSR-4 class autoloader for the `App\` namespace.
   - Sets global error and exception handlers.
   - Starts the session via `App\Core\Session::start()`.
3. The Front Controller parses the incoming URL path (`$_SERVER['REQUEST_URI']`).
4. If the path starts with `/api/`, it passes the request to `App\Core\Router` configured in `config/routes.php`.
5. The router matches the HTTP method and URL regex pattern, executes the attached middlewares, and calls the appropriate Controller action.

### Complete Request-Response Lifecycle Example

```
[ User clicks "Submit Attendance" ]
                 │
                 ▼
1. FRONTEND: `teacher.js` -> `submitAttendance()` collects marked students
                 │
                 ▼
2. HTTP REQUEST: `App.api('/api/attendance/save', { method: 'POST', body: {...} })`
                 │
                 ▼
3. FRONT CONTROLLER: `public/index.php` -> routes to `config/routes.php`
                 │
                 ▼
4. MIDDLEWARE: `AuthMiddleware` (checks session) -> `RoleMiddleware` (checks role == 'teacher') -> `CsrfMiddleware` (checks CSRF token)
                 │
                 ▼
5. CONTROLLER: `AttendanceController::saveSession($request)`
                 │
                 ▼
6. SERVICE: `AttendanceWarningService::checkAndTrigger()` computes new percentages
                 │
                 ▼
7. DATABASE: `Database::instance()->update('attendance', ...)` executes SQLite UPDATE
                 │
                 ▼
8. HTTP RESPONSE: `Response::json(['success' => true, 'message' => 'Attendance submitted successfully'])`
                 │
                 ▼
9. FRONTEND UPDATE: `teacher.js` receives JSON -> shows green Toast -> re-renders attendance table
```

---

## 6. Database (Deep Technical Breakdown)

### Active Database: SQLite 3
The active database is **SQLite 3** running via PHP's built-in **PDO (PHP Data Objects)** driver.

- **What SQLite is**: A self-contained, serverless, zero-configuration relational database engine. Instead of connecting over a network to a separate database server (like MySQL or Postgres), SQLite stores all tables, rows, and indexes in a **single file on disk**.
- **Where the file is located**: `storage/database/ptut.sqlite` (File size: ~18.5 MB with full university demo data).
- **Why SQLite was selected**:
  1. **Zero Configuration**: No database service installation, user setup, or port configuration required.
  2. **Portability**: The entire LMS and its data can be moved or backed up simply by copying the project folder.
  3. **High Performance**: Uses SQLite's **WAL (Write-Ahead Logging)** mode, allowing multiple concurrent readers while writes are processed efficiently.

### Database Abstraction & ORM Architecture
The project uses a custom **DataMapper / Active-Record hybrid** abstraction layer implemented in `app/Core/Database.php` and `app/Models/Model.php`.
- **Why this is used instead of Doctrine or Eloquent**: It provides standard MongoDB-like query syntax (`find()`, `findOne()`, `insert()`, `updateById()`, `delete()`) while executing optimized raw SQL queries with prepared statements under the hood on SQLite.
- **How tables are created**: Defined in `app/Database/Schema.php` using SQL `CREATE TABLE IF NOT EXISTS` statements executed during `Database::instance()` initialization or `php database/seed.php`.

### Complete Database Schema (All 34 Tables)

```mermaid
erDiagram
    DEPARTMENTS ||--o{ PROGRAMS : offers
    PROGRAMS ||--o{ COURSES : contains
    DEPARTMENTS ||--o{ COURSES : belongs_to
    COURSES ||--o{ COURSE_TEACHERS : assigned_to
    COURSES ||--o{ ENROLLMENTS : enrolled_in
    USERS ||--o{ ENROLLMENTS : takes
    COURSES ||--o{ ASSIGNMENTS : gives
    ASSIGNMENTS ||--o{ SUBMISSIONS : receives
    USERS ||--o{ SUBMISSIONS : submits
    COURSES ||--o{ ATTENDANCE : tracks
    COURSES ||--o{ RESULTS : evaluates
    USERS ||--o{ RESULTS : receives_grade
    COURSES ||--o{ QUIZZES : conducts
    QUIZZES ||--o{ QUIZ_ATTEMPTS : attempted_by
    COURSES ||--o{ RAG_DOCUMENTS : indexes
    RAG_DOCUMENTS ||--o{ RAG_CHUNKS : splits_into
    RAG_CHUNKS ||--o{ RAG_CHUNK_TERMS : inverted_index
```

#### Table Specifications

1. **`users`**: System users (admins, teachers, students).
   - Columns: `_id` (PK, VARCHAR(24)), `email` (VARCHAR(191), UNIQUE), `passwordHash` (VARCHAR(255)), `role` (VARCHAR(16)), `rollNumber` (VARCHAR(64)), `employeeId` (VARCHAR(64)), `departmentId` (VARCHAR(24)), `programId` (VARCHAR(24)), `semester` (INT), `status` (VARCHAR(16)), `profile` (JSON), `resetToken` (VARCHAR(128)), `resetExpires` (TIMESTAMP), `lastLoginAt` (TIMESTAMP), `createdAt`, `updatedAt`.
2. **`departments`**: Academic departments (Computer Science, Electrical, etc.).
   - Columns: `_id` (PK), `name` (VARCHAR(191)), `code` (VARCHAR(32)), `description` (TEXT), `createdAt`, `updatedAt`.
3. **`programs`**: Degree programs (BSCS, BSAI, etc.).
   - Columns: `_id` (PK), `departmentId` (FK -> departments), `name` (VARCHAR(191)), `code` (VARCHAR(32)), `durationYears` (INT), `semesters` (INT), `description` (TEXT), timestamps.
4. **`courses`**: Course catalog.
   - Columns: `_id` (PK), `departmentId` (FK), `programId` (FK), `courseCode` (VARCHAR(32), UNIQUE), `title` (VARCHAR(191)), `description` (TEXT), `syllabus` (TEXT), `creditHours` (INT), `semester` (INT), `level` (VARCHAR(32)), timestamps.
5. **`course_teachers`**: Many-to-many relationship linking courses and assigned faculty.
   - Columns: `courseId` (PK, FK -> courses), `teacherId` (PK, VARCHAR(24)).
6. **`enrollments`**: Student course registrations.
   - Columns: `_id` (PK), `courseId` (FK -> courses), `studentId` (FK -> users), `departmentId`, `semester`, `status`, `enrolledAt`, timestamps. (UNIQUE on `courseId` + `studentId`).
7. **`course_resources`**: Lecture notes, slides, syllabi.
   - Columns: `_id` (PK), `courseId` (FK), `title` (VARCHAR(255)), `type` (VARCHAR(32)), `link` (TEXT), `path` (TEXT), `uploadedBy` (VARCHAR(24)), timestamps.
8. **`attendance`**: Class session attendance sheets.
   - Columns: `_id` (PK), `courseId` (FK), `teacherId`, `date` (VARCHAR(10)), `status` ('draft'/'submitted'), `records` (JSON array of student attendance statuses), `submittedAt`, timestamps. (UNIQUE on `courseId` + `date`).
9. **`attendance_appeals`**: Student attendance dispute filings.
   - Columns: `_id` (PK), `studentId`, `courseId`, `sessionId`, `date`, `currentStatus`, `requestedStatus`, `reason` (TEXT), `attachments` (JSON), `status` ('pending'/'approved'/'rejected'), `decidedBy`, `decidedAt`, `decisionNote`, timestamps.
10. **`assignments`**: Coursework assignments.
    - Columns: `_id` (PK), `courseId` (FK), `teacherId`, `title`, `description`, `instructions`, `maxMarks` (NUMERIC(8,2)), `deadline` (TIMESTAMP), `status`, `allowLate` (BOOL), timestamps.
11. **`submissions`**: Student assignment submissions & grades.
    - Columns: `_id` (PK), `assignmentId` (FK), `studentId` (FK), `courseId`, `text` (TEXT), `attachments` (JSON), `submittedAt`, `isLate` (BOOL), `marks` (NUMERIC(8,2)), `feedback` (TEXT), `gradedBy`, `gradedAt`, `status`, timestamps. (UNIQUE on `assignmentId` + `studentId`).
12. **`results`**: Semester academic grading sheets.
    - Columns: `_id` (PK), `courseId` (FK), `studentId` (FK), `components` (JSON: Mid, Final, Lab, Assignments, Quizzes), `totalMarks`, `maxMarks`, `percentage`, `grade` (A, B, C, F), `gpa` (NUMERIC(4,2)), `status` ('draft'/'published'), `publishedAt`, timestamps. (UNIQUE on `courseId` + `studentId`).
13. **`quizzes`**: Quizzes created by teachers.
    - Columns: `_id` (PK), `courseId` (FK), `teacherId`, `title`, `description`, `questions` (JSON), `settings` (JSON), `status` ('draft'/'published'/'closed'), `totalMarks`, `dueAt`, `publishedAt`, timestamps.
14. **`quiz_attempts`**: Student quiz submissions.
    - Columns: `_id` (PK), `quizId` (FK), `courseId`, `studentId`, `status`, `questionOrder` (JSON), `answers` (JSON), `breakdown` (JSON), `score`, `maxScore`, `percentage`, `needsReview` (BOOL), `timedOut` (BOOL), `startedAt`, `expiresAt`, `submittedAt`, timestamps.
15. **`rag_documents`**: Indexed document metadata for RAG.
    - Columns: `_id` (PK), `courseId`, `resourceId` (UNIQUE), `title`, `status`, `chunkCount`, `wordCount`, `language`, `meta` (JSON), `error`, `indexedAt`, timestamps.
16. **`rag_chunks`**: 512-token semantic text chunks.
    - Columns: `_id` (PK), `courseId`, `resourceId`, `resourceTitle`, `ordinal`, `section`, `language`, `text` (TEXT), `length`, `embedding` (VECTOR/JSON), `embeddingModel`, `embeddingDims`, timestamps.
17. **`rag_chunk_terms`**: Inverted index for fast BM25 lexical keyword search.
    - Columns: `chunkId` (PK, FK -> rag_chunks), `courseId`, `term` (PK, VARCHAR(96)), `tf` (INT, Term Frequency).
18. **`rag_conversations`**: Stored Subject AI Tutor chat history.
    - Columns: `_id` (PK), `userId`, `courseId`, `messages` (JSON), timestamps. (UNIQUE on `userId` + `courseId`).
19. **`chats`**: 1:1 Direct messaging conversation threads.
    - Columns: `_id` (PK), `participants` (JSON), `lastMessage`, `lastMessageAt`, timestamps.
20. **`messages`**: Individual messages in a chat thread.
    - Columns: `_id` (PK), `chatId` (FK -> chats), `senderId`, `body` (TEXT), `attachments` (JSON), `read` (BOOL), timestamps.
21. **`announcements`**: Campus broadcast announcements.
    - Columns: `_id` (PK), `title`, `body`, `audience` ('all'/'students'/'teachers'), `courseId`, `createdBy`, timestamps.
22. **`notifications`**: User in-app notifications.
    - Columns: `_id` (PK), `userId`, `title`, `body`, `type`, `link`, `read` (BOOL), timestamps.
23. **`tickets`**: Support helpdesk tickets.
    - Columns: `_id` (PK), `userId`, `userRole`, `assignedTo`, `category`, `title`, `description`, `priority`, `status`, `source`, `aiContext` (JSON), `attachments` (JSON), timestamps.
24. **`ticket_replies`**: Discussion replies on support tickets.
    - Columns: `_id` (PK), `ticketId` (FK -> tickets), `userId`, `body` (TEXT), timestamps.
25. **`settings`**: Key-value system configurations (branding, attendance threshold).
    - Columns: `key` (PK, VARCHAR(64)), `value` (JSON), timestamps.
26. **`activity_logs`**: System audit logs.
    - Columns: `_id` (PK), `userId`, `role`, `action`, `meta` (JSON), `ip`, timestamps.
27. **`rate_limits`**: Brute-force & API rate limiting.
    - Columns: `_id` (PK), `bucket`, `key`, `hits`, `expiresAt`, timestamps. (UNIQUE on `bucket` + `key`).
28-34. **`timetables`**, **`leave_requests`**, **`emails`**, **`ai_knowledge`**, **`ai_conversations`**, **`assignment_files`**, **`course_teachers`**.

### Real SQL Query Examples from the Codebase

#### 1. Real INSERT Example (from `app/Core/Database.php` `sqlInsert()`):
```sql
INSERT INTO "users" ("_id", "email", "passwordHash", "role", "profile", "status", "createdAt", "updatedAt") 
VALUES (:p0, :p1, :p2, :p3, :p4, :p5, :p6, :p7);
```

#### 2. Real SELECT Example (from `app/Services/RAG/LexicalRetriever.php` BM25 lookup):
```sql
SELECT c."_id", c."resourceTitle", c."section", c."text", c."length", t."term", t."tf"
FROM "rag_chunk_terms" t
JOIN "rag_chunks" c ON c."_id" = t."chunkId"
WHERE t."courseId" = :courseId AND t."term" IN (:in0, :in1, :in2);
```

#### 3. Real UPDATE Example (from `app/Controllers/ResultController.php` `publishResult()`):
```sql
UPDATE "results" 
SET "status" = :u0, "publishedAt" = :u1, "updatedAt" = :u2 
WHERE "_id" = :idParam;
```

#### 4. Real DELETE Example (from `app/Controllers/AdminController.php` `deleteCourse()`):
```sql
DELETE FROM "courses" WHERE "_id" = :w0;
```

---

## 7. Data Flow (5 End-to-End Traced Features)

### Feature 1: User Login & Session Creation
1. **User Action**: User enters email & password on `/login` and clicks "Sign In".
2. **Frontend File**: `public/assets/js/app.js` -> handles form submit, calls `App.api('/api/auth/login', { method: 'POST', body: { email, password } })`.
3. **Backend Route**: `config/routes.php` -> maps `POST /api/auth/login` to `AuthController::login`.
4. **Controller/Service**: `AuthController::login()` fetches user via `User::findByEmail($email)`.
5. **Database Operation**: Executes `SELECT * FROM "users" WHERE "email" = :w0 LIMIT 1`.
6. **Verification**: Calls PHP `password_verify($password, $user['passwordHash'])`. If valid, calls `Session::login($user)`.
7. **Response**: Returns `Response::json(['success' => true, 'data' => ['role' => $user['role']]])`.
8. **Frontend Update**: `app.js` redirects browser to `/{role}` (e.g. `/student` or `/teacher`).

---

### Feature 2: Teacher Marks & Submits Swipe Attendance
1. **User Action**: Teacher swipes cards or clicks "Present/Absent" and clicks "Submit Attendance".
2. **Frontend File**: `public/assets/js/teacher.js` -> `submitAttendance()` gathers student records array.
3. **Backend Route**: `config/routes.php` -> maps `POST /api/attendance/save` to `AttendanceController::saveSession`.
4. **Controller/Service**: `AttendanceController` saves attendance sheet with status `'submitted'`. It calls `AttendanceWarningService::checkAndTrigger($courseId)`.
5. **Database Operation**: Executes `INSERT OR REPLACE INTO "attendance"` with JSON `records`.
6. **Policy Engine**: Calculates overall attendance percentage for each student. If `< 75%`, inserts a record into `notifications` and `activity_logs`.
7. **Response**: Returns `Response::json(['success' => true, 'message' => 'Attendance submitted'])`.
8. **Frontend Update**: `teacher.js` renders a green success toast and refreshes the course attendance statistics badge.

---

### Feature 3: Student Asks Question to Subject AI Tutor (RAG)
1. **User Action**: Student types *"What is polymorphism?"* inside the CS101 Subject AI Tutor and presses Send.
2. **Frontend File**: `public/assets/js/subject-ai.js` -> sends POST to `/api/courses/{id}/ai/ask`.
3. **Backend Route**: `config/routes.php` -> maps to `RagController::ask`.
4. **Controller/Service**: `RagController` calls `RagService::ask($courseId, $question, $history)`.
5. **Retrieval Step**: `LexicalRetriever` tokenizes query, searches `rag_chunk_terms` for matching terms, and ranks the top 6 relevant slide chunks using BM25.
6. **AI Invocation**: `RagService` builds a prompt containing the 6 retrieved passages and calls Mistral AI API (`mistral-small-latest`) via `AI::chat()`.
7. **Database Operation**: Updates `rag_conversations` table with the new question and answer in JSON format.
8. **Frontend Update**: `subject-ai.js` displays the AI response with numbered clickable source citation pills (e.g., `[1] Lecture 4 - Slide 12`).

---

### Feature 4: Assignment AI Pre-Grading & Human Approval
1. **User Action**: Teacher navigates to Grading Queue (`/teacher#grading`) and clicks "Pre-Grade with AI".
2. **Frontend File**: `public/assets/js/teacher-grading.js` -> calls `POST /api/grading/{submissionId}/pre-grade`.
3. **Backend Route**: `config/routes.php` -> maps to `GradingController::preGrade`.
4. **Service Execution**:
   - `PreGrader.php` extracts text from student submission.
   - `IntegrityChecker.php` compares 5-word shingles across all classmate submissions to compute plagiarism percentage.
   - `AIDetector.php` evaluates lexical entropy to estimate AI probability.
   - Mistral AI evaluates the student's text against the assignment rubric and drafts marks + feedback.
5. **Database Operation**: Saves drafted grade and integrity signals into `submissions` table under `status = 'pending_review'`.
6. **Response**: Returns JSON containing draft marks, rubric feedback, and similarity warnings.
7. **Human Approval**: Teacher reviews the draft on screen, adjusts marks if needed, and clicks "Approve & Release".
8. **Frontend Update**: Calls `POST /api/grading/{id}/release`, which marks status as `'graded'` and sends a grade notification to the student.

---

### Feature 5: Student Takes Online Quiz & Auto-Grading
1. **User Action**: Student clicks "Start Quiz", answers questions against a live countdown timer, and clicks "Submit Quiz".
2. **Frontend File**: `public/assets/js/student-quiz.js` -> calls `POST /api/attempts/{id}/submit`.
3. **Backend Route**: `config/routes.php` -> maps to `QuizController::submit`.
4. **Controller/Service**: `QuizService::submitAttempt()` loads the quiz answer key from the database.
5. **Auto-Grading Logic**:
   - Evaluates MCQs and True/False questions deterministically by comparing selected options against correct keys.
   - Computes total score, percentage, and assigns pass/fail status.
6. **Database Operation**: Updates `quiz_attempts` table with `status = 'submitted'`, `score = 18`, `percentage = 90.0`.
7. **Response**: Returns graded breakdown and score.
8. **Frontend Update**: `student-quiz.js` switches to the results screen, rendering question-by-question review and score badge.

---

## 8. Authentication & Security

### Login & Registration
- **Login**: Authenticates email and password. Generates a secure session token stored server-side in `storage/sessions/`.
- **Registration**: **Not publicly open.** In higher education, accounts are provisioned by Administrators or via the Smart AI Bulk CSV Importer to ensure only enrolled students access the system.

### Password Security
- Passwords are encrypted using PHP's native `password_hash()` with the **Bcrypt algorithm (cost factor 12)**. Plain text passwords are never stored.

### Session & Cookie Hardening
- Session cookie named `ptut_sess` is configured with:
  - `HttpOnly = true` (JavaScript cannot access cookie, preventing XSS session theft).
  - `SameSite = 'Lax'` (Prevents Cross-Site Request Forgery).
  - `Secure = false` (enabled automatically when HTTPS is active).
  - Lifetime: 8 hours.

### Role-Based Access Control (RBAC)
Every route in `config/routes.php` has a role restriction parameter:
- `$roleStudent = ['roles' => ['student']]`
- `$roleTeacher = ['roles' => ['teacher']]`
- `$roleAdmin   = ['roles' => ['admin']]`

If a student attempts to call a teacher endpoint (e.g., `POST /api/attendance/save`), `RoleMiddleware` intercepts the request and terminates it immediately with `HTTP 403 Forbidden`.

### Rate Limiting & Brute-Force Shield
Implemented in `app/Middleware/RateLimitMiddleware.php` and recorded in the `rate_limits` table:
- Login attempts are capped at **10 attempts per minute per IP**.
- Password reset attempts are capped at **5 attempts per 5 minutes**.
- Accounts are temporarily locked out after 5 consecutive failures.

---

## 9. AI Features Deep Dive

### Overview of AI vs Logic in this Project
- **Normal Software Logic**: Deterministic algorithms (e.g., calculating GPA, checking MCQ answers, evaluating attendance %).
- **Generative AI (LLMs)**: Probabilistic language models (Mistral AI) used for natural language understanding, text synthesis, and grading.
- **AI Agents / Copilots**: Pattern where the LLM is given tools/intents and database snapshots to answer user questions contextually.

### Detailed Inventory of All 7 AI Features

#### 1. Subject AI Tutor (Bilingual RAG Chatbot)
- **What it does**: Answers student questions strictly using instructor-uploaded lecture slides and notes in English or Urdu.
- **Model Used**: `mistral-small-latest` via Mistral API.
- **Where called**: `app/Services/RAG/RagService.php` -> `ask()`.
- **Input / Prompt**: Course ID, user question, conversation history, and top-6 retrieved text passages from `rag_chunks`.
- **System Prompt**: *"You are a study assistant for one specific university subject. You answer ONLY from the course material supplied in the COURSE MATERIAL block. Cite passage numbers like [1]..."*
- **Output**: Formatted answer with citation pills.
- **DB Storage**: Conversation history stored in `rag_conversations` table.
- **Execution Side**: Backend-side.

#### 2. AI Pre-Grading Engine (Human-in-the-Loop)
- **What it does**: Drafts marks and feedback for student assignment text based on the teacher's rubric.
- **Model Used**: `mistral-small-latest` (JSON mode).
- **Where called**: `app/Services/Grading/PreGrader.php` -> `grade()`.
- **Input**: Assignment title, max marks, rubric text, and student submitted text.
- **Output**: JSON object `{ "marks": 85, "feedback": "...", "strengths": [...], "improvements": [...] }`.
- **DB Storage**: Saved into `submissions` table under `status = 'pending_review'`.
- **Execution Side**: Backend-side.

#### 3. Academic Integrity & AI-Generated Text Detection
- **What it does**: Detects peer-to-peer plagiarism (via 5-word shingle Jaccard overlap) and evaluates probability of AI-generated content (via lexical perplexity heuristics).
- **Where called**: `app/Services/Grading/IntegrityChecker.php` and `app/Services/AI/AIDetector.php`.
- **Output**: Plagiarism similarity score (0-100%) and AI probability score.
- **DB Storage**: Stored in `submissions` table.

#### 4. AI Quiz Question Generator
- **What it does**: Generates candidate MCQs, True/False, and Short Answer questions from uploaded course materials.
- **Model Used**: `mistral-small-latest`.
- **Where called**: `app/Services/Quiz/QuizGenerator.php` -> `generate()`.
- **Input**: Sampled lecture chunks from `rag_chunks`, requested question count, question types, and difficulty.
- **Output**: Array of structured questions with options, correct answer keys, and explanations.
- **DB Storage**: Teacher saves selected questions into `quizzes` table.

#### 5. Teacher Executive Copilot
- **What it does**: Answers teacher analytical questions about student performance, attendance risks, and missing submissions.
- **Where called**: `app/Services/Copilot/ExecutiveCopilot.php` -> `ask()`.
- **Architecture**: **Function Calling / Intent Routing**. The AI identifies the intent (`attendance_risk`, `missing_submissions`, `grade_summary`), PHP executes the exact SQL query on SQLite, and hands the clean data table to the LLM to format into a helpful response.

#### 6. Student Academic Copilot
- **What it does**: 24/7 personal student advisor answering questions about personal attendance compliance, deadlines, and timetable.
- **Where called**: `app/Services/Copilot/StudentCopilot.php` -> `ask()`.
- **Input**: Student ID, question, and student's personal database snapshot.

#### 7. Mistral Document OCR
- **What it does**: Extracts text and tables from scanned image-based PDFs and handouts.
- **Model Used**: `mistral-ocr-latest`.
- **Where called**: `app/Services/AI/MistralOcr.php`.
- **Output**: Clean markdown text fed directly into the RAG chunking pipeline.

---

## 10. RAG, Embeddings & Vector Search (Step-by-Step)

### Does RAG actually exist in this project?
**YES.** It is fully implemented across 11 files in `app/Services/RAG/`.

```mermaid
flowchart TD
    A[Teacher Uploads PDF/PPTX] --> B[TextExtractor.php extracts text]
    B --> C[Chunker.php creates 512-token chunks]
    C --> D[MistralEmbeddingProvider creates 1024-dim vectors]
    D --> E[(rag_chunks & rag_chunk_terms tables)]
    
    F[Student asks question] --> G[Tokenizer.php normalizes English/Urdu]
    G --> H{HybridRetriever}
    E -->|Vectors| H
    E -->|BM25 Inverted Index| H
    H --> I[Top 6 Relevant Passages Fused via RRF]
    I --> J[Mistral LLM generates answer citing slides]
    J --> K[Student receives answer with [1], [2] citations]
```

### The 10-Step Pipeline Explained

1. **DOCUMENT**: Teacher uploads a lecture PDF (e.g. `Lecture_04_Pointers.pdf`) via `/teacher#resources`.
2. **EXTRACTION**: `TextExtractor.php` runs Poppler `pdftotext` to extract text and identify slide/page numbers.
3. **CHUNKING**: `Chunker.php` splits the text into semantic chunks of **512 tokens** with a **50-token overlap**, preserving slide headings.
4. **EMBEDDING**: `MistralEmbeddingProvider.php` calls Mistral AI to convert each chunk into a **1024-dimensional vector**.
5. **STORAGE**:
   - Vectors and text are stored in the `rag_chunks` table.
   - Clean words and term frequencies are stored in the `rag_chunk_terms` table to create a lightning-fast **Inverted Index**.
6. **USER QUESTION**: Student opens the course AI tutor and asks *"How does pointer arithmetic work?"*.
7. **TOKENIZATION**: `Tokenizer.php` cleans the question and normalizes Urdu characters (unifying Unicode variants like `ی` and `ي`).
8. **HYBRID RETRIEVAL**: `HybridRetriever.php` runs two searches simultaneously:
   - **Lexical Search (BM25)**: Matches exact technical terms.
   - **Vector Search (Cosine Similarity)**: Matches conceptual meaning.
   - **Reciprocal Rank Fusion (RRF)**: Merges both ranked lists into the top 6 most relevant chunks.
9. **CONTEXT ASSEMBLY**: Passages are packaged into a `=== COURSE MATERIAL ===` context block.
10. **ANSWER GENERATION**: `RagService.php` sends the context and question to `mistral-small-latest`, returning a verified answer with slide references.

---

## 11. Complete RESTful API Directory

### Key Project APIs

| Method | Endpoint | Purpose | Role Required | Backend Controller / Action |
| :--- | :--- | :--- | :---: | :--- |
| `POST` | `/api/auth/login` | Authenticate user and start session | Public | `AuthController::login` |
| `POST` | `/api/auth/logout` | Terminate session | All Roles | `AuthController::logout` |
| `GET` | `/api/auth/me` | Fetch active user profile | All Roles | `AuthController::me` |
| `GET` | `/api/dashboard` | Role-specific dashboard stats | All Roles | `DashboardController::overview` |
| `GET` | `/api/courses` | List accessible courses | All Roles | `AdminController::listCourses` |
| `POST` | `/api/courses` | Create new course | Admin | `AdminController::createCourse` |
| `POST` | `/api/attendance/save` | Save/submit attendance session | Teacher | `AttendanceController::saveSession` |
| `GET` | `/api/attendance/my` | View student's own attendance | Student | `AttendanceController::myAttendance` |
| `POST` | `/api/appeals` | File attendance dispute appeal | Student | `AppealController::create` |
| `POST` | `/api/appeals/{id}/decide`| Approve/reject attendance appeal | Teacher | `AppealController::decide` |
| `POST` | `/api/courses/{id}/ai/ask`| Query Subject AI Tutor (RAG) | All Roles | `RagController::ask` |
| `POST` | `/api/assignments` | Create assignment | Teacher | `AssignmentController::createAssignment` |
| `POST` | `/api/assignments/{id}/submit`| Submit homework file | Student | `SubmissionController::submit` |
| `POST` | `/api/grading/{id}/pre-grade` | Run AI Pre-Grading on submission | Teacher | `GradingController::preGrade` |
| `POST` | `/api/grading/{id}/release` | Approve and publish grade | Teacher | `GradingController::release` |
| `POST` | `/api/quizzes/generate` | AI Quiz Question Generator | Teacher | `QuizController::generate` |
| `POST` | `/api/attempts/{id}/submit` | Submit quiz attempt for grading | Student | `QuizController::submit` |
| `POST` | `/api/teacher/copilot` | Teacher Executive AI Copilot | Teacher | `GradingController::copilot` |
| `POST` | `/api/student/copilot` | Student Personal AI Copilot | Student | `GradingController::studentCopilot` |
| `GET` | `/api/chat` | List 1:1 direct messages | All Roles | `ChatController::listConversations` |
| `POST` | `/api/chat/{id}/send` | Send direct message | All Roles | `ChatController::send` |
| `POST` | `/api/tickets` | Open helpdesk ticket | All Roles | `TicketController::create` |

---

## 12. Packages & Dependencies

### Categorized Dependencies

1. **Essential Built-In PHP Extensions**:
   - `pdo_sqlite`: Enables connection to the active SQLite database file.
   - `mbstring`: Multibyte string processing for Urdu and UTF-8 characters.
   - `intl`: Internationalization formatting for dates and currencies.
   - `curl`: Performs outbound HTTPS API requests to Mistral AI.
   - `openssl`: Generates cryptographically secure tokens.
   - `fileinfo`: Inspects real MIME types of uploaded documents.

2. **System Binary Tools**:
   - `pdftotext` (from **Poppler Utils**): Command-line tool invoked by PHP to extract clean text from lecture PDFs for RAG indexing.

3. **Frontend Packages**:
   - **Zero external packages.** No node_modules, React, Vue, jQuery, or Tailwind. Pure standards-compliant Vanilla JavaScript and CSS.

---

## 13. Configuration & Environment Variables

All settings are configured in `.env` and accessed through `config/config.php`:

- **Application Environment**: `APP_ENV=development`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`.
- **Database Engine**: `DB_DRIVER=sqlite` (points to `storage/database/ptut.sqlite`).
- **AI LLM Engine**: `AI_CHAT_MODEL=mistral-small-latest` with endpoint `AI_CHAT_BASE_URL`.
- **AI Vector Embeddings**: `AI_EMBED_MODEL=mistral-embed`, dimensions `1024`.
- **AI Document OCR**: `AI_OCR_ENABLED=true`, `AI_OCR_MODEL=mistral-ocr-latest`.
- **Security & Sessions**: Password cost `12`, session timeout `8 hours`, attendance policy threshold `70.0%` (or `75.0%`).

---

## 14. Error Handling & Resilience

1. **Backend Global Error Handler**: Configured in `app/bootstrap.php`:
   - Catches unhandled exceptions and logs them via `Logger::error()`.
   - Returns a structured JSON response `{ "success": false, "message": "..." }` with HTTP 500 status code.
2. **Database Error Handling**: Database queries in `Database.php` and `Connection.php` are wrapped in try-catch blocks. Transactions automatically rollback on failure.
3. **AI Fallback Resilience**:
   - If AI API is unavailable or times out, `RagService.php` automatically falls back to raw lexical text passages.
   - If AI Pre-Grading fails, the submission is flagged for manual teacher grading without crashing the application.
4. **Frontend Toast System**: `App.toast(message, 'error')` presents clean, non-intrusive error notifications to users instead of browser alert dialogs.

---

## 15. Complete Architecture Diagram

```
+-------------------------------------------------------------------------+
|                              USER BROWSER                               |
|   +-----------------------------------------------------------------+   |
|   |         Single Page Application (Vanilla ES6+ JS & CSS3)        |   |
|   |  - Hash Router (#dashboard, #attendance, #courses, #quizzes)   |   |
|   |  - Role Portals: Admin (/admin), Teacher (/teacher), Student    |   |
|   |  - API Client: App.api() with Automatic CSRF Injection          |   |
|   +-----------------------------------------------------------------+   |
+------------------------------------|------------------------------------+
                                     | HTTP REST Requests
                                     v
+-------------------------------------------------------------------------+
|                           PHP FRONT CONTROLLER                          |
|                          (public/index.php)                             |
|                                    |                                    |
|                                    v                                    |
|                      App\Core\Router & Middlewares                      |
|           [ AuthMiddleware | RoleMiddleware | CsrfMiddleware ]          |
+------------------------------------|------------------------------------+
                                     |
                                     v
+-------------------------------------------------------------------------+
|                             CONTROLLER LAYER                            |
|  AuthController | AttendanceController | RagController | GradingController|
+------------------------------------|------------------------------------+
                                     |
                  +------------------+------------------+
                  |                                     |
                  v                                     v
+-----------------------------------+ +-----------------------------------+
|          SERVICES LAYER           | |         DATA ACCESS LAYER         |
|  - RagService & Indexer           | |  - App\Core\Database              |
|  - PreGrader & IntegrityChecker   | |  - App\Core\Connection (PDO)      |
|  - QuizGenerator & QuizService    | |  - Active-Record Models           |
|  - Executive & Student Copilot    | +-----------------|-----------------+
+-----------------|-----------------+                   |
                  |                                     |
                  v                                     v
+-----------------------------------+ +-----------------------------------+
|         EXTERNAL AI APIs          | |         DATABASE STORAGE          |
|  - Mistral Chat (mistral-small)   | |  - SQLite 3 (ptut.sqlite)         |
|  - Mistral Embeddings (1024-dim)  | |  - 34 Relational Tables           |
|  - Mistral OCR (Scanned Docs)     | |  - Write-Ahead Logging (WAL)      |
|  - Poppler (pdftotext)            | +-----------------------------------+
+-----------------------------------+
```

---

## 16. Important Code Explanation (Top 15 Files)

1. **`app/bootstrap.php`**: Initializes the backend environment, loads `.env`, sets timezone to `Asia/Karachi`, registers PSR-4 autoloader, and polyfills MongoDB ObjectId classes for SQLite compatibility.
2. **`app/Core/Router.php`**: Evaluates incoming HTTP URLs against regular expressions, executes attached role/auth middlewares, and calls controller methods.
3. **`app/Core/Database.php`**: The unified database adapter. Translates array queries into prepared SQLite SQL statements with parameter binding.
4. **`app/Database/Schema.php`**: DDL specification containing SQL declarations for all 34 tables, foreign keys, and indexes.
5. **`app/Services/RAG/RagService.php`**: Coordinates the Subject AI Tutor. Enforces grounded answers, citation generation, and teacher escalation.
6. **`app/Services/RAG/Indexer.php`**: Extracts text from course documents, chunks them into 512-token segments, embeds them, and populates `rag_chunks` and `rag_chunk_terms`.
7. **`app/Services/RAG/LexicalRetriever.php`**: Implements the BM25 lexical keyword ranking algorithm over SQLite.
8. **`app/Services/Grading/PreGrader.php`**: Orchestrates AI Pre-Grading, sending student submissions and rubrics to Mistral AI in JSON mode.
9. **`app/Services/Grading/IntegrityChecker.php`**: Calculates student-to-student plagiarism overlap using 5-word n-gram shingles and Jaccard similarity.
10. **`app/Services/Quiz/QuizGenerator.php`**: Samples course material and prompts AI to produce candidate MCQs, True/False, and Short Answer questions.
11. **`app/Services/Copilot/ExecutiveCopilot.php`**: Natural language copilot for teachers that routes questions into safe SQL aggregations for attendance and grade analytics.
12. **`app/Services/AttendanceWarningService.php`**: Computes course-level attendance percentages and triggers automated warning notifications when below 75%.
13. **`public/assets/js/app.js`**: Core frontend library containing `App.api()`, routing, modal controllers, and toast notifications.
14. **`public/assets/js/teacher.js`**: Controls the teacher Single Page Application, including swipe attendance gestures and result entry.
15. **`public/assets/js/subject-ai.js`**: Renders the student Subject AI Tutor interface with bilingual support and clickable source citations.

---

## 17. Teacher Presentation Preparation (40 Questions & Answers)

### A. Easy Questions

#### Q1: What is the main goal of your project?
- **Simple Answer**: It is an AI-powered LMS for universities that automates attendance, grades assignments, and provides an AI subject tutor for lecture notes.
- **Technical Answer**: An enterprise-grade, micro-MVC academic platform integrating RAG-based course tutoring, swipe attendance roll-calls, AI pre-grading, and institutional analytics.
- **Proof File**: `README.md` (lines 1-17).

#### Q2: Who are the three main types of users?
- **Simple Answer**: Administrators, Teachers, and Students.
- **Technical Answer**: Three distinct role personas governed by Role-Based Access Control (`admin`, `teacher`, `student`) with dedicated SPA portals.
- **Proof File**: `app/Middleware/RoleMiddleware.php`.

#### Q3: Which programming languages did you write this in?
- **Simple Answer**: PHP for the backend and JavaScript, HTML, and CSS for the frontend.
- **Technical Answer**: Native typed PHP 8.4 on the backend and Vanilla ES6+ JavaScript on the frontend.
- **Proof File**: `app/bootstrap.php` & `public/assets/js/app.js`.

#### Q4: How do users log into the system?
- **Simple Answer**: They select their role tab on the `/login` page and enter their email and password.
- **Technical Answer**: Submits credentials to `POST /api/auth/login`, verified via `password_verify()` against Bcrypt hashes in the `users` table.
- **Proof File**: `app/Controllers/AuthController.php` (`login()` function).

#### Q5: Can students see other students' grades?
- **Simple Answer**: No, students can only see their own grades and transcripts.
- **Technical Answer**: All student result queries filter strictly by `studentId = Session::userId()`.
- **Proof File**: `app/Controllers/ResultController.php` (`myResults()` function).

---

### B. Database Questions

#### Q6: Which database is your application actively using right now?
- **Simple Answer**: SQLite 3.
- **Technical Answer**: SQLite 3 accessed through PHP PDO, stored at `storage/database/ptut.sqlite` with WAL mode enabled.
- **Proof File**: `config/config.php` (lines 39-43) & `app/Core/Database.php`.

#### Q7: Why did you choose SQLite over MySQL?
- **Simple Answer**: It requires zero server setup, runs from a single file, and is extremely fast for departmental use.
- **Technical Answer**: SQLite eliminates external socket connection latency and configuration overhead, providing embedded ACID compliance with zero administration.
- **Proof File**: `app/Database/Schema.php` (lines 10-33).

#### Q8: How are passwords stored in the database?
- **Simple Answer**: As encrypted Bcrypt hashes, never in plain text.
- **Technical Answer**: Hashed via `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])` and stored in `users.passwordHash`.
- **Proof File**: `app/Models/User.php` (line 53).

#### Q9: How do you prevent SQL Injection?
- **Simple Answer**: By using prepared statements with parameter placeholders instead of inserting raw text into queries.
- **Technical Answer**: All dynamic SQL queries in `Database.php` use PDO prepared statements with parameterized tokens (e.g. `:p0`, `:w0`).
- **Proof File**: `app/Core/Database.php` (`sqlFind()`, `buildWhere()`).

#### Q10: How many tables are in your database?
- **Simple Answer**: 34 relational tables.
- **Technical Answer**: 34 tables covering configuration, organizational hierarchy, coursework, attendance, grading, RAG chunks, quizzes, and communications.
- **Proof File**: `app/Database/Schema.php` (`tableNames()` function).

---

### C. Backend Questions

#### Q11: How does your backend route requests without Laravel?
- **Simple Answer**: We wrote a custom Router class that matches URLs using regular expressions.
- **Technical Answer**: `App\Core\Router` compiles registered route patterns into regexes, runs pipeline middlewares, and invokes the controller callable.
- **Proof File**: `app/Core/Router.php`.

#### Q12: What happens when an unauthenticated user tries to access a protected API?
- **Simple Answer**: The server blocks them and returns an unauthorized error.
- **Technical Answer**: `AuthMiddleware` verifies `Session::check()`. If false, it halts execution and returns HTTP 401 with `{ "success": false, "message": "Unauthorized" }`.
- **Proof File**: `app/Middleware/AuthMiddleware.php`.

#### Q13: What is CSRF and how do you protect against it?
- **Simple Answer**: It stops malicious websites from making actions on behalf of a logged-in user. We verify a secret token on every form submission.
- **Technical Answer**: `CsrfMiddleware` validates the `X-CSRF-Token` header on mutating HTTP requests against the cryptographic token in `$_SESSION['csrf_token']`.
- **Proof File**: `app/Middleware/CsrfMiddleware.php`.

#### Q14: Where are uploaded files stored?
- **Simple Answer**: In a secure folder on the server called `storage/uploads/`.
- **Technical Answer**: Files are saved to `storage/uploads/` with randomized unique names and served exclusively through `app/http/serve-file.php` with authentication checks.
- **Proof File**: `public/index.php` (lines 36-41).

#### Q15: How does the system calculate GPA?
- **Simple Answer**: By multiplying each course's grade point by credit hours, summing them, and dividing by total credit hours.
- **Technical Answer**: Standard formula $\sum (\text{GP} \times \text{Credits}) / \sum \text{Credits}$ mapping percentage to a 4.00 scale (85%+ = 4.00, 80%+ = 3.67, etc.).
- **Proof File**: `app/Controllers/ResultController.php`.

---

### D. Frontend Questions

#### Q16: Why did you build the frontend in Vanilla JavaScript instead of React?
- **Simple Answer**: To avoid complex build tools and make the app lightweight, fast, and easy to run directly in any browser.
- **Technical Answer**: Vanilla ES6+ eliminates virtual DOM overhead and node packaging steps, delivering instant page loads via native browser JavaScript.
- **Proof File**: `public/assets/js/app.js`.

#### Q17: How does navigation work without refreshing the page?
- **Simple Answer**: We use hash routing (`#dashboard`, `#attendance`) which changes the view dynamically with JavaScript.
- **Technical Answer**: Client-side hash routing listens to `window.onhashchange` and dynamically injects component HTML into `<main id="view"></main>`.
- **Proof File**: `public/assets/js/portal.js` (`renderShell()`).

#### Q18: How does the Swipe Attendance interface work?
- **Simple Answer**: Teachers swipe student cards right for Present, left for Absent, or up for Leave using touch or number keys (1, 2, 3).
- **Technical Answer**: Touch/Pointer event listeners track `touchstart`, `touchmove`, and `touchend` delta-X/Y coordinates, applying CSS transform translations before recording status.
- **Proof File**: `public/assets/js/teacher.js`.

#### Q19: How does the frontend handle API errors?
- **Simple Answer**: It catches failed responses and shows a red popup toast message to the user.
- **Technical Answer**: `App.api()` catches HTTP error codes and triggers `App.toast(response.message, 'error')`.
- **Proof File**: `public/assets/js/app.js` (`App.toast()`).

#### Q20: How does the quiz countdown timer work?
- **Simple Answer**: JavaScript runs a 1-second interval timer and automatically submits the quiz when time reaches zero.
- **Technical Answer**: `setInterval()` decrements remaining seconds calculated against server `expiresAt`. Upon expiration, it triggers `submitQuiz(true)`.
- **Proof File**: `public/assets/js/student-quiz.js`.

---

### E. AI Questions

#### Q21: What AI model is used in this project?
- **Simple Answer**: Mistral AI (`mistral-small-latest` for chat/grading, `mistral-embed` for vector search).
- **Technical Answer**: Mistral AI REST API orchestrated through `app/Services/AI/Providers/MistralProvider.php`.
- **Proof File**: `config/config.php` (lines 14-36) & `.env`.

#### Q22: What is RAG and why is it needed?
- **Simple Answer**: Retrieval-Augmented Generation. It gives the AI lecture slides as context before asking it to answer, so it doesn't hallucinate.
- **Technical Answer**: RAG retrieves relevant document chunks from a vector/lexical knowledge base and injects them into the LLM system prompt as authoritative context.
- **Proof File**: `app/Services/RAG/RagService.php`.

#### Q23: How do you prevent the AI from making up false answers?
- **Simple Answer**: If the answer is not in the teacher's slides, the AI is instructed to say it doesn't know and offers to message the teacher.
- **Technical Answer**: `RagService.php` enforces a strict system prompt and an IDF coverage gate. If no passages match, the LLM is never called.
- **Proof File**: `app/Services/RAG/RagService.php` (lines 73-89).

#### Q24: Can students ask questions in Urdu?
- **Simple Answer**: Yes, the system supports both English and Urdu.
- **Technical Answer**: `Tokenizer.php` normalizes Urdu Unicode characters (folding Yeh/Kaf variants), and Mistral AI responds in the student's language.
- **Proof File**: `app/Services/RAG/Tokenizer.php`.

#### Q25: How does AI Pre-Grading work?
- **Simple Answer**: The AI evaluates the student's answer against the teacher's rubric and drafts suggested marks and feedback for teacher approval.
- **Technical Answer**: `PreGrader.php` calls Mistral AI in JSON mode with assignment instructions, rubric, and submission text, outputting structured scores.
- **Proof File**: `app/Services/Grading/PreGrader.php`.

#### Q26: Does the AI automatically assign final grades to students?
- **Simple Answer**: No. A teacher must always review, approve, or change the grade before it is released.
- **Technical Answer**: Follows a Human-in-the-Loop (HITL) pattern. AI drafts save as `pending_review`; only `GradingController::release()` publishes grades.
- **Proof File**: `app/Controllers/GradingController.php` (`release()` function).

#### Q27: How does Plagiarism Detection work?
- **Simple Answer**: It breaks submissions into 5-word groups and checks how many match other students' submissions.
- **Technical Answer**: `IntegrityChecker.php` generates 5-word n-gram shingles and computes Jaccard set similarity coefficients across submissions.
- **Proof File**: `app/Services/Grading/IntegrityChecker.php`.

#### Q28: How does the AI Quiz Generator work?
- **Simple Answer**: It reads course slides and generates multiple-choice and short-answer questions with answer keys.
- **Technical Answer**: `QuizGenerator.php` samples text chunks from `rag_chunks` across course documents and prompts the LLM to return JSON question structures.
- **Proof File**: `app/Services/Quiz/QuizGenerator.php`.

#### Q29: What is the Teacher Copilot?
- **Simple Answer**: An AI assistant that answers teacher questions like "Who has low attendance?" by querying database data.
- **Technical Answer**: An intent-routed copilot in `ExecutiveCopilot.php` that maps natural language queries to predefined safe SQL aggregation queries.
- **Proof File**: `app/Services/Copilot/ExecutiveCopilot.php`.

#### Q30: What is the Student Copilot?
- **Simple Answer**: A personal assistant for students that tells them their deadlines, attendance percentage, and timetable.
- **Technical Answer**: `StudentCopilot.php` fetches student-specific attendance, enrollment, and assignment records and synthesizes a personalized summary.
- **Proof File**: `app/Services/Copilot/StudentCopilot.php`.

---

### F. Architecture & Security Questions

#### Q31: What happens if the AI API is down or the internet disconnects?
- **Simple Answer**: The LMS continues working normally, and the chatbot falls back to displaying the raw relevant document text.
- **Technical Answer**: Handled via graceful degradation in `RagService.php` (`passagesAsFallback()`); core LMS features (attendance, quizzes, results) operate independently.
- **Proof File**: `app/Services/RAG/RagService.php` (lines 112-118).

#### Q32: What happens if two students submit assignments at the same time?
- **Simple Answer**: SQLite's Write-Ahead Logging (WAL) handles concurrent database operations safely without locking up.
- **Technical Answer**: SQLite in WAL mode allows concurrent readers while atomic transactions queue write operations safely.
- **Proof File**: `app/Core/Connection.php`.

#### Q33: How are student attendance appeals handled?
- **Simple Answer**: A student files a dispute with medical/official proof; the teacher reviews the proof and approves or rejects it.
- **Technical Answer**: Managed by `AppealService.php`. Approving an appeal automatically updates the attendance session record and recalculates course attendance.
- **Proof File**: `app/Services/Attendance/AppealService.php`.

#### Q34: How does the CSV Student Importer work?
- **Simple Answer**: Admins upload a spreadsheet, and the AI automatically matches column headers (like "Name" or "Roll No") and creates accounts.
- **Technical Answer**: `UserManagementController::importStudents()` parses CSV rows, performs fuzzy regex header mapping, and executes bulk database insertions.
- **Proof File**: `app/Controllers/UserManagementController.php` (`importStudents()`).

#### Q35: How does Direct Messaging work between Teachers and Students?
- **Simple Answer**: It provides a 1:1 chat window with unread message badges and periodic polling for new messages.
- **Technical Answer**: Implemented in `ChatController.php` via `chats` and `messages` tables, updated on the frontend via AJAX polling.
- **Proof File**: `app/Controllers/ChatController.php`.

---

### G. Tricky / Examiner Questions

#### Q36: Is this application using an AI Agent or just API calls?
- **Simple Answer**: It uses a hybrid: direct LLM calls for grading/RAG, and Agentic Function Calling / Intent Routing for the Copilots.
- **Technical Answer**: The Copilots implement tool-selection / intent-routing architectures where the LLM decides which analytical query to execute against the database.
- **Proof File**: `app/Services/Copilot/ExecutiveCopilot.php` (`route()`, `runIntent()`).

#### Q37: Why do your database primary keys look like MongoDB ObjectIds (24-hex characters)?
- **Simple Answer**: To maintain compatibility with MongoDB while running on SQLite, allowing easy migration if needed.
- **Technical Answer**: `Schema.php` uses `VARCHAR(24)` hex IDs generated via `Database::newId()`, ensuring URL and session compatibility across SQL and Mongo backends.
- **Proof File**: `app/Database/Schema.php` (lines 14-19).

#### Q38: Where are vectors stored if SQLite does not have pgvector?
- **Simple Answer**: SQLite stores the 1024-dimensional vectors in JSON format, and we use BM25 inverted indexes for instant search.
- **Technical Answer**: In SQLite, vectors reside in the `rag_chunks.embedding` column as JSON text; lexical search runs over `rag_chunk_terms`, and cosine distance is calculated in PHP.
- **Proof File**: `app/Database/Schema.php` (lines 450-463) & `VectorRetriever.php`.

#### Q39: What is the formula for student attendance warnings?
- **Simple Answer**: (Total Classes Present + Leave) / (Total Classes Held) * 100. If under 75%, a warning is triggered.
- **Technical Answer**: Evaluated in `AttendanceWarningService.php` against `config('app.attendanceThreshold', 70.0)`.
- **Proof File**: `app/Services/AttendanceWarningService.php`.

#### Q40: What makes this better than Moodle or Google Classroom?
- **Simple Answer**: Native grounded Subject AI Tutors, mobile touch Swipe Attendance, built-in Attendance Appeals, and AI Pre-Grading with human review.
- **Technical Answer**: Seamless integration of RAG AI, zero-latency micro-MVC architecture, and automated academic workflows that traditional LMS software lacks.
- **Proof File**: `explainer.md`.

---

## 18. "Why Did You Use This?" Design Decisions

1. **Why SQLite?**: Because it is zero-config, portable in a single file, and avoids database server crashes during university lab evaluations.
2. **Why PHP?**: Universal web server compatibility, fast execution, native session handling, and zero compilation wait times.
3. **Why Custom Micro-MVC instead of Laravel?**: To avoid 50,000+ bloated vendor files, improve execution speed, and demonstrate pure programming fundamentals.
4. **Why Vanilla JS instead of React/Vue?**: Zero build steps required (`npm run build` not needed); files run directly in any standard browser.
5. **Why Mistral AI?**: Superior multilingual performance (English and Urdu), high token limits, and integrated document OCR.
6. **Why BM25 + Vector Hybrid Search?**: Lexical BM25 catches exact keyword terms (like function names), while vectors catch semantic meaning (conceptual questions).
7. **Why Human-in-the-Loop for Grading?**: Because pure AI grading can drift; teachers must always hold final authority on student marks.
8. **What if the AI API fails?**: The app automatically degrades gracefully, returning raw document passages rather than breaking.
9. **What if the Database file is locked?**: SQLite WAL (Write-Ahead Logging) mode allows unlimited concurrent readers while write locks resolve in milliseconds.
10. **Why Hash-based routing?**: Allows the single-page application to function without needing complex Nginx/Apache URL rewrite rules for subpaths.

---

## 19. Project Limitations & Honest Weaknesses

1. **AI Dependency**: Full RAG and Copilot features require an active internet connection and a valid Mistral API key.
2. **Vector Search on SQLite**: Because SQLite lacks native vector indexing (like `pgvector`), cosine similarity on thousands of chunks is computed in PHP memory rather than inside the database engine.
3. **File Upload Types**: Audio and video lecture streaming is not supported (documents, slides, and PDFs only).
4. **Real-Time WebSockets**: Live 1:1 chat uses AJAX polling (every 3 seconds) rather than a persistent WebSocket server (like Ratchet/Socket.io).
5. **Plagiarism Scope**: Plagiarism checking is internal (comparing students within the same assignment cohort) rather than searching the live public internet (Turnitin style).

---

## 20. Final "Teach Me My Project" Summary & Presentation Scripts

### "Your project is basically..."
> **Your project is basically an intelligent university operating system.** It takes all the daily tasks of a university—marking attendance, giving homework, holding quizzes, and publishing exam grades—and puts them into three sleek web portals for Admins, Teachers, and Students. On top of that, it connects an AI assistant to every course's lecture slides, allowing students to ask questions 24/7 in English or Urdu and get answers citing the exact slide numbers, while giving teachers tools to swipe attendance on mobile and pre-grade homework with AI.

---

### A. 10 Things You MUST Memorize

1. **Portals**: Admin (`/admin`), Teacher (`/teacher`), Student (`/student`), Login (`/login`).
2. **Active Database**: **SQLite 3** located at `storage/database/ptut.sqlite`.
3. **AI Provider**: **Mistral AI** (`mistral-small-latest` for LLM, `mistral-embed` for embeddings).
4. **RAG Chunk Size**: **512 tokens** with a **50-token overlap**.
5. **Password Encryption**: **Bcrypt** with cost factor 12.
6. **Frontend Stack**: **Vanilla JavaScript (ES6+)** and CSS3 (Zero React/Node build steps).
7. **Backend Pattern**: Custom **Micro-MVC** in typed PHP 8.4.
8. **Attendance Threshold**: **75%** (triggers automated warnings if below).
9. **PDF Parser**: Poppler `pdftotext` CLI utility.
10. **Grading Philosophy**: **Human-in-the-Loop** (AI pre-grades, teacher approves).

---

### B. 10 Things You MUST Understand

1. **Request Flow**: Front Controller (`public/index.php`) -> `Router` -> `Middleware` -> `Controller` -> `Database` -> `Response::json()`.
2. **Why RAG is used**: To ground AI responses strictly in uploaded teacher slides and prevent hallucinations.
3. **How Hybrid Search works**: Combines BM25 (keyword search) and Vector Cosine Similarity (meaning search) using Reciprocal Rank Fusion.
4. **Why SQLite was chosen**: Embedded, single-file, zero setup, portable, and uses WAL mode.
5. **Why Vanilla JS was used**: Instant execution in browser without npm build overhead.
6. **Role-Based Access Control**: Enforced in `RoleMiddleware.php` to prevent unauthorized role access.
7. **Attendance Appeals**: Students dispute absences with proof; teacher approval automatically updates attendance %.
8. **AI Quiz Generator**: Reads slide chunks and produces structured MCQs/Short Answer questions.
9. **Executive Copilot**: Maps natural language questions to safe SQL queries and formats the results.
10. **Academic Integrity**: Combines 5-word shingle similarity (plagiarism) with perplexity heuristics (AI detection).

---

### C. 10 Technical Terms You Should Know

1. **RAG (Retrieval-Augmented Generation)**: Supplying external documents to an AI before it answers.
2. **Embeddings**: Converting text into arrays of numbers (vectors) representing semantic meaning.
3. **BM25**: A probabilistic ranking algorithm for keyword searching.
4. **Bcrypt**: A secure, salted password hashing algorithm.
5. **CSRF (Cross-Site Request Forgery)**: An attack prevented by secret tokens on mutating forms.
6. **SPA (Single Page Application)**: A web app that updates views dynamically without reloading the browser.
7. **PDO (PHP Data Objects)**: A secure database abstraction layer in PHP preventing SQL injection.
8. **WAL (Write-Ahead Logging)**: A high-performance SQLite mode allowing simultaneous reads and writes.
9. **Shingling**: Grouping consecutive words (n-grams) to detect text overlap and plagiarism.
10. **Human-in-the-Loop (HITL)**: AI assists and drafts, but a human must give final approval.

---

### D. 5-Minute Presentation Speech Script

> *"Good morning, respected teacher. Today I am presenting **PAI Class**, an AI-native Learning Management System developed for the Punjab Tianjin University of Technology.*
>
> *Traditional university LMS platforms are often slow, difficult to use on mobile devices, and disconnected from modern AI. We built PAI Class from the ground up using a lightweight, micro-MVC architecture in PHP 8.4 on the backend and pure Vanilla JavaScript and CSS3 on the frontend—requiring zero heavy build steps.*
>
> *The system features three distinct portals:*
> *First, the **Student Portal**, which gives students an academic health dashboard, attendance percentage gauges, quiz canvas, and a 24/7 **Subject AI Tutor**. When a student asks a question about their course, our Retrieval-Augmented Generation (RAG) pipeline searches the instructor's uploaded lecture slides and delivers an answer with exact slide citations in English or Urdu.*
>
> *Second, the **Teacher Portal**, featuring a mobile-first **Swipe Attendance** system where teachers mark roll call in seconds, an Attendance Appeals Center to resolve disputes with student medical proofs, and an **AI Pre-Grading Queue** that evaluates assignments against teacher rubrics while checking for plagiarism.*
>
> *Third, the **Admin Portal**, which manages campus departments, courses, faculty, and includes a **Smart AI CSV Importer** to onboard entire student cohorts automatically.*
>
> *The database runs on **SQLite 3** via PDO with 34 relational tables, providing zero-configuration reliability and portability. All passwords use Bcrypt cost-12 hashing, and routes are protected by role-based middlewares and CSRF tokens.*
>
> *Thank you, and I am now ready for your questions."*

---

### E. 10-Minute Detailed Presentation Speech Script

> *"Good morning, respected teacher and evaluation committee. Today I am presenting our comprehensive technical audit and demonstration of **PAI Class**, an AI-native Higher Education Operating System.*
>
> *### 1. Problem & Vision*
> *Universities face high administrative overhead: manual attendance roll calls, delayed grading, and students struggling to get quick help on lecture slides. We engineered PAI Class to solve these challenges by combining clean software engineering with state-of-the-art AI.*
>
> *### 2. Architecture & Tech Stack*
> *Rather than relying on bloated frameworks, we developed a custom Micro-MVC in native typed PHP 8.4. Our Front Controller routes requests through dynamic regular expressions, executing authentication, role-based access, and CSRF middlewares.*
> *On the frontend, we built a modular Single Page Application in Vanilla ES6+ JavaScript. All views render dynamically into the DOM using client-side hash routing, giving users an instantaneous, app-like experience without npm build steps.*
>
> *### 3. Database Layer*
> *Our database layer uses **SQLite 3** via PDO, running in Write-Ahead Logging (WAL) mode for concurrency. We engineered 34 relational tables covering users, enrollments, attendance sessions, assignments, results, and RAG vector chunks. All queries use prepared statements with parameter binding to prevent SQL injection.*
>
> *### 4. Key Academic Innovations*
> *1. **RAG Subject AI Tutor**: When instructors upload lecture PDFs, Poppler extracts the text and our chunker creates 512-token segments. We generate 1024-dimensional embeddings via Mistral AI. When a student asks a question, our Hybrid Retriever combines BM25 lexical ranking with vector cosine similarity to extract the top-6 passages, prompting the LLM to provide grounded answers with slide citations in English or Urdu.*
> *2. **Smart Swipe Attendance & Appeals**: Teachers take attendance via touch swipe gestures on mobile or keyboard shortcuts. If a student is absent, they can submit an Attendance Appeal with supporting evidence, which updates the official attendance percentage upon teacher approval.*
> *3. **AI Pre-Grading & Integrity**: The system runs OCR on student submissions, calculates 5-word shingle similarity against peers to detect plagiarism, and pre-grades submissions against rubrics following a strict Human-in-the-Loop model where teachers have final release authority.*
> *4. **Executive & Student Copilots**: Natural language assistants that route analytical queries to safe SQL aggregations for attendance risk and deadline tracking.*
>
> *All security controls—including Bcrypt password hashing, HttpOnly session cookies, and rate limiting—are fully implemented. Thank you for your time, and I welcome any technical questions."*

---

## 21. RED FLAGS / Things You Should NOT Claim in Your Presentation

⚠️ **Do NOT make the following claims during your presentation (Examiners will catch them!):**

1. ❌ **Do NOT say "I used React / Vue / Angular / Node.js"**
   - *Truth*: The frontend is 100% **Vanilla JavaScript (ES6+)** and CSS3. There is no React or node build step.
2. ❌ **Do NOT say "I used Laravel / Symfony"**
   - *Truth*: The backend is a **Custom Micro-MVC framework** written in pure PHP.
3. ❌ **Do NOT say "I used MySQL / PostgreSQL on a dedicated database server"**
   - *Truth*: The active database is **SQLite 3** stored in the file `storage/database/ptut.sqlite`.
4. ❌ **Do NOT say "The AI grades students automatically without teacher intervention"**
   - *Truth*: The system uses **Human-in-the-Loop (HITL)**. The AI only *drafts* grades; a teacher must review and click "Approve & Release".
5. ❌ **Do NOT say "The AI searches the live internet (like Turnitin or Google)"**
   - *Truth*: The AI tutor searches **only the teacher's uploaded course documents**, and plagiarism checks only compare against classmates in the same assignment.
6. ❌ **Do NOT say "The chat uses WebSockets"**
   - *Truth*: Direct messaging uses **HTTP AJAX polling** (periodic fetching).
7. ❌ **Do NOT say "Anyone can register on the website"**
   - *Truth*: There is no public student registration form; accounts are provisioned by Administrators or imported via CSV.

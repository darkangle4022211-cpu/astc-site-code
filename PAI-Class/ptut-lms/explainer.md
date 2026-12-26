# PAI Class — Comprehensive Architecture & System Explainer

> **PAI Class** is an enterprise-grade, AI-native Learning Management System (LMS) with intelligent attendance tracking, RAG-powered course chatbots, automated assignment grading, and comprehensive academic administration.

---

## 📑 Table of Contents

1. [Executive Overview & Vision](#1-executive-overview--vision)
2. [Complete Technology Stack](#2-complete-technology-stack)
3. [System Architecture & Core Directory Structure](#3-system-architecture--core-directory-structure)
4. [End-to-End System Pipelines](#4-end-to-end-system-pipelines)
   - [4.1 Request Lifecycle & Custom MVC Pipeline](#41-request-lifecycle--custom-mvc-pipeline)
   - [4.2 Authentication, RBAC & Session Security](#42-authentication-rbac--session-security)
   - [4.3 Smart Course Resource & AI RAG Knowledge Indexing](#43-smart-course-resource--ai-rag-knowledge-indexing)
   - [4.4 Assignment Workflow, AI OCR & Document Authenticity Pipeline](#44-assignment-workflow-ai-ocr--document-authenticity-pipeline)
   - [4.5 Swipe Attendance & Attendance Appeal Pipeline](#45-swipe-attendance--attendance-appeal-pipeline)
   - [4.6 Academic Result Calculation & GPA Engine](#46-academic-result-calculation--gpa-engine)
   - [4.7 Real-Time Direct Messaging & Polling Pipeline](#47-real-time-direct-messaging--polling-pipeline)
   - [4.8 Smart AI Bulk CSV Import Pipeline](#48-smart-ai-bulk-csv-import-pipeline)
5. [Database Architecture (Dual-Engine Mode)](#5-database-architecture-dual-engine-mode)
6. [Security & Hardening Standards](#6-security--hardening-standards)
7. [Default Demo Credentials & Roles](#7-default-demo-credentials--roles)
8. [Installation & Deployment Guide](#8-installation--deployment-guide)

---

## 1. Executive Overview & Vision

PAI Class was engineered to solve traditional LMS shortcomings by seamlessly fusing modern web design with state-of-the-art AI intelligence.

```mermaid
graph TB
    subgraph Users["University Stakeholders"]
        Admin["🛡️ Administrator"]
        Teacher["👩‍🏫 Teacher / Professor"]
        Student["🧑‍🎓 Student"]
    end

    subgraph Portals["Client Single Page Applications"]
        AdminPortal["Admin Single-Page App (/admin)"]
        TeacherPortal["Teacher Single-Page App (/teacher)"]
        StudentPortal["Student Single-Page App (/student)"]
    end

    subgraph CoreEngine["PAI Class PHP Core Engine"]
        Router["Router & CSRF Guard"]
        Controllers["Domain Controllers"]
        AIService["AI & RAG Engine (Mistral / OpenAI)"]
        DB["Dual Engine Database (SQLite / MongoDB)"]
    end

    Admin --> AdminPortal
    Teacher --> TeacherPortal
    Student --> StudentPortal

    AdminPortal --> Router
    TeacherPortal --> Router
    StudentPortal --> Router

    Router --> Controllers
    Controllers --> AIService
    Controllers --> DB
```

### Core Value Propositions
- **AI RAG Subject Chatbot**: Students ask questions about course lectures, getting immediate answers grounded strictly in instructor-uploaded slides/PDFs (in English and Urdu).
- **Automated AI Grading & Document Authenticity**: Scans student assignment uploads via OCR, verifies content authenticity, flags AI-generated texts, and drafts grading rubrics.
- **Smart Swipe Attendance**: Mobile-first touch/keyboard swipe interface with real-time percentage calculations and a transparent Student-Teacher appeal workflow.
- **Zero Build-Step Architecture**: High-speed, maintainable plain PHP 8.3+ backend and modular vanilla JavaScript frontend.

---

## 2. Complete Technology Stack

| Layer | Technologies & Libraries | Key Responsibilities |
| :--- | :--- | :--- |
| **Backend Language** | **PHP 8.3+** (Native Typed PHP) | PSR-compliant backend routing, controllers, models, and business logic. |
| **Framework Style** | **Custom Micro-MVC Framework** | Zero external bloated framework overhead; sub-millisecond response times. |
| **Database Engine** | **Dual Engine**: SQLite (PDO) & MongoDB | Built-in SQLite PDO adapter for zero-setup local deployment + native MongoDB BSON compatibility. |
| **Frontend Runtime** | **Vanilla ES6+ JavaScript** | Modular Single Page Application (SPA) router, client-side state management, reactive modals, polling timers. |
| **Styling & Design** | **Vanilla CSS3 (Design Tokens)** | Custom CSS variable design system, glassmorphism, flexbox/grid layouts, WCAG 4.5:1 contrast, 100% mobile-first responsiveness. |
| **AI / LLM Integration** | **Mistral AI / OpenAI API / Fallback Engine** | RAG retrieval, query embedding, grading evaluation, and natural language copilot. |
| **Document Processing** | **Poppler Utils (`pdftotext`) & PHP FileInfo** | Automated text extraction from course PDFs, syllabi, and assignment submissions. |

---

## 3. System Architecture & Core Directory Structure

```
ptut-lms/
├── app/
│   ├── Controllers/            # HTTP Request Handlers
│   │   ├── AdminController.php         # Course resources, RAG indexing, announcements
│   │   ├── AuthController.php          # Login, logout, registration, password reset
│   │   ├── ChatController.php          # 1:1 Direct student-teacher messaging
│   │   ├── CourseController.php        # Course listing, enrollments, syllabi
│   │   ├── DashboardController.php     # Role-aware metrics & stats
│   │   ├── GradingController.php       # Assignment submission grading & AI review
│   │   ├── NotificationController.php  # User notifications & contacts
│   │   ├── RagController.php           # AI RAG query & document search
│   │   ├── SettingsController.php      # University branding & app settings
│   │   ├── TicketController.php        # Helpdesk support tickets
│   │   └── UserManagementController.php# Student/Teacher CRUD & Smart AI CSV import
│   ├── Core/                   # Foundation Framework
│   │   ├── Auth.php                    # Authentication & Session verification
│   │   ├── Database.php                # Dual-mode Database layer (SQLite & Mongo)
│   │   ├── Request.php                 # HTTP Request wrapper (JSON, Files, Query)
│   │   ├── Response.php                # JSON / Download / Redirect responses
│   │   ├── Router.php                  # RESTful API route dispatcher
│   │   ├── Setting.php                 # App settings model
│   │   ├── Uploader.php                # Secure file validation & upload handler
│   │   └── Validator.php               # Server-side input validation engine
│   ├── Models/                 # Data Models & Entities (User, Course)
│   └── Services/               # Domain Business Logic
│       ├── AIService.php               # Mistral/OpenAI RAG & Copilot connector
│       ├── AttendanceWarningService.php# Low-attendance calculations & alert triggers
│       ├── NotificationService.php     # In-app push notifications
│       ├── StatsService.php            # Campus-wide & teacher statistics
│       └── TicketService.php           # Support ticket lifecycle
├── config/                     # Configuration
│   ├── config.php                      # DB, Mail, App, and AI credentials
│   └── routes.php                      # REST API routing contract
├── database/                   # Database Assets
│   ├── schema.sql                      # SQLite relational table definitions
│   └── seed.php                        # Comprehensive university demo data seeder
├── public/                     # Public Web Root
│   ├── index.php                       # Front controller & static asset router
│   ├── login.php                       # Authentication portal
│   ├── student/index.php               # Student Single-Page App entry point
│   ├── teacher/index.php               # Teacher Single-Page App entry point
│   ├── admin/index.php                 # Admin Single-Page App entry point
│   └── assets/
│       ├── css/app.css                 # Master Design System stylesheet
│       └── js/                         # Frontend client modules
│           ├── app.js                  # API client, SPA router, Toast, Modal
│           ├── components.js           # Reusable UI component templates
│           ├── portal.js               # Shell layout, sidebar, notifications
│           ├── student.js              # Student dashboard, assignments, results
│           ├── teacher.js              # Teacher dashboard, attendance, grading
│           ├── admin.js                # Admin management panels & CSV importer
│           ├── subject-ai.js           # Course RAG chatbot widget
│           └── teacher-grading.js      # AI assignment grading & OCR modal
└── storage/                    # Server storage
    ├── uploads/                        # User-uploaded PDFs, avatars, submissions
    └── cache/                          # Temporary extracted texts & RAG indexes
```

---

## 4. End-to-End System Pipelines

### 4.1 Request Lifecycle & Custom MVC Pipeline

1. **Incoming Request**: Web server (PHP-S / Nginx) routes all HTTP requests to `public/index.php`.
2. **Session & Environment**: `app/bootstrap.php` loads configuration, registers error handlers, and initiates the secure session.
3. **Routing Match**: `App\Core\Router` evaluates URI, HTTP method, and middleware (Role checks & CSRF tokens).
4. **Controller Execution**: Selected Controller executes action, interacts with `Database` or `Services`.
5. **JSON Response**: Standardized JSON envelope returned: `{ "status": "success", "data": {...}, "message": "..." }`.

---

### 4.2 Authentication, RBAC & Session Security

```mermaid
sequenceDiagram
    autonumber
    actor User as User (Browser)
    participant Auth as AuthController
    participant DB as Database (users)
    participant Session as Session & CSRF

    User->>Auth: POST /api/auth/login (email, password, role)
    Auth->>DB: findOne('users', { email, status: 'active' })
    DB-->>Auth: User record (with passwordHash)
    Auth->>Auth: password_verify(password, passwordHash)
    alt Invalid credentials
        Auth-->>User: 401 Unauthorized ("Invalid email or password")
    else Valid credentials
        Auth->>Session: Session::regenerate() & store userId, role
        Auth->>DB: updateById('users', id, { lastLoginAt: now() })
        Auth-->>User: 200 OK ({ id, email, role, profile })
        User->>User: Redirect to /student, /teacher, or /admin
    end
```

---

### 4.3 Smart Course Resource & AI RAG Knowledge Indexing

When a professor uploads lecture slides, textbook chapters, or PDFs into a course:

```mermaid
flowchart TD
    A[Teacher uploads Course PDF] --> B[Uploader::handle validates MIME & Size]
    B --> C[Stored in storage/uploads/courses/]
    C --> D[PDF Extractor: pdftotext extracts raw text]
    D --> E[Text Chunker: split into 500-token semantic chunks]
    E --> F[Stored in Course Resources & Indexed]
    
    G[Student asks Subject Chatbot] --> H[Semantic Keyword & Chunk Matcher]
    H --> I[Relevant Lecture Context Retrieved]
    I --> J[Prompt assembled with Course Context]
    J --> K[Mistral AI / LLM Engine Generates Grounded Answer]
    K --> L[Answer returned with Source Citations & Bilingual UR/EN Support]
```

---

### 4.4 Assignment Workflow, AI OCR & Document Authenticity Pipeline

```mermaid
sequenceDiagram
    autonumber
    actor T as Teacher
    actor S as Student
    participant API as GradingController
    participant AI as AIService
    participant DB as Database

    T->>API: POST /api/courses/{id}/assignments (Create Assignment)
    API->>DB: Insert assignment record
    DB-->>S: In-app Notification created ("New Assignment Posted")
    
    S->>API: POST /api/assignments/{id}/submit (Upload PDF/Doc)
    API->>DB: Insert submission with file path
    
    T->>API: Open Grading Review Modal
    API->>AI: analyzeSubmission(submissionId, assignmentPrompt)
    AI->>AI: Extract text via OCR & evaluate rubric
    AI->>AI: AI Plagiarism & AI-Generation Probability Scan
    AI-->>T: Suggested Score (e.g. 18/20), Feedback & Authenticity Flag
    T->>API: POST /api/grading/publish (Confirm Score & Publish)
    API->>DB: Update submission status to 'graded'
    DB-->>S: Notification & Result updated on Student Dashboard
```

---

### 4.5 Swipe Attendance & Attendance Appeal Pipeline

1. **Teacher Attendance Sheet**:
   - Opens `/teacher#attendance?id={courseId}`.
   - Loads enrolled student list for the subject.
   - Teachers mark **Present (P)**, **Absent (A)**, or **Leave (L)** via smooth swipe cards or 1-tap touch buttons.
   - Saves as Draft or Submits to finalize.
2. **Real-Time Percentage & Alerts**:
   - `AttendanceWarningService` calculates aggregate attendance percentages.
   - Students falling below the 75% threshold receive automated warning alerts.
3. **Student Appeal Flow**:
   - Student navigates to `/student#attendance` and clicks **Appeal for Correction**.
   - Submits reason and optional evidence document (e.g., medical certificate).
   - Teacher receives notification, reviews the appeal under **Attendance Appeals**, and clicks **Approve** (which instantly flips the attendance status and recalculates percentages) or **Reject**.

---

### 4.6 Academic Result Calculation & GPA Engine

- Instructors input marks for course components:
  - **Quizzes** (15%)
  - **Assignments** (15%)
  - **Midterm Exam** (30%)
  - **Final Exam** (40%)
- The system automatically calculates weighted totals, assigns letter grades (`A+`, `A`, `B+`, `B`, `C`, `D`, `F`), calculates standard Grade Point Average (GPA on a 4.0 scale), and computes cumulative CGPA for student transcripts upon publishing.

---

### 4.7 Real-Time Direct Messaging & Polling Pipeline

- **1:1 Communication**: Students can message any of their enrolled course teachers; teachers can message any enrolled student.
- **Zero Configuration Polling**: Frontend uses lightweight 3-second heartbeat polling (`/api/chat/{id}/messages`) to synchronize conversation streams in real-time.

---

### 4.8 Smart AI Bulk CSV Import Pipeline

The Admin Panel includes a Smart AI heuristic mapping engine that accepts any CSV layout:
1. **Fuzzy Header Mapping**: Matches column synonyms (`Student Name`, `Email Address`, `Roll No.`, `Term`, `Dept`).
2. **Dynamic Department & Program Resolution**: Looks up departments by code or name substring.
3. **Auto-Generation Fallback**: Auto-generates clean university emails, roll numbers, and default passwords (`Student@123`) if omitted.
4. **Batch Upsert**: Creates new student accounts or updates existing profiles in a single bulk operation.

---

## 5. Database Architecture (Dual-Engine Mode)

PAI Class supports two database engines via `app/Core/Database.php`:

### Collections / Tables Overview

```mermaid
erDiagram
    USERS ||--o{ ENROLLMENTS : has
    USERS ||--o{ SUBMISSIONS : submits
    USERS ||--o{ NOTIFICATIONS : receives
    DEPARTMENTS ||--o{ PROGRAMS : offers
    DEPARTMENTS ||--o{ COURSES : belongs_to
    COURSES ||--o{ ENROLLMENTS : contains
    COURSES ||--o{ ASSIGNMENTS : contains
    COURSES ||--o{ ATTENDANCE : tracks
    COURSES ||--o{ RESULTS : records
    ASSIGNMENTS ||--o{ SUBMISSIONS : receives
    CHATS ||--o{ MESSAGES : contains
```

---

## 6. Security & Hardening Standards

- **CSRF Token Protection**: All mutating requests (POST, PUT, DELETE) require a valid `X-CSRF-Token` header.
- **Bcrypt Password Hashing**: Passwords stored using native `password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12])`.
- **SQL Injection Defense**: All queries execute with parameterized PDO prepared statements.
- **Upload Hardening**: File uploads validated for extension, file size, and verified via MIME type inspection (`finfo`).
- **XSS Sanitization**: All user-supplied data escaped via `escapeHtml()` on the frontend and `e()` in server templates.

---

## 7. Default Demo Credentials & Roles

| Role | Username / Email | Password | Primary Portal URL |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@ptut.edu.pk` | `Admin@123` | [http://127.0.0.1:8000/admin](http://127.0.0.1:8000/admin) |
| **Teacher** | `ahmed.raza@ptut.edu.pk` | `Teacher@123` | [http://127.0.0.1:8000/teacher](http://127.0.0.1:8000/teacher) |
| **Student** | `ziakhank@gmail.com` | `Student@123` | [http://127.0.0.1:8000/student](http://127.0.0.1:8000/student) |
| **Alternative Student**| `tayyab.aslam@student.ptut.edu.pk` | `Student@123` | [http://127.0.0.1:8000/student](http://127.0.0.1:8000/student) |

---

## 8. Installation & Deployment Guide

### Local Development
```bash
# 1. Clone repository
git clone <repo-url> ptut-lms
cd ptut-lms

# 2. Seed database
php database/seed.php

# 3. Start local PHP development server
php -S 127.0.0.1:8000 -t public public/index.php
```

### Production Deployment (Nginx + PHP-FPM)
Configure Nginx to route all traffic through `public/index.php`:
```nginx
server {
    listen 80;
    server_name lms.yourdomain.edu.pk;
    root /var/www/ptut-lms/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

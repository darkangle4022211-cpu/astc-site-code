# Product Brief: PTUT LMS & Attendance System

## What This Is

A self-hosted Learning Management System for the Punjab Tianjin University of
Technology (PTUT). It is built in plain PHP 8.3+ with MongoDB as the current
runtime database, vanilla JavaScript in three single-page-app portals, and a
Groq-backed AI assistant for course Q&A and quiz generation. No cloud services,
no build step, no npm packages are required to run it.

## Who It Is For

| Role | What they do |
| ---- | ------------ |
| **Students** | Track attendance and grades, submit assignments, sit timed quizzes, ask the subject chatbot questions about uploaded lecture material, raise support tickets, message teachers. |
| **Teachers** | Mark attendance, create and publish assignments, enter results, build quizzes (with AI-generated question chips), upload course documents for the subject chatbot, send low-attendance warning emails. |
| **Admins** | Manage departments, programs, courses, enrollments, and all user accounts. Publish announcements, manage system settings and tickets. |

There is no multi-tenancy. This is a single-institution deployment.

---

## Honest Status

### Built and working

| Feature | Notes |
| ------- | ----- |
| Three portals (student / teacher / admin) | Vanilla JS SPA per role, served from `public/{student,teacher,admin}/index.php` |
| Authentication | Session-based, bcrypt cost 12, CSRF protection, rate-limited login |
| RBAC | Three roles enforced at the routing layer via `RoleMiddleware` |
| Departments / Programs / Courses | Full CRUD, admin-only creation |
| Enrollment management | Admin enrolls students into courses; teachers see their rosters |
| Attendance | Teacher marks sheets (present / absent / leave), draft + submit flow, per-student and per-course percentage calculations |
| Automated low-attendance warnings | Configurable threshold (default 70%), warning emails generated and sent via SMTP or logged |
| Leave requests | Students request a leave date; teacher approves or rejects |
| Assignments | Teacher creates with file attachments, students submit, teacher grades |
| Results | Component-based entry (mid / final / lab etc.), GPA calculation, publish / unpublish |
| Chat & notifications | Student–teacher direct messaging, in-app notifications, announcements |
| Support tickets | Create / reply / status flow for all roles |
| AI assistant (general) | Context-aware answers about the user's own attendance, assignments, results (not course content) |
| Subject chatbot (RAG) | Course-scoped Q&A from uploaded lecture documents (PDF, DOCX, PPTX, TXT, Markdown) |
| Quiz module | Teacher creates quizzes with AI-generated question chips; students sit timed attempts with server-authoritative deadlines |
| PDF indexing via pdftotext | Requires `poppler-utils` installed on the server |
| Bilingual retrieval (English + Urdu) | BM25 in PHP with Unicode normalisation for Urdu letter variants |
| SQL migration layer (not yet active) | `app/Core/Connection.php` (PDO, SQLite + PostgreSQL) and `app/Database/Schema.php` (32 tables) exist and are tested, but the app still runs on MongoDB |
| Profile management | Avatar upload, password change |
| CSV import / export | Student bulk import, student export |
| Admin settings | University name, contact info, system-level toggles |

### Not built

| Feature | Reason / Status |
| ------- | --------------- |
| AI pre-grading of assignments with Approve & Release | Not implemented. Short-answer quiz questions route to human review; assignment pre-grading is out of scope for this release. |
| Integrity / plagiarism signals | Not implemented. |
| Teacher Executive Copilot | Not implemented. |
| Attendance appeal flow | Not implemented. Leave-request flow exists but is not an appeal against a recorded absence. |
| Urgent Action Center dashboard widget | Not implemented. |
| Offline / PWA mode | Not implemented. There is no service worker, no IndexedDB sync. |
| Predictive risk scoring (ML) | Attendance-threshold warnings exist; ML-based risk modelling does not. |
| Mermaid / canvas diagram rendering | Not implemented. |
| Flashcard generation | Not implemented. |
| Swagger / OpenAPI documentation | Not generated. Routes are defined in `config/routes.php`. |
| Sentry / Pino / Netdata monitoring | Not integrated. The app has a file-based logger (`App\Core\Logger`). |
| Vector-based RAG retrieval | Groq has no embeddings endpoint. Atlas Vector Search is cloud-only and unavailable on a self-hosted server. Retrieval is lexical (BM25). |

---

## Key Technical Constraints

These are not implementation details — they shaped decisions that are visible
to users.

**Atlas Vector Search is cloud-only.** The original design doc called for RAG
using MongoDB Vector Search with Groq embeddings. Both are unavailable:
Vector Search requires MongoDB Atlas (a cloud service), and Groq has no
embeddings endpoint — its `/openai/v1/embeddings` route returns
`404 model_not_found` and the account's model list contains zero embedding
models. Retrieval therefore runs lexically (BM25) rather than by semantic
similarity.

**MongoDB's text index does not support Urdu.** `createIndex({body:"text"},{default_language:"urdu"})`
is rejected by the server; only 15 European languages are supported. This is
why BM25 is implemented in PHP with explicit Urdu Unicode normalisation, rather
than delegating to a database text index.

**PDF indexing depends on an external binary.** `pdftotext` (from
poppler-utils) must be installed on the server. Without it, PDF uploads succeed
(the file is stored) but indexing fails with an actionable error message.

---

## Deployment Profile

- PHP 8.3+ with `ext-mongodb`, `mbstring`, `openssl`, `fileinfo`, `curl`, `intl`
- MongoDB 6+ running locally (default: `127.0.0.1:27017`)
- Nginx + PHP-FPM or PHP's built-in server for development
- No Docker required, no Redis, no Node runtime (except for `tests/frontend_test.mjs`)
- `poppler-utils` required for PDF indexing (`apt install poppler-utils` or `dnf install poppler-utils`)

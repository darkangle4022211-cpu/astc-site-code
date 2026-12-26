# PTUT LMS & Attendance System

A production-ready Learning Management System with attendance tracking and an AI assistant for the Punjab Tianjin University of Technology (PTUT). Built with plain PHP, MongoDB, and vanilla JavaScript — no build step required.

## Features

- **Three portals** — Student, Teacher, and Admin, each a single-page app served by PHP entry points.
- **Dashboard** — role-aware stats, trend charts, at-risk student alerts, recent activity.
- **Courses & Programs** — department/program/course management, enrollments, course resources.
- **Attendance** — teacher marks sheets with swipe gestures (present / absent / leave), draft + submit flow, session history, per-course and overall student percentages, automated low-attendance warnings.
- **Assignments** — create/edit/delete with file attachments, student submissions, grading.
- **Results** — component-based (mid/final/lab etc.) result entry, publish/unpublish, GPA calculation.
- **Chat & Notifications** — student–teacher messaging, notifications, announcements.
- **AI Assistant** — context-aware answers about attendance, assignments, and results (local engine included).
- **Admin tools** — user management, CSV import/export, tickets, settings, warnings, leave requests.
- **Security** — CSRF protection, role-based access, rate limiting, bcrypt password hashing, password reset, upload validation.

## Requirements

- PHP >= 8.3 (developed on 8.4) with extensions: `mongodb`, `intl`, `mbstring`, `curl`, `openssl`, `fileinfo`
- MongoDB server (tested on MongoDB 8.3) running on `127.0.0.1:27017`
- `pdftotext` from **poppler-utils** — required for PDF indexing in the subject chatbot.
  Without it, PDF uploads are stored but indexing fails with an actionable error.

  ```bash
  # Fedora / RHEL / AlmaLinux
  dnf install poppler-utils

  # Debian / Ubuntu
  apt install poppler-utils
  ```

## Setup

1. **Install PHP + MongoDB** and ensure the `mongodb` PHP extension is enabled.

2. **Configure** — optional, defaults work out of the box:
   - `config/config.php` for app/database/mail/AI settings, or via environment variables (see below).
   - MongoDB connection defaults to `mongodb://127.0.0.1:27017`, database `ptut_lms`.

3. **Seed the database** (creates collections, indexes, settings, and demo data):

   ```bash
   php database/seed.php
   ```

4. **Start the development server:**

   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

5. Open `http://127.0.0.1:8000` and log in.

## Demo credentials

| Role    | Email                       | Password      |
| ------- | --------------------------- | ------------- |
| Admin   | `admin@ptut.edu.pk`         | `Admin@123`   |
| Teacher | `ahmed.raza@ptut.edu.pk`    | `Teacher@123` |
| Student | see first enrolled student  | `Student@123` |

> Student emails are generated randomly at seed time. Run `php database/seed.php` output or query the `users` collection to list them (format: `firstname.lastname@student.ptut.edu.pk`, e.g. `tayyab.aslam@student.ptut.edu.pk`).

## Production deployment (nginx + PHP-FPM)

Serve the app with `public/` as the web root and route all requests to `public/index.php`:

```nginx
server {
    listen 80;
    server_name lms.example.com;
    root /var/www/ptut-lms/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|svg|ico|woff2?)$ {
        expires 30d;
    }
}
```

Ensure `storage/` is writable by the web server user (sessions, logs, uploads).

## Environment variables

Create a local `.env` file from `.env.example` and do not commit `.env` to GitHub:

```bash
cd ptut-lms
copy .env.example .env
```

Then fill the values for your local environment. The repository ignores `.env` by default, so secrets such as `SMTP_PASS` and `AI_API_KEY` remain private.

### Core

| Variable         | Default                      | Description                         |
| ---------------- | ---------------------------- | ----------------------------------- |
| `APP_ENV`        | `production`                 | `development` enables stack traces  |
| `APP_DEBUG`      | `false`                      | Set to `true` in development        |
| `APP_URL`        | `http://localhost:8000`      | Base URL used in emails/redirects   |

### MongoDB (current runtime)

| Variable         | Default                      | Description                         |
| ---------------- | ---------------------------- | ----------------------------------- |
| `MONGO_URI`      | `mongodb://127.0.0.1:27017`  | MongoDB connection string           |
| `MONGO_DB`       | `ptut_lms`                   | Database name                       |

### SQL (in-progress migration — not yet active)

The SQL layer exists (`app/Core/Connection.php`, `app/Database/Schema.php`) but
the app still runs on MongoDB. These variables configure the future SQL backend.

| Variable         | Default                      | Description                         |
| ---------------- | ---------------------------- | ----------------------------------- |
| `DB_DRIVER`      | `sqlite`                     | `sqlite` or `pgsql`                 |
| `DB_SQLITE_PATH` | `storage/database/ptut.sqlite` | SQLite file path                  |
| `DB_HOST`        | `127.0.0.1`                  | PostgreSQL host                     |
| `DB_PORT`        | `5432`                       | PostgreSQL port                     |
| `DB_NAME`        | `ptut_lms`                   | PostgreSQL database name            |
| `DB_USER`        | `ptut`                       | PostgreSQL username                 |
| `DB_PASS`        | *(empty)*                    | PostgreSQL password                 |

### Mail

| Variable         | Default                      | Description                         |
| ---------------- | ---------------------------- | ----------------------------------- |
| `MAIL_TRANSPORT` | `log`                        | `log` writes to file, `smtp` sends  |
| `MAIL_FROM`      | `no-reply@ptut.edu.pk`       | Sender address                      |
| `SMTP_HOST`      | `smtp.gmail.com`             | SMTP server                         |
| `SMTP_PORT`      | `587`                        | SMTP port                           |
| `SMTP_USER`      | *(empty)*                    | SMTP username                       |
| `SMTP_PASS`      | *(empty)*                    | SMTP password                       |
| `SMTP_SECURE`    | `tls`                        | `tls`, `ssl`, or empty              |

### AI — Chat (required for chatbot and quiz generation)

Any OpenAI-compatible endpoint works. Groq is the default cloud provider;
Ollama works for fully on-premise deployments.

| Variable           | Default                 | Description                          |
| ------------------ | ----------------------- | ------------------------------------ |
| `AI_CHAT_BASE_URL` | *(empty)*               | e.g. `https://api.groq.com/openai/v1` |
| `AI_CHAT_API_KEY`  | *(empty)*               | API key (leave empty for Ollama)     |
| `AI_CHAT_MODEL`    | `llama-3.1-8b-instant`  | Model name                           |
| `AI_CHAT_LABEL`    | `groq`                  | Displayed in the admin health view   |
| `AI_CHAT_TIMEOUT`  | `30`                    | HTTP timeout in seconds              |

Legacy keys `AI_API_URL`, `AI_API_KEY`, and `AI_MODEL` are still read and take
effect when the `AI_CHAT_*` keys are unset, so existing installs keep working.

### AI — Embeddings (optional)

**Groq has no embeddings endpoint.** Pointing `AI_EMBED_BASE_URL` at Groq will
fail with 404. Without a separate embedding provider, retrieval runs in lexical
mode (BM25), which is the correct default for a Groq-only deployment.

| Variable              | Default         | Description                                    |
| --------------------- | --------------- | ---------------------------------------------- |
| `AI_EMBED_PROVIDER`   | `none`          | `none` or `openai-compat`                      |
| `AI_EMBED_BASE_URL`   | *(empty)*       | e.g. `http://127.0.0.1:11434/v1` (Ollama)     |
| `AI_EMBED_API_KEY`    | *(empty)*       | API key (leave empty for Ollama)               |
| `AI_EMBED_MODEL`      | *(empty)*       | e.g. `bge-m3` or `text-embedding-3-small`     |
| `AI_EMBED_DIMENSIONS` | `768`           | Vector dimensions for the chosen model         |
| `AI_EMBED_BATCH_SIZE` | `64`            | Texts per embedding batch call                 |
| `AI_EMBED_TIMEOUT`    | `60`            | HTTP timeout in seconds                        |

### RAG tuning

| Variable            | Default | Description                                          |
| ------------------- | ------- | ---------------------------------------------------- |
| `RAG_CHUNK_TOKENS`  | `512`   | Target chunk size in approximate tokens              |
| `RAG_CHUNK_OVERLAP` | `50`    | Overlap between adjacent chunks in approximate tokens |
| `RAG_TOP_K`         | `6`     | Number of passages retrieved per query               |
| `RAG_MIN_SCORE`     | `0.15`  | Minimum BM25 score to include a passage              |

## Login API

The login endpoint requires three fields:

```json
POST /api/auth/login
{ "email": "...", "password": "...", "role": "student" }
```

`role` must be one of `student`, `teacher`, or `admin`. The server looks up
the user by both email and role — supplying the wrong role returns 401 even
if the password is correct.

## Running the tests

Tests are plain PHP and Node scripts. No test framework or npm install is
needed. A running MongoDB server is required for the PHP tests.

```bash
# RAG pipeline: text extraction, indexing, BM25 retrieval (English + Urdu),
# subject scoping, grounded answering, re-index idempotency.
# Requires pdftotext (poppler-utils) for the PDF fixture.
php tests/rag_pipeline_test.php

# Quiz module: authoring, server-side timing, answer-leak check,
# grading, short-answer routing, editing after attempts.
php tests/quiz_module_test.php

# SQL schema: builds all 32 tables on SQLite (always) and PostgreSQL
# (if reachable), checks camelCase column names, booleans, JSON columns,
# foreign keys, the rag_chunk_terms inverted index, and transactions.
php tests/schema_test.php

# AI provider: configuration, backward compatibility, live chat round-trip,
# JSON mode, embedding degradation, provider swappability.
php tests/ai_provider_smoke.php

# Front-end integration: loads the real SPA modules in a Node VM with a
# minimal DOM shim, exercises live API endpoints with a real session.
# Requires a running PHP server at http://127.0.0.1:8000.
node tests/frontend_test.mjs
```

The `TEST_STUDENT_EMAIL` environment variable can be set before running
`frontend_test.mjs` to skip the auto-discovery of a student email, which
depends on having enrolled students in the first seeded course.

## Project structure

```
ptut-lms/
├── public/               # Web root (entry point, portal pages, assets)
│   ├── index.php         # Front controller / router
│   ├── login.php, forgot-password.php, reset-password.php
│   ├── student/, teacher/, admin/   # Role portal entry pages
│   └── assets/js/        # SPA bundles + shared core (app, components, portal)
├── app/
│   ├── Core/             # Router, Database (MongoDB), Connection (PDO/SQL),
│   │                     # Auth, Request/Response, Csrf, Session, Uploader...
│   ├── Database/         # Schema.php — 32-table SQL schema (SQLite + PostgreSQL)
│   ├── Middleware/       # Auth, Role, CSRF, Rate-limit
│   ├── Controllers/      # API controllers (18 total)
│   ├── Models/           # Data model helpers (User, Course, Assignment, ...)
│   ├── Services/
│   │   ├── AI/           # Provider abstraction: AI.php factory, ChatProvider,
│   │   │                 # EmbeddingProvider, OpenAICompatChatProvider,
│   │   │                 # OpenAICompatEmbeddingProvider, NullEmbeddingProvider
│   │   ├── RAG/          # TextExtractor, Chunker, Tokenizer (bilingual),
│   │   │                 # Indexer, LexicalRetriever (BM25), RagService
│   │   ├── Quiz/         # QuizGenerator (AI chips), QuizService (timing + grading)
│   │   ├── AIService.php           # Legacy general assistant
│   │   ├── AttendanceWarningService.php
│   │   ├── NotificationService.php
│   │   ├── StatsService.php
│   │   ├── TicketService.php
│   │   └── EmailTemplateService.php
│   └── bootstrap.php     # Bootstrapping / PSR-4 autoload
├── config/
│   ├── config.php        # All app configuration + env-var defaults
│   └── routes.php        # Complete API route table (all 70+ routes)
├── database/
│   └── seed.php          # Schema creation + demo data seeder
├── tests/
│   ├── rag_pipeline_test.php    # End-to-end RAG: extract, index, retrieve, answer
│   ├── quiz_module_test.php     # Quiz lifecycle: authoring, timing, grading
│   ├── schema_test.php          # SQL schema on SQLite + PostgreSQL
│   ├── ai_provider_smoke.php    # Provider config, live round-trip, degradation
│   ├── frontend_test.mjs        # SPA modules in Node VM against live server
│   └── fixtures/                # PDF, DOCX, PPTX, TXT test documents
└── storage/              # Sessions, logs, uploads (must be writable)
```

## License

Internal project for Punjab Tianjin University of Technology.

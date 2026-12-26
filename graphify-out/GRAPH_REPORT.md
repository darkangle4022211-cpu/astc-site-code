# ASTC Site Code (Next.js 15 Cinematic Portal & LMS Hub) — Architecture & Knowledge Graph Report

- **Generated:** 2026-09-24T18:29:42Z
- **Version:** `1.0.0`
- **Architecture Pattern:** Modern Next.js 15 App Router Architecture with React 19, Scroll-Scrub Engine & Supabase
- **Total Nodes:** 10
- **Total Edges:** 8
- **Subsystem Groups:** 4

---

## 1. Executive Summary
Next.js 15 & React 19 web portal for Academic Support and Training Center (ASTC PTUT), featuring a scroll-scrubbed interactive cinematic engine, Student/Teacher LMS portals, Supabase data synchronization, and AI copilot routes.

---

## 2. Subsystems & Component Communities

### 📦 Subsystem: Next.js 15 Core & Routes
*Server-side rendering, streaming API routes, and layouts.*

- **`app/layout.js`** (`layout`): Global Next.js 15 root layout, Google Fonts, and shell styling. *(Path: `site/app/layout.js`)*
- **`app/page.js`** (`view`): Interactive landing page showcasing ASTC training programs and certifications. *(Path: `site/app/page.js`)*
- **`api/ai/chat/route.js`** (`api_route`): Streaming AI academic counselor answering prospective student questions. *(Path: `site/app/api/ai/chat/route.js`)*
- **`api/copilot/route.js`** (`api_route`): Curriculum copilot assisting students with course prerequisites. *(Path: `site/app/api/copilot/route.js`)*

### 📦 Subsystem: Scroll-Scrub Video Engine
*Seamless camera scroll-scrubbing between scenes with MP4 video clips.*

- **`scrub-engine.js`** (`animation_engine`): Lightweight video scroll controller scrubbing HTML5 videos smoothly with wheel events. *(Path: `site/public/vendor/scrub-engine.js`)*
- **`public/video/conn*.mp4`** (`media_assets`): Connected 3D camera flight videos linking campus dioramas. *(Path: `site/public/video/`)*

### 📦 Subsystem: Academic Portals
*Student learning dashboard, Teacher grading suite, and Admin console.*

- **`app/student/page.js`** (`portal_view`): Student LMS: course materials, weekly assignments, and attendance tracker. *(Path: `site/app/student/page.js`)*
- **`app/teacher/page.js`** (`portal_view`): Teacher grading action center, quiz maker, and at-risk student warnings. *(Path: `site/app/teacher/page.js`)*
- **`app/admin/page.js`** (`portal_view`): Administrative control center for department management and leaves. *(Path: `site/app/admin/page.js`)*

### 📦 Subsystem: Supabase & Postgres DB
*Cloud authentication, user profiles, course data, and RLS policies.*

- **`supabase/schema.sql`** (`database_schema`): PostgreSQL relational schema holding users, courses, enrollments, and grades. *(Path: `site/supabase/schema.sql`)*

---

## 3. Communication Protocols & Edge Relationships

- **`next_layout`** ➜ **`landing_page`**: Children Slot *(Protocol: `React Component`)*
- **`landing_page`** ➜ **`scrub_engine`**: new ScrubEngine() *(Protocol: `Client Side`)*
- **`scrub_engine`** ➜ **`video_sequences`**: video.currentTime = f(scroll) *(Protocol: `HTML5 Video`)*
- **`landing_page`** ➜ **`ai_chat_api`**: POST /api/ai/chat *(Protocol: `HTTP Stream`)*
- **`student_portal_view`** ➜ **`copilot_api`**: GET /api/copilot/history *(Protocol: `Fetch API`)*
- **`student_portal_view`** ➜ **`supabase_db`**: SELECT * FROM enrollments *(Protocol: `Supabase SDK`)*
- **`teacher_portal_view`** ➜ **`supabase_db`**: UPDATE grades *(Protocol: `Supabase SDK`)*
- **`admin_portal_view`** ➜ **`supabase_db`**: SELECT * FROM users *(Protocol: `Supabase SDK`)*

---

## 4. End-to-End Data & Lifecycle Flows

### 🔄 Continuous Scroll Flight & Section Reveal
- 1. Visitor scrolls down ASTC homepage
- 2. ScrubEngine captures scroll delta and synchronizes video currentTime
- 3. 3D camera flies through digital campus without jump cuts
- 4. Key story beats triggered (About, Programs, Apply, LMS)
- 5. Student clicks Portal login; authenticated seamlessly into Next.js student route

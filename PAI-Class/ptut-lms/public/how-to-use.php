<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

$uni = App\Core\Setting::university();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>How to Use PAI Class · Interactive User Guide &amp; Benefits</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/landing.css">
  <style>
    .role-guide-nav {
      position: sticky;
      top: 56px;
      background: rgba(245, 245, 247, 0.85);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--apple-border);
      z-index: 900;
      padding: 12px 0;
    }
    .guide-tabs {
      display: flex;
      gap: 10px;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
      padding-bottom: 2px;
    }
    .guide-tabs::-webkit-scrollbar { display: none; }
    .guide-tab-btn {
      padding: 10px 20px;
      border-radius: 99px;
      font-size: 14px;
      font-weight: 700;
      border: 1px solid var(--apple-border);
      background: #fff;
      color: var(--apple-text-2);
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s var(--spring-ease);
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .guide-tab-btn:hover {
      border-color: var(--apple-brand);
      color: var(--apple-text);
    }
    .guide-tab-btn.active {
      background: linear-gradient(135deg, #7c3aed, #4f46e5);
      color: #fff;
      border-color: transparent;
      box-shadow: 0 4px 14px rgba(124, 58, 237, 0.3);
    }
    .guide-tab-btn.active.teacher-tab {
      background: linear-gradient(135deg, #0071e3, #4f46e5);
      box-shadow: 0 4px 14px rgba(0, 113, 227, 0.3);
    }
    .guide-tab-btn.active.admin-tab {
      background: linear-gradient(135deg, #ec4899, #7c3aed);
      box-shadow: 0 4px 14px rgba(236, 72, 153, 0.3);
    }
    .guide-content-section {
      display: none;
      animation: appleFadeIn 0.35s var(--spring-ease) both;
    }
    .guide-content-section.active {
      display: block;
    }
    .benefit-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
      margin-bottom: 50px;
    }
    .benefit-card {
      background: #fff;
      border: 1px solid var(--apple-border);
      border-radius: var(--radius-md);
      padding: 24px;
      box-shadow: var(--shadow-sm);
    }
    .benefit-card h4 {
      font-size: 17px;
      font-weight: 750;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .benefit-card p {
      font-size: 14px;
      color: var(--apple-text-2);
      line-height: 1.5;
    }
  </style>
</head>
<body>

  <!-- ========== Apple Navigation Bar ========== -->
  <header class="apple-nav">
    <div class="container apple-nav-inner">
      <a href="/" class="apple-logo">
        <div class="apple-logo-badge">P</div>
        <span>PAI Class</span>
      </a>

      <nav class="apple-nav-links">
        <a href="/" class="apple-nav-link">← Home Overview</a>
        <a href="#teacher-guide" onclick="showGuideSection('teacher')" class="apple-nav-link">Teachers Guide</a>
        <a href="#student-guide" onclick="showGuideSection('student')" class="apple-nav-link">Students Guide</a>
        <a href="#admin-guide" onclick="showGuideSection('admin')" class="apple-nav-link">Admin Guide</a>
        <a href="#faq" class="apple-nav-link">FAQ</a>
        <a href="/login" class="apple-btn-cta">Sign In →</a>
      </nav>

      <a href="/login" class="apple-btn-cta" style="display:inline-flex">Sign In</a>
    </div>
  </header>

  <!-- ========== Header Hero ========== -->
  <section style="padding:120px 0 40px;text-align:center;background:#fff;border-bottom:1px solid var(--apple-border)">
    <div class="container-sm">
      <div class="hero-pill">
        <span>📖 Official Master User Manual</span>
        <span>·</span>
        <span>Interactive Walkthrough</span>
      </div>
      <h1 style="font-size:46px;font-weight:800;letter-spacing:-0.03em;line-height:1.12;margin-bottom:16px">
        Mastering PAI Class:<br>
        <span class="hero-title-gradient">Step-by-Step Interactive Guide</span>
      </h1>
      <p style="font-size:18px;color:var(--apple-text-2);line-height:1.5;margin-bottom:28px">
        Learn how to use every AI feature, smart swipe attendance tool, and academic workflow with real interface screenshots and practical tips.
      </p>
      <div style="display:flex;justify-content:center;gap:14px;flex-wrap:wrap">
        <a href="/login" class="apple-btn-primary">
          <span>Log In to Practice Live</span>
          <span>→</span>
        </a>
        <a href="/" class="apple-btn-secondary">
          <span>Back to Landing Page</span>
        </a>
      </div>
    </div>
  </section>

  <!-- ========== Sticky Role Navigation Bar ========== -->
  <div class="role-guide-nav">
    <div class="container">
      <div class="guide-tabs">
        <button class="guide-tab-btn active" id="tabBtn-student" onclick="showGuideSection('student')">
          <span style="font-size:17px">🧑‍🎓</span>
          <span>Students User Guide</span>
        </button>
        <button class="guide-tab-btn teacher-tab" id="tabBtn-teacher" onclick="showGuideSection('teacher')">
          <span style="font-size:17px">👩‍🏫</span>
          <span>Teachers &amp; Faculty Guide</span>
        </button>
        <button class="guide-tab-btn admin-tab" id="tabBtn-admin" onclick="showGuideSection('admin')">
          <span style="font-size:17px">🛡️</span>
          <span>Admin &amp; Management Guide</span>
        </button>
      </div>
    </div>
  </div>

  <div class="container" style="padding-top:40px;padding-bottom:80px">

    <!-- =========================================================================
         SECTION 1: STUDENT USER GUIDE
         ========================================================================= -->
    <div class="guide-content-section active" id="section-student">
      
      <!-- Student Benefits Grid -->
      <div style="margin-bottom:30px">
        <h3 style="font-size:24px;font-weight:800;letter-spacing:-0.02em;margin-bottom:14px">🌟 Key Benefits for Students</h3>
      </div>
      <div class="benefit-grid">
        <div class="benefit-card">
          <h4><span>🤖</span> 24/7 AI Subject Tutor</h4>
          <p>Get instant answers grounded in your professor's lecture slides without waiting for office hours.</p>
        </div>
        <div class="benefit-card">
          <h4><span>📅</span> Transparent Attendance</h4>
          <p>Live percentage rings, real-time warning alerts, and 1-click attendance correction appeals.</p>
        </div>
        <div class="benefit-card">
          <h4><span>⚡</span> Fast Assignment &amp; Quiz Review</h4>
          <p>Instant quiz results, clear grading feedback, and automated submission tracking.</p>
        </div>
        <div class="benefit-card">
          <h4><span>🎓</span> Live Transcripts &amp; GPA</h4>
          <p>View component marks breakdown (Mid, Final, Sessional) and cumulative CGPA instantly.</p>
        </div>
      </div>

      <div style="margin:40px 0 24px">
        <h3 style="font-size:26px;font-weight:800;letter-spacing:-0.02em">🧑‍🎓 Step-by-Step Student Walkthrough</h3>
      </div>

      <!-- Student Step 1 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 1</div>
          <h4 class="step-title">Logging In &amp; Your Academic Dashboard</h4>
          <p class="step-desc">Access your personalized student hub with instant visibility into attendance, deadlines, and grades.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <code>/login</code>, select <b>Student</b>, and enter <code>ziakhank@gmail.com</code> / <code>Student@123</code>.</li>
            <li><span class="bullet">▸</span> Check your <b>Overall Attendance Progress Ring</b> (keep it above 75%).</li>
            <li><span class="bullet">▸</span> Review <b>Upcoming Deadlines</b> for assignments and quizzes.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/dashboard.png" alt="Student Dashboard" loading="lazy">
        </div>
      </div>

      <!-- Student Step 2 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 2</div>
          <h4 class="step-title">Subject Hub &amp; Lecture Materials</h4>
          <p class="step-desc">View your enrolled semester subjects, course syllabi, and download lecture notes.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Click <b>Subjects</b> in the sidebar to browse your active courses.</li>
            <li><span class="bullet">▸</span> Open any course (e.g. <i>Programming Fundamentals</i>) to download lecture PDFs.</li>
            <li><span class="bullet">▸</span> View course credit hours, assigned professor, and syllabus units.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/subjects.png" alt="Student Subjects Hub" loading="lazy">
        </div>
      </div>

      <!-- Student Step 3 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 3</div>
          <h4 class="step-title">Chatting with the Subject AI Tutor (Bilingual)</h4>
          <p class="step-desc">Ask complex lecture questions and receive verified, hallucination-free explanations.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Inside any course, click the <b>Subject AI</b> tab.</li>
            <li><span class="bullet">▸</span> Type your question in <b>English</b> or <b>Urdu (اردو)</b>.</li>
            <li><span class="bullet">▸</span> The AI retrieves exact slide excerpts and explains concepts step-by-step.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/ai-chat.png" alt="Student AI Subject Tutor Chat" loading="lazy">
        </div>
      </div>

      <!-- Student Step 4 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 4</div>
          <h4 class="step-title">Attendance Tracking &amp; Submitting Appeals</h4>
          <p class="step-desc">Monitor your per-course attendance records and resolve errors directly with your instructor.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Navigate to <b>Attendance</b> to see your exact percentages across all courses.</li>
            <li><span class="bullet">▸</span> If marked absent incorrectly, click <b>Appeal for Correction</b>.</li>
            <li><span class="bullet">▸</span> Select the date, enter your reason (e.g. medical leave), attach proof, and submit.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/attendance.png" alt="Student Attendance and Appeals" loading="lazy">
        </div>
      </div>

      <!-- Student Step 5 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 5</div>
          <h4 class="step-title">Submitting Assignments Online</h4>
          <p class="step-desc">Upload course deliverables with instant submission receipts and grading feedback.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <b>Assignments</b> and click on any pending task.</li>
            <li><span class="bullet">▸</span> Download instructions, upload your PDF/DOCX file, and click <b>Submit</b>.</li>
            <li><span class="bullet">▸</span> Once marked, view your score and AI/Teacher remarks directly.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/assignments.png" alt="Student Assignments View" loading="lazy">
        </div>
      </div>

      <!-- Student Step 6 -->
      <div class="step-card">
        <div>
          <div class="step-badge">Step 6</div>
          <h4 class="step-title">Student AI Copilot (24/7 University Assistant)</h4>
          <p class="step-desc">Your personal voice and chat companion for university schedules, deadlines, and queries.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Click <b>Student AI Copilot</b> in the sidebar.</li>
            <li><span class="bullet">▸</span> Ask quick questions: <i>"Show my upcoming deadlines"</i> or <i>"What is my GPA?"</i>.</li>
            <li><span class="bullet">▸</span> Tap suggestion chips for one-touch academic answers.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/student/ai-copilot.png" alt="Student AI Copilot" loading="lazy">
        </div>
      </div>

    </div>

    <!-- =========================================================================
         SECTION 2: TEACHER USER GUIDE
         ========================================================================= -->
    <div class="guide-content-section" id="section-teacher">
      
      <!-- Teacher Benefits Grid -->
      <div style="margin-bottom:30px">
        <h3 style="font-size:24px;font-weight:800;letter-spacing:-0.02em;margin-bottom:14px">🌟 Key Benefits for Faculty</h3>
      </div>
      <div class="benefit-grid">
        <div class="benefit-card">
          <h4><span>⏱️</span> 30-Second Roll Calls</h4>
          <p>Swipe through class attendance on your phone or desktop in seconds with automatic percentage updates.</p>
        </div>
        <div class="benefit-card">
          <h4><span>🤖</span> AI-Assisted OCR Grading</h4>
          <p>Automate rubric scoring, check document authenticity, and grade student submissions in half the time.</p>
        </div>
        <div class="benefit-card">
          <h4><span>📚</span> Zero-Friction RAG Publishing</h4>
          <p>Upload lecture slides and let the AI automatically build the subject chatbot knowledge base.</p>
        </div>
        <div class="benefit-card">
          <h4><span>⚡</span> 3-Second AI Quiz Generator</h4>
          <p>Draft multiple-choice quizzes directly from course PDFs without writing questions from scratch.</p>
        </div>
      </div>

      <div style="margin:40px 0 24px">
        <h3 style="font-size:26px;font-weight:800;letter-spacing:-0.02em">👩‍🏫 Step-by-Step Teacher Walkthrough</h3>
      </div>

      <!-- Teacher Step 1 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 1</div>
          <h4 class="step-title">Logging In &amp; Your Teaching Command Center</h4>
          <p class="step-desc">Access your assigned courses, pending assignment submissions, and quick roll call buttons.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <code>/login</code>, select <b>Teacher</b>, and enter <code>ahmed.raza@ptut.edu.pk</code> / <code>Teacher@123</code>.</li>
            <li><span class="bullet">▸</span> View your <b>Allocated Courses</b> (only subjects you teach are shown).</li>
            <li><span class="bullet">▸</span> Access pending submission counters and today's roll call cards.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/dashboard.png" alt="Teacher Dashboard" loading="lazy">
        </div>
      </div>

      <!-- Teacher Step 2 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 2</div>
          <h4 class="step-title">Uploading Lecture Resources &amp; Auto AI Indexing</h4>
          <p class="step-desc">Publish lecture slides and syllabus notes to automatically power the course AI tutor.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Navigate to <b>Course Resources</b> and click <b>Upload Resource</b>.</li>
            <li><span class="bullet">▸</span> Select the course, enter resource title, choose your PDF, and click <b>Publish</b>.</li>
            <li><span class="bullet">▸</span> The system automatically extracts text via <code>pdftotext</code> and indexes chunks into the RAG engine.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/upload-resource.png" alt="Course Resource Upload Modal" loading="lazy">
        </div>
      </div>

      <!-- Teacher Step 3 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 3</div>
          <h4 class="step-title">Taking Class Attendance (Swipe &amp; 1-Tap Touch)</h4>
          <p class="step-desc">Fast, modern attendance tracking with touch actions, keyboard shortcuts, and draft states.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <b>Attendance</b> and select your course.</li>
            <li><span class="bullet">▸</span> Tap <b>Present</b>, <b>Absent</b>, or <b>Leave</b>, or swipe cards left/right.</li>
            <li><span class="bullet">▸</span> Click <b>Submit Attendance</b>. Percentages recalculate instantly for all students.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/attendance-swipe.png" alt="Swipe Attendance Sheet" loading="lazy">
        </div>
      </div>

      <!-- Teacher Step 4 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 4</div>
          <h4 class="step-title">Resolving Student Attendance Appeals in 1 Click</h4>
          <p class="step-desc">Review student absence excuses with attached medical/official evidence effortlessly.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <b>Attendance Appeals</b> in the sidebar.</li>
            <li><span class="bullet">▸</span> Review pending student requests, date of session, reason, and attached proof.</li>
            <li><span class="bullet">▸</span> Click <b>Approve</b> (attendance updates live) or <b>Reject</b> with remarks.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/attendance-appeals.png" alt="Attendance Appeals Panel" loading="lazy">
        </div>
      </div>

      <!-- Teacher Step 5 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 5</div>
          <h4 class="step-title">AI-Assisted Assignment Grading &amp; OCR Verification</h4>
          <p class="step-desc">Automate grading with full text extraction, AI authenticity scans, and rubric scoring.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Open <b>Grading</b> and select a student's submission.</li>
            <li><span class="bullet">▸</span> Review the <b>AI Document Authenticity Score</b> and OCR text.</li>
            <li><span class="bullet">▸</span> Generate AI rubric feedback, adjust marks (e.g. 18/20), and click <b>Publish Grade</b>.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/grading-ai.png" alt="AI Assignment Grading Inspector" loading="lazy">
        </div>
      </div>

      <!-- Teacher Step 6 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#e8f0fe;color:var(--apple-blue)">Step 6</div>
          <h4 class="step-title">AI Quiz Builder &amp; Interactive Canvas</h4>
          <p class="step-desc">Generate quizzes from course lecture materials automatically in seconds.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <b>Quizzes</b> and click <b>AI Quiz Generator</b>.</li>
            <li><span class="bullet">▸</span> Select your lecture PDF, choose the question count, and click <b>Generate</b>.</li>
            <li><span class="bullet">▸</span> Customize questions in the visual Quiz Canvas and click <b>Publish Quiz</b>.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/teacher/quiz-builder.png" alt="AI Quiz Builder Canvas" loading="lazy">
        </div>
      </div>

    </div>

    <!-- =========================================================================
         SECTION 3: ADMIN USER GUIDE
         ========================================================================= -->
    <div class="guide-content-section" id="section-admin">
      
      <!-- Admin Benefits Grid -->
      <div style="margin-bottom:30px">
        <h3 style="font-size:24px;font-weight:800;letter-spacing:-0.02em;margin-bottom:14px">🌟 Key Benefits for University Administrators</h3>
      </div>
      <div class="benefit-grid">
        <div class="benefit-card">
          <h4><span>🧠</span> Smart AI CSV Bulk Importer</h4>
          <p>Upload any student CSV layout without formatting hassle. Fuzzy AI maps columns and creates accounts in bulk.</p>
        </div>
        <div class="benefit-card">
          <h4><span>🏛️</span> Full Academic Hierarchy</h4>
          <p>Organize university departments, degree programs, semester curricula, and faculty allocations easily.</p>
        </div>
        <div class="benefit-card">
          <h4><span>⚠️</span> At-Risk Attendance Watchlist</h4>
          <p>Institutional visibility into low-attendance students before exam debarment deadlines.</p>
        </div>
        <div class="benefit-card">
          <h4><span>📢</span> Campus Broadcasts &amp; Tickets</h4>
          <p>Send university announcements and manage student/faculty helpdesk support tickets in one place.</p>
        </div>
      </div>

      <div style="margin:40px 0 24px">
        <h3 style="font-size:26px;font-weight:800;letter-spacing:-0.02em">🛡️ Step-by-Step Administrator Walkthrough</h3>
      </div>

      <!-- Admin Step 1 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#fdecec;color:var(--apple-pink)">Step 1</div>
          <h4 class="step-title">Logging In &amp; Campus KPI Overview</h4>
          <p class="step-desc">Monitor total students, active faculty, departments, and attendance trends.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <code>/login</code>, select <b>Admin</b>, and enter <code>admin@ptut.edu.pk</code> / <code>Admin@123</code>.</li>
            <li><span class="bullet">▸</span> Check campus-wide statistics, active departments, and total registered courses.</li>
            <li><span class="bullet">▸</span> Inspect the real-time <b>Activity Audit Log</b> for administrative accountability.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/admin/dashboard.png" alt="Admin Dashboard Overview" loading="lazy">
        </div>
      </div>

      <!-- Admin Step 2 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#fdecec;color:var(--apple-pink)">Step 2</div>
          <h4 class="step-title">Smart AI Bulk CSV Student Importer</h4>
          <p class="step-desc">Import hundreds of student records instantly without strict header formatting errors.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Go to <b>Students</b> and click <b>📥 Import CSV</b>.</li>
            <li><span class="bullet">▸</span> Upload any student CSV file (with headers like <i>Student Name</i>, <i>Roll No</i>, <i>Dept</i>).</li>
            <li><span class="bullet">▸</span> Smart AI resolves department codes, auto-generates missing emails/passwords, and creates student accounts in bulk.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/admin/csv-importer.png" alt="Admin Bulk CSV Student Importer" loading="lazy">
        </div>
      </div>

      <!-- Admin Step 3 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#fdecec;color:var(--apple-pink)">Step 3</div>
          <h4 class="step-title">Departments, Programs &amp; Course Management</h4>
          <p class="step-desc">Structure university academic units, degree durations, and course instructor allocations.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Manage <b>Departments</b> (e.g. CS, SE, EE, ME, BA) and assign HODs.</li>
            <li><span class="bullet">▸</span> Configure <b>Degree Programs</b> (BSCS, BSAI, BSSE, BBA) with semester counts.</li>
            <li><span class="bullet">▸</span> Create <b>Courses</b> and allocate teachers and credit hours.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/admin/departments.png" alt="Admin Departments Management" loading="lazy">
        </div>
      </div>

      <!-- Admin Step 4 -->
      <div class="step-card">
        <div>
          <div class="step-badge" style="background:#fdecec;color:var(--apple-pink)">Step 4</div>
          <h4 class="step-title">University Branding &amp; System Settings</h4>
          <p class="step-desc">Customize university name, logo branding, and institutional attendance thresholds.</p>
          <ul class="step-features">
            <li><span class="bullet">▸</span> Open <b>Settings</b> in the sidebar.</li>
            <li><span class="bullet">▸</span> Set your official institution name (e.g. <i>Punjab Tianjin University of Technology</i>).</li>
            <li><span class="bullet">▸</span> Upload your university logo to appear across login screens and navigation headers.</li>
          </ul>
        </div>
        <div class="step-screenshot-wrap">
          <img src="/assets/screens/admin/settings.png" alt="Admin System Settings" loading="lazy">
        </div>
      </div>

    </div>

    <!-- =========================================================================
         SECTION 4: FREQUENTLY ASKED QUESTIONS
         ========================================================================= -->
    <div style="margin-top:80px" id="faq">
      <div class="section-head">
        <span class="section-tag">Help &amp; Support</span>
        <h2 class="section-title">Frequently Asked Questions</h2>
        <p class="section-desc">Quick answers to common questions about PAI Class.</p>
      </div>

      <div class="faq-list">
        <div class="faq-item" onclick="toggleFaq(this)">
          <div class="faq-question">
            <span>How does the Subject AI Tutor ensure it doesn't give wrong answers?</span>
            <span class="faq-icon">+</span>
          </div>
          <div class="faq-answer">
            PAI Class uses Retrieval-Augmented Generation (RAG). When you ask a question, the system searches the exact lecture PDFs uploaded by your professor, provides those excerpts to the AI model, and instructs it to ground its answer strictly in that verified course material.
          </div>
        </div>

        <div class="faq-item" onclick="toggleFaq(this)">
          <div class="faq-question">
            <span>What happens if my attendance drops below 75%?</span>
            <span class="faq-icon">+</span>
          </div>
          <div class="faq-answer">
            The system displays an automated low-attendance warning banner on your student dashboard and marks your record on the administrative watchlist. If an absence was due to an approved excuse (e.g. medical leave), you can submit an Attendance Appeal directly in the portal.
          </div>
        </div>

        <div class="faq-item" onclick="toggleFaq(this)">
          <div class="faq-question">
            <span>Can I use PAI Class on my smartphone?</span>
            <span class="faq-icon">+</span>
          </div>
          <div class="faq-answer">
            Yes! PAI Class is 100% mobile-first and responsive. Teachers can take swipe attendance on phones with 1-tap touch buttons, students can chat with the Subject AI on the go, and all modals function as native bottom-sheets.
          </div>
        </div>

        <div class="faq-item" onclick="toggleFaq(this)">
          <div class="faq-question">
            <span>What file formats can be uploaded for course resources and assignments?</span>
            <span class="faq-icon">+</span>
          </div>
          <div class="faq-answer">
            For course lecture materials, PDF documents are recommended for automated AI RAG indexing. For assignments, students can submit PDF, DOCX, and ZIP files up to 20MB.
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom CTA Card -->
    <div style="margin-top:70px">
      <div class="dark-cta-card">
        <h2>Ready to Launch PAI Class?</h2>
        <p>Log in now with your student, teacher, or administrator account to get started.</p>
        <a href="/login" class="apple-btn-primary" style="padding:16px 36px;font-size:17px">
          <span>Go to Login Page</span>
          <span>→</span>
        </a>
      </div>
    </div>

  </div>

  <!-- ========== Apple Footer ========== -->
  <footer class="apple-footer">
    <div class="container">
      <div class="footer-top">
        <div class="footer-col">
          <div class="apple-logo" style="margin-bottom:12px">
            <div class="apple-logo-badge">P</div>
            <span>PAI Class</span>
          </div>
          <p style="color:var(--apple-text-2);max-width:280px;line-height:1.6">
            Interactive master guide and benefits documentation for students, faculty, and university leadership.
          </p>
        </div>
        <div class="footer-col">
          <h4>Portals</h4>
          <ul>
            <li><a href="/login">Student Portal</a></li>
            <li><a href="/login">Teacher Suite</a></li>
            <li><a href="/login">Admin Management</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Guides</h4>
          <ul>
            <li><a href="javascript:showGuideSection('student')">Student Guide</a></li>
            <li><a href="javascript:showGuideSection('teacher')">Teacher Guide</a></li>
            <li><a href="javascript:showGuideSection('admin')">Admin Guide</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Quick Demo Access</h4>
          <ul style="color:var(--apple-text-2)">
            <li><b>Student:</b> ziakhank@gmail.com</li>
            <li><b>Teacher:</b> ahmed.raza@ptut.edu.pk</li>
            <li><b>Admin:</b> admin@ptut.edu.pk</li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <div>© <?= date('Y') ?> <?= e($uni['name']) ?> · PAI Class Platform</div>
        <div style="display:flex;gap:20px">
          <a href="/" style="color:var(--apple-brand);font-weight:600">Home</a>
          <a href="/login">Sign In</a>
        </div>
      </div>
    </div>
  </footer>

  <script>
    function showGuideSection(role) {
      document.querySelectorAll('.guide-tab-btn').forEach(btn => btn.classList.remove('active'));
      document.querySelectorAll('.guide-content-section').forEach(sec => sec.classList.remove('active'));

      const targetBtn = document.getElementById('tabBtn-' + role);
      const targetSection = document.getElementById('section-' + role);

      if (targetBtn) targetBtn.classList.add('active');
      if (targetSection) targetSection.classList.add('active');

      window.scrollTo({ top: 380, behavior: 'smooth' });
    }

    function toggleFaq(item) {
      item.classList.toggle('open');
    }

    // Hash navigation listener
    window.addEventListener('load', () => {
      const hash = window.location.hash;
      if (hash.includes('teacher')) showGuideSection('teacher');
      else if (hash.includes('admin')) showGuideSection('admin');
      else if (hash.includes('student')) showGuideSection('student');
    });
  </script>
</body>
</html>

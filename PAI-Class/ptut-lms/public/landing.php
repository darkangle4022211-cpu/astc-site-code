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
  <title>PAI Class — The AI-Native Higher Education OS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body>

  <!-- ========== Apple Frosted Glass Navigation Bar ========== -->
  <header class="apple-nav">
    <div class="container apple-nav-inner">
      <a href="/" class="apple-logo">
        <div class="apple-logo-badge">P</div>
        <span>PAI Class</span>
      </a>

      <nav class="apple-nav-links">
        <a href="#features" class="apple-nav-link">Features</a>
        <a href="#roles" class="apple-nav-link">Experiences</a>
        <a href="#ai-suite" class="apple-nav-link">AI Suite</a>
        <a href="#comparison" class="apple-nav-link">Why PAI Class</a>
        <a href="/how-to-use" class="apple-nav-link" style="color:var(--apple-brand);font-weight:650">📖 How to Use</a>
        <a href="/login" class="apple-btn-cta">Sign In →</a>
      </nav>

      <button class="apple-mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle Menu">☰</button>
    </div>
  </header>

  <!-- Mobile Dropdown Navigation -->
  <div id="mobileMenu" style="display:none;position:fixed;top:56px;left:0;right:0;background:rgba(255,255,255,0.96);backdrop-filter:blur(20px);padding:20px;border-bottom:1px solid var(--apple-border);z-index:999;flex-direction:column;gap:14px">
    <a href="#features" onclick="toggleMobileMenu()" style="font-weight:600;font-size:15px;padding:8px 0">Features</a>
    <a href="#roles" onclick="toggleMobileMenu()" style="font-weight:600;font-size:15px;padding:8px 0">Experiences</a>
    <a href="#ai-suite" onclick="toggleMobileMenu()" style="font-weight:600;font-size:15px;padding:8px 0">AI Suite</a>
    <a href="/how-to-use" style="font-weight:700;font-size:15px;color:var(--apple-brand);padding:8px 0">📖 Interactive How to Use Guide</a>
    <a href="/login" class="apple-btn-primary" style="width:100%;margin-top:10px;text-align:center">Launch Portal (Sign In) →</a>
  </div>

  <!-- ========== Hero Section ========== -->
  <section class="apple-hero">
    <div class="hero-glow-ambient"></div>
    <div class="container">
      <div class="hero-pill">
        <span>✨ Next-Gen Higher Education LMS</span>
        <span>·</span>
        <span>AI-Powered Academic OS</span>
      </div>

      <h1 class="hero-title">
        Learning, Elevated by<br>
        <span class="hero-title-gradient">True Intelligence.</span>
      </h1>

      <p class="hero-subtitle">
        PAI Class replaces legacy academic software with an all-in-one AI platform. Experience RAG-grounded subject tutors, 1-tap swipe attendance, automated assignment grading, and instant transcript intelligence.
      </p>

      <div class="hero-actions">
        <a href="/login" class="apple-btn-primary">
          <span>Get Started · Sign In</span>
          <span style="font-size:18px">→</span>
        </a>
        <a href="/how-to-use" class="apple-btn-secondary">
          <span>📖 Explore How to Use Guide</span>
        </a>
      </div>

      <!-- Hero Showcase Device Frame -->
      <div class="hero-mockup-wrap">
        <div class="hero-mockup-inner">
          <img src="/assets/screens/teacher/dashboard.png" alt="PAI Class Master Dashboard Showcase" class="hero-mockup-img">
        </div>
      </div>
    </div>
  </section>

  <!-- ========== Trust & Metrics Bar ========== -->
  <section style="border-top:1px solid var(--apple-border);border-bottom:1px solid var(--apple-border);background:#fff;padding:36px 0">
    <div class="container" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:24px;text-align:center">
      <div>
        <div style="font-size:32px;font-weight:900;color:var(--apple-brand);letter-spacing:-0.03em">100%</div>
        <div style="font-size:13.5px;color:var(--apple-text-2);font-weight:600;margin-top:4px">Real-Time Sync Across Portals</div>
      </div>
      <div>
        <div style="font-size:32px;font-weight:900;color:var(--apple-blue);letter-spacing:-0.03em">&lt; 1s</div>
        <div style="font-size:13.5px;color:var(--apple-text-2);font-weight:600;margin-top:4px">RAG Lecture AI Query Latency</div>
      </div>
      <div>
        <div style="font-size:32px;font-weight:900;color:var(--apple-success);letter-spacing:-0.03em">75%</div>
        <div style="font-size:13.5px;color:var(--apple-text-2);font-weight:600;margin-top:4px">Automatic Attendance Guard</div>
      </div>
      <div>
        <div style="font-size:32px;font-weight:900;color:var(--apple-pink);letter-spacing:-0.03em">Bilingual</div>
        <div style="font-size:13.5px;color:var(--apple-text-2);font-weight:600;margin-top:4px">English &amp; Urdu AI Tutor</div>
      </div>
    </div>
  </section>

  <!-- ========== Pillar Bento Grid Features ========== -->
  <section class="section" id="features">
    <div class="container">
      <div class="section-head">
        <span class="section-tag">Core Pillars</span>
        <h2 class="section-title">Engineered for Academic Excellence</h2>
        <p class="section-desc">Every tool in PAI Class was designed to remove administrative friction and amplify student learning outcomes.</p>
      </div>

      <div class="bento-grid">
        
        <!-- Bento 1: AI Subject Tutor (RAG) -->
        <div class="bento-card col-7">
          <div class="bento-icon ic-purple">🤖</div>
          <h3>RAG-Powered Subject AI Tutor</h3>
          <p>Students can ask questions 24/7 grounded strictly in the instructor's uploaded lecture slides and syllabi, preventing AI hallucinations with verified citations in English and Urdu.</p>
          <div class="bento-media">
            <img src="/assets/screens/student/ai-chat.png" alt="Student AI Tutor">
          </div>
        </div>

        <!-- Bento 2: Swipe Attendance -->
        <div class="bento-card col-5">
          <div class="bento-icon ic-blue">📅</div>
          <h3>1-Tap Swipe Attendance</h3>
          <p>Teachers take attendance in seconds via swipe gestures or single-tap touch actions, instantly updating student eligibility gauges and low-attendance warnings.</p>
          <div class="bento-media">
            <img src="/assets/screens/teacher/attendance-swipe.png" alt="Swipe Attendance Interface">
          </div>
        </div>

        <!-- Bento 3: AI Assignment Grading & OCR -->
        <div class="bento-card col-6">
          <div class="bento-icon ic-pink">📝</div>
          <h3>AI OCR Assignment Grading</h3>
          <p>Automated document text extraction, AI plagiarism scan, and rubric suggestion. Instructors review AI recommendations, adjust marks, and publish feedback in 1 click.</p>
          <div class="bento-media">
            <img src="/assets/screens/teacher/grading-ai.png" alt="AI Assignment Grading Inspector">
          </div>
        </div>

        <!-- Bento 4: AI Quiz Builder -->
        <div class="bento-card col-6">
          <div class="bento-icon ic-teal">⚡</div>
          <h3>AI Quiz Builder &amp; Canvas</h3>
          <p>Generate curriculum-aligned MCQs directly from course lecture PDFs in 3 seconds. Edit questions, set timers, and publish quizzes with instant grading.</p>
          <div class="bento-media">
            <img src="/assets/screens/teacher/quiz-builder.png" alt="AI Quiz Builder Canvas">
          </div>
        </div>

        <!-- Bento 5: Smart Attendance Appeals -->
        <div class="bento-card col-6">
          <div class="bento-icon ic-green">⚖️</div>
          <h3>Transparent Attendance Appeals</h3>
          <p>Students submit attendance correction requests with attached medical or official leave proof. Teachers review and 1-click approve, recalculating percentages live.</p>
          <div class="bento-media">
            <img src="/assets/screens/teacher/attendance-appeals.png" alt="Attendance Appeals Resolution">
          </div>
        </div>

        <!-- Bento 6: Smart AI CSV Bulk Importer -->
        <div class="bento-card col-6">
          <div class="bento-icon ic-purple">📥</div>
          <h3>Smart AI Bulk CSV Importer</h3>
          <p>Administrators upload any student CSV without rigid column names. Our fuzzy AI layer maps headers, creates student accounts, and enrolls them into departments seamlessly.</p>
          <div class="bento-media">
            <img src="/assets/screens/admin/csv-importer.png" alt="Smart AI Bulk CSV Importer">
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ========== Role Experience Switcher ========== -->
  <section class="section" id="roles" style="background:#fff;border-top:1px solid var(--apple-border);border-bottom:1px solid var(--apple-border)">
    <div class="container">
      <div class="section-head">
        <span class="section-tag">Role-Tailored Portals</span>
        <h2 class="section-title">One Platform. Tailored for Everyone.</h2>
        <p class="section-desc">Switch between stakeholders to explore how PAI Class streamlines daily operations.</p>
      </div>

      <div class="role-showcase-tabs">
        <button class="role-tab-btn active" onclick="switchRoleTab('student')">🧑‍🎓 For Students</button>
        <button class="role-tab-btn" onclick="switchRoleTab('teacher')">👩‍🏫 For Teachers</button>
        <button class="role-tab-btn" onclick="switchRoleTab('admin')">🛡️ For Admin</button>
      </div>

      <!-- Student Role Panel -->
      <div class="role-panel active" id="rolePanel-student">
        <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:40px;align-items:center">
          <div>
            <div style="font-size:13px;font-weight:700;color:var(--apple-brand);text-transform:uppercase;margin-bottom:8px">Student Superpowers</div>
            <h3 style="font-size:32px;font-weight:800;letter-spacing:-0.02em;margin-bottom:16px">Your 24/7 AI Tutor &amp; Academic Companion</h3>
            <p style="color:var(--apple-text-2);font-size:16px;line-height:1.6;margin-bottom:24px">
              Never get stuck on difficult lecture concepts. Access lecture notes, chat with the Subject AI in English or Urdu, monitor attendance compliance, and submit assignments effortlessly.
            </p>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:12px;margin-bottom:30px">
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-success)">✓</span> RAG AI Tutor trained on your professor's slides
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-success)">✓</span> Live Attendance Percentage &amp; Warning Alerts
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-success)">✓</span> 1-Click Attendance Correction Appeals
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-success)">✓</span> Direct 1:1 Messaging with Course Instructors
              </li>
            </ul>
            <a href="/login" class="apple-btn-primary">Launch Student Portal →</a>
          </div>
          <div class="bento-media" style="box-shadow:var(--shadow-lg)">
            <img src="/assets/screens/student/dashboard.png" alt="Student Dashboard Showcase">
          </div>
        </div>
      </div>

      <!-- Teacher Role Panel -->
      <div class="role-panel" id="rolePanel-teacher">
        <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:40px;align-items:center">
          <div>
            <div style="font-size:13px;font-weight:700;color:var(--apple-blue);text-transform:uppercase;margin-bottom:8px">Faculty Superpowers</div>
            <h3 style="font-size:32px;font-weight:800;letter-spacing:-0.02em;margin-bottom:16px">Save 5+ Hours Weekly with AI Assistance</h3>
            <p style="color:var(--apple-text-2);font-size:16px;line-height:1.6;margin-bottom:24px">
              Say goodbye to manual paper sheets and tedious grading. Take class roll calls in 30 seconds, auto-grade assignment submissions with AI OCR, and build quizzes from PDFs with zero effort.
            </p>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:12px;margin-bottom:30px">
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-blue)">✓</span> Swipe Attendance with Draft &amp; Submit Flow
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-blue)">✓</span> Automated AI Assignment Grading &amp; Plagiarism Scan
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-blue)">✓</span> 1-Click Lecture Resource Publishing with Auto RAG
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-blue)">✓</span> Component-Based Gradebook &amp; GPA Calculation
              </li>
            </ul>
            <a href="/login" class="apple-btn-primary" style="background:var(--apple-blue)">Launch Teacher Portal →</a>
          </div>
          <div class="bento-media" style="box-shadow:var(--shadow-lg)">
            <img src="/assets/screens/teacher/dashboard.png" alt="Teacher Dashboard Showcase">
          </div>
        </div>
      </div>

      <!-- Admin Role Panel -->
      <div class="role-panel" id="rolePanel-admin">
        <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:40px;align-items:center">
          <div>
            <div style="font-size:13px;font-weight:700;color:var(--apple-pink);text-transform:uppercase;margin-bottom:8px">Institutional Control</div>
            <h3 style="font-size:32px;font-weight:800;letter-spacing:-0.02em;margin-bottom:16px">Campus-Wide Metrics &amp; Seamless Administration</h3>
            <p style="color:var(--apple-text-2);font-size:16px;line-height:1.6;margin-bottom:24px">
              Full control over university departments, degree programs, curricula, and users. Bulk import hundreds of students in seconds with our Smart AI CSV parsing engine.
            </p>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:12px;margin-bottom:30px">
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-pink)">✓</span> Smart AI CSV Importer with Fuzzy Column Mapping
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-pink)">✓</span> Real-Time At-Risk Attendance Watchlist
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-pink)">✓</span> Campus Broadcast Announcements &amp; Ticket Helpdesk
              </li>
              <li style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:14.5px">
                <span style="color:var(--apple-pink)">✓</span> University Branding &amp; Policy Customization
              </li>
            </ul>
            <a href="/login" class="apple-btn-primary" style="background:linear-gradient(135deg, #ec4899, #7c3aed)">Launch Admin Portal →</a>
          </div>
          <div class="bento-media" style="box-shadow:var(--shadow-lg)">
            <img src="/assets/screens/admin/dashboard.png" alt="Admin Dashboard Showcase">
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- ========== Comparison Section ========== -->
  <section class="section" id="comparison">
    <div class="container">
      <div class="section-head">
        <span class="section-tag">Comparison</span>
        <h2 class="section-title">Legacy LMS vs. PAI Class</h2>
        <p class="section-desc">See why modern institutions are upgrading to an AI-native operating system.</p>
      </div>

      <div class="comp-table-wrap">
        <table class="comp-table">
          <thead>
            <tr>
              <th>Feature Capability</th>
              <th style="color:#71717a">Traditional Legacy LMS</th>
              <th style="color:var(--apple-brand)">PAI Class Platform</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><b>Lecture Q&amp;A &amp; Tutoring</b></td>
              <td style="color:#71717a">Static discussion boards; delayed replies</td>
              <td class="comp-pai">⚡ Instant 24/7 RAG AI Tutor grounded in professor slides (EN/UR)</td>
            </tr>
            <tr>
              <td><b>Class Attendance</b></td>
              <td style="color:#71717a">Manual paper sheets or tedious checklists</td>
              <td class="comp-pai">📱 1-Tap Touch &amp; Swipe cards with live percentage calculations</td>
            </tr>
            <tr>
              <td><b>Attendance Appeals</b></td>
              <td style="color:#71717a">In-person office visits &amp; paper forms</td>
              <td class="comp-pai">⚖️ Transparent in-app appeal flow with 1-click teacher approval</td>
            </tr>
            <tr>
              <td><b>Assignment Grading</b></td>
              <td style="color:#71717a">Manual downloading &amp; repetitive marking</td>
              <td class="comp-pai">🤖 AI OCR text extraction, AI authenticity check &amp; rubric scoring</td>
            </tr>
            <tr>
              <td><b>Quiz Creation</b></td>
              <td style="color:#71717a">Hours spent typing individual MCQs</td>
              <td class="comp-pai">✨ Automated AI generation from course PDFs in 3 seconds</td>
            </tr>
            <tr>
              <td><b>Student CSV Import</b></td>
              <td style="color:#71717a">Strict column matching; frequent error crashes</td>
              <td class="comp-pai">🧠 Smart AI fuzzy header mapping &amp; auto-generation fallback</td>
            </tr>
            <tr>
              <td><b>Mobile Experience</b></td>
              <td style="color:#71717a">Clunky desktop ports requiring pinch-to-zoom</td>
              <td class="comp-pai">📱 100% Mobile-first responsive app shell with touch optimization</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ========== Dark Apple-Style Call to Action ========== -->
  <section class="section">
    <div class="container">
      <div class="dark-cta-card">
        <h2>Ready to Experience the Future of Higher Education?</h2>
        <p>Log in with any role account to explore live lecture RAG chatbots, swipe attendance, and AI-assisted grading.</p>
        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">
          <a href="/login" class="apple-btn-primary" style="padding:16px 36px;font-size:17px">
            <span>Sign In to PAI Class</span>
            <span>→</span>
          </a>
          <a href="/how-to-use" class="apple-btn-secondary" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.2)">
            <span>View Step-by-Step Tutorial</span>
          </a>
        </div>
      </div>
    </div>
  </section>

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
            Empowering modern university education with AI-native learning tools, smart attendance, and automated grading.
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
          <h4>Documentation</h4>
          <ul>
            <li><a href="/how-to-use">How-To-Use Guide</a></li>
            <li><a href="/login">Login Page</a></li>
            <li><a href="#features">Feature Suite</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Demo Credentials</h4>
          <ul style="color:var(--apple-text-2)">
            <li><b>Admin:</b> admin@ptut.edu.pk</li>
            <li><b>Teacher:</b> ahmed.raza@ptut.edu.pk</li>
            <li><b>Student:</b> ziakhank@gmail.com</li>
            <li><small>Default Passwords in Tutorial</small></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <div>© <?= date('Y') ?> <?= e($uni['name']) ?> · PAI Class LMS Platform</div>
        <div style="display:flex;gap:20px">
          <a href="/how-to-use" style="color:var(--apple-brand);font-weight:600">How to Use</a>
          <a href="/login">Sign In</a>
        </div>
      </div>
    </div>
  </footer>

  <script>
    function toggleMobileMenu() {
      const menu = document.getElementById('mobileMenu');
      menu.style.display = (menu.style.display === 'flex') ? 'none' : 'flex';
    }

    function switchRoleTab(role) {
      document.querySelectorAll('.role-tab-btn').forEach(btn => btn.classList.remove('active'));
      document.querySelectorAll('.role-panel').forEach(panel => panel.classList.remove('active'));
      
      event.target.classList.add('active');
      const targetPanel = document.getElementById('rolePanel-' + role);
      if (targetPanel) targetPanel.classList.add('active');
    }
  </script>
</body>
</html>

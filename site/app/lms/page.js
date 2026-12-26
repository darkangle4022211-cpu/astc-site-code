'use client';

export default function LmsHubPage() {
  const quickLogin = (email, role) => {
    fetch('/api/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, role })
    }).then(res => res.json()).then(data => {
      if (data.success) {
        window.location.href = `/${role === 'admin' ? 'lms-admin' : role}`;
      } else {
        window.location.href = '/login';
      }
    }).catch(() => {
      window.location.href = '/login';
    });
  };

  return (
    <div style={{ minHeight: '100vh', background: '#09090b', color: '#f4f4f5', fontFamily: 'Inter, system-ui, sans-serif' }}>
      {/* Top Banner */}
      <header style={{ borderBottom: '1px solid rgba(255,255,255,0.08)', padding: '16px 24px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
          <img src="/brand/astc-mark-256.png" alt="PTUT" width="38" height="38" style={{ borderRadius: '8px' }} />
          <div>
            <div style={{ fontWeight: 800, fontSize: '18px', letterSpacing: '-0.02em' }}>PAI Class <span style={{ color: '#38bdf8' }}>LMS</span></div>
            <div style={{ fontSize: '11px', color: '#a1a1aa', textTransform: 'uppercase', letterSpacing: '0.05em' }}>Punjab Tianjin University of Technology</div>
          </div>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
          <a href="/" style={{ color: '#a1a1aa', textDecoration: 'none', fontSize: '14px', padding: '6px 12px', borderRadius: '6px', border: '1px solid rgba(255,255,255,0.1)' }}>← ASTC Website</a>
          <a href="/login" style={{ background: '#38bdf8', color: '#09090b', textDecoration: 'none', fontWeight: 600, fontSize: '14px', padding: '7px 16px', borderRadius: '6px' }}>Sign in</a>
        </div>
      </header>

      {/* Main Content */}
      <main style={{ maxWidth: '1120px', margin: '0 auto', padding: '60px 24px' }}>
        <div style={{ textAlign: 'center', maxWidth: '720px', margin: '0 auto 50px' }}>
          <div style={{ display: 'inline-block', padding: '6px 14px', borderRadius: '20px', background: 'rgba(56,189,248,0.12)', border: '1px solid rgba(56,189,248,0.3)', color: '#38bdf8', fontSize: '13px', fontWeight: 600, marginBottom: '16px' }}>
            ⚡ Live Production Build · PTUT Fall 2026
          </div>
          <h1 style={{ fontSize: '42px', fontWeight: 900, letterSpacing: '-0.03em', lineHeight: 1.15, margin: '0 0 16px' }}>
            Smart Classrooms, Swipe Attendance &amp; AI Copilots.
          </h1>
          <p style={{ fontSize: '17px', color: '#a1a1aa', lineHeight: 1.6, margin: 0 }}>
            Unified portal for students, faculty, and administration. Seamlessly linked with the Academic Support &amp; Training Center.
          </p>
        </div>

        {/* 3 Portal Cards */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: '24px', marginBottom: '48px' }}>
          {/* Student */}
          <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '16px', padding: '32px', display: 'flex', flexDirection: 'column', position: 'relative', overflow: 'hidden' }}>
            <div style={{ position: 'absolute', top: 0, left: 0, right: 0, height: '4px', background: 'linear-gradient(90deg, #38bdf8, #818cf8)' }}></div>
            <div style={{ fontSize: '32px', marginBottom: '12px' }}>🎓</div>
            <h3 style={{ fontSize: '22px', fontWeight: 700, margin: '0 0 8px' }}>Student Portal</h3>
            <p style={{ color: '#a1a1aa', fontSize: '14px', lineHeight: 1.6, margin: '0 0 24px', flex: 1 }}>
              Class timetable, real-time attendance percentage, interactive quiz canvas, assignment submissions, and subject AI tutor.
            </p>
            <div style={{ background: 'rgba(255,255,255,0.04)', borderRadius: '8px', padding: '12px', fontSize: '12px', color: '#d4d4d8', marginBottom: '20px' }}>
              <div><b>Demo:</b> tayyab.aslam@student.ptut.edu.pk</div>
              <div style={{ color: '#71717a' }}>Pass: Student@123</div>
            </div>
            <button
              onClick={() => quickLogin('tayyab.aslam@student.ptut.edu.pk', 'student')}
              style={{ background: '#38bdf8', color: '#09090b', border: 'none', borderRadius: '8px', padding: '12px', fontWeight: 700, fontSize: '14px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              Launch Student Portal →
            </button>
          </div>

          {/* Teacher */}
          <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '16px', padding: '32px', display: 'flex', flexDirection: 'column', position: 'relative', overflow: 'hidden' }}>
            <div style={{ position: 'absolute', top: 0, left: 0, right: 0, height: '4px', background: 'linear-gradient(90deg, #10b981, #059669)' }}></div>
            <div style={{ fontSize: '32px', marginBottom: '12px' }}>👩‍🏫</div>
            <h3 style={{ fontSize: '22px', fontWeight: 700, margin: '0 0 8px' }}>Teacher Portal</h3>
            <p style={{ color: '#a1a1aa', fontSize: '14px', lineHeight: 1.6, margin: '0 0 24px', flex: 1 }}>
              Urgent Action Center, swipe-based attendance marker, quiz builder with auto-grading, and assignment review queues.
            </p>
            <div style={{ background: 'rgba(255,255,255,0.04)', borderRadius: '8px', padding: '12px', fontSize: '12px', color: '#d4d4d8', marginBottom: '20px' }}>
              <div><b>Demo:</b> ahmed.raza@ptut.edu.pk</div>
              <div style={{ color: '#71717a' }}>Pass: Teacher@123</div>
            </div>
            <button
              onClick={() => quickLogin('ahmed.raza@ptut.edu.pk', 'teacher')}
              style={{ background: '#10b981', color: '#09090b', border: 'none', borderRadius: '8px', padding: '12px', fontWeight: 700, fontSize: '14px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              Launch Teacher Portal →
            </button>
          </div>

          {/* Admin */}
          <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '16px', padding: '32px', display: 'flex', flexDirection: 'column', position: 'relative', overflow: 'hidden' }}>
            <div style={{ position: 'absolute', top: 0, left: 0, right: 0, height: '4px', background: 'linear-gradient(90deg, #f59e0b, #ef4444)' }}></div>
            <div style={{ fontSize: '32px', marginBottom: '12px' }}>🛡️</div>
            <h3 style={{ fontSize: '22px', fontWeight: 700, margin: '0 0 8px' }}>LMS Admin Portal</h3>
            <p style={{ color: '#a1a1aa', fontSize: '14px', lineHeight: 1.6, margin: '0 0 24px', flex: 1 }}>
              Department &amp; degree program configuration, user roster management, CSV bulk import/export, and university system settings.
            </p>
            <div style={{ background: 'rgba(255,255,255,0.04)', borderRadius: '8px', padding: '12px', fontSize: '12px', color: '#d4d4d8', marginBottom: '20px' }}>
              <div><b>Demo:</b> admin@ptut.edu.pk</div>
              <div style={{ color: '#71717a' }}>Pass: Admin@123</div>
            </div>
            <button
              onClick={() => quickLogin('admin@ptut.edu.pk', 'admin')}
              style={{ background: '#f59e0b', color: '#09090b', border: 'none', borderRadius: '8px', padding: '12px', fontWeight: 700, fontSize: '14px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              Launch Admin Portal →
            </button>
          </div>
        </div>

        {/* Feature Highlights Grid */}
        <div style={{ background: '#121215', border: '1px solid rgba(255,255,255,0.06)', borderRadius: '16px', padding: '36px' }}>
          <h2 style={{ fontSize: '20px', fontWeight: 800, margin: '0 0 20px', textAlign: 'center' }}>Enterprise Features in PAI-Class</h2>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '20px' }}>
            <div style={{ padding: '16px', background: 'rgba(255,255,255,0.02)', borderRadius: '10px' }}>
              <div style={{ fontSize: '24px', marginBottom: '8px' }}>📱</div>
              <div style={{ fontWeight: 700, marginBottom: '4px' }}>Swipe Attendance</div>
              <div style={{ fontSize: '13px', color: '#a1a1aa' }}>Touch-driven roll call with Present, Absent, and Leave states.</div>
            </div>
            <div style={{ padding: '16px', background: 'rgba(255,255,255,0.02)', borderRadius: '10px' }}>
              <div style={{ fontSize: '24px', marginBottom: '8px' }}>🤖</div>
              <div style={{ fontWeight: 700, marginBottom: '4px' }}>Subject AI Copilot</div>
              <div style={{ fontSize: '13px', color: '#a1a1aa' }}>Course-grounded questions with citations to lecture slides and textbooks.</div>
            </div>
            <div style={{ padding: '16px', background: 'rgba(255,255,255,0.02)', borderRadius: '10px' }}>
              <div style={{ fontSize: '24px', marginBottom: '8px' }}>📝</div>
              <div style={{ fontWeight: 700, marginBottom: '4px' }}>Quiz Canvas &amp; Builder</div>
              <div style={{ fontSize: '13px', color: '#a1a1aa' }}>Timed assessments with auto-save, immediate scoring, and review locks.</div>
            </div>
            <div style={{ padding: '16px', background: 'rgba(255,255,255,0.02)', borderRadius: '10px' }}>
              <div style={{ fontSize: '24px', marginBottom: '8px' }}>📊</div>
              <div style={{ fontWeight: 700, marginBottom: '4px' }}>Automated Warnings</div>
              <div style={{ fontSize: '13px', color: '#a1a1aa' }}>Instant notification to students below the 70% threshold.</div>
            </div>
          </div>
          <div style={{ textAlign: 'center', marginTop: '28px' }}>
            <a href="/how-to-use" style={{ color: '#38bdf8', textDecoration: 'none', fontWeight: 600, fontSize: '14px' }}>
              Read the Full Interactive System Tutorial →
            </a>
          </div>
        </div>
      </main>
    </div>
  );
}

'use client';

import { useEffect } from 'react';

export default function TeacherPortalPage() {
  useEffect(() => {
    window.PTUT = {
      university: "Punjab Tianjin University of Technology",
      universityShort: "PTUT",
      logo: "/brand/astc-mark-256.png"
    };

    // Ensure session cookie for demo teacher if not present
    if (!document.cookie.includes('ptut_user_id=')) {
      document.cookie = "ptut_user_id=usr-teach-1; path=/; max-age=604800; SameSite=Lax";
    }

    const scripts = [
      '/assets/js/app.js',
      '/assets/js/components.js',
      '/assets/js/portal.js',
      '/assets/js/subject-ai.js',
      '/assets/js/teacher.js',
      '/assets/js/teacher-quiz.js',
      '/assets/js/teacher-grading.js'
    ];

    let loaded = 0;
    function loadNext() {
      if (loaded >= scripts.length) {
        if (window.App && typeof window.App.boot === 'function') {
          window.App.boot({ authed: true, role: 'teacher' });
        }
        return;
      }
      const s = document.createElement('script');
      s.src = scripts[loaded];
      s.async = false;
      s.onload = () => {
        loaded++;
        loadNext();
      };
      document.body.appendChild(s);
    }

    loadNext();
  }, []);

  return (
    <>
      <link rel="stylesheet" href="/assets/css/app.css" />
      {/* Top Banner Navigation back to ASTC */}
      <div className="portal-banner">
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <span style={{ display: 'inline-block', width: '8px', height: '8px', borderRadius: '50%', background: '#10b981' }}></span>
          <span>PTUT Faculty &amp; Teacher Portal · PAI Class</span>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
          <a href="/lms" style={{ color: '#d4d4d8', textDecoration: 'none' }}>LMS Hub</a>
          <a href="/how-to-use" style={{ color: '#d4d4d8', textDecoration: 'none' }}>Guide</a>
          <a href="/" style={{ color: '#10b981', textDecoration: 'none', fontWeight: 600 }}>← Return to ASTC Website</a>
        </div>
      </div>
      <div id="app"></div>
    </>
  );
}

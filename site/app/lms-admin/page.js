'use client';

import { useEffect } from 'react';

export default function LmsAdminPortalPage() {
  useEffect(() => {
    window.PTUT = {
      university: "Punjab Tianjin University of Technology",
      universityShort: "PTUT",
      logo: "/brand/astc-mark-256.png"
    };

    // Ensure session cookie for demo admin if not present
    if (!document.cookie.includes('ptut_user_id=')) {
      document.cookie = "ptut_user_id=usr-admin-1; path=/; max-age=604800; SameSite=Lax";
    }

    const scripts = [
      '/assets/js/app.js',
      '/assets/js/components.js',
      '/assets/js/portal.js',
      '/assets/js/admin.js'
    ];

    let loaded = 0;
    function loadNext() {
      if (loaded >= scripts.length) {
        if (window.App && typeof window.App.boot === 'function') {
          window.App.boot({ authed: true, role: 'admin' });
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
          <span style={{ display: 'inline-block', width: '8px', height: '8px', borderRadius: '50%', background: '#f59e0b' }}></span>
          <span>PTUT LMS University Admin Portal · PAI Class</span>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
          <a href="/admin" style={{ color: '#d4d4d8', textDecoration: 'none' }}>ASTC Course Admin</a>
          <a href="/lms" style={{ color: '#d4d4d8', textDecoration: 'none' }}>LMS Hub</a>
          <a href="/" style={{ color: '#f59e0b', textDecoration: 'none', fontWeight: 600 }}>← Return to ASTC Website</a>
        </div>
      </div>
      <div id="app"></div>
    </>
  );
}

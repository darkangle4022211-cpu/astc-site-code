'use client';

import { useState } from 'react';

export default function LoginPage() {
  const [role, setRole] = useState('student');
  const [email, setEmail] = useState('tayyab.aslam@student.ptut.edu.pk');
  const [password, setPassword] = useState('Student@123');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const selectRole = (r) => {
    setRole(r);
    setError('');
    if (r === 'student') {
      setEmail('tayyab.aslam@student.ptut.edu.pk');
      setPassword('Student@123');
    } else if (r === 'teacher') {
      setEmail('ahmed.raza@ptut.edu.pk');
      setPassword('Teacher@123');
    } else if (r === 'admin') {
      setEmail('admin@ptut.edu.pk');
      setPassword('Admin@123');
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    setError('');

    try {
      const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password, role })
      });

      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Invalid credentials');
      }

      const target = role === 'admin' ? '/lms-admin' : `/${role}`;
      window.location.href = target;
    } catch (err) {
      setError(err.message || 'Login failed');
      setLoading(false);
    }
  };

  return (
    <div style={{ minHeight: '100vh', background: '#09090b', display: 'flex', color: '#f4f4f5', fontFamily: 'Inter, system-ui, sans-serif' }}>
      {/* Left branding panel */}
      <div style={{ flex: '1', background: 'linear-gradient(135deg, #09090b 0%, #18181b 100%)', borderRight: '1px solid rgba(255,255,255,0.08)', padding: '60px', display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }}>
        <div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '14px', marginBottom: '40px' }}>
            <img src="/brand/astc-mark-256.png" alt="PTUT" width="44" height="44" style={{ borderRadius: '10px' }} />
            <div>
              <div style={{ fontWeight: 800, fontSize: '20px' }}>PAI Class <span style={{ color: '#38bdf8' }}>LMS</span></div>
              <div style={{ fontSize: '11px', color: '#a1a1aa', textTransform: 'uppercase', letterSpacing: '0.05em' }}>Punjab Tianjin University of Technology</div>
            </div>
          </div>

          <h2 style={{ fontSize: '32px', fontWeight: 800, lineHeight: 1.25, marginBottom: '20px', maxWidth: '440px' }}>
            Empowering technical education with AI &amp; smart attendance.
          </h2>
          <p style={{ color: '#a1a1aa', fontSize: '15px', lineHeight: 1.6, maxWidth: '460px', marginBottom: '40px' }}>
            A unified academic management platform backed by PTUT, connecting classroom assessments, timetable scheduling, swipe roll-calls, and course-grounded AI tutors.
          </p>

          <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '8px', background: 'rgba(56,189,248,0.1)', color: '#38bdf8', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>🤖</div>
              <div>
                <div style={{ fontWeight: 600, fontSize: '14px' }}>Syllabus AI Copilot</div>
                <div style={{ fontSize: '12px', color: '#a1a1aa' }}>Context-aware answers referencing lecture slides and textbooks</div>
              </div>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '8px', background: 'rgba(16,185,129,0.1)', color: '#10b981', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>📅</div>
              <div>
                <div style={{ fontWeight: 600, fontSize: '14px' }}>Touch Attendance</div>
                <div style={{ fontSize: '12px', color: '#a1a1aa' }}>Fast roll-calls with automated 70% threshold warnings</div>
              </div>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '8px', background: 'rgba(245,158,11,0.1)', color: '#f59e0b', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>⚡</div>
              <div>
                <div style={{ fontWeight: 600, fontSize: '14px' }}>Linked with ASTC</div>
                <div style={{ fontSize: '12px', color: '#a1a1aa' }}>Jump seamlessly between the Academic Support Center and LMS</div>
              </div>
            </div>
          </div>
        </div>

        <div style={{ fontSize: '13px', color: '#71717a' }}>
          © 2026 Punjab Tianjin University of Technology, Lahore
        </div>
      </div>

      {/* Right Login Form */}
      <div style={{ width: '520px', padding: '60px 48px', display: 'flex', flexDirection: 'column', justifyContent: 'center', background: '#09090b' }}>
        <div style={{ marginBottom: '32px' }}>
          <h1 style={{ fontSize: '26px', fontWeight: 800, margin: '0 0 8px' }}>Welcome back 👋</h1>
          <p style={{ color: '#a1a1aa', fontSize: '14px', margin: 0 }}>Select your portal role to sign in to your dashboard.</p>
        </div>

        {/* Role Switcher Tabs */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '8px', background: '#18181b', padding: '6px', borderRadius: '10px', marginBottom: '28px', border: '1px solid rgba(255,255,255,0.06)' }}>
          <button
            type="button"
            onClick={() => selectRole('student')}
            style={{
              background: role === 'student' ? '#38bdf8' : 'transparent',
              color: role === 'student' ? '#09090b' : '#a1a1aa',
              border: 'none',
              padding: '10px 8px',
              borderRadius: '6px',
              fontWeight: 700,
              fontSize: '13px',
              cursor: 'pointer',
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              gap: '4px'
            }}>
            <span>🎓</span> Student
          </button>
          <button
            type="button"
            onClick={() => selectRole('teacher')}
            style={{
              background: role === 'teacher' ? '#10b981' : 'transparent',
              color: role === 'teacher' ? '#09090b' : '#a1a1aa',
              border: 'none',
              padding: '10px 8px',
              borderRadius: '6px',
              fontWeight: 700,
              fontSize: '13px',
              cursor: 'pointer',
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              gap: '4px'
            }}>
            <span>👩‍🏫</span> Teacher
          </button>
          <button
            type="button"
            onClick={() => selectRole('admin')}
            style={{
              background: role === 'admin' ? '#f59e0b' : 'transparent',
              color: role === 'admin' ? '#09090b' : '#a1a1aa',
              border: 'none',
              padding: '10px 8px',
              borderRadius: '6px',
              fontWeight: 700,
              fontSize: '13px',
              cursor: 'pointer',
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              gap: '4px'
            }}>
            <span>🛡️</span> Admin
          </button>
        </div>

        {error && (
          <div style={{ padding: '12px 14px', borderRadius: '8px', background: 'rgba(239,68,68,0.12)', border: '1px solid rgba(239,68,68,0.3)', color: '#ef4444', fontSize: '13px', marginBottom: '20px' }}>
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '18px' }}>
          <div>
            <label style={{ display: 'block', fontSize: '13px', fontWeight: 600, color: '#d4d4d8', marginBottom: '6px' }}>Email Address</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              style={{ width: '100%', padding: '12px 14px', background: '#18181b', border: '1px solid rgba(255,255,255,0.12)', borderRadius: '8px', color: '#fff', fontSize: '14px', boxSizing: 'border-box' }}
            />
          </div>

          <div>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '6px' }}>
              <label style={{ fontSize: '13px', fontWeight: 600, color: '#d4d4d8' }}>Password</label>
              <a href="/forgot-password" style={{ fontSize: '12px', color: '#38bdf8', textDecoration: 'none' }}>Forgot password?</a>
            </div>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              style={{ width: '100%', padding: '12px 14px', background: '#18181b', border: '1px solid rgba(255,255,255,0.12)', borderRadius: '8px', color: '#fff', fontSize: '14px', boxSizing: 'border-box' }}
            />
          </div>

          <button
            type="submit"
            disabled={loading}
            style={{
              background: role === 'student' ? '#38bdf8' : role === 'teacher' ? '#10b981' : '#f59e0b',
              color: '#09090b',
              border: 'none',
              borderRadius: '8px',
              padding: '14px',
              fontWeight: 800,
              fontSize: '15px',
              cursor: loading ? 'not-allowed' : 'pointer',
              marginTop: '8px',
              transition: 'opacity 0.2s'
            }}>
            {loading ? 'Authenticating...' : `Sign in as ${role.charAt(0).toUpperCase() + role.slice(1)}`}
          </button>
        </form>

        <div style={{ marginTop: '32px', textAlign: 'center', fontSize: '13px', color: '#71717a', display: 'flex', justifyContent: 'center', gap: '16px' }}>
          <a href="/" style={{ color: '#a1a1aa', textDecoration: 'none' }}>← Return to ASTC Website</a>
          <span>·</span>
          <a href="/how-to-use" style={{ color: '#38bdf8', textDecoration: 'none' }}>📖 How to Use Guide</a>
        </div>
      </div>
    </div>
  );
}

'use client';

import { useState } from 'react';

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [sent, setSent] = useState(false);

  const handleSubmit = (e) => {
    e.preventDefault();
    setSent(true);
  };

  return (
    <div style={{ minHeight: '100vh', background: '#09090b', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#f4f4f5', fontFamily: 'Inter, system-ui, sans-serif', padding: '24px' }}>
      <div style={{ width: '100%', maxWidth: '440px', background: '#18181b', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '16px', padding: '40px' }}>
        <div style={{ textAlign: 'center', marginBottom: '28px' }}>
          <img src="/brand/astc-mark-256.png" alt="PTUT" width="48" height="48" style={{ borderRadius: '10px', marginBottom: '16px' }} />
          <h1 style={{ fontSize: '24px', fontWeight: 800, margin: '0 0 8px' }}>Password Recovery</h1>
          <p style={{ color: '#a1a1aa', fontSize: '14px', margin: 0 }}>Enter your PTUT university email to receive a password reset link.</p>
        </div>

        {sent ? (
          <div style={{ textAlign: 'center' }}>
            <div style={{ padding: '16px', background: 'rgba(16,185,129,0.1)', border: '1px solid rgba(16,185,129,0.3)', borderRadius: '10px', color: '#10b981', fontSize: '14px', marginBottom: '24px' }}>
              ✓ Reset instructions have been dispatched to <b>{email}</b>. Please inspect your university inbox.
            </div>
            <a href="/login" style={{ display: 'inline-block', color: '#38bdf8', textDecoration: 'none', fontWeight: 600, fontSize: '14px' }}>
              ← Return to Login
            </a>
          </div>
        ) : (
          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '18px' }}>
            <div>
              <label style={{ display: 'block', fontSize: '13px', fontWeight: 600, color: '#d4d4d8', marginBottom: '6px' }}>University Email</label>
              <input
                type="email"
                required
                placeholder="name@student.ptut.edu.pk"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                style={{ width: '100%', padding: '12px 14px', background: '#09090b', border: '1px solid rgba(255,255,255,0.15)', borderRadius: '8px', color: '#fff', fontSize: '14px', boxSizing: 'border-box' }}
              />
            </div>
            <button
              type="submit"
              style={{ background: '#38bdf8', color: '#09090b', border: 'none', borderRadius: '8px', padding: '12px', fontWeight: 700, fontSize: '14px', cursor: 'pointer' }}>
              Send Recovery Link
            </button>
            <div style={{ textAlign: 'center', marginTop: '12px' }}>
              <a href="/login" style={{ color: '#a1a1aa', textDecoration: 'none', fontSize: '13px' }}>← Back to Login</a>
            </div>
          </form>
        )}
      </div>
    </div>
  );
}

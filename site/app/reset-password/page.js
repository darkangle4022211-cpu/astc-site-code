'use client';

import { useState } from 'react';

export default function ResetPasswordPage() {
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [done, setDone] = useState(false);

  const handleSubmit = (e) => {
    e.preventDefault();
    if (password !== confirm) {
      alert('Passwords do not match');
      return;
    }
    setDone(true);
  };

  return (
    <div style={{ minHeight: '100vh', background: '#09090b', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#f4f4f5', fontFamily: 'Inter, system-ui, sans-serif', padding: '24px' }}>
      <div style={{ width: '100%', maxWidth: '440px', background: '#18181b', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '16px', padding: '40px' }}>
        <div style={{ textAlign: 'center', marginBottom: '28px' }}>
          <img src="/brand/astc-mark-256.png" alt="PTUT" width="48" height="48" style={{ borderRadius: '10px', marginBottom: '16px' }} />
          <h1 style={{ fontSize: '24px', fontWeight: 800, margin: '0 0 8px' }}>Set New Password</h1>
          <p style={{ color: '#a1a1aa', fontSize: '14px', margin: 0 }}>Create a strong password for your university account.</p>
        </div>

        {done ? (
          <div style={{ textAlign: 'center' }}>
            <div style={{ padding: '16px', background: 'rgba(16,185,129,0.1)', border: '1px solid rgba(16,185,129,0.3)', borderRadius: '10px', color: '#10b981', fontSize: '14px', marginBottom: '24px' }}>
              ✓ Your password has been successfully updated.
            </div>
            <a href="/login" style={{ display: 'inline-block', background: '#38bdf8', color: '#09090b', textDecoration: 'none', fontWeight: 700, fontSize: '14px', padding: '10px 20px', borderRadius: '8px' }}>
              Sign In Now
            </a>
          </div>
        ) : (
          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '18px' }}>
            <div>
              <label style={{ display: 'block', fontSize: '13px', fontWeight: 600, color: '#d4d4d8', marginBottom: '6px' }}>New Password</label>
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                style={{ width: '100%', padding: '12px 14px', background: '#09090b', border: '1px solid rgba(255,255,255,0.15)', borderRadius: '8px', color: '#fff', fontSize: '14px', boxSizing: 'border-box' }}
              />
            </div>
            <div>
              <label style={{ display: 'block', fontSize: '13px', fontWeight: 600, color: '#d4d4d8', marginBottom: '6px' }}>Confirm Password</label>
              <input
                type="password"
                required
                value={confirm}
                onChange={(e) => setConfirm(e.target.value)}
                style={{ width: '100%', padding: '12px 14px', background: '#09090b', border: '1px solid rgba(255,255,255,0.15)', borderRadius: '8px', color: '#fff', fontSize: '14px', boxSizing: 'border-box' }}
              />
            </div>
            <button
              type="submit"
              style={{ background: '#38bdf8', color: '#09090b', border: 'none', borderRadius: '8px', padding: '12px', fontWeight: 700, fontSize: '14px', cursor: 'pointer' }}>
              Update Password
            </button>
          </form>
        )}
      </div>
    </div>
  );
}

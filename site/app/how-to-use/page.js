'use client';

import { useState } from 'react';

export default function HowToUsePage() {
  const [tab, setTab] = useState('student');

  return (
    <div style={{ minHeight: '100vh', background: '#09090b', color: '#f4f4f5', fontFamily: 'Inter, system-ui, sans-serif' }}>
      {/* Top Header */}
      <header style={{ borderBottom: '1px solid rgba(255,255,255,0.08)', padding: '16px 24px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
          <img src="/brand/astc-mark-256.png" alt="PTUT" width="38" height="38" style={{ borderRadius: '8px' }} />
          <div>
            <div style={{ fontWeight: 800, fontSize: '18px' }}>PAI Class <span style={{ color: '#38bdf8' }}>Tutorial &amp; System Guide</span></div>
            <div style={{ fontSize: '11px', color: '#a1a1aa' }}>Punjab Tianjin University of Technology</div>
          </div>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
          <a href="/lms" style={{ color: '#a1a1aa', textDecoration: 'none', fontSize: '14px', padding: '6px 12px', borderRadius: '6px', border: '1px solid rgba(255,255,255,0.1)' }}>← LMS Hub</a>
          <a href="/" style={{ color: '#38bdf8', textDecoration: 'none', fontSize: '14px', fontWeight: 600 }}>ASTC Portal</a>
        </div>
      </header>

      {/* Hero */}
      <div style={{ maxWidth: '960px', margin: '0 auto', padding: '40px 24px 20px', textAlign: 'center' }}>
        <h1 style={{ fontSize: '36px', fontWeight: 900, letterSpacing: '-0.02em', margin: '0 0 12px' }}>How to Use PAI Class LMS</h1>
        <p style={{ color: '#a1a1aa', fontSize: '16px', margin: '0 0 32px' }}>
          Step-by-step instructions and best practices for Students, Teachers, and University Administrators.
        </p>

        {/* Tab Buttons */}
        <div style={{ display: 'inline-flex', gap: '8px', background: '#18181b', padding: '6px', borderRadius: '12px', border: '1px solid rgba(255,255,255,0.1)' }}>
          <button
            onClick={() => setTab('student')}
            style={{
              background: tab === 'student' ? '#38bdf8' : 'transparent',
              color: tab === 'student' ? '#09090b' : '#a1a1aa',
              border: 'none',
              borderRadius: '8px',
              padding: '10px 20px',
              fontWeight: 700,
              fontSize: '14px',
              cursor: 'pointer'
            }}>
            🎓 Student Guide
          </button>
          <button
            onClick={() => setTab('teacher')}
            style={{
              background: tab === 'teacher' ? '#10b981' : 'transparent',
              color: tab === 'teacher' ? '#09090b' : '#a1a1aa',
              border: 'none',
              borderRadius: '8px',
              padding: '10px 20px',
              fontWeight: 700,
              fontSize: '14px',
              cursor: 'pointer'
            }}>
            👩‍🏫 Teacher Guide
          </button>
          <button
            onClick={() => setTab('admin')}
            style={{
              background: tab === 'admin' ? '#f59e0b' : 'transparent',
              color: tab === 'admin' ? '#09090b' : '#a1a1aa',
              border: 'none',
              borderRadius: '8px',
              padding: '10px 20px',
              fontWeight: 700,
              fontSize: '14px',
              cursor: 'pointer'
            }}>
            🛡️ Admin Guide
          </button>
        </div>
      </div>

      {/* Guide Content */}
      <main style={{ maxWidth: '960px', margin: '0 auto', padding: '20px 24px 80px' }}>
        {tab === 'student' && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#38bdf8' }}>1. Attendance Monitoring &amp; Warnings</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Every student must maintain at least <b>70% attendance</b>. The portal computes your live attendance percentage across theory and lab slots in real-time. If your percentage falls below 70%, the system flags an <b>At-Risk</b> badge.
              </p>
              <div style={{ background: 'rgba(56,189,248,0.08)', border: '1px solid rgba(56,189,248,0.2)', padding: '16px', borderRadius: '10px', marginTop: '16px', fontSize: '14px', color: '#bae6fd' }}>
                💡 <b>How to Appeal:</b> If an absence was due to illness or official university duty, submit an attendance appeal via the Attendance tab with an attached prescription or official leave slip.
              </div>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#38bdf8' }}>2. Interactive Quiz Canvas</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Quizzes are timed online assessments. Answers auto-save locally to prevent data loss on network drops. When finished, submit to view instantaneous MCQ grading, explanations, and your total score.
              </p>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#38bdf8' }}>3. Subject AI Copilot</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Click the <b>🤖 AI Assistant</b> icon in the bottom-right of your portal or from the sidebar. You can ask any question regarding your syllabus (CS101, CS201, CS403) and receive grounded answers with citations.
              </p>
            </div>
          </div>
        )}

        {tab === 'teacher' && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#10b981' }}>1. Swipe Roll-Call &amp; Attendance Marker</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Select your class from the sidebar and open <b>Take Attendance</b>. Swipe or tap cards for each enrolled student: <b>Present (Green)</b>, <b>Absent (Red)</b>, or <b>Leave (Yellow)</b>. You can save as a draft or submit immediately.
              </p>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#10b981' }}>2. Quiz Builder &amp; Auto-Grader</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Create timed quizzes with single-choice MCQs, multiple-correct options, and short-answer prompts. Configure deadlines, time limits, and release scores once all students complete the assessment.
              </p>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#10b981' }}>3. Urgent Action Center</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Your teacher dashboard highlights urgent items: students whose attendance has slipped below 70%, pending assignment submissions awaiting grading, and leave requests.
              </p>
            </div>
          </div>
        )}

        {tab === 'admin' && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#f59e0b' }}>1. Department &amp; Program Configuration</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Manage academic departments (CS, IT, SE, EE, ME, CE, BA) and degree programs (BSCS, BSAI, BSCY, etc.). Configure credit hour requirements, semesters, and course catalogs.
              </p>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#f59e0b' }}>2. User Directory &amp; Bulk CSV Importer</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Search, filter, toggle active/inactive status, or reset credentials for any student or teacher. Use the built-in CSV importer to onboard entire semester cohorts in seconds.
              </p>
            </div>

            <div style={{ background: '#18181b', border: '1px solid rgba(255,255,255,0.08)', borderRadius: '16px', padding: '32px' }}>
              <h2 style={{ fontSize: '22px', fontWeight: 800, margin: '0 0 16px', color: '#f59e0b' }}>3. University Settings &amp; Policies</h2>
              <p style={{ color: '#d4d4d8', lineHeight: 1.6 }}>
                Update university session (e.g. Fall 2026), attendance threshold percentages (default 70%), contact details, and institutional logos.
              </p>
            </div>
          </div>
        )}
      </main>
    </div>
  );
}

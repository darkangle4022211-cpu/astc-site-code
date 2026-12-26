/* ============================================================
   PTUT LMS — Teacher: grading queue, Urgent Action Center, Copilot
   ============================================================
   The grading screen is built around one idea: the AI drafts, the teacher
   decides. Nothing a student can see changes until "Approve & Release" is
   clicked, and the integrity signals sit next to the mark so both inform a
   single decision rather than arriving separately.
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, emptyState, escapeHtml, fmtDateTime } = App;

  /* ================= URGENT ACTION CENTER ================= */

  /**
   * Rendered into the teacher dashboard. Exposed globally so teacher.js can
   * drop it in without this file owning the dashboard route.
   */
  async function renderActionCenter(mountId = 'actionCenter') {
    const el = document.getElementById(mountId);
    if (!el) return;

    let data;
    try {
      data = (await api('GET', '/api/teacher/action-center')).data;
    } catch {
      el.innerHTML = '';
      return;
    }

    if (data.clear) {
      el.innerHTML = `<div class="card" style="border-left:3px solid var(--success)">
        <b class="text-sm">✅ Nothing needs your attention</b>
        <p class="text-sm text-2 mt-8">No pending appeals, ungraded work or flagged submissions.</p>
      </div>`;
      return;
    }

    const urgencyColor = { high: 'var(--danger)', medium: 'var(--warning)', low: 'var(--info)' };

    el.innerHTML = `
      <div class="card mb-20" style="border-left:3px solid ${urgencyColor[data.actions[0]?.urgency] || 'var(--brand)'}">
        <div class="card-head">
          <h3>🔔 Needs your attention</h3>
          <span class="badge badge-gray">${data.actions.length}</span>
        </div>
        <div class="idx-list">
          ${data.actions.map(a => `
            <button class="action-row" data-go="${a.route}" data-params='${escapeHtml(JSON.stringify(a.params || {}))}'>
              <span class="action-ic" style="background:${urgencyColor[a.urgency]}22;color:${urgencyColor[a.urgency]}">${a.icon}</span>
              <span style="flex:1;min-width:0;text-align:left">
                <b style="font-size:13px;display:block">${escapeHtml(a.label)}</b>
                <small class="text-3">${escapeHtml(a.hint)}</small>
              </span>
              <span class="text-3">→</span>
            </button>`).join('')}
        </div>
      </div>`;

    el.querySelectorAll('[data-go]').forEach(b => {
      b.onclick = () => {
        let params = {};
        try { params = JSON.parse(b.dataset.params || '{}'); } catch { /* ignore */ }
        App.navigate(b.dataset.go, params);
      };
    });
  }

  /* ================= GRADING QUEUE ================= */

  App.route('grading', {
    title: 'Grading',
    async render(params) {
      if (params.id) return await renderReview(params.id);

      const res = await api('GET', '/api/grading/queue');
      const { items = [], summary = {} } = res.data;

      if (!items.length) {
        return `<div class="page-head"><div><h1>Grading</h1><p>AI drafts a mark, you approve or override it</p></div></div>
          ${emptyState('✅', 'Nothing to grade', 'Every submission for your courses has been marked.')}`;
      }

      const byAssignment = {};
      items.forEach(i => { (byAssignment[i.assignmentTitle] ||= []).push(i); });

      return `
      <div class="page-head">
        <div><h1>Grading</h1><p>AI drafts a mark and flags integrity concerns — you decide what students see</p></div>
      </div>

      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '📥', label: 'Awaiting grades', value: summary.total, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '🤖', label: 'AI drafted', value: summary.drafted, icClass: 'ic-gradient' })}
        ${UI.statCard({ icon: '⚠️', label: 'High similarity', value: summary.flagged, icClass: 'ic-danger' })}
        ${UI.statCard({ icon: '❓', label: 'Low confidence', value: summary.lowConfidence, icClass: 'ic-warning' })}
      </div>

      ${Object.entries(byAssignment).map(([title, rows]) => `
        <div class="card mb-16">
          <div class="card-head">
            <h3>${escapeHtml(title)}</h3>
            <button class="btn btn-sm btn-soft" data-bulk="${rows[0].assignmentId}">✨ Pre-grade all (${rows.length})</button>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Student</th><th>Submitted</th><th>AI draft</th><th>Signals</th><th></th></tr></thead>
              <tbody>
                ${rows.map(r => `<tr>
                  <td><b>${escapeHtml(r.studentName)}</b><br><small class="text-3">${escapeHtml(r.rollNumber || '')}</small></td>
                  <td class="text-sm text-3">${r.submittedAt ? fmtDateTime(r.submittedAt) : '—'}
                      ${r.isLate ? '<span class="badge badge-warning">late</span>' : ''}</td>
                  <td>${r.preGraded
                        ? `<b>${r.suggested}</b><span class="text-3">/${r.maxMarks}</span>
                           ${r.confidence === 'low' ? '<br><span class="badge badge-warning">low confidence</span>' : ''}`
                        : '<span class="text-3 text-sm">not drafted</span>'}</td>
                  <td>${signalBadges(r)}</td>
                  <td class="text-right"><button class="btn btn-sm btn-primary" onclick="App.navigate('grading',{id:'${r._id}'})">Review</button></td>
                </tr>`).join('')}
              </tbody>
            </table>
          </div>
        </div>`).join('')}`;
    },
    after(mount, params) {
      if (params.id) { wireReview(params.id); return; }
      mount.querySelectorAll('[data-bulk]').forEach(b => b.onclick = () => bulkPreGrade(b.dataset.bulk, b));
    },
  });

  function signalBadges(r) {
    const out = [];
    if (r.topSimilarity >= 40) out.push(`<span class="badge badge-danger">${r.topSimilarity}% similar</span>`);
    else if (r.topSimilarity >= 20) out.push(`<span class="badge badge-warning">${r.topSimilarity}% similar</span>`);
    if (r.aiTextBand === 'elevated') out.push('<span class="badge badge-gray">AI-text signal</span>');
    if (!r.hasText) out.push('<span class="badge badge-gray">file only</span>');
    return out.join(' ') || '<span class="text-3 text-sm">—</span>';
  }

  async function bulkPreGrade(assignmentId, btn) {
    const ok = await confirmDialog({
      title: 'Pre-grade every submission?',
      message: 'The AI will draft a mark and feedback for each ungraded submission. Nothing is released to students until you approve it individually.',
      confirmText: 'Draft them',
    });
    if (!ok) return;

    btn.disabled = true;
    btn.textContent = 'Drafting…';
    try {
      const res = await api('POST', `/api/assignments/${assignmentId}/pre-grade-all`, {}, { timeout: 300000 });
      Toast.show('Drafts ready', res.message, 'success');
      App.renderRoute();
    } catch (e) {
      btn.disabled = false;
      btn.textContent = '✨ Pre-grade all';
      Toast.show('Failed', e.message, 'error');
    }
  }

  /* ================= REVIEW ONE SUBMISSION ================= */

  async function renderReview(submissionId) {
    const res = await api('GET', `/api/grading/${submissionId}`);
    const { submission, student, assignment, preGrade } = res.data;
    const files = submission.files || submission.attachments || [];
    const textToShow = submission.ocrText || submission.text || '';

    return `
      <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('grading')">← Grading queue</button>
      <div class="page-head">
        <div>
          <h1>${escapeHtml(student.name)}</h1>
          <p>${escapeHtml(assignment.title)} · ${escapeHtml(student.rollNumber || '')}${submission.isLate ? ' · <span style="color:var(--warning)">submitted late</span>' : ''}</p>
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1fr 380px;gap:20px;align-items:start">
        <div>
          <!-- Submission Card -->
          <div class="card mb-16">
            <div class="card-head">
              <h3>📄 Student Submission</h3>
              ${files.length ? `<span class="badge badge-brand">${files.length} File(s) Attached</span>` : ''}
            </div>

            <!-- Download Student Document Buttons -->
            ${files.length ? `
              <div class="mb-16 p-12" style="background:#f8fafc;border-radius:10px;border:1px solid var(--border)">
                <b class="text-xs text-3 display-block mb-8" style="text-transform:uppercase;letter-spacing:0.5px">Uploaded Document(s):</b>
                <div class="flex gap-8 flex-wrap">
                  ${files.map((f, idx) => `
                    <a class="btn btn-md btn-primary" href="/api/submissions/${submission._id}/download?index=${idx}" target="_blank" style="display:inline-flex;align-items:center;gap:6px">
                      📥 <b>Download ${escapeHtml(f.name || 'Student File')}</b>
                    </a>
                  `).join('')}
                </div>
              </div>` : ''}

            <!-- AI Detection Flag Banner -->
            ${submission.aiDetected ? `
              <div class="mb-16 card pad-sm" style="background:#fef2f2;border:1px solid #fca5a5">
                <b style="color:#dc2626;font-size:13.5px" class="display-block mb-4">🚨 AI-Generated Content Flagged (${Math.round(submission.aiProbability || 85)}% Probability)</b>
                <p class="text-xs text-2 mb-6">Linguistic &amp; forensic stylometrics detected artificial LLM writing patterns in this submission.</p>
                ${(submission.aiDetectionReasons || []).length ? `<ul style="margin:0;padding-left:18px;font-size:12px;color:#991b1b">${submission.aiDetectionReasons.map(r=>`<li>${escapeHtml(r)}</li>`).join('')}</ul>` : ''}
              </div>` : ''}

            <!-- Extracted Text / Content Box -->
            <div class="card pad-sm" style="background:#fff;border:1px solid var(--border)">
              <b class="text-xs text-3 display-block mb-6" style="text-transform:uppercase;letter-spacing:0.5px">Extracted Document Text / Student Written Work:</b>
              <div class="src-excerpt" dir="auto" style="max-height:380px;overflow-y:auto;white-space:pre-wrap;font-size:13.5px;line-height:1.6;color:var(--text-1)">${
                textToShow ? escapeHtml(textToShow) : '<i class="text-3">No text extracted — use the Download button above to inspect the uploaded document.</i>'
              }</div>
            </div>
          </div>

          ${preGrade && preGrade.criteria && preGrade.criteria.length ? `
          <div class="card mb-16">
            <div class="card-head"><h3>📊 AI Point-by-Point Rubric Evaluation</h3></div>
            ${preGrade.criteria.map(c => `
              <div class="quiz-review-q">
                <div class="flex justify-between gap-8">
                  <b class="text-sm">${escapeHtml(c.name || '')}</b>
                  <span class="badge badge-brand nowrap">${c.awarded ?? '—'}/${c.max ?? '—'} pts</span>
                </div>
                ${c.comment ? `<p class="text-sm text-2 mt-8" style="line-height:1.5">${escapeHtml(c.comment)}</p>` : ''}
              </div>`).join('')}
          </div>` : ''}
        </div>

        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>✅ Approve &amp; Release Grade</h3></div>
            ${preGrade && preGrade.confidence === 'low' ? `
              <div class="mb-12" style="background:var(--warning-soft);border-radius:10px;padding:10px 12px">
                <b class="text-xs">Low confidence</b>
                <p class="text-xs text-2 mt-8">${escapeHtml(preGrade.confidenceNote || '')}</p>
              </div>` : ''}
            <div class="field">
              <label>Final Mark (out of ${assignment.maxMarks})</label>
              <input class="input" id="gMarks" type="number" step="0.5" min="0" max="${assignment.maxMarks}"
                     value="${preGrade?.suggested ?? submission.marks ?? ''}">
            </div>
            <div class="field">
              <label>Feedback to student</label>
              <textarea class="textarea" id="gFeedback" rows="6" dir="auto">${escapeHtml(preGrade?.feedback || submission.feedback || '')}</textarea>
            </div>
            ${!preGrade ? `<button class="btn btn-soft w-full mb-8" id="gDraft">✨ Draft with AI</button>` : ''}
            <button class="btn btn-primary w-full" id="gRelease" style="padding:10px;font-weight:700">Approve &amp; Release to Student</button>
            <p class="text-xs text-3 mt-12">The student sees nothing until you release. Editing the mark is recorded as an override.</p>
          </div>

          ${preGrade?.strengths?.length || preGrade?.improvements?.length ? `
          <div class="card">
            <div class="card-head"><h3>💬 Key Observation Notes</h3></div>
            ${(preGrade.strengths || []).map(s => `<div class="q-chip-opt is-correct">✓ ${escapeHtml(s)}</div>`).join('')}
            ${(preGrade.improvements || []).map(s => `<div class="q-chip-opt">→ ${escapeHtml(s)}</div>`).join('')}
          </div>` : ''}

          ${integrityCard(preGrade?.integrity)}
        </div>
      </div>`;
  }

  /**
   * Integrity panel.
   *
   * Similarity is presented as evidence (with the matching passage). The
   * AI-text score is presented as a weak hint, with its caveat always visible
   * — it misfires on second-language writers, and a teacher glancing at a
   * number without that context could do real harm.
   */
  function integrityCard(integrity) {
    if (!integrity) return '';
    const sim = integrity.similarity || {};
    const ai = integrity.aiText || {};

    const matches = (sim.matches || []).map(m => `
      <div class="quiz-review-q">
        <div class="flex justify-between gap-8">
          <b class="text-sm">${escapeHtml(m.studentName)}</b>
          <span class="badge ${m.similarity >= 40 ? 'badge-danger' : 'badge-warning'} nowrap">${m.similarity}%</span>
        </div>
        ${m.sample ? `<div class="quiz-explain" dir="auto">Shared passage: “${escapeHtml(m.sample)}”</div>` : ''}
      </div>`).join('');

    const bandColor = { elevated: 'var(--warning)', moderate: 'var(--info)', low: 'var(--success)' }[ai.band] || 'var(--text-3)';

    return `
      <div class="card">
        <div class="card-head"><h3>🔍 Integrity signals</h3></div>

        <b class="text-xs">Similarity to classmates</b>
        <p class="text-xs text-3 mb-8">Compared against ${sim.checked || 0} other submission(s).</p>
        ${matches || '<p class="text-sm text-3 mb-12">No significant overlap found.</p>'}

        <div class="divider"></div>

        <b class="text-xs">AI-generated text signal</b>
        ${ai.band === 'insufficient'
          ? '<p class="text-sm text-3 mt-8">Too short to assess.</p>'
          : `<div class="flex items-center gap-8 mt-8">
               <b style="color:${bandColor};font-size:18px">${ai.score ?? 0}</b>
               <span class="badge badge-gray">${escapeHtml(ai.band || '')}</span>
             </div>
             ${(ai.signals || []).map(s => `<div class="q-chip-opt">• ${escapeHtml(s)}</div>`).join('')}`}
        <p class="text-xs mt-12" style="color:var(--danger)">${escapeHtml(ai.caveat || '')}</p>
      </div>`;
  }

  function wireReview(submissionId) {
    const draft = document.getElementById('gDraft');
    if (draft) draft.onclick = async () => {
      draft.disabled = true;
      draft.textContent = 'Thinking…';
      try {
        const res = await api('POST', `/api/grading/${submissionId}/pre-grade`, {}, { timeout: 120000 });
        Toast.show('Draft ready', res.message, 'success');
        App.renderRoute();
      } catch (e) {
        draft.disabled = false;
        draft.textContent = '✨ Draft with AI';
        Toast.show('Could not draft', e.message, 'error');
      }
    };

    const release = document.getElementById('gRelease');
    if (release) release.onclick = async () => {
      const marks = document.getElementById('gMarks').value;
      const feedback = document.getElementById('gFeedback').value.trim();
      if (marks === '') { Toast.show('Mark required', 'Enter a mark before releasing.', 'warning'); return; }

      const ok = await confirmDialog({
        title: 'Release to student?',
        message: 'The mark and feedback become visible immediately, and the student is notified.',
        confirmText: 'Release',
      });
      if (!ok) return;

      release.disabled = true;
      release.textContent = 'Releasing…';
      try {
        const res = await api('POST', `/api/grading/${submissionId}/release`, { marks, feedback });
        Toast.show('Released', res.message, 'success');
        App.navigate('grading');
      } catch (e) {
        release.disabled = false;
        release.textContent = 'Approve & release to student';
        Toast.show('Failed', e.message, 'error');
      }
    };
  }

  /* ================= EXECUTIVE COPILOT ================= */

  App.route('copilot', {
    title: 'Executive Copilot',
    async render() {
      const examples = [
        'Which students have below 75% attendance?',
        'Who has not submitted the latest assignment?',
        'Show me the grade distribution for my courses',
        'Which students are at risk overall?',
        'Summarise chapter 4 into 5 speaking points',
        'How are my quizzes performing?',
      ];

      return `
      <div class="page-head"><div><h1>Executive Copilot</h1><p>Ask about attendance, submissions, grades — or prep a lecture from your uploaded material</p></div></div>
      <div class="ai-wrap">
        <div class="ai-chat">
          <div class="ai-head">
            <div class="ai-avatar">📊</div>
            <div><b style="font-size:15px">Executive Copilot</b>
              <div class="text-xs" style="color:var(--success)">● Queries your live course data</div></div>
            <button class="icon-btn" id="cpClear" style="margin-left:auto" title="Clear">🗑️</button>
          </div>
          <div class="ai-body" id="cpBody">
            <div class="ai-msg bot">Ask me about your courses. I run real queries against attendance, submissions, grades and quiz data — I don't estimate numbers, I look them up.</div>
          </div>
          <div class="ai-sugg" id="cpSugg">
            ${examples.slice(0, 3).map(s => `<button class="pill" data-q="${escapeHtml(s)}">${escapeHtml(s)}</button>`).join('')}
          </div>
          <div class="ai-input">
            <input id="cpInput" placeholder="Ask about your courses…" autocomplete="off">
            <button class="btn btn-primary" id="cpSend">Ask</button>
          </div>
        </div>
        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>Try asking</h3></div>
            ${examples.slice(3).map(s => `<button class="sugg-chip w-full" data-q="${escapeHtml(s)}">💡 <span>${escapeHtml(s)}</span></button>`).join('<div class="mt-8"></div>')}
          </div>
          <div class="card">
            <div class="card-head"><h3>How it works</h3></div>
            <p class="text-sm text-2">Your question picks one of a fixed set of safe queries, which runs against your own courses only. The figures you see are computed from the database, not generated — so they are correct, not plausible.</p>
          </div>
        </div>
      </div>`;
    },
    after() { wireCopilot(); },
  });

  async function wireCopilot() {
    const body = document.getElementById('cpBody');
    const input = document.getElementById('cpInput');
    const send = document.getElementById('cpSend');
    const scroll = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });

    try {
      const hist = await api('GET', '/api/teacher/copilot/history');
      (hist.data || []).forEach(m => {
        body.insertAdjacentHTML('beforeend',
          `<div class="ai-msg ${m.role === 'user' ? 'user' : 'bot'}" dir="auto">${escapeHtml(m.content)}</div>`);
      });
      scroll();
    } catch { /* history is optional */ }

    let busy = false;
    async function ask(q) {
      const question = (q ?? input.value).trim();
      if (!question || busy) return;
      busy = true;
      input.value = '';
      send.disabled = true;

      body.insertAdjacentHTML('beforeend', `<div class="ai-msg user" dir="auto">${escapeHtml(question)}</div>`);
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot typing-msg"><div class="typing"><i></i><i></i><i></i></div></div>`);
      scroll();

      try {
        const res = await api('POST', '/api/teacher/copilot', { message: question }, { timeout: 90000 });
        body.querySelector('.typing-msg')?.remove();
        const d = res.data;
        const meta = d.rows
          ? `<div class="rag-cites"><span class="src-chip">📊 ${d.rows} row(s) · ${escapeHtml(d.intent)}</span></div>`
          : '';
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot" dir="auto">${escapeHtml(d.answer)}${meta}</div>`);
      } catch (e) {
        body.querySelector('.typing-msg')?.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">⚠️ ${escapeHtml(e.message)}</div>`);
      } finally {
        busy = false;
        send.disabled = false;
        scroll();
        input.focus();
      }
    }

    send.onclick = () => ask();
    input.addEventListener('keydown', e => { if (e.key === 'Enter') ask(); });
    document.querySelectorAll('[data-q]').forEach(b => b.onclick = () => ask(b.dataset.q));

    document.getElementById('cpClear').onclick = async () => {
      if (!await confirmDialog({ title: 'Clear conversation?', message: 'This removes the chat history.', confirmText: 'Clear', danger: true })) return;
      await api('DELETE', '/api/teacher/copilot/history');
      body.innerHTML = `<div class="ai-msg bot">Cleared. Ask me anything about your courses.</div>`;
    };
  }

  /* ================= APPEALS (teacher side) ================= */

  App.route('appeals', {
    title: 'Attendance appeals',
    async render() {
      const res = await api('GET', '/api/appeals/pending');
      const appeals = res.data || [];

      if (!appeals.length) {
        return `<div class="page-head"><div><h1>Attendance appeals</h1><p>Students contesting a specific day's mark</p></div></div>
          ${emptyState('📌', 'No pending appeals', 'When a student appeals an attendance mark it will appear here.')}`;
      }

      return `
      <div class="page-head"><div><h1>Attendance appeals</h1><p>${appeals.length} awaiting your decision</p></div></div>
      <div class="grid grid-2">
        ${appeals.map(a => `
          <div class="card">
            <div class="flex justify-between gap-8 mb-8">
              <span class="subject-code">${escapeHtml(a.courseCode || '')}</span>
              <span class="badge badge-warning">${escapeHtml(a.date || '')}</span>
            </div>
            <b style="font-size:14.5px">${escapeHtml(a.studentName)}</b>
            <small class="text-3" style="display:block">${escapeHtml(a.rollNumber || '')}</small>
            <p class="text-sm text-2 mt-12" dir="auto">${escapeHtml(a.reason || '')}</p>
            <div class="subject-meta mt-12">
              <span>marked <b>${escapeHtml(a.currentStatus || '')}</b></span>
              <span>→ requests <b>${escapeHtml(a.requestedStatus || '')}</b></span>
            </div>
            ${(a.attachments || []).length ? `<div class="mt-12">${a.attachments.map(f => `
              <a class="sugg-chip w-full" href="${escapeHtml(f.url || '#')}" target="_blank" style="display:flex">
                📎 <span>${escapeHtml(f.name || 'proof')}</span><span class="text-3" style="margin-left:auto">↗</span></a>`).join('')}
              </div>` : '<p class="text-xs text-3 mt-8">No proof attached.</p>'}
            <div class="flex gap-8 mt-16">
              <button class="btn btn-sm btn-success" data-approve="${a._id}">Approve &amp; correct</button>
              <button class="btn btn-sm btn-outline" data-reject="${a._id}">Reject</button>
            </div>
          </div>`).join('')}
      </div>`;
    },
    after(mount) {
      mount.querySelectorAll('[data-approve]').forEach(b => b.onclick = () => decide(b.dataset.approve, 'approve'));
      mount.querySelectorAll('[data-reject]').forEach(b => b.onclick = () => decide(b.dataset.reject, 'reject'));
    },
  });

  async function decide(id, decision) {
    let note = '';
    if (decision === 'reject') {
      const ov = Modal.open({
        title: 'Reject appeal',
        size: 'sm',
        onClose: 'sticky',
        body: `<div class="field"><label>Reason (shown to the student)</label>
               <textarea class="textarea" id="rjNote" rows="3" placeholder="e.g. the certificate does not cover this date"></textarea></div>`,
        footer: `<button class="btn btn-ghost" data-x>Cancel</button><button class="btn btn-danger" data-ok>Reject</button>`,
      });
      const confirmed = await new Promise(resolve => {
        ov.querySelector('[data-x]').onclick = () => { Modal.close(); resolve(false); };
        ov.querySelector('[data-ok]').onclick = () => { note = ov.querySelector('#rjNote').value.trim(); Modal.close(); resolve(true); };
      });
      if (!confirmed) return;
    } else if (!await confirmDialog({
      title: 'Approve this appeal?',
      message: 'This rewrites the attendance record for that date and recalculates the student\'s percentage.',
      confirmText: 'Approve',
    })) return;

    try {
      const res = await api('POST', `/api/appeals/${id}/decide`, { decision, note });
      Toast.show(decision === 'approve' ? 'Approved' : 'Rejected', res.message, 'success');
      App.renderRoute();
    } catch (e) {
      Toast.show('Failed', e.message, 'error');
    }
  }

  window.renderActionCenter = renderActionCenter;
})();

/* ============================================================
   Resource indexing widget (teacher subject page)
   ============================================================
   Drag-and-drop upload that also runs the document through the RAG indexer,
   with live per-document status. Indexing can succeed at upload and fail at
   extraction — a scanned PDF is the common case — so the two outcomes are
   reported distinctly rather than collapsed into "uploaded".
   ============================================================ */

(() => {
  const { api, Toast, escapeHtml } = App;

  async function mountResourceIndexer(courseId) {
    const host = document.getElementById('resUpload');
    if (!host) return;

    host.innerHTML = '<div id="resStatus"></div>';

    const fu = UI.fileUpload({
      id: 'resFiles',
      multiple: false,
      accept: '.pdf,.docx,.pptx,.txt,.md,.csv',
      maxSizeMB: 10,
    });
    host.appendChild(fu.root);

    const btn = document.createElement('button');
    btn.className = 'btn btn-primary w-full mt-12';
    btn.textContent = '📤 Upload & index for AI';
    host.appendChild(btn);

    const hint = document.createElement('p');
    hint.className = 'text-xs text-3 mt-8';
    hint.textContent = 'Indexed documents become searchable by students through the subject chatbot, and are used to generate quiz questions.';
    host.appendChild(hint);

    btn.onclick = async () => {
      const files = fu.files;
      if (!files.length) { Toast.show('No file', 'Choose a document first.', 'warning'); return; }

      btn.disabled = true;
      btn.textContent = 'Uploading & indexing…';
      try {
        const fd = new FormData();
        fd.append('file', files[0]);
        fd.append('title', files[0].name.replace(/\.[^.]+$/, ''));
        const res = await api('POST', `/api/courses/${courseId}/ai/upload`, fd, { isForm: true, timeout: 120000 });
        const ok = res.data && res.data.indexed;
        Toast.show(ok ? 'Indexed' : 'Uploaded, not indexed', res.message, ok ? 'success' : 'warning');
        fu.clear();
        await refreshStatus(courseId);
      } catch (e) {
        Toast.show('Upload failed', e.message, 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = '📤 Upload & index for AI';
      }
    };

    await refreshStatus(courseId);
  }

  async function refreshStatus(courseId) {
    const el = document.getElementById('resStatus');
    if (!el) return;

    let data;
    try {
      data = (await api('GET', `/api/courses/${courseId}/ai/status`)).data;
    } catch {
      el.innerHTML = '';
      return;
    }

    if (!data.documents || !data.documents.length) {
      el.innerHTML = `<p class="text-xs text-3 mb-8">Nothing indexed yet — the subject chatbot has no material to answer from.</p>`;
      return;
    }

    const label = { en: 'English', ur: 'Urdu', mixed: 'English + Urdu' };

    el.innerHTML = `
      <div class="flex justify-between items-center mb-8">
        <b class="text-xs">AI index</b>
        <span class="text-xs text-3">${data.stats.documents} doc(s) · ${data.stats.chunks} passages</span>
      </div>
      <div class="idx-list mb-12">
        ${data.documents.map(d => `
          <div class="idx-item">
            <span class="idx-dot ${escapeHtml(d.status)}"></span>
            <b dir="auto">${escapeHtml(d.title)}</b>
            <span class="text-xs text-3 nowrap">${
              d.status === 'indexed'
                ? `${d.chunkCount} passages · ${label[d.language] || d.language}`
                : escapeHtml(d.status)
            }</span>
          </div>
          ${d.status === 'failed' && d.error
            ? `<p class="text-xs" style="color:var(--danger);padding:0 10px 4px">${escapeHtml(d.error)}</p>`
            : ''}`).join('')}
      </div>`;
  }

  window.mountResourceIndexer = mountResourceIndexer;
})();

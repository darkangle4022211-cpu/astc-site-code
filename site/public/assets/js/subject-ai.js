/* ============================================================
   PTUT LMS — Per-subject RAG chatbot panel
   ============================================================
   Embedded on a subject's detail page. Unlike the portal-wide assistant,
   this one answers only from documents uploaded to THIS subject, and shows
   its sources so a student can verify the answer against the actual slide.

   Used by student.js (subject detail) and teacher.js (coverage check).
   ============================================================ */

const SubjectAI = (() => {
  const { api, Toast, Modal, escapeHtml, emptyState } = App;

  // Sources are kept per rendered message so a citation chip can open the
  // exact excerpt that produced the answer.
  const sourceCache = new Map();
  let seq = 0;

  /* ---------------- Markup ---------------- */

  /**
   * Panel shell. Rendered synchronously as part of the page HTML; the index
   * status and conversation history load in wire().
   */
  function panel(courseId, { title = 'Ask about this subject' } = {}) {
    return `
      <div class="rag-panel" data-rag="${escapeHtml(courseId)}">
        <div class="rag-head">
          <div class="ai-avatar">🤖</div>
          <div style="flex:1;min-width:0">
            <b style="font-size:14px">${escapeHtml(title)}</b>
            <div class="text-xs text-3" id="ragStatus">Checking course material…</div>
          </div>
          <button class="icon-btn" id="ragClear" title="Clear conversation">🗑️</button>
        </div>
        <div class="rag-body" id="ragBody"></div>
        <div class="ai-sugg" id="ragSugg"></div>
        <div class="rag-input">
          <input id="ragInput" placeholder="Ask a question about this subject…" autocomplete="off" disabled>
          <button class="btn btn-primary" id="ragSend" disabled>Ask</button>
        </div>
      </div>`;
  }

  /** Sidebar card listing what the bot can actually see. */
  function coverageCard() {
    return `
      <div class="card">
        <div class="card-head"><h3>📂 What the AI can see</h3></div>
        <div id="ragCoverage"><div class="skeleton" style="height:60px"></div></div>
      </div>`;
  }

  /* ---------------- Behaviour ---------------- */

  async function wire(courseId) {
    const root = document.querySelector(`[data-rag="${courseId}"]`);
    if (!root) return;

    const body = document.getElementById('ragBody');
    const input = document.getElementById('ragInput');
    const send = document.getElementById('ragSend');
    const sugg = document.getElementById('ragSugg');
    const statusEl = document.getElementById('ragStatus');
    const clearBtn = document.getElementById('ragClear');

    const scroll = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });

    /* --- Index status: decides whether the bot is usable at all --- */
    let status = null;
    try {
      const res = await api('GET', `/api/courses/${courseId}/ai/status`);
      status = res.data;
    } catch {
      statusEl.textContent = 'Could not check course material.';
      return;
    }

    renderCoverage(status);

    if (!status.ready) {
      // Being explicit here prevents the most common support question:
      // "why doesn't the AI know about lecture 5?"
      statusEl.innerHTML = '<span style="color:var(--warning)">● No material indexed yet</span>';
      body.innerHTML = emptyState(
        '📭',
        'No study material yet',
        'This assistant answers only from documents your teacher uploads for this subject. Once material is added, you can ask questions about it here.',
      );
      return;
    }

    const { documents = [], stats = {} } = status;
    statusEl.innerHTML = `<span style="color:var(--success)">● Ready</span>
      <span class="text-3">· ${stats.documents || 0} document${stats.documents === 1 ? '' : 's'}, ${stats.chunks || 0} passages</span>`;

    input.disabled = false;
    send.disabled = false;

    /* --- Greeting + starter questions --- */
    const docNames = documents.filter(d => d.status === 'indexed').map(d => d.title);
    body.innerHTML = `<div class="rag-msg bot" dir="auto">I can answer questions from this subject's material${
      docNames.length ? `: <b>${docNames.slice(0, 4).map(escapeHtml).join('</b>, <b>')}</b>` : ''
    }.\n\nI'll always show you which document an answer came from. If something isn't in the uploaded material, I'll say so rather than guess.</div>`;

    sugg.innerHTML = [
      'Summarise the key concepts',
      'Explain the main topic simply',
      'What should I revise first?',
    ].map(s => `<button class="pill" data-q="${escapeHtml(s)}">${escapeHtml(s)}</button>`).join('');
    sugg.querySelectorAll('[data-q]').forEach(b => {
      b.onclick = () => { input.value = b.dataset.q; ask(); };
    });

    /* --- Restore prior conversation --- */
    try {
      const hist = await api('GET', `/api/courses/${courseId}/ai/conversation`);
      (hist.data || []).forEach(m => {
        body.insertAdjacentHTML('beforeend', bubble(m.role === 'user' ? 'user' : 'bot', m.content));
      });
      scroll();
    } catch { /* history is a nicety; failing to load it must not block asking */ }

    /* --- Ask --- */
    let busy = false;
    async function ask() {
      const q = input.value.trim();
      if (!q || busy) return;
      busy = true;
      input.value = '';
      send.disabled = true;

      body.insertAdjacentHTML('beforeend', bubble('user', q));
      body.insertAdjacentHTML('beforeend',
        `<div class="rag-msg bot typing-msg"><div class="typing"><i></i><i></i><i></i></div></div>`);
      scroll();

      try {
        const res = await api('POST', `/api/courses/${courseId}/ai/ask`, { message: q });
        body.querySelector('.typing-msg')?.remove();
        body.insertAdjacentHTML('beforeend', answerBubble(res.data));
        bindCitations(body);
        bindEscalation(body);
      } catch (e) {
        body.querySelector('.typing-msg')?.remove();
        body.insertAdjacentHTML('beforeend',
          `<div class="rag-msg bot ungrounded" dir="auto">⚠️ ${escapeHtml(e.message || 'Something went wrong. Please try again.')}</div>`);
      } finally {
        busy = false;
        send.disabled = false;
        scroll();
        input.focus();
      }
    }

    send.onclick = ask;
    input.addEventListener('keydown', e => { if (e.key === 'Enter') ask(); });

    clearBtn.onclick = async () => {
      if (!await App.confirmDialog({
        title: 'Clear conversation?',
        message: 'This removes the chat history for this subject. Your course material stays indexed.',
        confirmText: 'Clear',
        danger: true,
      })) return;
      try {
        await api('DELETE', `/api/courses/${courseId}/ai/conversation`);
        body.innerHTML = `<div class="rag-msg bot" dir="auto">Conversation cleared. Ask me anything about this subject.</div>`;
        Toast.show('Cleared', 'Conversation history removed.', 'success');
      } catch (e) {
        Toast.show('Error', e.message, 'error');
      }
    };
  }

  /* ---------------- Rendering helpers ---------------- */

  // dir="auto" lets the browser pick direction per message, so Urdu answers
  // render right-to-left without forcing RTL on the whole panel.
  function bubble(kind, text) {
    return `<div class="rag-msg ${kind}" dir="auto">${escapeHtml(text)}</div>`;
  }

  /**
   * An answer plus its citation chips.
   *
   * Inline [1] markers in the model's text are turned into the same chips, so
   * a claim links directly to the passage that supports it.
   */
  function answerBubble(data) {
    const id = 'src' + (++seq);
    const sources = data.sources || [];
    if (sources.length) sourceCache.set(id, sources);

    let html = escapeHtml(data.answer || '');

    // Turn "[2]" into a clickable marker referencing the same source list.
    html = html.replace(/\[(\d{1,2})\]/g, (m, n) => {
      const idx = parseInt(n, 10);
      if (!sources[idx - 1]) return m;
      return `<button class="src-chip" data-src="${id}" data-n="${idx}" style="padding:1px 6px;font-size:10.5px;vertical-align:super">${idx}</button>`;
    });

    const cites = sources.length
      ? `<div class="rag-cites">${sources.map(s => `
          <button class="src-chip" data-src="${id}" data-n="${s.n}" title="${escapeHtml(s.title)}">
            📄 <span>${escapeHtml(s.title)}${s.section ? ' · ' + escapeHtml(s.section) : ''}</span>
          </button>`).join('')}</div>`
      : '';

    // When the bot cannot answer, offer the teacher instead of a dead end.
    let escalate = '';
    const esc = data.escalation;
    if (esc && esc.available) {
      escalate = `<div class="rag-cites">
        <button class="btn btn-sm btn-primary" data-escalate='${escapeHtml(JSON.stringify(esc))}'>
          💬 ${escapeHtml(esc.prompt || 'Ask your teacher')}
        </button></div>`;
    }

    const cls = data.grounded === false ? 'rag-msg bot ungrounded' : 'rag-msg bot';
    return `<div class="${cls}" dir="auto">${html}${cites}${escalate}</div>`;
  }

  /**
   * "Ask your teacher" — opens the pre-composed message for review before
   * anything is sent. The student stays in control of contacting a lecturer.
   */
  function bindEscalation(scope) {
    scope.querySelectorAll('[data-escalate]').forEach(btn => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.onclick = () => {
        let esc;
        try { esc = JSON.parse(btn.dataset.escalate); } catch { return; }
        const teachers = esc.teachers || [];

        const ov = Modal.open({
          title: 'Ask your teacher',
          size: 'sm',
          onClose: 'sticky',
          body: `
            ${teachers.length > 1 ? `<div class="field"><label>Which teacher?</label>
              <select class="select" id="escTeacher">
                ${teachers.map(t => `<option value="${t.id}">${escapeHtml(t.name)}</option>`).join('')}
              </select></div>` : `<p class="text-sm text-2 mb-12">To ${escapeHtml(teachers[0]?.name || 'your teacher')}</p>`}
            <div class="field">
              <label>Your message</label>
              <textarea class="textarea" id="escBody" rows="7" dir="auto">${escapeHtml(esc.draft || '')}</textarea>
            </div>
            <p class="text-xs text-3">You can edit this before sending. It goes to your teacher as a normal message.</p>`,
          footer: `<button class="btn btn-ghost" data-x>Cancel</button>
                   <button class="btn btn-primary" data-send>Send</button>`,
        });

        ov.querySelector('[data-x]').onclick = () => Modal.close();
        ov.querySelector('[data-send]').onclick = async () => {
          const send = ov.querySelector('[data-send]');
          const body = ov.querySelector('#escBody').value.trim();
          if (!body) return;
          const teacherId = ov.querySelector('#escTeacher')?.value || teachers[0]?.id;
          if (!teacherId) { Toast.show('No teacher', 'This subject has no teacher assigned.', 'warning'); return; }

          send.disabled = true;
          send.textContent = 'Sending…';
          try {
            // Reuse the existing 1-on-1 messaging rather than inventing a
            // second inbox the teacher has to remember to check.
            const conv = await api('GET', `/api/chat/users/${teacherId}`);
            const chatId = conv.data?._id || conv.data?.chatId;
            await api('POST', `/api/chat/${chatId}/send`, { body });
            Modal.close();
            Toast.show('Sent', 'Your teacher will see it in Messages.', 'success');
          } catch (e) {
            send.disabled = false;
            send.textContent = 'Send';
            Toast.show('Could not send', e.message, 'error');
          }
        };
      };
    });
  }

  function bindCitations(scope) {
    scope.querySelectorAll('.src-chip[data-src]').forEach(chip => {
      if (chip.dataset.bound) return;
      chip.dataset.bound = '1';
      chip.onclick = () => {
        const sources = sourceCache.get(chip.dataset.src) || [];
        const src = sources.find(s => String(s.n) === chip.dataset.n);
        if (!src) return;
        Modal.open({
          title: src.title || 'Source',
          size: 'sm',
          body: `
            ${src.section ? `<p class="text-xs text-3 mb-8">${escapeHtml(src.section)}</p>` : ''}
            <div class="src-excerpt" dir="auto">${escapeHtml(src.excerpt || '')}</div>
            <p class="text-xs text-3 mt-12">This is the passage the answer was drawn from. Relevance score ${src.score}.</p>`,
        });
      };
    });
  }

  function renderCoverage(status) {
    const el = document.getElementById('ragCoverage');
    if (!el) return;

    const docs = status.documents || [];
    if (!docs.length) {
      el.innerHTML = `<p class="text-sm text-3">No documents uploaded for this subject yet.</p>`;
      return;
    }

    const langLabel = { en: 'English', ur: 'Urdu', mixed: 'English + Urdu' };

    el.innerHTML = `
      <div class="idx-list">
        ${docs.map(d => `
          <div class="idx-item" title="${escapeHtml(d.error || d.status)}">
            <span class="idx-dot ${escapeHtml(d.status)}"></span>
            <b dir="auto">${escapeHtml(d.title)}</b>
            <span class="text-xs text-3 nowrap">${
              d.status === 'indexed'
                ? `${d.chunkCount} passages · ${langLabel[d.language] || d.language}`
                : escapeHtml(d.status)
            }</span>
          </div>
          ${d.status === 'failed' && d.error
            ? `<p class="text-xs" style="color:var(--danger);padding:0 10px 4px">${escapeHtml(d.error)}</p>`
            : ''}
        `).join('')}
      </div>
      ${status.retrieval === 'lexical'
        ? `<p class="text-xs text-3 mt-12">Keyword search is active. Try using wording close to the slides — a vector model can be enabled later for better paraphrase matching.</p>`
        : ''}`;
  }

  return { panel, coverageCard, wire };
})();

window.SubjectAI = SubjectAI;

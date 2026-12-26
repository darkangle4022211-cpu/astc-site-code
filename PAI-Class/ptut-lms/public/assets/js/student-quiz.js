/* ============================================================
   PTUT LMS — Student quizzes: list + attempt canvas
   ============================================================
   The countdown here is presentation only. The real deadline lives on the
   server, which issued it when the attempt started and validates every save
   and submit against it. This clock is re-synced from the server on each
   answer save, so tab-throttling or a paused JS timer cannot buy extra time.
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, emptyState, escapeHtml, fmtDateTime } = App;

  // Live attempt state. Kept in module scope so the ticking timer and the
  // question renderer share one source of truth.
  let A = null;
  let ticker = null;

  /* ================= QUIZ LIST ================= */

  App.route('quizzes', {
    title: 'Quizzes',
    async render(params) {
      if (params.attempt) return renderAttemptShell();

      const res = await api('GET', '/api/quizzes');
      const items = res.data || [];

      const open = items.filter(q => !q.attempt && q.status === 'published');
      const done = items.filter(q => q.attempt);
      const closed = items.filter(q => !q.attempt && q.status === 'closed');

      if (!items.length) {
        return `<div class="page-head"><div><h1>Quizzes</h1><p>Timed quizzes set by your teachers</p></div></div>
          ${emptyState('📝', 'No quizzes yet', 'When a teacher publishes a quiz for one of your subjects it will appear here.')}`;
      }

      return `
      <div class="page-head"><div><h1>Quizzes</h1><p>Timed quizzes set by your teachers</p></div></div>
      <div class="flex gap-8 mb-16" style="flex-wrap:wrap">
        <span class="pill active">All (${items.length})</span>
        <span class="pill">Available (${open.length})</span>
        <span class="pill">Completed (${done.length})</span>
      </div>
      ${section('🟢 Available now', open, card)}
      ${section('✅ Completed', done, card)}
      ${section('🔒 Closed', closed, card)}`;
    },
    after(mount, params) {
      if (params.attempt) startAttempt(params.attempt, params.quiz);
      else mount.querySelectorAll('[data-start]').forEach(b => {
        b.onclick = () => beginQuiz(b.dataset.start, b.dataset.title);
      });
    },
  });

  function section(label, list, fn) {
    if (!list.length) return '';
    return `<h3 class="mb-12 mt-20" style="font-size:14px;font-weight:800">${label}</h3>
      <div class="grid grid-2 mb-12">${list.map(fn).join('')}</div>`;
  }

  function card(q) {
    const at = q.attempt;
    const pct = at && at.percentage != null ? Math.round(at.percentage) : null;
    const scoreColor = pct == null ? 'var(--text-3)' : (pct >= 70 ? 'var(--success)' : pct >= 50 ? 'var(--warning)' : 'var(--danger)');

    let action;
    if (at) {
      action = at.needsReview
        ? `<span class="badge badge-warning">Awaiting teacher review</span>`
        : `<span class="badge badge-success">${at.score}/${at.maxScore} · ${pct}%</span>`;
    } else if (q.status === 'closed') {
      action = `<span class="badge badge-gray">Closed — not attempted</span>`;
    } else {
      action = `<button class="btn btn-sm btn-primary" data-start="${q._id}" data-title="${escapeHtml(q.title)}">Start quiz</button>`;
    }

    return `<div class="card card-hover">
      <div class="flex justify-between gap-8 mb-8">
        <span class="subject-code">${escapeHtml(q.courseTitle || '')}</span>
        ${at && !at.needsReview ? `<b style="color:${scoreColor};font-size:15px">${pct}%</b>` : ''}
      </div>
      <b style="font-size:14.5px;display:block" dir="auto">${escapeHtml(q.title)}</b>
      ${q.description ? `<p class="text-sm text-3 line-clamp-2 mt-8" dir="auto">${escapeHtml(q.description)}</p>` : ''}
      <div class="subject-meta mt-12">
        <span>📝 ${q.questionCount} question${q.questionCount === 1 ? '' : 's'}</span>
        <span>🎯 ${q.totalMarks} marks</span>
        ${q.dueAt ? `<span>⏳ due ${fmtDateTime(q.dueAt)}</span>` : ''}
      </div>
      <div class="mt-12">${action}</div>
    </div>`;
  }

  /* ================= START ================= */

  async function beginQuiz(quizId, title) {
    const ok = await confirmDialog({
      title: 'Start this quiz?',
      message: `The timer starts as soon as you begin and keeps running even if you close the tab — it is tracked on the server, not in your browser. You get one attempt at "${title}".`,
      confirmText: 'Start now',
    });
    if (!ok) return;
    App.navigate('quizzes', { attempt: quizId });
  }

  function renderAttemptShell() {
    return `<div class="quiz-canvas" id="quizCanvas">${App.skeleton(3)}</div>`;
  }

  async function startAttempt(quizId) {
    const canvas = document.getElementById('quizCanvas');
    try {
      const res = await api('POST', `/api/quizzes/${quizId}/start`);
      A = {
        quizId,
        ...res.data,
        // Server-issued answers come back keyed by question index as strings.
        answers: normalizeAnswers(res.data.answers),
        current: 0,
        submitting: false,
      };
    } catch (e) {
      canvas.innerHTML = `<div class="card" style="padding:34px;text-align:center">
        <div class="empty-ic" style="margin:0 auto 14px">🚫</div>
        <b>Cannot start this quiz</b>
        <p class="text-2 text-sm mt-8">${escapeHtml(e.message)}</p>
        <button class="btn btn-outline mt-16" onclick="App.navigate('quizzes')">Back to quizzes</button>
      </div>`;
      return;
    }

    // Jump to the first unanswered question when resuming a partial attempt.
    const firstUnanswered = A.questions.findIndex(q => A.answers[q.index] == null);
    A.current = firstUnanswered === -1 ? 0 : firstUnanswered;

    renderCanvas();
    startTicker();
  }

  function normalizeAnswers(raw) {
    const out = {};
    Object.entries(raw || {}).forEach(([k, v]) => {
      const val = v && typeof v === 'object' ? v.value : v;
      if (val !== null && val !== undefined && val !== '') out[Number(k)] = val;
    });
    return out;
  }

  /* ================= CANVAS ================= */

  function renderCanvas() {
    const canvas = document.getElementById('quizCanvas');
    if (!canvas || !A) return;

    const q = A.questions[A.current];
    const answered = Object.keys(A.answers).length;
    const total = A.questions.length;
    const pct = Math.round((answered / total) * 100);

    canvas.innerHTML = `
      <div class="quiz-bar">
        <div class="quiz-progress">
          <div class="flex justify-between text-xs text-3">
            <b style="font-size:12.5px;color:var(--text)" dir="auto">${escapeHtml(A.title)}</b>
            <span>${answered} of ${total} answered</span>
          </div>
          <div class="progress"><div style="width:${pct}%"></div></div>
        </div>
        <div class="quiz-timer" id="quizTimer">⏱ <span>--:--</span></div>
      </div>

      <div class="quiz-q">
        <div class="flex justify-between items-center mb-16">
          <span class="badge badge-brand">Question ${A.current + 1} of ${total}</span>
          <span class="text-xs text-3">${q.marks} mark${q.marks === 1 ? '' : 's'}</span>
        </div>
        <div class="quiz-q-text" dir="auto">${escapeHtml(q.question)}</div>
        ${q.type === 'short_answer'
          ? `<textarea class="textarea" id="quizShort" rows="5" dir="auto"
               placeholder="Type your answer…">${escapeHtml(A.answers[q.index] || '')}</textarea>
             <p class="text-xs text-3 mt-8">Your teacher marks written answers by hand, so this one won't be scored instantly.</p>`
          : `<div class="quiz-opts">
              ${q.options.map((opt, i) => `
                <button class="quiz-opt ${A.answers[q.index] === q.optionMap[i] ? 'selected' : ''}"
                        data-opt="${q.optionMap[i]}">
                  <span class="quiz-opt-key">${String.fromCharCode(65 + i)}</span>
                  <span dir="auto">${escapeHtml(opt)}</span>
                </button>`).join('')}
            </div>`}

        <div class="quiz-nav">
          <button class="btn btn-outline" id="quizPrev" ${A.current === 0 || !A.allowBacktrack ? 'disabled' : ''}>← Previous</button>
          ${A.current === total - 1
            ? `<button class="btn btn-success" id="quizSubmit">Submit quiz</button>`
            : `<button class="btn btn-primary" id="quizNext">Next →</button>`}
        </div>
      </div>

      <div class="card mt-16">
        <div class="flex justify-between items-center mb-12">
          <b class="text-sm">Question navigator</b>
          ${!A.allowBacktrack ? `<span class="text-xs text-3">Going back is disabled for this quiz</span>` : ''}
        </div>
        <div class="quiz-dots">
          ${A.questions.map((qq, i) => `
            <button class="quiz-dot ${i === A.current ? 'current' : ''} ${A.answers[qq.index] != null ? 'answered' : ''}"
                    data-jump="${i}" ${!A.allowBacktrack && i < A.current ? 'disabled' : ''}>${i + 1}</button>`).join('')}
        </div>
      </div>`;

    wireCanvas();
    paintTimer();
  }

  function wireCanvas() {
    const q = A.questions[A.current];

    document.querySelectorAll('[data-opt]').forEach(btn => {
      btn.onclick = () => {
        const value = Number(btn.dataset.opt);
        A.answers[q.index] = value;
        // Repaint selection immediately; persistence happens in the background
        // so a slow network never blocks the next tap.
        document.querySelectorAll('[data-opt]').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        saveAnswer(q.index, value);
      };
    });

    const short = document.getElementById('quizShort');
    if (short) {
      const debounced = App.debounce(() => {
        const val = short.value.trim();
        if (val) { A.answers[q.index] = val; saveAnswer(q.index, val); }
      }, 700);
      short.addEventListener('input', debounced);
    }

    const prev = document.getElementById('quizPrev');
    if (prev) prev.onclick = () => { if (A.current > 0) { A.current--; renderCanvas(); } };

    const next = document.getElementById('quizNext');
    if (next) next.onclick = () => { if (A.current < A.questions.length - 1) { A.current++; renderCanvas(); } };

    const submit = document.getElementById('quizSubmit');
    if (submit) submit.onclick = confirmSubmit;

    document.querySelectorAll('[data-jump]').forEach(b => {
      b.onclick = () => { if (!b.disabled) { A.current = Number(b.dataset.jump); renderCanvas(); } };
    });
  }

  /* ================= PERSISTENCE ================= */

  async function saveAnswer(questionIndex, value) {
    try {
      const res = await api('POST', `/api/attempts/${A.attemptId}/answer`, { questionIndex, answer: value });
      // Trust the server's clock over ours on every round trip.
      if (res.data && typeof res.data.remainingSeconds === 'number') {
        A.remainingSeconds = res.data.remainingSeconds;
      }
    } catch (e) {
      if (e.status === 409) {
        // Time ran out server-side. Stop everything and show the result.
        stopTicker();
        Toast.show('Time is up', 'Your quiz was submitted automatically.', 'warning');
        showResultFromServer();
        return;
      }
      Toast.show('Not saved', e.message || 'Could not save that answer.', 'error');
    }
  }

  async function confirmSubmit() {
    const unanswered = A.questions.filter(q => A.answers[q.index] == null).length;
    const ok = await confirmDialog({
      title: 'Submit your quiz?',
      message: unanswered
        ? `You still have ${unanswered} unanswered question${unanswered === 1 ? '' : 's'}. Unanswered questions score zero, and you cannot return after submitting.`
        : 'You have answered every question. You cannot change your answers after submitting.',
      confirmText: 'Submit now',
      danger: unanswered > 0,
    });
    if (ok) doSubmit();
  }

  async function doSubmit() {
    if (A.submitting) return;
    A.submitting = true;
    stopTicker();
    try {
      const res = await api('POST', `/api/attempts/${A.attemptId}/submit`);
      renderResult(res.data);
    } catch (e) {
      A.submitting = false;
      Toast.show('Could not submit', e.message, 'error');
      showResultFromServer();
    }
  }

  /** Falls back to the quiz list when we cannot read a fresh result. */
  async function showResultFromServer() {
    try {
      const res = await api('POST', `/api/attempts/${A.attemptId}/submit`);
      renderResult(res.data);
    } catch {
      App.navigate('quizzes');
    }
  }

  /* ================= TIMER ================= */

  function startTicker() {
    stopTicker();
    ticker = setInterval(() => {
      if (!A) return stopTicker();
      A.remainingSeconds = Math.max(0, A.remainingSeconds - 1);
      paintTimer();
      if (A.remainingSeconds === 0) {
        stopTicker();
        Toast.show('Time is up', 'Submitting your answers…', 'warning');
        doSubmit();
      }
    }, 1000);
  }

  function stopTicker() {
    if (ticker) { clearInterval(ticker); ticker = null; }
  }

  function paintTimer() {
    const el = document.getElementById('quizTimer');
    if (!el || !A) return;
    const s = Math.max(0, A.remainingSeconds || 0);
    const mm = String(Math.floor(s / 60)).padStart(2, '0');
    const ss = String(s % 60).padStart(2, '0');
    el.querySelector('span').textContent = `${mm}:${ss}`;
    el.classList.toggle('warn', s <= 60 && s > 20);
    el.classList.toggle('danger', s <= 20);
  }

  // Leaving mid-attempt is allowed (the server keeps timing), but the student
  // should know the clock does not stop.
  window.addEventListener('beforeunload', (e) => {
    if (A && !A.submitting && A.remainingSeconds > 0) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  /* ================= RESULT ================= */

  function renderResult(result) {
    stopTicker();
    const canvas = document.getElementById('quizCanvas');
    if (!canvas) return;

    const pending = result.needsReview;
    const pct = result.percentage != null ? Math.round(result.percentage) : null;
    const color = pct == null ? 'var(--text-3)' : (pct >= 70 ? 'var(--success)' : pct >= 50 ? 'var(--warning)' : 'var(--danger)');

    const hero = pending
      ? `<div class="quiz-result-hero">
           <div class="empty-ic" style="margin:0 auto 14px">📝</div>
           <b style="font-size:17px">Submitted for review</b>
           <p class="text-2 text-sm mt-8">This quiz includes written answers, so your teacher will mark it by hand. Your score appears once they publish it.</p>
         </div>`
      : `<div class="quiz-result-hero">
           ${UI.ring(pct ?? 0, { size: 118, color, label: '%' })}
           <div class="quiz-score mt-16" style="color:${color}">${result.score} / ${result.maxScore}</div>
           <p class="text-2 text-sm mt-8">${
             pct >= 70 ? 'Strong work.' : pct >= 50 ? 'A pass — worth reviewing the misses below.' : 'Below the pass mark. Review the explanations and ask your teacher.'
           }</p>
         </div>`;

    const review = (result.breakdown || []).map((row, i) => {
      const opts = row.options || [];
      return `<div class="quiz-review-q">
        <div class="flex justify-between gap-8 mb-8">
          <b class="text-sm" dir="auto">${i + 1}. ${escapeHtml(row.question)}</b>
          <span class="badge ${row.correct ? 'badge-success' : row.needsReview ? 'badge-warning' : 'badge-danger'} nowrap">
            ${row.needsReview ? 'To review' : `${row.awarded}/${row.marks}`}
          </span>
        </div>
        ${opts.length ? `<div class="quiz-opts" style="gap:6px">
          ${opts.map((o, oi) => {
            const isCorrect = oi === row.correctIndex;
            const isGiven = oi === row.given;
            const cls = isCorrect ? 'correct' : (isGiven && !isCorrect ? 'wrong' : '');
            return `<div class="quiz-opt ${cls}" style="cursor:default;padding:9px 12px;font-size:13px">
              <span class="quiz-opt-key">${String.fromCharCode(65 + oi)}</span>
              <span dir="auto">${escapeHtml(o)}</span>
              ${isCorrect ? '<span style="margin-left:auto;color:var(--success)">✓</span>' : ''}
              ${isGiven && !isCorrect ? '<span style="margin-left:auto;color:var(--danger)">your answer</span>' : ''}
            </div>`;
          }).join('')}
        </div>` : ''}
        ${row.explanation ? `<div class="quiz-explain" dir="auto">💡 ${escapeHtml(row.explanation)}</div>` : ''}
      </div>`;
    }).join('');

    canvas.innerHTML = `
      <div class="card">${hero}</div>
      ${review ? `<h3 class="mb-12 mt-20" style="font-size:14px;font-weight:800">Review</h3>${review}` : ''}
      <div class="flex gap-8 mt-20">
        <button class="btn btn-primary" onclick="App.navigate('quizzes')">Back to quizzes</button>
        <button class="btn btn-outline" onclick="App.navigate('dashboard')">Dashboard</button>
      </div>`;

    A = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
})();

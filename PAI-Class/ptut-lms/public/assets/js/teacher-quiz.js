/* ============================================================
   PTUT LMS — Teacher: AI quiz builder + course material indexing
   ============================================================
   The builder is deliberately a shortlist, not a wizard. The AI proposes
   candidate questions from the subject's uploaded documents; the teacher
   clicks the ones worth keeping. Nothing is saved until they choose, and
   every chip shows which document it came from so provenance is checkable
   before a question ever reaches a student.
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, emptyState, escapeHtml, fmtDateTime } = App;

  // Builder state: generated candidates plus the teacher's selections.
  let B = { courseId: '', courseTitle: '', suggestions: [], picked: new Set(), generating: false };

  /* ================= QUIZZES LIST ================= */

  App.route('quizzes', {
    title: 'Quizzes',
    async render(params) {
      if (params.build) return await renderBuilder(params.build);
      if (params.results) return await renderResults(params.results);

      const [quizRes, courseRes] = await Promise.all([
        api('GET', '/api/quizzes/teacher'),
        api('GET', '/api/courses'),
      ]);
      const quizzes = quizRes.data || [];
      const courses = courseRes.data || [];
      const me = App.user();
      const myId = me?._id || me?.id || '';
      const mine = courses.filter(c => (c.teacherIds || []).includes(myId) || (c.teachers || []).some(t => (t.id || t._id) === myId));

      const pending = quizzes.reduce((n, q) => n + (q.pendingReview || 0), 0);

      return `
      <div class="page-head">
        <div><h1>Quizzes</h1><p>Build quizzes from your uploaded material with AI, then publish to students</p></div>
        <div class="page-actions">
          <select class="select" id="buildCourse" style="max-width:260px">
            <option value="">Choose a subject…</option>
            ${mine.map(c => `<option value="${c._id}">${escapeHtml(c.courseCode)} — ${escapeHtml(c.title)}</option>`).join('')}
          </select>
          <button class="btn btn-primary" id="buildBtn">✨ AI Quiz Builder</button>
        </div>
      </div>

      ${pending ? `<div class="card mb-16" style="border-left:3px solid var(--warning)">
        <b class="text-sm">⚠️ ${pending} written answer${pending === 1 ? '' : 's'} awaiting your review</b>
        <p class="text-sm text-2 mt-8">Short-answer questions are never auto-marked. Open a quiz's results to grade them.</p>
      </div>` : ''}

      ${quizzes.length ? `<div class="grid grid-2">${quizzes.map(quizCard).join('')}</div>`
        : emptyState('📝', 'No quizzes yet',
            'Pick a subject above and let the AI suggest questions from the documents you have uploaded.')}`;
    },
    after(mount, params) {
      if (params.build) { wireBuilder(); return; }
      if (params.results) { wireResults(params.results); return; }

      const sel = mount.querySelector('#buildCourse');
      const btn = mount.querySelector('#buildBtn');
      if (btn) btn.onclick = () => {
        if (!sel.value) { Toast.show('Pick a subject', 'Choose which subject the quiz is for.', 'warning'); return; }
        App.navigate('quizzes', { build: sel.value });
      };

      mount.querySelectorAll('[data-publish]').forEach(b => b.onclick = () => publish(b.dataset.publish));
      mount.querySelectorAll('[data-close]').forEach(b => b.onclick = () => closeQuiz(b.dataset.close));
      mount.querySelectorAll('[data-del]').forEach(b => b.onclick = () => destroy(b.dataset.del));
    },
  });

  function quizCard(q) {
    const badge = { draft: 'badge-gray', published: 'badge-success', closed: 'badge-warning' }[q.status] || 'badge-gray';
    return `<div class="card card-hover">
      <div class="flex justify-between gap-8 mb-8">
        <span class="badge ${badge}">${q.status}</span>
        <span class="text-xs text-3">${q.questionCount} Q · ${q.totalMarks} marks</span>
      </div>
      <b style="font-size:14.5px;display:block" dir="auto">${escapeHtml(q.title)}</b>
      <div class="subject-meta mt-12">
        <span>👥 ${q.attemptCount} attempt${q.attemptCount === 1 ? '' : 's'}</span>
        ${q.pendingReview ? `<span style="color:var(--warning)">⚠️ ${q.pendingReview} to review</span>` : ''}
        ${q.dueAt ? `<span>⏳ ${fmtDateTime(q.dueAt)}</span>` : ''}
      </div>
      <div class="flex gap-8 mt-12" style="flex-wrap:wrap">
        ${q.status === 'draft' ? `<button class="btn btn-sm btn-primary" data-publish="${q._id}">Publish</button>` : ''}
        ${q.attemptCount ? `<button class="btn btn-sm btn-soft" onclick="App.navigate('quizzes',{results:'${q._id}'})">Results</button>` : ''}
        ${q.status === 'published' ? `<button class="btn btn-sm btn-outline" data-close="${q._id}">Close</button>` : ''}
        ${!q.attemptCount ? `<button class="btn btn-sm btn-ghost" data-del="${q._id}">Delete</button>` : ''}
      </div>
    </div>`;
  }

  /* ================= BUILDER ================= */

  async function renderBuilder(courseId) {
    const courseRes = await api('GET', '/api/courses');
    const course = (courseRes.data || []).find(c => c._id === courseId);
    if (!course) return emptyState('❌', 'Subject not found', 'That subject does not exist.');

    B = { courseId, courseTitle: course.title, suggestions: [], picked: new Set(), generating: false };

    return `
      <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('quizzes')">← All quizzes</button>
      <div class="page-head">
        <div><h1>AI Quiz Builder</h1><p>${escapeHtml(course.courseCode)} — ${escapeHtml(course.title)}</p></div>
      </div>

      <div class="grid" style="grid-template-columns:1fr 320px;gap:20px;align-items:start">
        <div>
          <div class="card mb-16">
            <div class="card-head"><h3>1. Generate suggestions</h3></div>
            <div class="form-grid">
              <div class="field">
                <label>How many questions</label>
                <select class="select" id="genCount">
                  <option value="5">5</option><option value="8" selected>8</option>
                  <option value="12">12</option><option value="16">16</option>
                </select>
              </div>
              <div class="field">
                <label>Difficulty</label>
                <select class="select" id="genDiff">
                  <option value="mixed" selected>Mixed</option>
                  <option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option>
                </select>
              </div>
              <div class="field">
                <label>Question types</label>
                <div class="flex gap-8" style="flex-wrap:wrap">
                  <label class="pill"><input type="checkbox" value="mcq" checked class="genType"> Multiple choice</label>
                  <label class="pill"><input type="checkbox" value="true_false" class="genType"> True / False</label>
                  <label class="pill"><input type="checkbox" value="short_answer" class="genType"> Short answer</label>
                </div>
              </div>
              <div class="field">
                <label>Focus on a topic <span class="text-3 text-xs">(optional)</span></label>
                <input class="input" id="genTopic" placeholder="e.g. process scheduling">
              </div>
            </div>
            <button class="btn btn-primary mt-16" id="genBtn">✨ Generate suggestions</button>
            <p class="text-xs text-3 mt-12">Questions are written only from documents uploaded to this subject. Short answers cannot be auto-marked and will come to you for review.</p>
          </div>

          <div id="chipZone"></div>
        </div>

        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>📤 Add material</h3></div>
            <p class="text-sm text-2 mb-12">Upload slides or notes to widen what the AI can draw on.</p>
            <div id="ragUpload"></div>
          </div>
        </div>
      </div>

      <div class="builder-bar" id="builderBar" style="display:none;position:sticky;bottom:16px;z-index:30;box-shadow:var(--shadow-lg);background:#fff;border:1.5px solid var(--brand)">
        <span class="builder-count" id="pickCount">0 selected</span>
        <span class="text-xs text-3" id="pickMarks"></span>
        <div style="flex:1"></div>
        <button class="btn btn-outline btn-sm" id="pickNone">Clear</button>
        <button class="btn btn-primary" id="saveQuiz">Create quiz →</button>
      </div>`;
  }

  function wireBuilder() {
    SubjectAI.wire(B.courseId).catch(() => {});
    mountUploader();

    document.getElementById('genBtn').onclick = generate;
    document.getElementById('pickNone').onclick = () => { B.picked.clear(); paintChips(); };
    document.getElementById('saveQuiz').onclick = (ev) => {
      if (ev) {
        ev.preventDefault();
        ev.stopPropagation();
      }
      saveQuiz();
    };
  }

  /* --- Upload + index --- */

  function mountUploader() {
    const host = document.getElementById('ragUpload');
    if (!host) return;

    const fu = UI.fileUpload({
      id: 'ragFiles',
      multiple: false,
      accept: '.pdf,.docx,.pptx,.txt,.md,.csv',
      maxSizeMB: 10,
    });
    host.appendChild(fu.root);

    const btn = document.createElement('button');
    btn.className = 'btn btn-soft w-full mt-12';
    btn.textContent = 'Upload & index';
    btn.onclick = async () => {
      const files = fu.files;
      if (!files.length) { Toast.show('No file', 'Choose a document first.', 'warning'); return; }

      btn.disabled = true;
      btn.textContent = 'Indexing…';
      try {
        const fd = new FormData();
        fd.append('file', files[0]);
        fd.append('title', files[0].name.replace(/\.[^.]+$/, ''));
        const res = await api('POST', `/api/courses/${B.courseId}/ai/upload`, fd, { isForm: true });
        // Indexing can succeed at the upload step but fail at extraction —
        // the message distinguishes the two, so surface it verbatim.
        Toast.show(
          res.data && res.data.indexed ? 'Indexed' : 'Uploaded, not indexed',
          res.message,
          res.data && res.data.indexed ? 'success' : 'warning',
        );
        fu.clear();
        SubjectAI.wire(B.courseId).catch(() => {});
      } catch (e) {
        Toast.show('Upload failed', e.message, 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Upload & index';
      }
    };
    host.appendChild(btn);
  }

  /* --- Generation --- */

  async function generate() {
    if (B.generating) return;

    const types = Array.from(document.querySelectorAll('.genType:checked')).map(c => c.value);
    if (!types.length) { Toast.show('Pick a type', 'Choose at least one question type.', 'warning'); return; }

    const btn = document.getElementById('genBtn');
    const zone = document.getElementById('chipZone');
    B.generating = true;
    btn.disabled = true;
    btn.textContent = '✨ Thinking…';
    zone.innerHTML = `<div class="card"><div class="flex items-center gap-12">
        <div class="typing"><i></i><i></i><i></i></div>
        <span class="text-sm text-2">Reading your course material and drafting questions…</span>
      </div></div>`;

    try {
      const res = await api('POST', '/api/quizzes/generate', {
        courseId: B.courseId,
        count: Number(document.getElementById('genCount').value),
        difficulty: document.getElementById('genDiff').value,
        topic: document.getElementById('genTopic').value.trim(),
        types,
      }, { timeout: 90000 });

      // Append rather than replace, so a teacher can generate twice and pick
      // from the combined pool.
      const start = B.suggestions.length;
      B.suggestions = B.suggestions.concat(res.data.questions || []);
      // Newly generated questions start selected — the common case is keeping
      // most of them and dropping a few.
      for (let i = start; i < B.suggestions.length; i++) B.picked.add(i);

      paintChips();
      Toast.show('Suggestions ready', `${res.data.count} question${res.data.count === 1 ? '' : 's'} drafted. Deselect any you don't want.`, 'success');
    } catch (e) {
      zone.innerHTML = `<div class="card" style="border-left:3px solid var(--danger)">
        <b class="text-sm">Could not generate questions</b>
        <p class="text-sm text-2 mt-8">${escapeHtml(e.message)}</p>
      </div>`;
    } finally {
      B.generating = false;
      btn.disabled = false;
      btn.textContent = '✨ Generate suggestions';
    }
  }

  /* --- Chips & Interactive Question Editor --- */

  function paintChips() {
    const zone = document.getElementById('chipZone');
    if (!zone) return;

    if (!B.suggestions.length) {
      zone.innerHTML = '';
      document.getElementById('builderBar').style.display = 'none';
      return;
    }

    zone.innerHTML = `
      <div class="card">
        <div class="card-head flex items-center justify-between" style="flex-wrap:wrap;gap:12px">
          <div>
            <h3>2. Review & edit questions</h3>
            <p class="text-xs text-3 mt-4">Edit wording, options, correct answers, time limits, or add custom questions.</p>
          </div>
          <div class="flex gap-8">
            <button class="btn btn-sm btn-ghost" id="pickAll">Select all</button>
            <button class="btn btn-sm btn-soft" id="addCustomQ">➕ Add Custom Question</button>
          </div>
        </div>
        <div class="chip-grid mt-16">
          ${B.suggestions.map((q, i) => chip(q, i)).join('')}
        </div>
        <button class="btn btn-outline w-full mt-16" id="addCustomQBottom">➕ Add Custom Question</button>
      </div>`;

    const pickAllBtn = zone.querySelector('#pickAll');
    if (pickAllBtn) {
      pickAllBtn.onclick = () => {
        B.suggestions.forEach((_, i) => B.picked.add(i));
        paintChips();
      };
    }

    const addCustomHandler = () => {
      const newIdx = B.suggestions.length;
      B.suggestions.push({
        type: 'mcq',
        question: 'New custom question prompt...',
        options: ['Option A', 'Option B', 'Option C', 'Option D'],
        correctIndex: 0,
        explanation: '',
        marks: 1,
        suggestedTime: 45,
        difficulty: 'medium',
      });
      B.picked.add(newIdx);
      paintChips();
      const newCard = zone.querySelector(`[data-chip="${newIdx}"]`);
      if (newCard) newCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const addBtn1 = zone.querySelector('#addCustomQ');
    const addBtn2 = zone.querySelector('#addCustomQBottom');
    if (addBtn1) addBtn1.onclick = addCustomHandler;
    if (addBtn2) addBtn2.onclick = addCustomHandler;

    B.suggestions.forEach((q, i) => {
      const card = zone.querySelector(`[data-chip="${i}"]`);
      if (!card) return;

      const selChk = card.querySelector(`[data-qchk="${i}"]`);
      if (selChk) {
        selChk.onchange = () => {
          selChk.checked ? B.picked.add(i) : B.picked.delete(i);
          card.classList.toggle('picked', selChk.checked);
          paintBar();
        };
      }

      const delBtn = card.querySelector(`[data-qdel="${i}"]`);
      if (delBtn) {
        delBtn.onclick = (e) => {
          e.stopPropagation();
          B.suggestions.splice(i, 1);
          const newPicked = new Set();
          B.picked.forEach(pIdx => {
            if (pIdx < i) newPicked.add(pIdx);
            else if (pIdx > i) newPicked.add(pIdx - 1);
          });
          B.picked = newPicked;
          paintChips();
        };
      }

      const promptInput = card.querySelector(`[data-qprompt="${i}"]`);
      if (promptInput) {
        promptInput.oninput = () => {
          B.suggestions[i].question = promptInput.value;
        };
      }

      const typeSel = card.querySelector(`[data-qtype="${i}"]`);
      if (typeSel) {
        typeSel.onchange = () => {
          const newType = typeSel.value;
          B.suggestions[i].type = newType;
          if (newType === 'mcq' && (!B.suggestions[i].options || B.suggestions[i].options.length < 2)) {
            B.suggestions[i].options = ['Option A', 'Option B', 'Option C', 'Option D'];
            B.suggestions[i].correctIndex = 0;
          } else if (newType === 'true_false') {
            B.suggestions[i].options = ['True', 'False'];
            B.suggestions[i].correctIndex = 0;
          } else if (newType === 'short_answer') {
            B.suggestions[i].correctAnswer = B.suggestions[i].correctAnswer || 'Expected response';
          }
          paintChips();
        };
      }

      const diffSel = card.querySelector(`[data-qdiff="${i}"]`);
      if (diffSel) {
        diffSel.onchange = () => {
          B.suggestions[i].difficulty = diffSel.value;
        };
      }

      const timeInp = card.querySelector(`[data-qtime="${i}"]`);
      if (timeInp) {
        timeInp.onchange = () => {
          const v = Math.max(10, Math.min(600, Number(timeInp.value) || 45));
          B.suggestions[i].suggestedTime = v;
          timeInp.value = v;
          paintBar();
        };
      }

      const marksInp = card.querySelector(`[data-qmarks="${i}"]`);
      if (marksInp) {
        marksInp.onchange = () => {
          const m = Math.max(0.5, Number(marksInp.value) || 1);
          B.suggestions[i].marks = m;
          marksInp.value = m;
          paintBar();
        };
      }

      const explainInp = card.querySelector(`[data-qexplain="${i}"]`);
      if (explainInp) {
        explainInp.oninput = () => {
          B.suggestions[i].explanation = explainInp.value;
        };
      }

      const ansInp = card.querySelector(`[data-qanswer="${i}"]`);
      if (ansInp) {
        ansInp.oninput = () => {
          B.suggestions[i].correctAnswer = ansInp.value;
        };
      }

      card.querySelectorAll(`[data-qopt="${i}"]`).forEach(optInp => {
        optInp.oninput = () => {
          const oIdx = Number(optInp.dataset.optidx);
          if (!B.suggestions[i].options) B.suggestions[i].options = [];
          B.suggestions[i].options[oIdx] = optInp.value;
        };
      });

      card.querySelectorAll(`[data-qcorrect="${i}"]`).forEach(rad => {
        rad.onchange = () => {
          if (rad.checked) {
            B.suggestions[i].correctIndex = Number(rad.dataset.optidx);
          }
        };
      });

      const addOptBtn = card.querySelector(`[data-qaddopt="${i}"]`);
      if (addOptBtn) {
        addOptBtn.onclick = (e) => {
          e.stopPropagation();
          if (!B.suggestions[i].options) B.suggestions[i].options = [];
          B.suggestions[i].options.push(`Option ${String.fromCharCode(65 + B.suggestions[i].options.length)}`);
          paintChips();
        };
      }

      card.querySelectorAll(`[data-qdelopt="${i}"]`).forEach(delOptBtn => {
        delOptBtn.onclick = (e) => {
          e.stopPropagation();
          const oIdx = Number(delOptBtn.dataset.optidx);
          if (B.suggestions[i].options && B.suggestions[i].options.length > 2) {
            B.suggestions[i].options.splice(oIdx, 1);
            if (B.suggestions[i].correctIndex >= B.suggestions[i].options.length) {
              B.suggestions[i].correctIndex = 0;
            }
            paintChips();
          } else {
            Toast.show('Minimum 2 options', 'MCQs must have at least 2 options.', 'warning');
          }
        };
      });

      const srcBtn = card.querySelector(`[data-src-view="${i}"]`);
      if (srcBtn) {
        srcBtn.onclick = (e) => {
          e.stopPropagation();
          const src = B.suggestions[i].source || {};
          Modal.open({
            title: src.resourceTitle || 'Source document passage',
            size: 'sm',
            body: `${src.section ? `<p class="text-xs text-3 mb-8">${escapeHtml(src.section)}</p>` : ''}
                   <div class="src-excerpt" dir="auto">${escapeHtml(src.excerpt || 'No excerpt available.')}</div>
                   <p class="text-xs text-3 mt-12">Passage extracted via Mistral OCR during indexing.</p>`,
          });
        };
      }
    });

    paintBar();
  }

  function chip(q, i) {
    const picked = B.picked.has(i);
    const isShort = q.type === 'short_answer';
    const isTf = q.type === 'true_false';

    return `<div class="q-chip ${picked ? 'picked' : ''}" data-chip="${i}" style="border:1.5px solid ${picked ? 'var(--brand)' : 'var(--border)'};border-radius:12px;padding:16px;margin-bottom:16px;background:#fff;transition:all 0.15s ease">
      
      <div class="flex items-center justify-between gap-12 mb-12" style="flex-wrap:wrap">
        <div class="flex items-center gap-8">
          <input type="checkbox" data-qchk="${i}" ${picked ? 'checked' : ''} style="width:18px;height:18px;cursor:pointer">
          <b class="text-sm">Q${i + 1}.</b>
          <select class="input input-sm" data-qtype="${i}" style="width:130px;padding:2px 8px;font-size:12px">
            <option value="mcq" ${q.type === 'mcq' ? 'selected' : ''}>Multiple choice</option>
            <option value="true_false" ${q.type === 'true_false' ? 'selected' : ''}>True / False</option>
            <option value="short_answer" ${q.type === 'short_answer' ? 'selected' : ''}>Short answer</option>
          </select>
          <select class="input input-sm" data-qdiff="${i}" style="width:100px;padding:2px 8px;font-size:12px">
            <option value="easy" ${q.difficulty === 'easy' ? 'selected' : ''}>🟢 Easy</option>
            <option value="medium" ${q.difficulty === 'medium' || !q.difficulty ? 'selected' : ''}>🔵 Medium</option>
            <option value="hard" ${q.difficulty === 'hard' ? 'selected' : ''}>🔴 Hard</option>
          </select>
        </div>

        <div class="flex items-center gap-12">
          <span class="flex items-center gap-4 text-xs text-2">
            ⏱ <input type="number" data-qtime="${i}" value="${q.suggestedTime || q.timeLimit || 45}" min="10" max="600" style="width:55px;padding:2px 4px;font-size:12px" class="input"> s
          </span>
          <span class="flex items-center gap-4 text-xs text-2">
            💯 <input type="number" data-qmarks="${i}" value="${q.marks || 1}" min="0.5" step="0.5" max="50" style="width:55px;padding:2px 4px;font-size:12px" class="input"> mark(s)
          </span>
          <button class="btn btn-xs btn-ghost text-danger" data-qdel="${i}" title="Remove question">🗑️</button>
        </div>
      </div>

      <div class="mb-12">
        <label class="text-xs text-3 font-semibold mb-4" style="display:block">Question Prompt:</label>
        <textarea class="textarea w-full" data-qprompt="${i}" rows="2" style="font-size:13.5px;line-height:1.4" placeholder="Enter question text...">${escapeHtml(q.question || '')}</textarea>
      </div>

      ${isShort ? `
        <div class="mb-12">
          <label class="text-xs text-3 font-semibold mb-4" style="display:block">Expected Answer / Rubric:</label>
          <input class="input w-full" data-qanswer="${i}" value="${escapeHtml(q.correctAnswer || '')}" placeholder="Key phrase or model answer for grading...">
        </div>
      ` : isTf ? `
        <div class="mb-12">
          <label class="text-xs text-3 font-semibold mb-4" style="display:block">Correct Answer:</label>
          <div class="flex gap-16 items-center">
            <label class="flex items-center gap-6 cursor">
              <input type="radio" name="correct_tf_${i}" data-qcorrect="${i}" data-optidx="0" ${q.correctIndex === 0 ? 'checked' : ''}>
              <b>True</b>
            </label>
            <label class="flex items-center gap-6 cursor">
              <input type="radio" name="correct_tf_${i}" data-qcorrect="${i}" data-optidx="1" ${q.correctIndex === 1 ? 'checked' : ''}>
              <b>False</b>
            </label>
          </div>
        </div>
      ` : `
        <div class="mb-12">
          <label class="text-xs text-3 font-semibold mb-4" style="display:block">Options (Select radio for correct answer):</label>
          <div class="flex flex-col gap-6">
            ${(q.options || []).map((o, oi) => `
              <div class="flex items-center gap-8">
                <input type="radio" name="correct_opt_${i}" data-qcorrect="${i}" data-optidx="${oi}" ${oi === (q.correctIndex ?? 0) ? 'checked' : ''} title="Mark as correct option" style="width:16px;height:16px;cursor:pointer">
                <span class="text-xs text-3" style="width:20px;font-weight:bold">${String.fromCharCode(65 + oi)}.</span>
                <input class="input flex-1 input-sm" data-qopt="${i}" data-optidx="${oi}" value="${escapeHtml(o)}" placeholder="Option text...">
                <button class="btn btn-xs btn-ghost text-danger" data-qdelopt="${i}" data-optidx="${oi}" title="Delete option">✕</button>
              </div>
            `).join('')}
          </div>
          <button class="btn btn-xs btn-soft mt-8" data-qaddopt="${i}">➕ Add Option</button>
        </div>
      `}

      <div class="mb-8">
        <input class="input w-full text-xs" data-qexplain="${i}" value="${escapeHtml(q.explanation || '')}" placeholder="Explanation (optional, shown to students after submitting)...">
      </div>

      ${q.source && q.source.resourceTitle ? `
        <div class="text-xs text-3 flex items-center gap-6 mt-8">
          📄 <span>Source: <b>${escapeHtml(q.source.resourceTitle)}</b>${q.source.section ? ' (' + escapeHtml(q.source.section) + ')' : ''}</span>
          <button class="btn btn-xs btn-ghost" data-src-view="${i}">View passage</button>
        </div>
      ` : ''}

    </div>`;
  }

  function paintBar() {
    const bar = document.getElementById('builderBar');
    if (!bar) return;
    const n = B.picked.size;
    bar.style.display = n ? 'flex' : 'none';

    const totalMarks = Array.from(B.picked).reduce((t, i) => t + (Number(B.suggestions[i]?.marks) || 1), 0);
    const secs = Array.from(B.picked).reduce((t, i) => t + (Number(B.suggestions[i]?.suggestedTime || B.suggestions[i]?.timeLimit) || 45), 0);

    document.getElementById('pickCount').textContent = `${n} question${n === 1 ? '' : 's'} selected`;
    document.getElementById('pickMarks').textContent =
      `${totalMarks} total mark${totalMarks === 1 ? '' : 's'} · about ${Math.ceil(secs / 60)} min total`;
  }

  /* --- Save --- */

  async function saveQuiz() {
    if (!B.picked.size) return;

    const chosen = Array.from(B.picked).sort((a, b) => a - b).map(i => {
      const q = B.suggestions[i];
      return {
        ...q,
        timeLimit: Number(q.suggestedTime || q.timeLimit) || 45,
        marks: Number(q.marks) || 1,
      };
    });
    const totalSecs = chosen.reduce((t, q) => t + q.timeLimit, 0);

    const ov = Modal.open({
      title: 'Create & Publish Quiz',
      size: 'sm',
      onClose: 'sticky',
      body: `
        <div class="field">
          <label>Quiz Title</label>
          <input class="input" id="qTitle" value="${escapeHtml(B.courseTitle)} — Concept Check">
        </div>
        <div class="field">
          <label>Instructions <span class="text-3 text-xs">(optional)</span></label>
          <textarea class="textarea" id="qDesc" rows="2" placeholder="Shown to students before they start"></textarea>
        </div>
        <div class="field">
          <label>Deadline <span class="text-3 text-xs">(optional)</span></label>
          <input class="input" id="qDue" type="datetime-local">
        </div>
        <div class="divider"></div>
        <p class="text-sm text-2">${chosen.length} questions · about ${Math.ceil(totalSecs / 60)} minutes total.</p>
        <div class="flex gap-8 mt-12" style="flex-wrap:wrap">
          <label class="pill"><input type="checkbox" id="qShuffleQ"> Shuffle questions</label>
          <label class="pill"><input type="checkbox" id="qShuffleO"> Shuffle options</label>
          <label class="pill"><input type="checkbox" id="qNoBack"> Prevent going back</label>
          <label class="pill"><input type="checkbox" id="qHide"> Hide scores from students</label>
        </div>`,
      footer: `
        <div class="flex items-center justify-between w-full" style="flex-wrap:wrap;gap:8px">
          <button class="btn btn-ghost" data-x>Cancel</button>
          <div class="flex gap-8">
            <button class="btn btn-soft" data-save-draft>💾 Save as Draft</button>
            <button class="btn btn-primary" data-save-publish>🚀 Save & Publish</button>
          </div>
        </div>`,
    });

    ov.querySelector('[data-x]').onclick = () => Modal.close();

    const handleSave = async (publishTarget) => {
      const draftBtn = ov.querySelector('[data-save-draft]');
      const pubBtn = ov.querySelector('[data-save-publish]');
      if (draftBtn) draftBtn.disabled = true;
      if (pubBtn) pubBtn.disabled = true;
      if (publishTarget) pubBtn.textContent = 'Publishing…';
      else draftBtn.textContent = 'Saving…';

      try {
        const payload = {
          courseId: B.courseId,
          title: ov.querySelector('#qTitle').value.trim() || 'Untitled quiz',
          description: ov.querySelector('#qDesc').value.trim(),
          dueAt: ov.querySelector('#qDue').value || null,
          status: publishTarget ? 'published' : 'draft',
          questions: chosen,
          settings: {
            shuffleQuestions: ov.querySelector('#qShuffleQ').checked,
            shuffleOptions: ov.querySelector('#qShuffleO').checked,
            allowBacktrack: !ov.querySelector('#qNoBack').checked,
            showResults: !ov.querySelector('#qHide').checked,
          },
        };

        let res;
        if (B.createdQuizId) {
          res = await api('PUT', `/api/quizzes/${B.createdQuizId}`, payload);
          if (publishTarget) await api('POST', `/api/quizzes/${B.createdQuizId}/publish`);
        } else {
          res = await api('POST', '/api/quizzes', payload);
          B.createdQuizId = res.data._id;
        }

        Modal.close();
        Toast.show(
          publishTarget ? '🚀 Quiz Published!' : '📝 Quiz Saved',
          publishTarget ? 'Quiz is live and available to students immediately.' : 'Saved as a draft in your Quizzes dashboard.',
          'success',
        );
        App.navigate('quizzes');
      } catch (e) {
        if (draftBtn) { draftBtn.disabled = false; draftBtn.textContent = '💾 Save as Draft'; }
        if (pubBtn) { pubBtn.disabled = false; pubBtn.textContent = '🚀 Save & Publish'; }
        Toast.show('Could not save', e.message, 'error');
      }
    };

    ov.querySelector('[data-save-draft]').onclick = () => handleSave(false);
    ov.querySelector('[data-save-publish]').onclick = () => handleSave(true);
  }

  /* ================= LIFECYCLE ACTIONS ================= */

  async function publish(id, quiet = false) {
    try {
      await api('POST', `/api/quizzes/${id}/publish`);
      Toast.show('Published', 'Students can now take this quiz.', 'success');
      if (!quiet) App.renderRoute();
    } catch (e) {
      Toast.show('Error', e.message, 'error');
    }
  }

  async function closeQuiz(id) {
    if (!await confirmDialog({
      title: 'Close this quiz?',
      message: 'Students who have not started will no longer be able to attempt it. Attempts already in progress still count.',
      confirmText: 'Close quiz',
    })) return;
    try {
      await api('POST', `/api/quizzes/${id}/close`);
      Toast.show('Closed', 'The quiz is no longer open.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  async function destroy(id) {
    if (!await confirmDialog({
      title: 'Delete this quiz?',
      message: 'This cannot be undone.',
      confirmText: 'Delete',
      danger: true,
    })) return;
    try {
      await api('DELETE', `/api/quizzes/${id}`);
      Toast.show('Deleted', 'The quiz has been removed.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= RESULTS ================= */

  async function renderResults(quizId) {
    const res = await api('GET', `/api/quizzes/${quizId}/results`);
    const { attempts = [], summary = {} } = res.data;

    return `
      <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('quizzes')">← All quizzes</button>
      <div class="page-head"><div><h1>Quiz results</h1><p>${summary.total} attempt${summary.total === 1 ? '' : 's'}</p></div></div>

      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '👥', label: 'Attempts', value: summary.total, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📊', label: 'Average', value: summary.average != null ? summary.average + '%' : '—', icClass: 'ic-gradient' })}
        ${UI.statCard({ icon: '🏆', label: 'Highest', value: summary.highest != null ? summary.highest + '%' : '—', icClass: 'ic-success' })}
        ${UI.statCard({ icon: '⚠️', label: 'To review', value: summary.pendingReview || 0, icClass: 'ic-warning' })}
      </div>

      <div class="card">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Student</th><th>Roll no</th><th>Score</th><th>%</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
              ${attempts.length ? attempts.map((a, idx) => {
                const pct = a.percentage != null ? Math.round(a.percentage) : null;
                const color = pct == null ? 'var(--text-3)' : (pct >= 70 ? 'var(--success)' : pct >= 50 ? 'var(--warning)' : 'var(--danger)');
                return `<tr>
                  <td><b>${escapeHtml(a.studentName)}</b></td>
                  <td class="text-3">${escapeHtml(a.rollNumber || '—')}</td>
                  <td>${a.score != null ? `${a.score}/${a.maxScore}` : '—'}</td>
                  <td><b style="color:${color}">${pct != null ? pct + '%' : '—'}</b></td>
                  <td>${a.needsReview
                    ? '<span class="badge badge-warning">Needs review</span>'
                    : a.timedOut
                      ? '<span class="badge badge-danger">Timed out</span>'
                      : `<span class="badge badge-success">${a.status}</span>`}</td>
                  <td class="text-3 text-sm">${a.submittedAt ? fmtDateTime(a.submittedAt) : 'In progress'}</td>
                  <td><button class="btn btn-sm btn-outline" data-review-attempt="${idx}">🔍 Review / Edit Marks</button></td>
                </tr>`;
              }).join('') : UI.rowEmpty(7, 'No attempts yet.')}
            </tbody>
          </table>
        </div>
      </div>`;
  }

  function wireResults(quizId) {
    const mount = document.getElementById('app');
    if (!mount) return;

    api('GET', `/api/quizzes/${quizId}/results`).then(res => {
      const attempts = res.data?.attempts || [];
      mount.querySelectorAll('[data-review-attempt]').forEach(btn => {
        btn.onclick = () => {
          const idx = Number(btn.dataset.reviewAttempt);
          const att = attempts[idx];
          if (!att) return;

          const breakdown = att.breakdown || [];
          const ov = Modal.open({
            title: `Review Attempt: ${escapeHtml(att.studentName)}`,
            size: 'lg',
            onClose: 'sticky',
            body: `
              <div class="mb-16 card pad-sm flex justify-between items-center flex-wrap gap-8" style="background:#f8fafc;border:1px solid var(--border)">
                <div>
                  <b style="font-size:15px;color:var(--text-1)">${escapeHtml(att.studentName)}</b>
                  <span class="text-xs text-3 ml-8">(${escapeHtml(att.rollNumber || '—')})</span>
                  <div class="text-xs text-3 mt-4">⏰ Submitted: ${att.submittedAt ? fmtDateTime(att.submittedAt) : 'Recently'}</div>
                </div>
                <div class="text-right">
                  <span class="badge badge-brand" style="font-size:14px;padding:6px 14px;font-weight:700">Score: ${att.score || 0} / ${att.maxScore || 0} (${Math.round(att.percentage || 0)}%)</span>
                </div>
              </div>

              <div style="display:flex;flex-direction:column;gap:16px;max-height:520px;overflow-y:auto;padding-right:6px">
                ${breakdown.map((b, bIdx) => {
                  const isFull = b.awarded >= b.marks;
                  const isPartial = b.awarded > 0 && b.awarded < b.marks;
                  const borderCol = isFull ? 'var(--success)' : (isPartial ? 'var(--warning)' : 'var(--danger)');
                  return `
                  <div class="card pad-md" style="border-left:4px solid ${borderCol};background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05)">
                    <div class="flex justify-between items-center gap-12 mb-12 flex-wrap">
                      <b style="font-size:14px;color:var(--text-1)">Q${bIdx + 1}. ${escapeHtml(b.questionText || b.question || 'Question')}</b>
                      <div class="flex items-center gap-8" style="background:#f8fafc;padding:4px 10px;border-radius:6px;border:1px solid var(--border)">
                        <span class="text-xs text-3 font-600">Marks:</span>
                        <input class="input input-sm" type="number" step="0.5" min="0" max="${b.marks}" data-qscore="${bIdx}" value="${b.awarded ?? 0}" style="width:70px;text-align:center;font-weight:700">
                        <span class="text-xs text-3">/ ${b.marks} pts</span>
                      </div>
                    </div>

                    <div class="mb-12 p-10" style="background:#f8fafc;border-radius:8px;border:1px solid var(--border);font-size:13px">
                      <span class="text-xs text-3 font-semibold display-block mb-4">Student Response:</span>
                      <div dir="auto" style="white-space:pre-wrap;color:var(--text-1);font-weight:600">${b.given != null ? escapeHtml(typeof b.given === 'object' ? JSON.stringify(b.given) : String(b.given)) : '<i>No answer given</i>'}</div>
                    </div>

                    ${b.aiFeedback ? `
                      <div class="text-xs p-8 mb-10" style="background:#f0f7ff;border:1px solid #bae6fd;border-radius:6px;color:#0369a1">
                        🤖 <b>AI Auto-Evaluation Feedback:</b> ${escapeHtml(b.aiFeedback)}
                      </div>
                    ` : ''}

                    <div class="field mb-0">
                      <input class="input input-sm w-full" data-qcomment="${bIdx}" value="${escapeHtml(b.teacherFeedback || '')}" placeholder="Optional teacher notes / feedback for student...">
                    </div>
                  </div>`;
                }).join('')}
              </div>
            `,
            footer: `
              <div class="flex items-center justify-between w-full">
                <button class="btn btn-ghost" data-x>Cancel</button>
                <button class="btn btn-primary" data-save-marks style="padding:8px 20px;font-weight:600">💾 Save Grade Overrides</button>
              </div>
            `
          });

          ov.querySelector('[data-x]').onclick = () => Modal.close();
          ov.querySelector('[data-save-marks]').onclick = async () => {
            const saveBtn = ov.querySelector('[data-save-marks]');
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving…';

            const overrides = breakdown.map((b, bIdx) => {
              const scoreInp = ov.querySelector(`[data-qscore="${bIdx}"]`);
              const commInp = ov.querySelector(`[data-qcomment="${bIdx}"]`);
              return {
                questionIndex: bIdx,
                awarded: Number(scoreInp ? scoreInp.value : b.awarded),
                teacherFeedback: commInp ? commInp.value.trim() : '',
              };
            });

            try {
              await api('POST', `/api/quizzes/attempts/${att._id}/grade`, { breakdown: overrides });
              Modal.close();
              Toast.show('Grade Overridden', 'Student score and breakdown updated.', 'success');
              App.renderRoute();
            } catch (e) {
              saveBtn.disabled = false;
              saveBtn.textContent = '💾 Save Grade Overrides';
              Toast.show('Error', e.message, 'error');
            }
          };
        };
      });
    });
  }
})();

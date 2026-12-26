/* ============================================================
   PTUT LMS — Student Portal
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, skeleton, emptyState, timeAgo, fmtDate, fmtDateTime, avatarHtml, escapeHtml, fileIcon, initials } = App;

  function setTitle(t) { Shell.updateTopbarTitle(t); }

  async function initApp() {
    const me = App.user();
    await Shell.renderShell({
      title: 'Student Dashboard',
      nav: [
        { label: 'Main', items: [
          { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
          { route: 'subjects', label: 'My Subjects', icon: 'subjects' },
          { route: 'resources', label: 'Course Resources', icon: 'assignments', badge: 'AI' },
          { route: 'assignments', label: 'Assignments', icon: 'assignments', badge: 'AI' },
          { route: 'quizzes', label: 'Quizzes', icon: 'assignments', badge: 'AI' },
          { route: 'results', label: 'Results & GPA', icon: 'results' },
          { route: 'attendance', label: 'Attendance', icon: 'attendance' },
          { route: 'appeals', label: 'Attendance Appeals', icon: 'tickets' },
        ]},
        { label: 'Communication', items: [
          { route: 'messages', label: 'Messages', icon: 'chat' },
          { route: 'copilot', label: 'Student AI Copilot', icon: 'dashboard', badge: 'AI' },
          { route: 'tickets', label: 'Support Tickets', icon: 'tickets' },
        ]},
        { label: 'Account', items: [
          { route: 'profile', label: 'Profile', icon: 'profile' },
        ]},
      ],
    });
    Shell.startPolling();
    setTitle('Student Dashboard');
  }

  /* ================= DASHBOARD ================= */
  App.route('dashboard', {
    title: 'Student Dashboard',
    async render() {
      const res = await api('GET', '/api/dashboard');
      const d = res.data;
      const w = d.welcome;
      const pct = Math.round(d.overallAttendance);
      const attColor = pct >= 70 ? 'var(--success)' : (pct >= 55 ? 'var(--warning)' : 'var(--danger)');
      const upcoming = d.assignments.upcomingDeadlines.slice(0, 4).map(a => `
        <div class="deadline-item">
          <div class="deadline-date"><b>${new Date(a.deadline * 1000).getDate()}</b><span>${new Date(a.deadline * 1000).toLocaleString('en-GB', { month: 'short' })}</span></div>
          <div style="flex:1;min-width:0"><b style="font-size:13.5px;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${escapeHtml(a.title)}</b>
          <span class="text-xs text-3">${a.courseId}</span></div>
          <button class="btn btn-sm btn-outline" onclick="App.navigate('assignments')">View</button>
        </div>`).join('') || `<p class="text-3 text-sm">No upcoming deadlines 🎉</p>`;

      const ann = d.announcements.map(a => `
        <div class="activity-item">
          <div class="activity-dot ic-warning">📢</div>
          <div style="min-width:0"><b style="font-size:13px">${escapeHtml(a.title)}</b><p class="line-clamp-2">${escapeHtml(a.body)}</p><small>${timeAgo(a.createdAt)}</small></div>
        </div>`).join('') || emptyState('📢', 'No announcements', 'Stay tuned for updates.');

      const subjRows = d.subjectAttendance.map(s => {
        const p = s.percentage ?? 0;
        const cls = p >= 70 ? '' : (p >= 55 ? 'warn' : 'crit');
        const color = p >= 70 ? 'var(--success)' : (p >= 55 ? 'var(--warning)' : 'var(--danger)');
        return `<div style="margin-bottom:14px">
          <div class="flex justify-between mb-8"><b style="font-size:13px">${escapeHtml(s.title)}</b><span class="text-sm" style="font-weight:800;color:${color}">${s.percentage === null ? '—' : p + '%'}</span></div>
          <div class="progress ${cls}"><div style="width:${p}%"></div></div>
        </div>`;
      }).join('');

      return `
      <div class="welcome-banner anim-up">
        <h1>Hello, ${escapeHtml(w.fullName.split(' ')[0])} 👋</h1>
        <p>${escapeHtml(w.department)} · Semester ${w.semester}${w.program ? ' · ' + escapeHtml(w.program) : ''} · ${escapeHtml(w.rollNumber)}</p>
        <div class="wb-actions">
          <button class="btn" onclick="App.navigate('copilot')">🤖 Open Student AI Copilot</button>
          <button class="btn ghost-w" onclick="App.navigate('assignments')">📝 View Assignments</button>
        </div>
      </div>

      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '📅', label: 'Overall Attendance', value: pct + '%', icClass: 'ic-gradient', trend: pct >= 70 ? 'On track' : (pct >= 55 ? 'Warning' : 'Critical'), trendType: pct >= 70 ? 'success' : (pct >= 55 ? 'warning' : 'danger') })}
        ${UI.statCard({ icon: '📚', label: 'Subjects', value: d.courseCount, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📝', label: 'Pending Assignments', value: d.assignments.pending, icClass: 'ic-warning' })}
        ${UI.statCard({ icon: '🎓', label: 'CGPA', value: d.cgpa ?? '—', icClass: 'ic-pink' })}
      </div>

      <div class="grid grid-3">
        <div class="card grid-3-item" style="grid-column:span 1">
          <div class="card-head"><h3>Attendance Overview</h3></div>
          <div style="display:flex;align-items:center;justify-content:center;padding:8px 0 4px">
            ${UI.ring(pct, { color: attColor })}
          </div>
          <p class="text-center text-3 text-sm mt-8">Minimum required: 70%</p>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Subject-wise Attendance</h3></div>
          ${subjRows || `<p class="text-3 text-sm">No attendance data yet.</p>`}
        </div>
        <div class="card" style="grid-column:span 3">
          <div class="card-head"><h3>Upcoming Deadlines</h3></div>
          ${upcoming}
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Recent Announcements</h3></div>
          ${ann}
        </div>
        <div class="card">
          <div class="card-head"><h3>Assignment Stats</h3><button class="btn btn-sm btn-ghost" onclick="App.navigate('assignments')">All →</button></div>
          ${UI.barChart([
            { label: 'Submitted', value: d.assignments.submitted, color: 'var(--success)' },
            { label: 'Pending', value: d.assignments.pending, color: 'var(--warning)' },
            { label: 'Total', value: d.assignments.total, color: 'var(--brand)' },
          ], { height: 120 })}
        </div>
      </div>`;
    },
  });

  /* ================= SUBJECTS ================= */
  App.route('subjects', {
    title: 'My Subjects',
    async render(params) {
      if (params.id) return await renderSubjectDetail(params.id);
      const res = await api('GET', '/api/courses');
      const courses = Array.isArray(res.data) ? res.data : [];
      return `
      <div class="page-head">
        <div><h1>My Subjects</h1><p>Courses you are enrolled in for this semester</p></div>
      </div>
      <div class="grid grid-3">
        ${courses.map(c => {
          const teachers = Array.isArray(c.teachers) ? c.teachers : [];
          return `
          <div class="card card-hover subject-card cursor anim-up" onclick="App.navigate('subjects', { id: '${c._id}' })">
            <div class="subject-top">
              <span class="subject-code">${escapeHtml(c.courseCode || 'SUB')}</span>
              <span class="badge badge-brand">${c.creditHours || 3} CH</span>
            </div>
            <div><div class="subject-title">${escapeHtml(c.title || 'Untitled Subject')}</div>
              <p class="text-sm text-3 line-clamp-2 mt-8">${escapeHtml(c.description || 'No description')}</p></div>
            <div class="subject-meta">
              <span>👩‍🏫 ${teachers.map(t => escapeHtml(t.name)).join(', ') || 'TBD'}</span>
              <span>🎓 Semester ${c.semester || 1}</span>
            </div>
            <div style="display:flex;gap:8px;margin-top:4px">
              <button class="btn btn-sm btn-soft" onclick="event.stopPropagation();App.navigate('subjects',{id:'${c._id}'})">Materials</button>
              <button class="btn btn-sm btn-outline" onclick="event.stopPropagation();App.navigate('messages')">Message</button>
            </div>
          </div>`;
        }).join('') || emptyState('📚', 'No subjects yet', 'You are not enrolled in any course. Contact the admin office.')
      }
      </div>`;
    },
    after(mount, params) {
      if (params.id) SubjectAI.wire(params.id).catch(() => {});
    },
  });

  /* ================= COURSE RESOURCES ================= */
  App.route('resources', {
    title: 'Course Resources',
    async render() {
      const res = await api('GET', '/api/courses');
      const courses = Array.isArray(res.data) ? res.data : [];

      let allResources = [];
      courses.forEach(c => {
        const resList = Array.isArray(c.resources) ? c.resources : [];
        resList.forEach(r => {
          allResources.push({ ...r, courseCode: c.courseCode, courseTitle: c.title, courseId: c._id });
        });
      });

      return `
      <div class="page-head">
        <div>
          <h1>Course Resources</h1>
          <p>Lecture notes, PDFs, study materials, and AI-indexed resources from your teachers</p>
        </div>
      </div>

      ${allResources.length === 0 ? emptyState('📁', 'No resources available', 'Your teachers have not uploaded any course resources yet.') : `
        <div class="grid grid-2 gap-16">
          ${allResources.map(r => `
            <div class="card card-hover anim-up" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
                <div style="display:flex;align-items:center;gap:12px">
                  <div style="width:42px;height:42px;border-radius:10px;background:var(--brand-soft);display:flex;align-items:center;justify-content:center;font-size:20px">
                    ${r.type === 'pdf' ? '📄' : r.type === 'video' ? '🎬' : r.type === 'link' ? '🔗' : '📚'}
                  </div>
                  <div>
                    <h3 style="font-size:16px;font-weight:700;margin:0">${escapeHtml(r.title)}</h3>
                    <span class="badge badge-subtle mt-4">${escapeHtml(r.courseCode)} — ${escapeHtml(r.courseTitle)}</span>
                  </div>
                </div>
                <span class="badge badge-brand">⚡ AI Indexed</span>
              </div>

              ${r.content ? `<p class="text-sm text-2 line-clamp-3 bg-subtle p-12 rounded">${escapeHtml(r.content)}</p>` : ''}

              <div style="display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:12px;border-top:1px solid var(--border-color)">
                <span class="text-xs text-3">Uploaded ${timeAgo(r.createdAt || new Date())}</span>
                <div style="display:flex;gap:8px">
                  ${r.url || r.link ? `<a href="${escapeHtml(r.url || r.link)}" target="_blank" download class="btn btn-sm btn-brand">📥 Download / View</a>` : ''}
                  <button class="btn btn-sm btn-outline" onclick="App.navigate('copilot')">🤖 Ask Copilot</button>
                </div>
              </div>
            </div>
          `).join('')}
        </div>
      `}
      `;
    }
  });

  async function renderSubjectDetail(courseId) {
    const res = await api('GET', `/api/courses`);
    const courses = Array.isArray(res.data) ? res.data : [];
    const course = courses.find(c => c._id === courseId);
    if (!course) return emptyState('❌', 'Subject not found', 'This course does not exist.');
    const resources = course.resources || [];
    const docs = resources.filter(r => r.type !== 'link');
    const links = resources.filter(r => r.type === 'link');
    return `
      <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('subjects')">← All subjects</button>
      <div class="card mb-20 anim-up">
        <div class="flex justify-between gap-16" style="flex-wrap:wrap">
          <div style="min-width:0">
            <span class="subject-code">${escapeHtml(course.courseCode)}</span>
            <h1 style="font-size:22px;font-weight:800;margin-top:2px">${escapeHtml(course.title)}</h1>
            <p class="text-2 text-sm mt-8">${escapeHtml(course.description || '')}</p>
            <div class="subject-meta mt-12">
              <span>🎓 Semester ${course.semester}</span>
              <span>⏱️ ${course.creditHours} Credit Hours</span>
              <span>👩‍🏫 ${course.teachers.map(t => escapeHtml(t.name)).join(', ') || 'TBD'}</span>
            </div>
          </div>
          <div class="flex gap-8">
            <button class="btn btn-outline" onclick="App.navigate('chat')">💬 Contact Teacher</button>
            <button class="btn btn-primary" onclick="document.getElementById('ragInput')?.focus()">🤖 Ask about this subject</button>
          </div>
        </div>
        ${course.syllabus ? `<div class="divider"></div><b class="text-sm">Syllabus</b><p class="text-sm text-2 mt-8">${escapeHtml(course.syllabus)}</p>` : ''}
      </div>

      <!-- Subject-scoped AI: answers only from this subject's indexed material,
           with citations back to the source document. -->
      <div class="grid mb-20" style="grid-template-columns:1fr 320px;gap:20px;align-items:start">
        ${SubjectAI.panel(courseId, { title: `Ask about ${course.courseCode}` })}
        <div class="ai-side">
          ${SubjectAI.coverageCard()}
          <div class="card">
            <div class="card-head"><h3>💡 How this works</h3></div>
            <p class="text-sm text-2">This assistant reads only the documents your teacher uploaded for this subject. Every answer shows its source so you can check it against the original slide. If something isn't in the material, it will tell you instead of guessing.</p>
          </div>
        </div>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-head"><h3>📂 Study Material</h3><button class="btn btn-sm btn-soft" id="addResourceBtn">+ Add</button></div>
          <div id="resList">${docs.length === 0 ? emptyState('📂', 'No material yet', 'Your teacher has not uploaded any documents.') : docs.map(r => `
            <div class="activity-item">
              <div class="activity-dot ic-info">${fileIcon(r.title)}</div>
              <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(r.title)}</b><small class="text-3" style="display:block">${r.type}</small></div>
              <a class="btn btn-sm btn-outline" href="${r.link}" target="_blank">Open</a>
            </div>`).join('')}
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h3>🔗 Useful Links</h3></div>
          <div>${links.length === 0 ? emptyState('🔗', 'No links yet', 'No external links provided.') : links.map(r => `
            <a class="sugg-chip w-full" href="${escapeHtml(r.link)}" target="_blank" style="display:flex">🌐 <span>${escapeHtml(r.title)}</span><span class="text-3" style="margin-left:auto">↗</span></a>
          `).join('<div class="mt-8"></div>')}</div>
        </div>
      </div>`;
  }

  /* ================= ASSIGNMENTS ================= */
  App.route('assignments', {
    title: 'Assignments',
    async render() {
      const res = await api('GET', '/api/assignments');
      const items = res.data;
      const now = Date.now() / 1000;
      const open = items.filter(a => !a.submission && a.deadlineTimestamp >= now);
      const submitted = items.filter(a => a.submission);
      const overdue = items.filter(a => a.isLate);
      const sections = [
        ['🟡 Pending & Open', open],
        ['🕒 Overdue', overdue],
        ['✅ Submitted', submitted],
      ];
      return `
      <div class="page-head"><div><h1>Assignments <span class="badge badge-brand">⚡ AI Checked & Auto-Graded</span></h1><p>Submit your work before deadlines — AI automatically inspects &amp; grades your document submissions</p></div></div>
      <div class="flex gap-8 mb-16" style="flex-wrap:wrap">
        <span class="pill active">All (${items.length})</span>
        <span class="pill">Pending (${open.length})</span>
        <span class="pill">Submitted (${submitted.length})</span>
      </div>
      ${sections.map(([label, list]) => list.length === 0 ? '' : `
        <h3 class="mb-12 mt-20" style="font-size:14px;font-weight:800">${label}</h3>
        <div class="grid grid-2 mb-12">
          ${list.map(a => {
            const deadline = a.deadlineTimestamp * 1000;
            const late = a.isLate;
            return `<div class="card card-hover">
              <div class="flex justify-between gap-8 mb-8">
                <span class="subject-code">${escapeHtml(a.course.code)}</span>
                ${a.submission?.graded ? `<span class="badge badge-success">Graded: ${a.submission.marks}/${a.assignment.maxMarks}</span>` : (a.submission ? '<span class="badge badge-info">Submitted</span>' : (late ? '<span class="badge badge-danger">Overdue</span>' : '<span class="badge badge-warning">Due soon</span>'))}
              </div>
              <b style="font-size:15px">${escapeHtml(a.assignment.title)}</b>
              <p class="text-sm text-2 line-clamp-2 mt-8">${escapeHtml(a.assignment.description || '')}</p>
              <div class="subject-meta mt-12">
                <span>👩‍🏫 ${escapeHtml(a.teacher?.fullName || 'Teacher')}</span>
                <span>⏰ ${fmtDate(a.assignment.deadline)}</span>
                <span>🏆 ${a.assignment.maxMarks} marks</span>
              </div>
              <div style="margin-top:14px;display:flex;gap:8px">
                <button class="btn btn-sm btn-primary" onclick="openAssignmentModal('${a.assignment._id}')">${a.submission ? 'View / Update' : 'Submit'}</button>
              </div>
            </div>`;
          }).join('')}
        </div>`).join('')}
      ${items.length === 0 ? emptyState('📝', 'No assignments', 'No assignments posted yet. Check back soon.') : ''}`;
    },
  });

  async function openAssignmentModal(id) {
    const res = await api('GET', `/api/assignments/${id}`);
    const { assignment, course, teacher, submission } = res.data;
    const files = (assignment.attachments || []).map(f => `
      <a class="btn btn-sm btn-outline" href="${escapeHtml(f.url)}" target="_blank">${fileIcon(f.name)} ${escapeHtml(f.name)}</a>`).join('') || '<span class="text-3 text-sm">No attachments</span>';

    const ov = Modal.open({
      title: assignment.title,
      size: 'lg',
      body: `
        <div class="subject-meta mb-16">
          <span>📚 ${escapeHtml(course.title)} (${escapeHtml(course.courseCode)})</span>
          <span>👩‍🏫 ${escapeHtml(teacher?.fullName || '')}</span>
          <span>🏆 ${assignment.maxMarks} marks</span>
          <span>⏰ Deadline: ${fmtDateTime(assignment.deadline)}</span>
        </div>
        <p class="text-sm text-2 mb-16">${escapeHtml(assignment.description || '')}</p>
        ${assignment.instructions ? `<div class="card pad-sm mb-16" style="background:var(--bg-soft)"><b class="text-sm">Instructions</b><p class="text-sm mt-8">${escapeHtml(assignment.instructions)}</p></div>` : ''}
        <div class="card pad-sm mb-16"><b class="text-sm">Attachments</b><div class="flex gap-8 mt-8" style="flex-wrap:wrap">${files}</div></div>
        ${submission ? renderSubmissionHistory(submission) : ''}
        <div class="divider"></div>
        <h3 style="font-size:15px;font-weight:800;margin-bottom:12px">${submission ? 'Update your submission' : 'Submit your work'}</h3>
        <div class="field"><label>Your Answer</label>
          <textarea class="textarea" id="subContent">${escapeHtml(submission?.content || '')}</textarea></div>
        <div class="field"><label>Attach Files</label><div id="subFiles"></div></div>
        <p class="text-xs text-3">You can submit or replace your submission any number of times before the deadline.</p>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button>
               <button class="btn btn-primary" id="submitBtn">${submission ? 'Replace Submission' : 'Submit Assignment'}</button>`,
    });

    const fu = UI.fileUpload({ id: 'subUpload' });
    ov.querySelector('#subFiles').appendChild(fu.root);
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();

    ov.querySelector('#submitBtn').onclick = async () => {
      const btn = ov.querySelector('#submitBtn');
      const fd = new FormData();
      fd.append('content', ov.querySelector('#subContent').value);
      fu.files.forEach((f, i) => fd.append('files[]', f, f.name));
      btn.disabled = true; btn.textContent = 'Uploading…';
      try {
        await api('POST', `/api/assignments/${id}/submit`, fd);
        Toast.show('Submitted', 'Your assignment has been submitted successfully.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) {
        Toast.show('Submission failed', e.message, 'error');
        btn.disabled = false; btn.textContent = submission ? 'Replace Submission' : 'Submit Assignment';
      }
    };
  }

  function renderSubmissionHistory(sub) {
    let html = `<div class="card pad-sm mb-16" style="background:var(--success-soft)">
      <div class="flex justify-between"><b class="text-sm success">✓ Submitted v${sub.version} · ${fmtDateTime(sub.submittedAt)}</b>
      ${sub.graded ? `<span class="badge badge-success">Marks: ${sub.marks}/${sub.maxMarks || ''}</span>` : '<span class="badge badge-warning">Pending grading</span>'}</div>`;
    if (sub.graded && sub.feedback) html += `<p class="text-sm mt-8"><b>Feedback:</b> ${escapeHtml(sub.feedback)}</p>`;
    html += `</div>`;
    if (sub.history && sub.history.length) {
      html += `<details class="mb-16"><summary class="text-sm cursor" style="color:var(--text-2)">Submission history (${sub.history.length} previous)</summary>
        <div class="mt-8">${sub.history.map((h, i) => `<div class="activity-item"><span class="text-xs text-3">v${h.version}</span><span class="text-sm text-2">${fmtDateTime(h.submittedAt)}</span>${(h.files||[]).map(f=>`<a class="text-xs" href="${f.url}" target="_blank">${escapeHtml(f.name)}</a>`).join(', ')}</div>`).join('')}</div></details>`;
    }
    return html;
  }

  /* ================= RESULTS ================= */
  App.route('results', {
    title: 'Results & GPA',
    async render() {
      const [res, assRes, quizRes] = await Promise.all([
        api('GET', '/api/results/my'),
        api('GET', '/api/assignments'),
        api('GET', '/api/quizzes'),
      ]);

      const d = res.data;
      const assignments = (assRes.data || []).filter(a => a.submission && a.submission.graded);
      const quizzes = (quizRes.data || []).filter(q => q.attempt && !q.attempt.needsReview);

      return `
      <div class="page-head"><div><h1>Results &amp; GPA</h1><p>Your academic grades, graded assignments, and quiz performance</p></div></div>
      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '🎓', label: 'CGPA', value: d.cgpa ?? '—', icClass: 'ic-gradient' })}
        ${UI.statCard({ icon: '📝', label: 'Graded Quizzes', value: quizzes.length, icClass: 'ic-success' })}
        ${UI.statCard({ icon: '📥', label: 'Graded Assignments', value: assignments.length, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📊', label: 'Semesters', value: d.semesters.length, icClass: 'ic-pink' })}
      </div>

      <!-- Graded Assignments Section -->
      <div class="card mb-24 anim-up">
        <div class="card-head">
          <h3>📥 Graded Assignments (${assignments.length})</h3>
          <span class="text-xs text-3">Click any card to open full details &amp; teacher feedback</span>
        </div>
        <div class="pad-md">
          ${assignments.length === 0 ? emptyState('📥', 'No graded assignments', 'Submissions marked by your teacher will appear here.') : `
            <div class="grid grid-3 gap-16">
              ${assignments.map(a => {
                const sub = a.submission;
                const max = a.assignment.maxMarks;
                const pct = max > 0 ? Math.round((sub.marks / max) * 100) : 0;
                const color = pct >= 70 ? 'var(--success)' : (pct >= 50 ? 'var(--warning)' : 'var(--danger)');
                const aiBadge = sub.aiDetected
                  ? `<span class="badge badge-danger" style="font-size:11px">🚨 ${Math.round(sub.aiProbability || 85)}% AI</span>`
                  : '';
                return `
                <div class="card card-hover pad-md flex flex-col justify-between" style="border-top:4px solid ${color};cursor:pointer;background:#fff;transition:transform 0.2s, box-shadow 0.2s" onclick="openAssignmentResultDetailModal('${a.assignment._id}')">
                  <div>
                    <div class="flex justify-between items-center mb-8 flex-wrap gap-4">
                      <span class="subject-code" style="font-size:11px">${escapeHtml(a.course.code)}</span>
                      <span class="badge badge-success" style="font-size:12.5px;font-weight:700">${sub.marks} / ${max} (${pct}%)</span>
                    </div>
                    <b style="font-size:14.5px;color:var(--text-1);display:block;margin-bottom:6px;line-height:1.3">${escapeHtml(a.assignment.title)}</b>
                    <div class="text-xs text-3 mb-10">👩‍🏫 ${escapeHtml(a.teacher?.fullName || 'Teacher')} · ${sub.submittedAt ? fmtDate(sub.submittedAt) : ''}</div>
                    ${aiBadge ? `<div class="mb-8">${aiBadge}</div>` : ''}
                    ${sub.feedback ? `<p class="text-xs text-2 line-clamp-2 p-8" style="background:#f8fafc;border-radius:6px;border:1px solid var(--border);margin:0">💬 ${escapeHtml(sub.feedback)}</p>` : ''}
                  </div>
                  <div class="mt-14 flex justify-between items-center" style="border-top:1px solid var(--border);padding-top:10px">
                    <span class="text-xs text-brand font-600">🔍 View Details &amp; Feedback</span>
                    <span class="text-xs text-3">→</span>
                  </div>
                </div>`;
              }).join('')}
            </div>`}
        </div>
      </div>

      <!-- Graded Quizzes Section -->
      <div class="card mb-24 anim-up">
        <div class="card-head">
          <h3>📝 Quiz Results (${quizzes.length})</h3>
          <span class="text-xs text-3">Click any card to view detailed question breakdown</span>
        </div>
        <div class="pad-md">
          ${quizzes.length === 0 ? emptyState('📝', 'No graded quizzes', 'Completed quizzes will show their grades here.') : `
            <div class="grid grid-3 gap-16">
              ${quizzes.map(q => {
                const at = q.attempt;
                const pct = Math.round(at.percentage || 0);
                const color = pct >= 70 ? 'var(--success)' : (pct >= 50 ? 'var(--warning)' : 'var(--danger)');
                return `
                <div class="card card-hover pad-md flex flex-col justify-between" style="border-top:4px solid ${color};cursor:pointer;background:#fff;transition:transform 0.2s, box-shadow 0.2s" onclick="openQuizResultDetailModal('${q._id}')">
                  <div>
                    <div class="flex justify-between items-center mb-8 flex-wrap gap-4">
                      <span class="subject-code" style="font-size:11px">${escapeHtml(q.courseTitle || 'Quiz')}</span>
                      <span class="badge badge-success" style="font-size:12.5px;font-weight:700">${at.score} / ${at.maxScore} (${pct}%)</span>
                    </div>
                    <b style="font-size:14.5px;color:var(--text-1);display:block;margin-bottom:6px;line-height:1.3">${escapeHtml(q.title)}</b>
                    <div class="text-xs text-3 mb-10">⏰ ${at.submittedAt ? fmtDate(at.submittedAt) : 'Recently'}</div>
                  </div>
                  <div class="mt-14 flex justify-between items-center" style="border-top:1px solid var(--border);padding-top:10px">
                    <span class="text-xs text-brand font-600">🔍 View Question Breakdown</span>
                    <span class="text-xs text-3">→</span>
                  </div>
                </div>`;
              }).join('')}
            </div>`}
        </div>
      </div>

      ${d.semesters.length === 0 ? emptyState('🎓', 'No published results yet', 'Results will appear here once your teachers publish them.') : d.semesters.map(sem => `
        <div class="card mb-20 anim-up">
          <div class="card-head"><h3>Semester ${sem.semester}</h3>
            <span class="badge badge-brand">GPA: ${sem.gpa}</span></div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Subject</th><th>Code</th><th>Mid</th><th>Final</th><th>Total</th><th>Percentage</th><th>Grade</th><th>GPA</th><th>Status</th></tr></thead>
              <tbody>
                ${sem.courses.map(r => `<tr>
                  <td><b style="font-size:13px">${escapeHtml(r.course.title)}</b></td>
                  <td>${escapeHtml(r.course.code)}</td>
                  <td>${r.components.find(c=>c.name.toLowerCase().includes('mid'))?.marks ?? '—'}/${r.components.find(c=>c.name.toLowerCase().includes('mid'))?.maxMarks ?? ''}</td>
                  <td>${r.components.find(c=>c.name.toLowerCase().includes('final'))?.marks ?? '—'}/${r.components.find(c=>c.name.toLowerCase().includes('final'))?.maxMarks ?? ''}</td>
                  <td><b>${r.totalMarks}/${r.maxMarks}</b></td>
                  <td>${r.percentage}%</td>
                  <td><span class="badge ${gradeBadge(r.grade)}">${r.grade}</span></td>
                  <td>${r.gpa}</td>
                  <td>${r.status === 'published' ? '<span class="badge badge-success">Published</span>' : '<span class="badge badge-gray">Draft</span>'}</td>
                </tr>`).join('')}
              </tbody>
            </table>
          </div>
        </div>`).join('')}`;
    },
  });

  function gradeBadge(g) {
    if (['A+','A','B+'].includes(g)) return 'badge-success';
    if (['B','C+'].includes(g)) return 'badge-info';
    if (['C','D'].includes(g)) return 'badge-warning';
    return 'badge-danger';
  }

  window.openAssignmentResultDetailModal = async function(assId) {
    try {
      const res = await api('GET', `/api/assignments/${assId}`);
      const { assignment, course, teacher, submission } = res.data;
      if (!submission) return;

      const sub = submission;
      const max = assignment.maxMarks;
      const pct = max > 0 ? Math.round((sub.marks / max) * 100) : 0;
      const color = pct >= 70 ? 'var(--success)' : (pct >= 50 ? 'var(--warning)' : 'var(--danger)');
      const files = (sub.files || []);

      Modal.open({
        title: 'Assignment Result Details — ' + escapeHtml(assignment.title),
        size: 'lg',
        body: `
          <div class="mb-16 card pad-sm" style="background:#f8fafc;border-left:4px solid ${color}">
            <div class="flex justify-between items-center mb-8 flex-wrap gap-8">
              <div>
                <span class="subject-code">${escapeHtml(course.code)}</span>
                <b style="font-size:16px;display:block;margin-top:4px">${escapeHtml(assignment.title)}</b>
                <span class="text-xs text-3">Subject: ${escapeHtml(course.title)} · Teacher: ${escapeHtml(teacher?.fullName || '')}</span>
              </div>
              <div class="text-right">
                <span class="badge badge-success" style="font-size:16px;padding:6px 14px;font-weight:700">${sub.marks} / ${max} (${pct}%)</span>
                <div class="text-xs text-3 mt-4">Submitted: ${fmtDateTime(sub.submittedAt)} (v${sub.version ?? 1})</div>
              </div>
            </div>
          </div>

          ${sub.aiDetected ? `
            <div class="mb-16 card pad-sm" style="background:#fef2f2;border:1px solid #fca5a5">
              <b style="color:#dc2626;font-size:13.5px" class="display-block mb-4">🚨 AI-Generated Content Flagged (${Math.round(sub.aiProbability || 85)}% Probability)</b>
              <p class="text-xs text-2 mb-6">Stylometric analysis detected artificial LLM writing patterns in this submission.</p>
              ${(sub.aiDetectionReasons || []).length ? `<ul style="margin:0;padding-left:18px;font-size:12px;color:#991b1b">${sub.aiDetectionReasons.map(r=>`<li>${escapeHtml(r)}</li>`).join('')}</ul>` : ''}
            </div>` : ''}

          <div class="card pad-sm mb-16" style="background:#fff;border:1px solid var(--border)">
            <b class="text-sm display-block mb-8" style="color:var(--brand)">💬 Teacher / AI Feedback &amp; Evaluation</b>
            <div dir="auto" style="white-space:pre-wrap;font-size:13.5px;line-height:1.6;color:var(--text-1)">${escapeHtml(sub.feedback || 'No written feedback provided.')}</div>
          </div>

          ${files.length ? `
            <div class="card pad-sm mb-16" style="background:#fff;border:1px solid var(--border)">
              <b class="text-sm display-block mb-8">📥 Your Submitted Document Attachment</b>
              <div class="flex gap-8" style="flex-wrap:wrap">
                ${files.map((f, idx) => `
                  <a class="btn btn-md btn-primary" href="/api/submissions/${sub._id}/download?index=${idx}" target="_blank" style="display:inline-flex;align-items:center;gap:6px">
                    📥 <b>Download ${escapeHtml(f.name || 'Submission File')}</b>
                  </a>
                `).join('')}
              </div>
            </div>` : ''}
        `,
        footer: `<button class="btn btn-primary" data-mclose>Close</button>`,
      });
    } catch (e) {
      Toast.show('Error', e.message, 'error');
    }
  };

  window.openQuizResultDetailModal = async function(quizId) {
    try {
      const res = await api('GET', `/api/quizzes/${quizId}`);
      const quiz = res.data;
      const at = quiz.attempt;
      if (!at) return;

      const pct = Math.round(at.percentage || 0);
      const breakdown = at.breakdown || [];
      const questions = quiz.questions || [];

      Modal.open({
        title: 'Quiz Result & Attempt Breakdown — ' + escapeHtml(quiz.title),
        size: 'lg',
        body: `
          <div class="mb-16 card pad-sm" style="background:#f8fafc;border-left:4px solid var(--brand)">
            <div class="flex justify-between items-center mb-8 flex-wrap gap-8">
              <div>
                <b style="font-size:16px;display:block">${escapeHtml(quiz.title)}</b>
                <span class="text-xs text-3">Subject: ${escapeHtml(quiz.courseTitle || '')} · Completed ${at.submittedAt ? fmtDateTime(at.submittedAt) : 'Recently'}</span>
              </div>
              <span class="badge badge-success" style="font-size:16px;padding:6px 14px;font-weight:700">${at.score} / ${at.maxScore} (${pct}%)</span>
            </div>
          </div>

          <div class="flex flex-col gap-12" style="max-height:480px;overflow-y:auto;padding-right:4px">
            ${(breakdown.length ? breakdown : questions).map((item, idx) => {
              const isBreakdown = !!breakdown.length;
              const qText = isBreakdown ? (item.questionText || item.question || `Question ${idx + 1}`) : (item.question || item.text || '');
              const pointsMax = isBreakdown ? (item.marks || 1) : (item.points || 1);
              const pointsAwarded = isBreakdown ? (item.awarded ?? 0) : 0;
              const borderCol = pointsAwarded >= pointsMax ? 'var(--success)' : (pointsAwarded > 0 ? 'var(--warning)' : 'var(--danger)');
              const given = isBreakdown ? item.given : null;

              return `
                <div class="card pad-sm" style="border-left:4px solid ${borderCol};background:#fff">
                  <div class="flex justify-between items-center mb-6 gap-8">
                    <b class="text-sm">Q${idx + 1}. ${escapeHtml(qText)}</b>
                    <span class="badge ${pointsAwarded >= pointsMax ? 'badge-success' : 'badge-warning'}" style="font-weight:700">${pointsAwarded} / ${pointsMax} pts</span>
                  </div>
                  <div class="text-xs text-2 mb-6 p-8" style="background:#f8fafc;border-radius:6px;border:1px solid var(--border)">
                    <b>Your Response:</b> ${given != null ? escapeHtml(typeof given === 'object' ? JSON.stringify(given) : String(given)) : '<i>No answer recorded</i>'}
                  </div>
                  ${item.aiFeedback ? `<div class="text-xs p-6 mb-6" style="background:#f0f7ff;border:1px solid #bae6fd;border-radius:6px;color:#0369a1">🤖 <b>AI Feedback:</b> ${escapeHtml(item.aiFeedback)}</div>` : ''}
                  ${item.teacherFeedback ? `<div class="text-xs p-6" style="background:#fff7ed;border:1px solid #ffedd5;border-radius:6px;color:#c2410c">💬 <b>Teacher Comment:</b> ${escapeHtml(item.teacherFeedback)}</div>` : ''}
                </div>
              `;
            }).join('')}
          </div>
        `,
        footer: `<button class="btn btn-primary" data-mclose>Close</button>`,
      });
    } catch (e) {
      Toast.show('Error', e.message, 'error');
    }
  };

  /* ================= ATTENDANCE ================= */
  App.route('attendance', {
    title: 'Attendance',
    async render() {
      const res = await api('GET', '/api/attendance/my');
      const d = res.data;
      const overall = Math.round(d.overall);
      const attColor = overall >= 70 ? 'var(--success)' : (overall >= 55 ? 'var(--warning)' : 'var(--danger)');
      const statusBadge = { present: '<span class="badge badge-success">Present</span>', absent: '<span class="badge badge-danger">Absent</span>', leave: '<span class="badge badge-warning">Leave</span>' };
      return `
      <div class="page-head"><div><h1>Attendance</h1><p>Your attendance record across all subjects</p></div></div>
      <div class="grid grid-3 mb-20">
        <div class="card" style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px">
          ${UI.ring(overall, { color: attColor })}
          <b class="mt-16">Overall Attendance</b>
          <span class="text-3 text-sm">Sessions attended: ${d.history.length} of ${d.totalSessions}</span>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Subject-wise Attendance</h3></div>
          <div>${d.subjectWise.map(s => {
            const p = s.percentage ?? 0;
            const cls = p >= 70 ? '' : (p >= 55 ? 'warn' : 'crit');
            const color = p >= 70 ? 'var(--success)' : (p >= 55 ? 'var(--warning)' : 'var(--danger)');
            return `<div style="margin-bottom:14px">
              <div class="flex justify-between mb-8"><b style="font-size:13px">${escapeHtml(s.title)}</b>
                <div class="flex gap-8 items-center"><span class="text-sm" style="font-weight:800;color:${color}">${s.percentage === null ? '—' : p + '%'}</span>
                <button class="btn btn-sm btn-ghost" onclick="requestLeave('${s.courseId}','${escapeHtml(s.title).replace(/'/g,"\\'")}')">Request Leave</button></div></div>
              <div class="progress ${cls}"><div style="width:${p}%"></div></div>
            </div>`;
          }).join('') || '<p class="text-3 text-sm">No attendance data yet.</p>'}</div>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Recent Attendance History</h3></div>
          <div class="table-wrap">
            <table class="table"><thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Status</th></tr></thead>
            <tbody>${d.history.slice(0, 20).map(h => `<tr><td>${escapeHtml(h.date)}</td><td>${escapeHtml(h.course)}</td><td class="text-sm text-2">${escapeHtml(h.sessionTitle || '—')}</td><td>${statusBadge[h.status] || '—'}</td></tr>`).join('') || UI.rowEmpty(4, 'No attendance records yet.')}</tbody></table>
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h3>🌴 Leave Requests</h3></div>
          ${d.leaves.map(l => `
            <div class="activity-item"><div class="activity-dot ic-warning">🌴</div>
              <div style="flex:1"><b style="font-size:13px">${escapeHtml(l.date)}</b><p class="line-clamp-1">${escapeHtml(l.reason)}</p>
              <span class="badge ${l.status === 'approved' ? 'badge-success' : l.status === 'rejected' ? 'badge-danger' : 'badge-warning'}">${l.status}</span></div></div>`).join('') || emptyState('🌴', 'No leave requests', 'You have not requested any leave.')}
        </div>
      </div>`;
    },
  });

  async function requestLeave(courseId, title) {
    Modal.open({
      title: 'Request Leave — ' + title,
      size: 'sm',
      body: `<div class="field"><label>Date</label><input class="input" type="date" id="lvDate" value="${new Date().toISOString().slice(0,10)}"></div>
      <div class="field"><label>Reason</label><textarea class="textarea" id="lvReason" placeholder="Explain why you need leave for this class"></textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="lvSubmit">Submit Request</button>`,
    });
    const ov = Modal.current;
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    ov.querySelector('#lvSubmit').onclick = async () => {
      try {
        await api('POST', `/api/courses/${courseId}/leave`, { date: ov.querySelector('#lvDate').value, reason: ov.querySelector('#lvReason').value });
        Toast.show('Request sent', 'Your leave request has been submitted to your teacher.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  /* ================= CHAT ================= */
  /* ================= CHAT / MESSAGES ================= */
  let currentActiveStudentConv = null;
  const renderStudentMessages = {
    title: 'Messages',
    async render(params) {
      const [convRes, contactsRes] = await Promise.all([
        api('GET', '/api/chat'),
        api('GET', '/api/chat/contacts'),
      ]);
      const convs = convRes.data || [];
      const contacts = contactsRes.data || [];
      let openData = null;
      if (params && params.id) {
        try {
          const open = await api('GET', `/api/chat/users/${params.id}`);
          openData = open.data;
        } catch (e) {
          Toast.show('Error', e.message, 'error');
        }
      }
      currentActiveStudentConv = openData ? { chat: openData.chat, partner: openData.partner, messages: openData.messages } : null;
      return renderChatLayout(convs, contacts, openData, params ? params.id : null);
    },
    after(mount, params) {
      if (currentActiveStudentConv) {
        wireChat(currentActiveStudentConv);
      }
    }
  };
  App.route('chat', renderStudentMessages);
  App.route('messages', renderStudentMessages);

  function chatContactHtml(c, active) {
    return `<div class="chat-contact ${active ? 'active' : ''}" onclick="App.navigate('messages',{id:'${c.partner?.id}'})">
      ${avatarHtml(c.partner?.fullName, c.partner?.avatar, 'md')}
      <div class="cc-body"><b>${escapeHtml(c.partner?.fullName || '')}</b>
      <p>${c.lastMessage ? escapeHtml(String(c.lastMessage).slice(0, 40)) : 'Say hello 👋'}</p></div>
      <div class="cc-time">${timeAgo(c.lastMessageAt)}${c.unread ? `<span class="badge badge-brand" style="margin-top:4px">${c.unread}</span>` : ''}</div>
    </div>`;
  }

  function renderChatLayout(convs, contacts, open, activePartnerId) {
    const activeConv = open ? { chat: open.chat, partner: open.partner, messages: open.messages } : null;
    let side = '';
    const activeConvs = convs.filter(c => c.lastMessage);
    const noConvContacts = contacts.filter(c => !convs.find(x => x.partner?.id === c.id));
    if (activeConvs.length) side += `<div class="side-section" style="margin-top:10px">Recent</div>` + activeConvs.map(c => chatContactHtml(c, activePartnerId === c.partner?.id)).join('');
    if (noConvContacts.length) side += `<div class="side-section" style="margin-top:14px">Your Teachers</div>` + noConvContacts.map(c => `<div class="chat-contact ${activePartnerId === c.id ? 'active':''}" onclick="App.navigate('messages',{id:'${c.id}'})">${avatarHtml(c.fullName, c.avatar, 'md')}<div class="cc-body"><b>${escapeHtml(c.fullName)}</b><p>Start a conversation</p></div></div>`).join('');

    setTimeout(() => {
      if (activeConv) wireChat(activeConv);
    }, 0);

    return `
      <div class="chat-layout ${open ? 'show-chat' : ''}" style="margin-top:8px">
        <div class="chat-side">
          <div style="padding:14px 14px 6px"><b style="font-size:15px">Messages</b></div>
          <div class="chat-contacts">${side || emptyState('💬', 'No conversations', 'Message a teacher to get started.')}</div>
        </div>
        <div class="chat-main">
          ${activeConv ? `
            <div class="chat-head">
              <button class="btn btn-sm btn-ghost" onclick="App.navigate('messages')" style="display:none" id="chatBack">←</button>
              ${avatarHtml(activeConv.partner.fullName, activeConv.partner.avatar, 'md')}
              <div style="min-width:0"><b>${escapeHtml(activeConv.partner.fullName)}</b><div class="text-xs text-3">${escapeHtml(activeConv.partner.designation || (activeConv.partner.role === 'student' ? 'Student' : 'Teacher'))}</div></div>
            </div>
            <div class="chat-body" id="chatBody">
              ${activeConv.messages.map(m => msgHtml(m, activeConv.partner)).join('') || emptyState('💬', 'Say hello 👋', 'Start the conversation with ' + escapeHtml(activeConv.partner.fullName) + '.')}
            </div>
            <div class="chat-input">
              <textarea id="chatText" placeholder="Type a message…" rows="1"></textarea>
              <button class="btn btn-primary" id="chatSend" style="height:44px">➤</button>
            </div>` : `
            <div style="flex:1;display:grid;place-items:center">
              ${emptyState('💬', 'Select a conversation', 'Choose a teacher from the list to start chatting.')}
            </div>`}
        </div>
      </div>`;
  }

  /* ================= STUDENT AI COPILOT ================= */
  App.route('copilot', {
    title: 'Student AI Copilot',
    async render() {
      const suggs = [
        'What is my overall attendance percentage?',
        'Show my upcoming assignment deadlines',
        'What is my published GPA & results breakdown?',
        'What is my class timetable for today?',
        'Which subjects am I currently enrolled in?',
        'Am I at risk of low attendance in any subject?',
      ];
      return `
      <div class="page-head">
        <div>
          <h1>Student AI Copilot</h1>
          <p>Instant academic insights into your attendance, assignments, grades, and schedule</p>
        </div>
        <button class="btn btn-ghost btn-sm" id="cClearHist">🗑️ Clear Chat History</button>
      </div>

      <div class="ai-wrap">
        <div class="ai-chat">
          <div class="ai-head" style="background:linear-gradient(135deg, var(--brand), #4f46e5);color:#fff;border-radius:12px 12px 0 0;padding:14px 18px">
            <div class="ai-avatar" style="background:rgba(255,255,255,0.2);color:#fff">🎓</div>
            <div>
              <b style="font-size:16px;color:#fff">PAI Class Student AI Copilot</b>
              <div class="text-xs" style="color:rgba(255,255,255,0.85)">● Online — Scoped to your academic records</div>
            </div>
          </div>

          <div class="ai-body" id="cBody">
            <div class="ai-msg bot">Hello ${escapeHtml((App.user()?.fullName || '').split(' ')[0])}! 👋 I'm your Student AI Copilot. Ask me about your subjects, attendance status, assignment deadlines, published results, or class timetable.</div>
          </div>

          <div class="ai-sugg" id="cSugg">${suggs.slice(0, 3).map(s => `<button class="pill" onclick="askCopilot('${s.replace(/'/g, "\\'")}')">${s}</button>`).join('')}</div>

          <div class="ai-input">
            <input id="cInput" placeholder="Ask your Student Copilot anything…" autocomplete="off">
            <button class="btn btn-primary" id="cSend">Send</button>
          </div>
        </div>

        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>💡 Suggested Queries</h3></div>
            ${suggs.slice(3).map(s => `<button class="sugg-chip w-full" onclick="askCopilot('${s.replace(/'/g, "\\'")}')">📌 <span>${s}</span></button>`).join('<div class="mt-8"></div>')}
          </div>
          <div class="card">
            <div class="card-head"><h3>🛡️ Academic Safeguards</h3></div>
            <p class="text-sm text-2">This copilot accesses only your personal enrolled subjects, attendance, and grades. Administrative actions remain restricted to teachers.</p>
          </div>
        </div>
      </div>`;
    },
    after() { wireStudentCopilot(); },
  });

  async function wireStudentCopilot() {
    const body = document.getElementById('cBody');
    const input = document.getElementById('cInput');
    const send = document.getElementById('cSend');
    const clearBtn = document.getElementById('cClearHist');
    const scroll = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });

    try {
      const hist = await api('GET', '/api/copilot/history');
      if (hist.data && hist.data.length) {
        hist.data.forEach(m => {
          const cls = m.role === 'user' ? 'user' : 'bot';
          body.insertAdjacentHTML('beforeend', `<div class="ai-msg ${cls}">${escapeHtml(m.content).replace(/\n/g, '<br>')}</div>`);
        });
        scroll();
      }
    } catch (e) {}

    async function sendMsg() {
      const val = input.value.trim();
      if (!val) return;
      input.value = '';
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg user">${escapeHtml(val)}</div>`);
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot typing-msg"><div class="typing"><i></i><i></i><i></i></div></div>`);
      scroll();

      try {
        const res = await api('POST', '/api/student/copilot', { message: val });
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">${escapeHtml(res.data.answer || res.data.message || 'Done').replace(/\n/g, '<br>')}</div>`);
        scroll();
      } catch (e) {
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">⚠️ ${escapeHtml(e.message || 'Error occurred.')}</div>`);
        scroll();
      }
    }

    send.onclick = sendMsg;
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') sendMsg(); });
    if (clearBtn) {
      clearBtn.onclick = async () => {
        if (!await confirmDialog({ title: 'Clear history?', message: 'Delete all chat history with Copilot?', confirmText: 'Clear' })) return;
        try {
          await api('DELETE', '/api/copilot/history');
          Toast.show('Cleared', 'History cleared.', 'success');
          App.renderRoute();
        } catch (e) { Toast.show('Error', e.message, 'error'); }
      };
    }
  }

  window.askCopilot = (q) => {
    const i = document.getElementById('cInput');
    if (i) {
      i.value = q;
      setTimeout(() => {
        const send = document.getElementById('cSend');
        if (send) send.click();
      }, 50);
    }
  };

  function msgHtml(m, partner) {
    const files = (m.files || []).map(f => `<a class="msg-file" href="${f.url}" target="_blank">${fileIcon(f.name)} ${escapeHtml(f.name)}</a>`).join('');
    return `<div class="msg ${m.me ? 'me' : 'them'}">
      <div class="bubble">${escapeHtml(m.text)}${files}</div>
      <div class="meta"><span>${timeAgo(m.createdAt)}</span>${m.me ? '<span>' + (m.readBy && m.readBy.length > 1 ? '✓✓ read' : '✓ sent') + '</span>' : ''}</div>
    </div>`;
  }

  let chatPoll = null;
  async function wireChat(conv) {
    const body = document.getElementById('chatBody');
    const text = document.getElementById('chatText');
    const send = document.getElementById('chatSend');
    const scrollBottom = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });
    scrollBottom();

    async function sendMsg() {
      const val = text.value.trim();
      if (!val) return;
      text.value = '';
      try {
        await api('POST', `/api/chat/${conv.chat._id}/send`, { text: val });
        const msgs = await api('GET', `/api/chat/${conv.chat._id}/messages`);
        body.innerHTML = msgs.data.map(m => msgHtml(m, conv.partner)).join('');
        scrollBottom();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    }
    send.onclick = sendMsg;
    text.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMsg(); } });
    text.addEventListener('input', () => { text.style.height = 'auto'; text.style.height = Math.min(110, text.scrollHeight) + 'px'; });

    if (chatPoll) clearInterval(chatPoll);
    chatPoll = setInterval(async () => {
      try {
        const msgs = await api('GET', `/api/chat/${conv.chat._id}/messages`);
        body.innerHTML = msgs.data.map(m => msgHtml(m, conv.partner)).join('');
        scrollBottom();
      } catch (e) {}
    }, 3000);
  }

  function wireChatActive() {}

  /* ================= AI ASSISTANT ================= */
  App.route('assistant', {
    title: 'P-Ai Classroom',
    async render() {
      const suggs = [
        'What is my attendance?', 'What assignments are due?', 'What is my timetable?',
        'What is my CGPA?', 'How do I submit an assignment?', 'What is the 70% attendance rule?',
        'What courses am I enrolled in?', 'How can I contact my teacher?',
      ];
      return `
      <div class="page-head"><div><h1>P-Ai Classroom</h1><p>Ask anything about courses, studies, attendance and university life</p></div></div>
      <div class="ai-wrap">
        <div class="ai-chat">
          <div class="ai-head">
            <div class="ai-avatar">🤖</div>
            <div><b style="font-size:15px">PTUT P-Ai Classroom</b><div class="text-xs" style="color:var(--success)">● Online — ready to help</div></div>
          </div>
          <div class="ai-body" id="aiBody">
            <div class="ai-msg bot">Hello ${escapeHtml((App.user()?.fullName || '').split(' ')[0])}! 👋 I'm your P-Ai Classroom AI assistant. Ask me about your attendance, assignments, timetable, results, university policies, or how to use the LMS. If I can't help, I'll automatically open a support ticket for you.</div>
          </div>
          <div class="ai-sugg" id="aiSugg">${suggs.slice(0, 4).map(s => `<button class="pill" onclick="askAI('${s.replace(/'/g, "\\'")}')">${s}</button>`).join('')}</div>
          <div class="ai-input">
            <input id="aiInput" placeholder="Ask me anything…" autocomplete="off">
            <button class="btn btn-primary" id="aiSend">Send</button>
          </div>
        </div>
        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>Quick Help</h3></div>
            ${suggs.slice(4).map(s => `<button class="sugg-chip w-full" onclick="askAI('${s.replace(/'/g, "\\'")}')">💡 <span>${s}</span></button>`).join('<div class="mt-8"></div>')}
          </div>
          <div class="card">
            <div class="card-head"><h3>How it works</h3></div>
            <p class="text-sm text-2">I answer from the PTUT knowledge base and your live records. If I can't solve your issue, I automatically create a support ticket forwarded to the relevant teacher.</p>
          </div>
        </div>
      </div>`;
    },
    after() { wireAI(); },
  });

  async function wireAI() {
    const body = document.getElementById('aiBody');
    const input = document.getElementById('aiInput');
    const send = document.getElementById('aiSend');
    const scroll = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });

    async function sendMsg() {
      const val = input.value.trim();
      if (!val) return;
      input.value = '';
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg user">${escapeHtml(val)}</div>`);
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot typing-msg"><div class="typing"><i></i><i></i><i></i></div></div>`);
      scroll();
      try {
        const res = await api('POST', '/api/ai/chat', { message: val });
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">${escapeHtml(res.data.message).replace(/\n/g, '<br>')}</div>`);
        if (res.data.type === 'ticket') {
          Toast.show('Support ticket created', 'Our team will get back to you soon.', 'info');
        }
        scroll();
      } catch (e) {
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">⚠️ Sorry, something went wrong. Please try again.</div>`);
        scroll();
      }
    }
    send.onclick = sendMsg;
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') sendMsg(); });
  }
  window.askAI = (q) => { const i = document.getElementById('aiInput'); if (i) { i.value = q; wireAI && setTimeout(()=>{ const send = document.getElementById('aiSend'); if (send) send.click(); }, 50); } };

  /* ================= TICKETS ================= */
  App.route('tickets', {
    title: 'Support Tickets',
    async render() {
      const res = await api('GET', '/api/tickets');
      const tickets = res.data;
      return `
      <div class="page-head"><div><h1>Support Tickets</h1><p>Track your requests and AI-generated tickets</p></div>
      <button class="btn btn-primary" onclick="openTicketModal()">+ New Ticket</button></div>
      <div class="card">
        ${tickets.length === 0 ? emptyState('🎫', 'No tickets', 'You have no support tickets. Click "+ New Ticket" above to submit a support or administrative request.') : `
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Ticket</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned To</th><th>Created</th><th></th></tr></thead>
          <tbody>${tickets.map(t => `<tr>
            <td><b style="font-size:13px">${escapeHtml(t.title)}</b><small class="text-3" style="display:block;max-width:320px" class="line-clamp-1">${escapeHtml(t.description)}</small></td>
            <td><span class="badge badge-gray">${escapeHtml(t.category)}</span></td>
            <td><span class="badge ${t.priority === 'urgent' ? 'badge-danger' : t.priority === 'high' ? 'badge-warning' : t.priority === 'medium' ? 'badge-info' : 'badge-gray'}">${t.priority}</span></td>
            <td><span class="badge ${ticketBadge(t.status)}">${t.status.replace('_',' ')}</span></td>
            <td class="text-sm text-2">${t.assignee ? escapeHtml(t.assignee.fullName) : '—'}</td>
            <td class="text-sm text-3">${timeAgo(t.createdAt)}</td>
            <td><button class="btn btn-sm btn-ghost" onclick="openTicketDetail('${t._id}')">Open</button></td>
          </tr>`).join('')}</tbody></table>
        </div>`}
      </div>`;
    },
  });

  function ticketBadge(s) {
    return { open: 'badge-info', assigned: 'badge-brand', in_progress: 'badge-warning', resolved: 'badge-success', closed: 'badge-gray' }[s] || 'badge-gray';
  }

  function openTicketModal() {
    Modal.open({
      title: 'New Support Ticket',
      body: `<div class="field"><label>Category</label><select class="select" id="tCat">
        <option value="general">General</option><option value="technical">Technical Issue</option>
        <option value="academic">Academic</option><option value="assignment">Assignment</option>
        <option value="attendance">Attendance</option><option value="account">Account / Login</option><option value="other">Other</option></select></div>
      <div class="field"><label>Subject</label><input class="input" id="tTitle" placeholder="Brief summary of your issue"></div>
      <div class="field"><label>Priority</label><select class="select" id="tPriority"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
      <div class="field"><label>Description</label><textarea class="textarea" id="tDesc" placeholder="Describe your issue in detail (at least 10 characters)"></textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="tSubmit">Create Ticket</button>`,
    });
    const ov = Modal.current;
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    ov.querySelector('#tSubmit').onclick = async () => {
      try {
        await api('POST', '/api/tickets', {
          category: ov.querySelector('#tCat').value,
          title: ov.querySelector('#tTitle').value,
          priority: ov.querySelector('#tPriority').value,
          description: ov.querySelector('#tDesc').value,
        });
        Toast.show('Ticket created', 'Our support team will assist you soon.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function openTicketDetail(id) {
    const res = await api('GET', `/api/tickets/${id}`);
    const t = res.data;
    Modal.open({
      title: t.title,
      size: 'lg',
      body: `
        <div class="flex gap-8 mb-16" style="flex-wrap:wrap">
          <span class="badge badge-gray">${escapeHtml(t.category)}</span>
          <span class="badge ${ticketBadge(t.status)}">${t.status.replace('_',' ')}</span>
          <span class="badge ${t.priority === 'urgent' ? 'badge-danger' : 'badge-warning'}">${t.priority}</span>
          ${t.source === 'ai' ? '<span class="badge badge-brand">🤖 AI generated</span>' : ''}
        </div>
        <p class="text-sm text-2 mb-16">${escapeHtml(t.description)}</p>
        <div class="divider"></div>
        <h3 style="font-size:14px;font-weight:800;margin-bottom:10px">Conversation</h3>
        <div class="chat-body" style="max-height:260px;min-height:120px;border:1px solid var(--card-border);border-radius:14px;margin-bottom:14px;padding:14px" id="tMsgs">
          ${(t.messages || []).map(m => `<div class="activity-item"><span class="text-xs" style="color:var(--brand);font-weight:700">${escapeHtml(m.role)}:</span><p>${escapeHtml(m.message)}</p><small>${timeAgo(m.createdAt)}</small></div>`).join('') || emptyState('💬', 'No replies yet', 'Our team will respond soon.')}
        </div>
        <div class="flex gap-8">
          <input class="input" id="tReply" placeholder="Write a reply…">
          <button class="btn btn-primary" id="tReplyBtn">Send</button>
        </div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Close</button>`,
    });
    const ov = Modal.current;
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    ov.querySelector('#tReplyBtn').onclick = async () => {
      const val = ov.querySelector('#tReply').value.trim();
      if (!val) return;
      try {
        await api('POST', `/api/tickets/${id}/reply`, { message: val });
        Toast.show('Reply sent', 'Your reply was added to the ticket.', 'success');
        Modal.close();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  /* ================= PROFILE ================= */
  App.route('profile', {
    title: 'My Profile',
    async render() {
      const me = App.user();
      return `
      <div class="page-head"><div><h1>My Profile</h1><p>Manage your account and preferences</p></div></div>
      <div class="grid grid-3">
        <div class="card">
          <div style="display:flex;flex-direction:column;align-items:center;padding:10px 0">
            ${avatarHtml(me.fullName, me.avatar, 'xl')}
            <b class="mt-12" style="font-size:17px">${escapeHtml(me.fullName)}</b>
            <span class="badge badge-brand mt-8">${me.role}</span>
            <button class="btn btn-sm btn-outline mt-16" onclick="changeAvatar()">📷 Change Photo</button>
            <input type="file" id="avatarInput" accept="image/*" class="hide">
          </div>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Personal Information</h3></div>
          <div class="form-grid">
            <div class="field"><label>Full Name</label><input class="input" id="pName" value="${escapeHtml(me.fullName)}"></div>
            <div class="field"><label>Email</label><input class="input" value="${escapeHtml(me.email)}" disabled></div>
            <div class="field"><label>Phone</label><input class="input" id="pPhone" value="${escapeHtml(me.phone || '')}"></div>
            <div class="field"><label>Address</label><input class="input" id="pAddress" value="${escapeHtml(me.address || '')}"></div>
            <div class="field"><label>Semester</label><input class="input" id="pSemester" type="number" value="${me.semester || 1}"></div>
            <div class="field"><label>Gender</label><select class="select" id="pGender"><option value="">Select</option><option value="Male" ${me.gender === 'Male' ? 'selected' : ''}>Male</option><option value="Female" ${me.gender === 'Female' ? 'selected' : ''}>Female</option><option value="Other" ${me.gender === 'Other' ? 'selected' : ''}>Other</option></select></div>
            <div class="field"><label>Guardian Name</label><input class="input" id="pGuardianName" value="${escapeHtml(me.guardian?.name || '')}"></div>
            <div class="field"><label>Guardian Phone</label><input class="input" id="pGuardianPhone" value="${escapeHtml(me.guardian?.phone || '')}"></div>
          </div>
          <button class="btn btn-primary" id="pSave">Save Changes</button>
        </div>
        <div class="card" style="grid-column:span 3">
          <div class="card-head"><h3>🔒 Security</h3></div>
          <div class="form-grid">
            <div class="field"><label>Current Password</label><input class="input" type="password" id="cpOld"></div>
            <div class="field"></div>
            <div class="field"><label>New Password</label><input class="input" type="password" id="cpNew" placeholder="Min 8 characters"></div>
            <div class="field"><label>Confirm New Password</label><input class="input" type="password" id="cpNew2"></div>
          </div>
          <button class="btn btn-outline" id="cpSave">Change Password</button>
        </div>
      </div>`;
    },
    after() {
      const me = App.user();
      document.getElementById('pSave').onclick = async () => {
        try {
          await api('PUT', '/api/profile', {
            fullName: document.getElementById('pName').value,
            phone: document.getElementById('pPhone').value,
            address: document.getElementById('pAddress').value,
            semester: document.getElementById('pSemester').value,
            gender: document.getElementById('pGender').value,
            guardianName: document.getElementById('pGuardianName').value,
            guardianPhone: document.getElementById('pGuardianPhone').value,
          });
          Toast.show('Profile updated', 'Your changes have been saved.', 'success');
          await App.loadMe();
        } catch (e) { Toast.show('Error', e.message, 'error'); }
      };
      document.getElementById('cpSave').onclick = async () => {
        const old = document.getElementById('cpOld').value;
        const n1 = document.getElementById('cpNew').value;
        const n2 = document.getElementById('cpNew2').value;
        if (n1 !== n2) { Toast.show('Error', 'New passwords do not match.', 'error'); return; }
        try {
          await api('POST', '/api/auth/change-password', { current_password: old, new_password: n1, new_password_confirmation: n2 });
          Toast.show('Password changed', 'Your password has been updated.', 'success');
          document.getElementById('cpOld').value = document.getElementById('cpNew').value = document.getElementById('cpNew2').value = '';
        } catch (e) { Toast.show('Error', e.message, 'error'); }
      };
    },
  });

  function changeAvatar() {
    const input = document.getElementById('avatarInput');
    input.onchange = async () => {
      if (!input.files[0]) return;
      const fd = new FormData();
      fd.append('avatar', input.files[0]);
      try {
        const res = await api('POST', '/api/profile/avatar', fd);
        Toast.show('Photo updated', 'Your profile picture has been changed.', 'success');
        await App.loadMe();
        App.renderRoute();
        Shell.renderShell && Shell.renderShell(shellConfig());
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
    input.click();
  }
  function shellConfig() {
    return { title: 'Student Dashboard', nav: [
      { label: 'Main', items: [
        { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
        { route: 'subjects', label: 'My Subjects', icon: 'subjects' },
        { route: 'assignments', label: 'Assignments', icon: 'assignments' },
        { route: 'quizzes', label: 'Quizzes', icon: 'assignments', badge: 'AI' },
        { route: 'results', label: 'Results & GPA', icon: 'results' },
        { route: 'attendance', label: 'Attendance', icon: 'attendance' },
      ]},
      { label: 'Communication', items: [
        { route: 'chat', label: 'Messages', icon: 'chat' },
        { route: 'assistant', label: 'P-Ai Classroom', icon: 'assistant', badge: 'AI' },
        { route: 'tickets', label: 'Support Tickets', icon: 'tickets' },
      ]},
      { label: 'Account', items: [ { route: 'profile', label: 'Profile', icon: 'profile' } ]},
    ]};
  }

  window.initApp = initApp;
  window.openAssignmentModal = openAssignmentModal;
  window.requestLeave = requestLeave;
})();

/* ============================================================
   PTUT LMS — Admin Portal
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, skeleton, emptyState, timeAgo, fmtDate, fmtDateTime, avatarHtml, escapeHtml, fileIcon, initials } = App;

  function setTitle(t) { Shell.updateTopbarTitle(t); }

  async function initApp() {
    const me = App.user();
    await Shell.renderShell({
      title: 'Admin Dashboard',
      nav: [
        { label: 'Main', items: [
          { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
          { route: 'departments', label: 'Departments', icon: 'departments' },
          { route: 'programs', label: 'Programs', icon: 'reports' },
          { route: 'courses', label: 'Courses', icon: 'courses' },
        ]},
        { label: 'People', items: [
          { route: 'students', label: 'Students', icon: 'students' },
          { route: 'teachers', label: 'Teachers', icon: 'teachers' },
        ]},
        { label: 'Operations', items: [
          { route: 'ai', label: 'AI Assistant', icon: 'ticket' },
          { route: 'announcements', label: 'Announcements', icon: 'announcements' },
          { route: 'settings', label: 'Settings', icon: 'settings' },
        ]},
        { label: 'Account', items: [
          { route: 'profile', label: 'Profile', icon: 'profile' },
        ]},
      ],
    });
    Shell.startPolling();
    setTitle('Admin Dashboard');
  }

  /* ================= DASHBOARD ================= */
  App.route('dashboard', {
    title: 'Admin Dashboard',
    async render() {
      const res = await api('GET', '/api/dashboard');
      const d = res.data;
      const trendHtml = multiBarChart(
        [
          { label: 'Logins', color: 'var(--brand)', key: 'logins' },
          { label: 'Submissions', color: 'var(--success)', key: 'submissions' },
          { label: 'Attendance', color: 'var(--warning)', key: 'attendance' },
        ],
        d.trend.map(t => t.date),
        d.trend,
        { height: 160 },
      );
      const deptHtml = (d.departmentStats || []).map(s => `
        <div class="card stat-card anim-up">
          <div class="stat-top"><span class="stat-label">${escapeHtml(s.name)}</span><span class="stat-ic ic-brand">🏛️</span></div>
          <div class="flex gap-16 mt-8" style="flex-wrap:wrap">
            <div><b style="font-size:20px">${s.students}</b><div class="text-xs text-3">Students</div></div>
            <div><b style="font-size:20px">${s.teachers}</b><div class="text-xs text-3">Teachers</div></div>
            <div><b style="font-size:20px">${s.courses}</b><div class="text-xs text-3">Courses</div></div>
          </div>
        </div>`).join('');

      const usersHtml = (d.recentUsers || []).map(u => `
        <div class="activity-item">${avatarHtml(u.profile?.fullName, u.profile?.avatar, 'sm')}
          <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(u.profile?.fullName || 'User')}</b>
          <div class="text-xs text-3">${escapeHtml(u.role)}${u.email ? ' · ' + escapeHtml(u.email) : ''}</div></div>
          <small class="text-3">${timeAgo(u.createdAt)}</small></div>`).join('') || emptyState('👤', 'No recent users', 'New users will appear here.');

      const activityHtml = (d.recentActivity || []).map(a => `
        <div class="activity-item"><div class="activity-dot ic-gray">·</div>
          <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(a.action)}</b><small class="text-3">${timeAgo(a.createdAt)}</small></div></div>`).join('') || emptyState('·', 'No recent activity', 'System actions will appear here.');

      return `
      <div class="welcome-banner anim-up">
        <h1>Admin Control Center 🛡️</h1>
        <p>PTUT LMS — ${escapeHtml((window.PTUT||{}).university || '')} · ${escapeHtml(d.attendanceSessions)} attendance sessions recorded</p>
        <div class="wb-actions">
          <button class="btn" onclick="App.navigate('students')">🧑‍🎓 Manage Students</button>
          <button class="btn ghost-w" onclick="App.navigate('courses')">📚 Manage Courses</button>
        </div>
      </div>

      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '🧑‍🎓', label: 'Students', value: d.students, icClass: 'ic-gradient', trend: d.departments + ' departments', trendType: 'info' })}
        ${UI.statCard({ icon: '👩‍🏫', label: 'Teachers', value: d.teachers, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📚', label: 'Courses', value: d.courses, icClass: 'ic-brand' })}
        ${UI.statCard({ icon: '🤖', label: 'AI Chat', value: 'Active', icClass: 'ic-info' })}
      </div>

      <div class="grid grid-3">
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>📈 Activity (last 14 days)</h3></div>
          ${trendHtml}
        </div>
        <div class="card">
          <div class="card-head"><h3>⚡ Quick Stats</h3></div>
          <div class="flex justify-between mb-12"><span class="text-sm text-2">Programs</span><b>${d.programs}</b></div>
          <div class="flex justify-between mb-12"><span class="text-sm text-2">Assignments</span><b>${d.assignments}</b></div>
          <div class="flex justify-between mb-12"><span class="text-sm text-2">Attendance sessions</span><b>${d.attendanceSessions}</b></div>
          <div class="flex justify-between mb-12"><span class="text-sm text-2">Submitted sessions</span><b>${d.submittedAttendance}</b></div>
          <div class="flex justify-between"><span class="text-sm text-2">AI Status</span><b style="color:var(--success)">Online</b></div>
        </div>
        <div class="card" style="grid-column:span 3">
          <div class="card-head"><h3>🏛️ Department Distribution</h3></div>
          <div class="grid grid-3">${deptHtml}</div>
        </div>
        <div class="card">
          <div class="card-head"><h3>👤 Recent Users</h3></div>
          ${usersHtml}
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>🕐 System Activity</h3></div>
          ${activityHtml}
        </div>
      </div>`;
    },
  });

  function multiBarChart(series, labels, rows, { height = 160 } = {}) {
    const max = Math.max(1, ...rows.flatMap(r => series.map(s => r[s.key] || 0)));
    let html = `<div class="text-xs text-3 flex gap-16 mb-8" style="flex-wrap:wrap">${series.map(s => `<span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:${s.color};margin-right:6px"></span>${s.label}</span>`).join('')}</div>`;
    html += `<div class="flex items-end gap-4" style="height:${height}px;align-items:flex-end">`;
    rows.forEach(r => {
      html += `<div style="flex:1;display:flex;gap:3px;align-items:flex-end;justify-content:center">
        ${series.map(s => `<div style="width:${Math.max(4, 100 / (series.length * labels.length + 2))}%;min-width:4px;height:${Math.max(2, ((r[s.key] || 0) / max) * (height - 30))}px;background:${s.color};border-radius:4px 4px 2px 2px;opacity:.9" title="${s.label}: ${r[s.key]}"></div>`).join('')}
      </div>`;
    });
    html += '</div>';
    html += `<div class="flex gap-4 mt-6">${labels.map(l => `<div class="text-xs text-3" style="flex:1;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${l}</div>`).join('')}</div>`;
    return html;
  }

  /* ================= DEPARTMENTS ================= */
  App.route('departments', {
    title: 'Departments',
    async render() {
      const res = await api('GET', '/api/departments');
      const depts = res.data;
      return `
      <div class="page-head"><div><h1>Departments</h1><p>Manage university departments</p></div>
      <button class="btn btn-primary" onclick="openDeptModal()">+ New Department</button></div>
      <div class="grid grid-3">
        ${depts.map(d => `
          <div class="card card-hover">
            <div class="subject-top"><span class="subject-code">${escapeHtml(d.code)}</span>
              <div class="flex gap-8"><button class="btn btn-sm btn-ghost" onclick="openDeptModal('${d._id}')">✏️</button><button class="btn btn-sm btn-danger-soft" onclick="deleteDept('${d._id}','${escapeHtml(d.name).replace(/'/g, "\\'")}')">🗑️</button></div></div>
            <div class="subject-title mt-8">${escapeHtml(d.name)}</div>
            <p class="text-sm text-3 line-clamp-2 mt-8">${escapeHtml(d.description || '')}</p>
            ${d.headOfDepartment ? `<div class="subject-meta mt-12"><span>👤 ${escapeHtml(d.headOfDepartment)}</span></div>` : ''}
            <div class="flex gap-8 mt-12" style="flex-wrap:wrap">
              <span class="pill">🧑‍🎓 ${d.students || 0}</span><span class="pill">👩‍🏫 ${d.teachers || 0}</span><span class="pill">📚 ${d.courses || 0}</span>
            </div>
          </div>`).join('') || emptyState('🏛️', 'No departments', 'Create your first department.')
      }
      </div>`;
    },
  });

  function openDeptModal(id) {
    Modal.open({
      title: id ? 'Edit Department' : 'New Department',
      body: `<div class="field"><label>Name</label><input class="input" id="deptName" placeholder="e.g. Department of Computer Science"></div>
      <div class="field"><label>Code</label><input class="input" id="deptCode" placeholder="e.g. CS" maxlength="10"></div>
      <div class="field"><label>Head of Department</label><input class="input" id="deptHod" placeholder="e.g. Dr. Ahmed Raza"></div>
      <div class="field"><label>Description</label><textarea class="textarea" id="deptDesc" rows="3"></textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="deptSave">${id ? 'Save' : 'Create'}</button>`,
    });
    if (id) {
      api('GET', '/api/departments').then(res => {
        const d = res.data.find(x => x._id === id);
        if (!d) return;
        Modal.current.querySelector('#deptName').value = d.name;
        Modal.current.querySelector('#deptCode').value = d.code;
        Modal.current.querySelector('#deptHod').value = d.headOfDepartment || '';
        Modal.current.querySelector('#deptDesc').value = d.description || '';
      });
    }
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#deptSave').onclick = async () => {
      const payload = { name: Modal.current.querySelector('#deptName').value, code: Modal.current.querySelector('#deptCode').value, headOfDepartment: Modal.current.querySelector('#deptHod').value, description: Modal.current.querySelector('#deptDesc').value };
      try {
        if (id) await api('PUT', `/api/departments/${id}`, payload);
        else await api('POST', '/api/departments', payload);
        Toast.show('Saved', id ? 'Department updated.' : 'Department created.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function deleteDept(id, name) {
    if (!await confirmDialog({ title: 'Delete department?', message: `"${name}" will be permanently deleted.`, confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/departments/${id}`);
      Toast.show('Deleted', 'Department deleted.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= PROGRAMS ================= */
  App.route('programs', {
    title: 'Programs',
    async render() {
      const [progRes, deptRes] = await Promise.all([api('GET', '/api/programs'), api('GET', '/api/departments')]);
      const programs = progRes.data;
      const depts = deptRes.data;
      return `
      <div class="page-head"><div><h1>Programs</h1><p>Degree programs offered by the university</p></div>
      <button class="btn btn-primary" onclick="openProgramModal()">+ New Program</button></div>
      <div class="card">
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Code</th><th>Program</th><th>Department</th><th>Duration</th><th>Semesters</th><th></th></tr></thead>
          <tbody>${programs.map(p => `<tr>
            <td><span class="subject-code">${escapeHtml(p.code)}</span></td>
            <td><b style="font-size:13px">${escapeHtml(p.name)}</b><p class="text-xs text-3 line-clamp-1">${escapeHtml(p.description || '')}</p></td>
            <td class="text-sm text-2">${escapeHtml(p.department || '—')}</td>
            <td class="text-sm text-2">${p.durationYears} years</td>
            <td class="text-sm text-2">${p.semesters}</td>
            <td><div class="flex gap-8"><button class="btn btn-sm btn-ghost" onclick="openProgramModal('${p._id}')">✏️</button><button class="btn btn-sm btn-danger-soft" onclick="deleteProgram('${p._id}','${escapeHtml(p.name).replace(/'/g, "\\'")}')">🗑️</button></div></td>
          </tr>`).join('') || UI.rowEmpty(6, 'No programs yet.')}</tbody></table>
        </div>
      </div>`;
    },
  });

  function openProgramModal(id) {
    const load = async () => {
      const deptRes = await api('GET', '/api/departments');
      const opts = deptRes.data.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('');
      const ov = Modal.current;
      ov.querySelector('#progDept').innerHTML = opts;
      if (id) {
        const res = await api('GET', '/api/programs');
        const p = res.data.find(x => x._id === id);
        if (!p) return;
        ov.querySelector('#progDept').value = p.departmentId;
        ov.querySelector('#progName').value = p.name;
        ov.querySelector('#progCode').value = p.code;
        ov.querySelector('#progYears').value = p.durationYears;
        ov.querySelector('#progSems').value = p.semesters;
        ov.querySelector('#progDesc').value = p.description || '';
      }
    };
    Modal.open({
      title: id ? 'Edit Program' : 'New Program',
      body: `<div class="field"><label>Department</label><select class="select" id="progDept"></select></div>
      <div class="field"><label>Program Name</label><input class="input" id="progName" placeholder="e.g. BS Computer Science"></div>
      <div class="form-grid">
        <div class="field"><label>Code</label><input class="input" id="progCode" placeholder="e.g. BSCS"></div>
        <div class="field"><label>Duration (years)</label><input class="input" id="progYears" type="number" value="4" min="1"></div>
        <div class="field"><label>Semesters</label><input class="input" id="progSems" type="number" value="8" min="1"></div>
      </div>
      <div class="field"><label>Description</label><textarea class="textarea" id="progDesc" rows="2"></textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="progSave">${id ? 'Save' : 'Create'}</button>`,
    });
    load();
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#progSave').onclick = async () => {
      const q = (n) => Modal.current.querySelector(n);
      const payload = { departmentId: q('#progDept').value, name: q('#progName').value, code: q('#progCode').value, durationYears: q('#progYears').value, semesters: q('#progSems').value, description: q('#progDesc').value };
      try {
        if (id) await api('PUT', `/api/programs/${id}`, payload);
        else await api('POST', '/api/programs', payload);
        Toast.show('Saved', id ? 'Program updated.' : 'Program created.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function deleteProgram(id, name) {
    if (!await confirmDialog({ title: 'Delete program?', message: `"${name}" will be permanently deleted.`, confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/programs/${id}`);
      Toast.show('Deleted', 'Program deleted.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= COURSES ================= */
  App.route('courses', {
    title: 'Courses',
    async render(params) {
      if (params.id) return await renderCourseDetail(params.id);
      const [courseRes, deptRes] = await Promise.all([api('GET', '/api/courses'), api('GET', '/api/departments')]);
      const courses = courseRes.data;
      const depts = deptRes.data;
      return `
      <div class="page-head"><div><h1>Courses</h1><p>Courses across all departments</p></div>
      <button class="btn btn-primary" onclick="openCourseModal()">+ New Course</button></div>
      <div class="card mb-16">
        <div class="flex gap-8" style="flex-wrap:wrap">
          <input class="input" id="courseSearch" placeholder="Search by code or title…" style="max-width:320px">
          <select class="select" id="courseDept"><option value="">All departments</option>${depts.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('')}</select>
        </div>
      </div>
      <div class="grid grid-3" id="courseGrid">
        ${courses.map(c => courseCard(c)).join('') || emptyState('🗂️', 'No courses', 'Create your first course.')}
      </div>`;
    },
    after() {
      const search = document.getElementById('courseSearch');
      const dept = document.getElementById('courseDept');
      if (!search) return;
      const reload = App.debounce(async () => {
        const qs = new URLSearchParams();
        if (search.value.trim()) qs.set('search', search.value.trim());
        if (dept.value) qs.set('departmentId', dept.value);
        const res = await api('GET', '/api/courses?' + qs.toString());
        document.getElementById('courseGrid').innerHTML = res.data.map(c => courseCard(c)).join('') || emptyState('🗂️', 'No courses', 'No courses match your filters.');
      }, 350);
      search.addEventListener('input', reload);
      dept.addEventListener('change', reload);
    },
  });

  function courseCard(c) {
    return `<div class="card card-hover cursor anim-up" onclick="App.navigate('courses',{id:'${c._id}'})">
      <div class="subject-top"><span class="subject-code">${escapeHtml(c.courseCode)}</span><span class="badge badge-brand">${c.creditHours} CH</span></div>
      <div class="subject-title mt-8">${escapeHtml(c.title)}</div>
      <div class="subject-meta mt-12">
        <span>🏛️ ${escapeHtml(c.department || '')}</span>
        ${c.program ? `<span>🎓 ${escapeHtml(c.program)}</span>` : ''}
        <span>🎓 Semester ${c.semester}</span>
      </div>
      <div class="subject-meta mt-8">
        <span>👩‍🏫 ${c.teachers.map(t => escapeHtml(t.name)).join(', ') || 'Unassigned'}</span>
        <span>🧑‍🎓 ${c.studentCount} students</span>
      </div>
      <button class="btn btn-sm btn-soft mt-12" onclick="event.stopPropagation();App.navigate('courses',{id:'${c._id}'})">Manage</button>
    </div>`;
  }

  async function renderCourseDetail(courseId) {
    const [courseRes, enrollRes, deptRes, teacherRes] = await Promise.all([
      api('GET', '/api/courses'),
      api('GET', `/api/courses/${courseId}/enrollments`),
      api('GET', '/api/departments'),
      api('GET', '/api/teachers'),
    ]);
    const course = courseRes.data.find(c => c._id === courseId);
    if (!course) return emptyState('❌', 'Course not found', 'This course does not exist.');
    const enrollments = enrollRes.data || [];
    const resources = course.resources || [];
    return `
    <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('courses')">← All courses</button>
    <div class="card mb-20 anim-up">
      <div class="flex justify-between gap-16" style="flex-wrap:wrap">
        <div style="min-width:0">
          <span class="subject-code">${escapeHtml(course.courseCode)}</span>
          <h1 style="font-size:22px;font-weight:800;margin-top:2px">${escapeHtml(course.title)}</h1>
          <p class="text-2 text-sm mt-8">${escapeHtml(course.description || '')}</p>
          <div class="subject-meta mt-12">
            <span>🏛️ ${escapeHtml(course.department || '')}</span>
            ${course.program ? `<span>🎓 ${escapeHtml(course.program)}</span>` : ''}
            <span>🎓 Semester ${course.semester}</span>
            <span>⏱️ ${course.creditHours} Credit Hours</span>
            <span>👩‍🏫 ${course.teachers.map(t => escapeHtml(t.name)).join(', ') || 'Unassigned'}</span>
          </div>
        </div>
        <div class="flex gap-8" style="flex-wrap:wrap">
          <button class="btn btn-primary" onclick="openCourseModal('${courseId}')">✏️ Edit Course</button>
          <button class="btn btn-soft" onclick="openEnrollModal('${courseId}','${escapeHtml(course.title).replace(/'/g, "\\'")}')">+ Enroll Student</button>
        </div>
      </div>
    </div>
    <div class="grid grid-3">
      <div class="card" style="grid-column:span 2">
        <div class="card-head"><h3>🧑‍🎓 Enrolled Students (${enrollments.length})</h3></div>
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Roll</th><th>Semester</th><th></th></tr></thead>
          <tbody>${enrollments.map(e => `<tr>
            <td><div class="flex items-center gap-8">${avatarHtml(e.student.profile?.fullName, e.student.profile?.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(e.student.profile?.fullName || '')}</b></div></td>
            <td class="text-sm text-2">${escapeHtml(e.student.rollNumber || '')}</td>
            <td class="text-sm text-2">${e.student.semester ?? '—'}</td>
            <td><button class="btn btn-sm btn-danger-soft" onclick="unenrollStudent('${courseId}','${e.student._id}','${escapeHtml(e.student.profile?.fullName || '').replace(/'/g, "\\'")}')">Remove</button></td>
          </tr>`).join('') || UI.rowEmpty(4, 'No students enrolled yet.')}</tbody></table>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>📂 Resources</h3><button class="btn btn-sm btn-soft" id="resAdd">+ Add</button></div>
        ${resources.length === 0 ? emptyState('📂', 'No resources', 'Add study material for this course.') : resources.map(r => `
          <div class="activity-item"><div class="activity-dot ic-info">${fileIcon(r.title)}</div>
            <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(r.title)}</b><small class="text-3">${r.type}</small></div>
            ${r.link ? `<a class="btn btn-sm btn-outline" href="${escapeHtml(r.link)}" target="_blank">Open</a>` : ''}
            <button class="btn btn-sm btn-ghost" onclick="removeCourseResource('${courseId}','${r.id}')">✕</button></div>`).join('')}
      </div>
    </div>`;
  }

  function openCourseModal(id) {
    const load = async () => {
      const [deptRes, progRes, teacherRes] = await Promise.all([api('GET', '/api/departments'), api('GET', '/api/programs'), api('GET', '/api/teachers')]);
      const ov = Modal.current;
      ov.querySelector('#courseDeptSel').innerHTML = deptRes.data.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('');
      ov.querySelector('#courseProgSel').innerHTML = `<option value="">— Program —</option>` + progRes.data.map(p => `<option value="${p._id}" data-dept="${p.departmentId}">${escapeHtml(p.name)}</option>`).join('');
      const tHtml = teacherRes.data.map(t => `<label class="check"><input type="checkbox" value="${t._id}"> <span>${escapeHtml(t.profile?.fullName || t.fullName)}</span></label>`).join('');
      ov.querySelector('#courseTeachers').innerHTML = tHtml;
      if (id) {
        const res = await api('GET', '/api/courses');
        const c = res.data.find(x => x._id === id);
        if (!c) return;
        ov.querySelector('#courseCode').value = c.courseCode;
        ov.querySelector('#courseTitle').value = c.title;
        ov.querySelector('#courseDesc').value = c.description || '';
        ov.querySelector('#courseCredit').value = c.creditHours;
        ov.querySelector('#courseDeptSel').value = c.departmentId;
        ov.querySelector('#courseProgSel').value = c.programId || '';
        ov.querySelector('#courseSem').value = c.semester;
        ov.querySelector('#courseLevel').value = c.level || 'UG';
        ov.querySelector('#courseSyllabus').value = c.syllabus || '';
        ov.querySelectorAll('#courseTeachers input').forEach(ch => { ch.checked = (c.teacherIds || []).includes(ch.value); });
      }
      ov.querySelector('#courseDeptSel').addEventListener('change', () => {
        const dept = ov.querySelector('#courseDeptSel').value;
        ov.querySelectorAll('#courseProgSel option[data-dept]').forEach(o => { o.style.display = o.dataset.dept === dept ? '' : 'none'; });
        ov.querySelector('#courseProgSel').value = '';
      });
      // trigger change event to filter initially
      ov.querySelector('#courseDeptSel').dispatchEvent(new Event('change'));
      if (id) {
          const res = await api('GET', '/api/courses');
          const c = res.data.find(x => x._id === id);
          if (c) ov.querySelector('#courseProgSel').value = c.programId || '';
      }
    };
    Modal.open({
      title: id ? 'Edit Course' : 'New Course',
      size: 'lg',
      body: `<div class="form-grid">
        <div class="field"><label>Course Code</label><input class="input" id="courseCode" placeholder="e.g. CS101"></div>
        <div class="field"><label>Title</label><input class="input" id="courseTitle" placeholder="e.g. Programming Fundamentals"></div>
        <div class="field"><label>Credit Hours</label><input class="input" id="courseCredit" type="number" value="3" min="1" max="6"></div>
        <div class="field"><label>Semester</label><input class="input" id="courseSem" type="number" value="1" min="1"></div>
        <div class="field"><label>Department</label><select class="select" id="courseDeptSel"></select></div>
        <div class="field"><label>Program</label><select class="select" id="courseProgSel"></select></div>
        <div class="field"><label>Level</label><select class="select" id="courseLevel"><option value="UG">Undergraduate</option><option value="PG">Postgraduate</option></select></div>
      </div>
      <div class="field"><label>Description</label><textarea class="textarea" id="courseDesc" rows="2"></textarea></div>
      <div class="field"><label>Syllabus</label><textarea class="textarea" id="courseSyllabus" rows="3"></textarea></div>
      <div class="field"><label>Assigned Teachers</label><div class="card pad-sm" style="background:var(--bg-soft)" id="courseTeachers"></div></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="courseSave">${id ? 'Save' : 'Create'}</button>`,
    });
    load();
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#courseSave').onclick = async () => {
      const q = (n) => Modal.current.querySelector(n);
      const teacherIds = Array.from(Modal.current.querySelectorAll('#courseTeachers input:checked')).map(i => i.value);
      const payload = {
        courseCode: q('#courseCode').value, title: q('#courseTitle').value, description: q('#courseDesc').value,
        creditHours: q('#courseCredit').value, departmentId: q('#courseDeptSel').value, programId: q('#courseProgSel').value, semester: q('#courseSem').value,
        level: q('#courseLevel').value, syllabus: q('#courseSyllabus').value, teacherIds,
      };
      try {
        if (id) await api('PUT', `/api/courses/${id}`, payload);
        else await api('POST', '/api/courses', payload);
        Toast.show('Saved', id ? 'Course updated.' : 'Course created.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function openEnrollModal(courseId, title) {
    const res = await api('GET', '/api/students?perPage=50');
    const students = res.data.items;
    const enrolled = await api('GET', `/api/courses/${courseId}/enrollments`);
    const enrolledIds = new Set(enrolled.data.map(e => e.student._id));
    const available = students.filter(s => !enrolledIds.has(s._id));
    Modal.open({
      title: 'Enroll Student — ' + title,
      body: `<div class="field"><label>Select Student</label>
        <select class="select" id="enrollSel"><option value="">— choose a student —</option>${available.map(s => `<option value="${s._id}">${escapeHtml(s.profile?.fullName || '')} (${escapeHtml(s.rollNumber || '')})</option>`).join('')}</select></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="enrollSave">Enroll</button>`,
    });
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#enrollSave').onclick = async () => {
      const studentId = Modal.current.querySelector('#enrollSel').value;
      if (!studentId) { Toast.show('Error', 'Please choose a student.', 'error'); return; }
      try {
        await api('POST', `/api/courses/${courseId}/enroll`, { studentId });
        Toast.show('Enrolled', 'Student enrolled and notified.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function unenrollStudent(courseId, studentId, name) {
    if (!await confirmDialog({ title: 'Remove student?', message: `${name} will be removed from this course.`, confirmText: 'Remove', danger: true })) return;
    try {
      await api('DELETE', `/api/courses/${courseId}/enroll`, { studentId });
      Toast.show('Removed', 'Student removed from course.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  async function removeCourseResource(courseId, resourceId) {
    try {
      await api('DELETE', `/api/courses/${courseId}/resources`, { resourceId });
      Toast.show('Removed', 'Resource removed.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= STUDENTS ================= */
  App.route('students', {
    title: 'Students',
    async render(params) {
      if (params.id) return await renderStudentDetail(params.id);
      const [deptRes, listRes] = await Promise.all([api('GET', '/api/departments'), api('GET', '/api/students?perPage=20')]);
      const depts = deptRes.data;
      const { items, total, page, perPage } = listRes.data;
      return `
      <div class="page-head"><div><h1>Students</h1><p>Manage all registered students (${total})</p></div>
      <div class="flex gap-8" style="flex-wrap:wrap">
        <button class="btn btn-outline" onclick="importStudents()">📥 Import CSV</button>
        <button class="btn btn-outline" onclick="exportStudents()">📤 Export</button>
        <button class="btn btn-primary" onclick="openStudentModal()">+ New Student</button>
      </div></div>
      <div class="card mb-16">
        <div class="flex gap-8" style="flex-wrap:wrap">
          <input class="input" id="stuSearch" placeholder="Search name, email or roll number…" style="max-width:300px">
          <select class="select" id="stuDept"><option value="">All departments</option>${depts.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('')}</select>
          <select class="select" id="stuSem"><option value="">All semesters</option>${Array.from({ length: 8 }, (_, i) => `<option value="${i + 1}">Semester ${i + 1}</option>`).join('')}</select>
          <select class="select" id="stuStatus"><option value="">All status</option><option value="active">Active</option><option value="suspended">Suspended</option></select>
        </div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Roll</th><th>Department</th><th>Sem</th><th>Attendance</th><th>Status</th><th></th></tr></thead>
          <tbody id="stuBody">${studentRows(items)}</tbody></table>
        </div>
        <div data-pager>${UI.pagination({ page, total, perPage, onChange: (p) => App.navigate('students', { page: p }) })}</div>
      </div>`;
    },
    after(mount, params) {
      const search = document.getElementById('stuSearch');
      if (!search) return;
      const filters = () => {
        const qs = new URLSearchParams();
        if (search.value.trim()) qs.set('search', search.value.trim());
        if (document.getElementById('stuDept').value) qs.set('departmentId', document.getElementById('stuDept').value);
        if (document.getElementById('stuSem').value) qs.set('semester', document.getElementById('stuSem').value);
        if (document.getElementById('stuStatus').value) qs.set('status', document.getElementById('stuStatus').value);
        qs.set('perPage', '20');
        return qs.toString();
      };
      const reload = App.debounce(async () => {
        const res = await api('GET', '/api/students?' + filters());
        const { items, total, page, perPage } = res.data;
        document.getElementById('stuBody').innerHTML = studentRows(items);
        const pager = document.querySelector('[data-pager]');
        if (pager) pager.outerHTML = `<div data-pager>${UI.pagination({ page, total, perPage, onChange: (p) => { App.navigate('students', { page: p }); } })}</div>`;
      }, 350);
      search.addEventListener('input', reload);
      document.getElementById('stuDept').addEventListener('change', reload);
      document.getElementById('stuSem').addEventListener('change', reload);
      document.getElementById('stuStatus').addEventListener('change', reload);
    },
  });

  function studentRows(items) {
    return items.map(s => `<tr>
      <td><div class="flex items-center gap-8">${avatarHtml(s.profile?.fullName, s.profile?.avatar, 'sm')}<div><b style="font-size:12.5px">${escapeHtml(s.profile?.fullName || '')}</b><div class="text-xs text-3">${escapeHtml(s.email || '')}</div></div></div></td>
      <td class="text-sm text-2">${escapeHtml(s.rollNumber || '')}</td>
      <td class="text-sm text-2">${escapeHtml(s.department || '')}</td>
      <td class="text-sm text-2">${s.semester ?? '—'}</td>
      <td>${s.attendance === null || s.attendance === undefined ? '<span class="text-3 text-sm">—</span>' : `<span class="badge ${s.attendance >= 70 ? 'badge-success' : 'badge-danger'}">${s.attendance}%</span>`}</td>
      <td><span class="badge ${s.status === 'active' ? 'badge-success' : 'badge-danger'}">${s.status || 'active'}</span></td>
      <td><div class="flex gap-8">
        <button class="btn btn-sm btn-ghost" onclick="App.navigate('student-detail',{id:'${s._id}'})">View</button>
        <button class="btn btn-sm btn-ghost" onclick="openStudentModal('${s._id}')">✏️</button>
        <button class="btn btn-sm btn-outline" onclick="toggleStudent('${s._id}')">${s.status === 'active' ? 'Suspend' : 'Activate'}</button>
        <button class="btn btn-sm btn-danger-soft" onclick="deleteStudent('${s._id}','${escapeHtml(s.profile?.fullName || '').replace(/'/g, "\\'")}')">🗑️</button>
      </div></td>
    </tr>`).join('') || UI.rowEmpty(7, 'No students found.');
  }

  function openStudentModal(id) {
    const load = async () => {
      const [deptRes, progRes] = await Promise.all([api('GET', '/api/departments'), api('GET', '/api/programs')]);
      const ov = Modal.current;
      ov.querySelector('#stuDeptSel').innerHTML = deptRes.data.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('');
      ov.querySelector('#stuProg').innerHTML = `<option value="">— Program —</option>` + progRes.data.map(p => `<option value="${p._id}" data-dept="${p.departmentId}">${escapeHtml(p.name)}</option>`).join('');
      if (id) {
        const res = await api('GET', '/api/students');
        const s = res.data.items.find(x => x._id === id);
        if (!s) return;
        ov.querySelector('#stuName').value = s.profile?.fullName || '';
        ov.querySelector('#stuEmail').value = s.email || '';
        ov.querySelector('#stuRoll').value = s.rollNumber || '';
        ov.querySelector('#stuDeptSel').value = s.departmentId;
        ov.querySelector('#stuProg').value = s.programId || '';
        ov.querySelector('#stuSem').value = s.semester || 1;
        ov.querySelector('#stuAdm').value = s.admissionYear || '';
        ov.querySelector('#stuPhone').value = s.profile?.phone || '';
        ov.querySelector('#stuAddress').value = s.profile?.address || '';
        ov.querySelector('#stuGender').value = s.profile?.gender || '';
        ov.querySelector('#stuGuardian').value = s.guardian?.name || '';
        ov.querySelector('#stuGuardianPhone').value = s.guardian?.phone || '';
        ov.querySelector('#stuPwWrap').classList.add('hide');
      }
      ov.querySelector('#stuDeptSel').addEventListener('change', () => {
        const dept = ov.querySelector('#stuDeptSel').value;
        ov.querySelectorAll('#stuProg option[data-dept]').forEach(o => { o.style.display = o.dataset.dept === dept ? '' : 'none'; });
        ov.querySelector('#stuProg').value = '';
      });
    };
    Modal.open({
      title: id ? 'Edit Student' : 'New Student',
      size: 'lg',
      body: `<div class="form-grid">
        <div class="field"><label>Full Name</label><input class="input" id="stuName" placeholder="e.g. Muhammad Ali"></div>
        <div class="field"><label>Email</label><input class="input" id="stuEmail" placeholder="student@ptut.edu.pk"></div>
        <div class="field"><label>Roll Number</label><input class="input" id="stuRoll" placeholder="e.g. BSCS-F22-001"></div>
        <div class="field"><label>Department</label><select class="select" id="stuDeptSel"></select></div>
        <div class="field"><label>Program</label><select class="select" id="stuProg"></select></div>
        <div class="field"><label>Semester</label><input class="input" id="stuSem" type="number" value="1" min="1"></div>
        <div class="field"><label>Admission Year</label><input class="input" id="stuAdm" type="number" value="${new Date().getFullYear()}"></div>
        <div class="field"><label>Phone</label><input class="input" id="stuPhone"></div>
        <div class="field"><label>Address</label><input class="input" id="stuAddress"></div>
        <div class="field"><label>Gender</label><select class="select" id="stuGender"><option value="">Select</option><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
        <div class="field"><label>Guardian Name</label><input class="input" id="stuGuardian"></div>
        <div class="field"><label>Guardian Phone</label><input class="input" id="stuGuardianPhone"></div>
        <div class="field" id="stuPwWrap"><label>Password</label><input class="input" id="stuPw" type="password" placeholder="Min 8 characters"></div>
      </div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="stuSave">${id ? 'Save' : 'Create Student'}</button>`,
    });
    load();
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#stuSave').onclick = async () => {
      const q = (n) => Modal.current.querySelector(n);
      const payload = {
        fullName: q('#stuName').value, email: q('#stuEmail').value, rollNumber: q('#stuRoll').value,
        departmentId: q('#stuDeptSel').value, programId: q('#stuProg').value, semester: q('#stuSem').value,
        admissionYear: q('#stuAdm').value, phone: q('#stuPhone').value, address: q('#stuAddress').value,
        gender: q('#stuGender').value, guardianName: q('#stuGuardian').value, guardianPhone: q('#stuGuardianPhone').value,
      };
      if (!id) payload.password = q('#stuPw').value;
      try {
        if (id) await api('PUT', `/api/students/${id}`, payload);
        else await api('POST', '/api/students', payload);
        Toast.show('Saved', id ? 'Student updated.' : 'Student account created.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function toggleStudent(id) {
    try {
      const res = await api('PATCH', `/api/students/${id}/toggle-status`);
      Toast.show('Updated', 'Student ' + res.data.status + '.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  async function deleteStudent(id, name) {
    if (!await confirmDialog({ title: 'Delete student?', message: `${name} and all related records will be permanently deleted.`, confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/students/${id}`);
      Toast.show('Deleted', 'Student deleted.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  function importStudents() {
    Modal.open({
      title: 'Import Students (CSV)',
      body: `<p class="text-sm text-2 mb-16">Upload a CSV with headers: <code>fullName, email, rollNumber, department, semester, password</code></p>
      <div id="importDrop"></div>
      <a class="btn btn-sm btn-outline mt-12" onclick="exportTemplate()">⬇️ Download template</a>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="impSave">Import</button>`,
    });
    const fu = UI.fileUpload({ id: 'importUpload', accept: '.csv' });
    Modal.current.querySelector('#importDrop').appendChild(fu.root);
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#impSave').onclick = async () => {
      if (!fu.files.length) { Toast.show('Error', 'Please choose a CSV file.', 'error'); return; }
      const btn = Modal.current.querySelector('#impSave');
      const fd = new FormData();
      fd.append('file', fu.files[0], fu.files[0].name);
      btn.disabled = true; btn.textContent = 'Importing…';
      try {
        const res = await api('POST', '/api/students/import', fd);
        Toast.show('Import complete', `${res.data.created} created, ${res.data.updated || 0} updated, ${res.data.skipped} skipped.`, 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); btn.disabled = false; btn.textContent = 'Import'; }
    };
  }

  async function exportStudents() {
    try {
      const res = await api('GET', '/api/students/export', null, { raw: true });
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'students-' + new Date().toISOString().slice(0, 10) + '.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      Toast.show('Exported', 'Students CSV downloaded.', 'success');
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }
  window.exportTemplate = () => {
    const csv = 'fullName,email,rollNumber,department,semester,password\nAli Khan,ali.khan@ptut.edu.pk,BSCS-F26-041,Department of Computer Science,1,Password@123';
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'students-template.csv'; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
  };

  /* ---------- Student detail ---------- */
  App.route('student-detail', {
    title: 'Student Profile',
    async render(params) {
      const res = await api('GET', `/api/students/${params.id}/profile`);
      const s = res.data;
      const subjects = s.subjects || [];
      return `
      <div class="page-head"><div><h1>Student Profile</h1><p>${escapeHtml(s.email || '')}</p></div>
      <button class="btn btn-ghost" onclick="App.navigate('students')">← All students</button></div>
      <div class="grid grid-3">
        <div class="card">
          <div style="display:flex;flex-direction:column;align-items:center;padding:10px 0">
            ${avatarHtml(s.profile?.fullName, s.profile?.avatar, 'xl')}
            <b class="mt-12" style="font-size:17px">${escapeHtml(s.profile?.fullName || '')}</b>
            <span class="badge badge-brand mt-8">${escapeHtml(s.rollNumber || '')}</span>
            <div class="flex gap-8 mt-12">
              <button class="btn btn-sm btn-outline" onclick="App.navigate('chat',{id:'${s._id}'})">💬 Message</button>
              <button class="btn btn-sm btn-soft" onclick="openStudentModal('${s._id}')">✏️ Edit</button>
            </div>
          </div>
          <div class="divider"></div>
          <div class="text-sm text-2" style="padding:4px 6px">
            <div class="flex justify-between mb-8"><span>Department</span><b>${escapeHtml(s.department || '—')}</b></div>
            <div class="flex justify-between mb-8"><span>Program</span><b>${escapeHtml(s.program || '—')}</b></div>
            <div class="flex justify-between mb-8"><span>Semester</span><b>${s.semester ?? '—'}</b></div>
            <div class="flex justify-between mb-8"><span>Admission</span><b>${escapeHtml(s.admissionYear || '—')}</b></div>
            <div class="flex justify-between"><span>Status</span><b><span class="badge ${s.status === 'active' ? 'badge-success' : 'badge-danger'}">${s.status}</span></b></div>
          </div>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Overall Stats</h3></div>
          <div class="grid grid-3">
            ${UI.statCard({ icon: '📚', label: 'Subjects', value: subjects.length, icClass: 'ic-info' })}
            ${UI.statCard({ icon: '📅', label: 'Attendance', value: s.attendance === null || s.attendance === undefined ? '—' : s.attendance + '%', icClass: 'ic-warning' })}
            ${UI.statCard({ icon: '🎓', label: 'CGPA', value: s.cgpa ?? '—', icClass: 'ic-pink' })}
          </div>
          <div class="card-head mt-20"><h3>Subjects & Attendance</h3></div>
          ${subjects.length === 0 ? emptyState('📚', 'No subjects', 'This student is not enrolled in any course.') : subjects.map(x => {
            const p = x.attendance;
            const color = p === null ? 'var(--text-3)' : p >= 70 ? 'var(--success)' : 'var(--danger)';
            return `<div style="margin-bottom:12px">
              <div class="flex justify-between mb-8"><b style="font-size:13px">${escapeHtml(x.course?.title || '')} <span class="text-3">(${escapeHtml(x.course?.courseCode || '')})</span></b><span class="text-sm" style="font-weight:800;color:${color}">${p === null ? '—' : p + '%'}</span></div>
              <div class="progress ${p !== null && p < 70 ? 'crit' : ''}"><div style="width:${p || 0}%"></div></div>
            </div>`;
          }).join('')}
        </div>
      </div>`;
    },
  });

  /* ================= TEACHERS ================= */
  App.route('teachers', {
    title: 'Teachers',
    async render() {
      const [deptRes, listRes] = await Promise.all([api('GET', '/api/departments'), api('GET', '/api/teachers')]);
      const depts = deptRes.data;
      const teachers = listRes.data;
      return `
      <div class="page-head"><div><h1>Teachers</h1><p>Manage faculty accounts (${teachers.length})</p></div>
      <button class="btn btn-primary" onclick="openTeacherModal()">+ New Teacher</button></div>
      <div class="card mb-16"><div class="flex gap-8" style="flex-wrap:wrap">
        <input class="input" id="tchSearch" placeholder="Search name, email or employee ID…" style="max-width:300px">
        <select class="select" id="tchDept"><option value="">All departments</option>${depts.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('')}</select>
      </div></div>
      <div class="card">
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Teacher</th><th>Employee ID</th><th>Designation</th><th>Department</th><th>Courses</th><th>Status</th><th></th></tr></thead>
          <tbody id="tchBody">${teacherRows(teachers)}</tbody></table>
        </div>
      </div>`;
    },
    after() {
      const search = document.getElementById('tchSearch');
      if (!search) return;
      const reload = App.debounce(async () => {
        const qs = new URLSearchParams();
        if (search.value.trim()) qs.set('search', search.value.trim());
        if (document.getElementById('tchDept').value) qs.set('departmentId', document.getElementById('tchDept').value);
        const res = await api('GET', '/api/teachers?' + qs.toString());
        document.getElementById('tchBody').innerHTML = teacherRows(res.data);
      }, 350);
      search.addEventListener('input', reload);
      document.getElementById('tchDept').addEventListener('change', reload);
    },
  });

  function teacherRows(teachers) {
    return teachers.map(t => `<tr>
      <td><div class="flex items-center gap-8">${avatarHtml(t.profile?.fullName, t.profile?.avatar, 'sm')}<div><b style="font-size:12.5px">${escapeHtml(t.profile?.fullName || '')}</b><div class="text-xs text-3">${escapeHtml(t.email || '')}</div></div></div></td>
      <td class="text-sm text-2">${escapeHtml(t.employeeId || '')}</td>
      <td class="text-sm text-2">${escapeHtml(t.designation || '')}</td>
      <td class="text-sm text-2">${escapeHtml(t.department || '')}</td>
      <td class="text-sm text-2">${t.courseCount ?? 0}</td>
      <td><span class="badge ${t.status === 'active' ? 'badge-success' : 'badge-danger'}">${t.status || 'active'}</span></td>
      <td><div class="flex gap-8">
        <button class="btn btn-sm btn-ghost" onclick="openTeacherModal('${t._id}')">✏️</button>
        <button class="btn btn-sm btn-outline" onclick="resetPassword('${t._id}','${escapeHtml(t.profile?.fullName || '').replace(/'/g, "\\'")}')">🔑</button>
        <button class="btn btn-sm btn-outline" onclick="toggleTeacher('${t._id}')">${t.status === 'active' ? 'Suspend' : 'Activate'}</button>
        <button class="btn btn-sm btn-danger-soft" onclick="deleteTeacher('${t._id}','${escapeHtml(t.profile?.fullName || '').replace(/'/g, "\\'")}')">🗑️</button>
      </div></td>
    </tr>`).join('') || UI.rowEmpty(7, 'No teachers found.');
  }

  function openTeacherModal(id) {
    const load = async () => {
      const [deptRes, courseRes] = await Promise.all([api('GET', '/api/departments'), api('GET', '/api/courses')]);
      const ov = Modal.current;
      ov.querySelector('#tchDeptSel').innerHTML = deptRes.data.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('');
      ov.querySelector('#tchCourses').innerHTML = courseRes.data.map(c => `<label class="check"><input type="checkbox" value="${c._id}"> <span>${escapeHtml(c.courseCode)} — ${escapeHtml(c.title)}</span></label>`).join('');
      if (id) {
        const res = await api('GET', '/api/teachers');
        const t = res.data.find(x => x._id === id);
        if (!t) return;
        ov.querySelector('#tchName').value = t.profile?.fullName || '';
        ov.querySelector('#tchEmail').value = t.email || '';
        ov.querySelector('#tchEmp').value = t.employeeId || '';
        ov.querySelector('#tchDesig').value = t.designation || '';
        ov.querySelector('#tchQual').value = t.qualification || '';
        ov.querySelector('#tchDeptSel').value = t.departmentId || '';
        ov.querySelector('#tchPhone').value = t.profile?.phone || '';
        ov.querySelector('#tchAddress').value = t.profile?.address || '';
        ov.querySelector('#tchPwWrap').classList.add('hide');
        const myCourses = await api('GET', `/api/courses?teacherId=${t._id}`);
        const ids = new Set(myCourses.data.map(c => c._id));
        ov.querySelectorAll('#tchCourses input').forEach(ch => { ch.checked = ids.has(ch.value); });
      }
    };
    Modal.open({
      title: id ? 'Edit Teacher' : 'New Teacher',
      size: 'lg',
      body: `<div class="form-grid">
        <div class="field"><label>Full Name</label><input class="input" id="tchName" placeholder="e.g. Dr. Ahmed Raza"></div>
        <div class="field"><label>Email</label><input class="input" id="tchEmail" placeholder="teacher@ptut.edu.pk"></div>
        <div class="field"><label>Employee ID</label><input class="input" id="tchEmp" placeholder="e.g. T-1001"></div>
        <div class="field"><label>Designation</label><input class="input" id="tchDesig" placeholder="e.g. Professor"></div>
        <div class="field"><label>Qualification</label><input class="input" id="tchQual" placeholder="e.g. PhD Computer Science"></div>
        <div class="field"><label>Department</label><select class="select" id="tchDeptSel"></select></div>
        <div class="field"><label>Phone</label><input class="input" id="tchPhone"></div>
        <div class="field"><label>Address</label><input class="input" id="tchAddress"></div>
        <div class="field" id="tchPwWrap"><label>Password</label><input class="input" id="tchPw" type="password" placeholder="Min 8 characters"></div>
      </div>
      <div class="field"><label>Assigned Courses</label><div class="card pad-sm" style="background:var(--bg-soft);max-height:180px;overflow:auto" id="tchCourses"></div></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="tchSave">${id ? 'Save' : 'Create Teacher'}</button>`,
    });
    load();
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#tchSave').onclick = async () => {
      const q = (n) => Modal.current.querySelector(n);
      const courseIds = Array.from(Modal.current.querySelectorAll('#tchCourses input:checked')).map(i => i.value);
      const payload = {
        fullName: q('#tchName').value, email: q('#tchEmail').value, employeeId: q('#tchEmp').value,
        designation: q('#tchDesig').value, qualification: q('#tchQual').value, departmentId: q('#tchDeptSel').value,
        phone: q('#tchPhone').value, address: q('#tchAddress').value, courseIds,
      };
      if (!id) payload.password = q('#tchPw').value;
      try {
        if (id) await api('PUT', `/api/teachers/${id}`, payload);
        else await api('POST', '/api/teachers', payload);
        Toast.show('Saved', id ? 'Teacher updated.' : 'Teacher account created.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function toggleTeacher(id) {
    try {
      const res = await api('PATCH', `/api/teachers/${id}/toggle-status`);
      Toast.show('Updated', 'Teacher ' + res.data.status + '.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  function resetPassword(id, name) {
    Modal.open({
      title: 'Reset Password — ' + name,
      size: 'sm',
      body: `<div class="field"><label>New Password</label><input class="input" id="rpNew" type="password" placeholder="Min 8 characters"></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="rpSave">Reset Password</button>`,
    });
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
    Modal.current.querySelector('#rpSave').onclick = async () => {
      const pw = Modal.current.querySelector('#rpNew').value;
      if (pw.length < 8) { Toast.show('Error', 'Password must be at least 8 characters.', 'error'); return; }
      try {
        await api('POST', `/api/admin/users/${id}/reset-password`, { password: pw });
        Toast.show('Reset', 'Password reset and user notified.', 'success');
        Modal.close();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function deleteTeacher(id, name) {
    if (!await confirmDialog({ title: 'Delete teacher?', message: `${name} will be permanently deleted and removed from all courses.`, confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/teachers/${id}`);
      Toast.show('Deleted', 'Teacher deleted.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= AI ASSISTANT ================= */
  App.route('ai', {
    title: 'P-Ai Classroom',
    async render() {
      const suggs = [
        'How many active students are there?', 'Which teachers are assigned to SWE-101?', 'Summarize recent attendance rates.',
        'List programs in the SCET department.', 'Find students with low attendance.', 'Who are the head of departments?',
      ];
      return `
      <div class="page-head"><div><h1>P-Ai Classroom</h1><p>Admin AI Assistant for University Insights and Data Analysis</p></div></div>
      <div class="ai-wrap">
        <div class="ai-chat">
          <div class="ai-head">
            <div class="ai-avatar">🤖</div>
            <div><b style="font-size:15px">PTUT Admin AI</b><div class="text-xs" style="color:var(--success)">● Online — ready to help</div></div>
          </div>
          <div class="ai-body" id="aiBody">
            <div class="ai-msg bot">Hello ${escapeHtml((App.user()?.fullName || '').split(' ')[0])}! 👋 I am your Admin AI assistant. I can query student data, course assignments, departmental statistics, and provide analytical insights into university operations.</div>
          </div>
          <div class="ai-sugg" id="aiSugg">${suggs.slice(0, 4).map(s => `<button class="pill" onclick="askAI('${s.replace(/'/g, "\\'")}')">${s}</button>`).join('')}</div>
          <div class="ai-input">
            <input id="aiInput" placeholder="Ask me about system data or metrics…" autocomplete="off">
            <button class="btn btn-primary" id="aiSend">Send</button>
          </div>
        </div>
        <div class="ai-side">
          <div class="card">
            <div class="card-head"><h3>Quick Queries</h3></div>
            ${suggs.slice(4).map(s => `<button class="sugg-chip w-full" onclick="askAI('${s.replace(/'/g, "\\'")}')">💡 <span>${s}</span></button>`).join('<div class="mt-8"></div>')}
          </div>
          <div class="card mt-16">
            <div class="card-head"><h3>How it works</h3></div>
            <p class="text-sm text-2">I have access to the entire PTUT LMS database through secure internal APIs. I can retrieve real-time statistics, identify missing data, and analyze trends to assist with administration.</p>
          </div>
        </div>
      </div>`;
    },
    after() { wireAI(); },
  });

  window.askAI = (q) => {
    const input = document.getElementById('aiInput');
    if (input) { input.value = q; document.getElementById('aiSend').click(); }
  };

  async function wireAI() {
    const body = document.getElementById('aiBody');
    const input = document.getElementById('aiInput');
    const send = document.getElementById('aiSend');
    const scroll = () => body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });

    // Load history
    try {
      const res = await api('GET', '/api/ai/history');
      if (res.data.length > 0) {
        body.innerHTML = '';
        res.data.forEach(m => {
          body.insertAdjacentHTML('beforeend', `<div class="ai-msg ${m.role === 'user' ? 'user' : 'bot'}">${escapeHtml(m.message).replace(/\n/g, '<br>')}</div>`);
        });
        scroll();
      }
    } catch(e) {}

    async function sendMsg() {
      const val = input.value.trim();
      if (!val) return;
      input.value = '';
      document.getElementById('aiSugg').style.display = 'none';
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg user">${escapeHtml(val)}</div>`);
      body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot typing-msg"><div class="typing"><i></i><i></i><i></i></div></div>`);
      scroll();
      try {
        const res = await api('POST', '/api/ai/chat', { message: val });
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot">${escapeHtml(res.data.message).replace(/\n/g, '<br>')}</div>`);
        scroll();
      } catch (e) {
        const typing = body.querySelector('.typing-msg');
        if (typing) typing.remove();
        body.insertAdjacentHTML('beforeend', `<div class="ai-msg bot text-danger">⚠️ ${escapeHtml(e.message)}</div>`);
        scroll();
      }
    }
    send.onclick = sendMsg;
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') sendMsg(); });
  }

  /* ================= ANNOUNCEMENTS ================= */
  App.route('announcements', {
    title: 'Announcements',
    async render() {
      const res = await api('GET', '/api/announcements');
      const items = res.data;
      return `
      <div class="page-head"><div><h1>Announcements</h1><p>Broadcast updates to students and teachers</p></div>
      <button class="btn btn-primary" onclick="openAnnouncementModal()">+ New Announcement</button></div>
      <div class="grid grid-2">
        ${items.map(a => `
          <div class="card">
            <div class="flex justify-between gap-8">
              <span class="badge ${a.audience === 'all' ? 'badge-brand' : a.audience === 'students' ? 'badge-info' : a.audience === 'teachers' ? 'badge-pink' : 'badge-warning'}">${a.audience}</span>
              <button class="btn btn-sm btn-danger-soft" onclick="deleteAnnouncement('${a._id}')">🗑️</button>
            </div>
            <b class="mt-12" style="display:block;font-size:15px">${escapeHtml(a.title)}</b>
            <p class="text-sm text-2 mt-8 line-clamp-2">${escapeHtml(a.body)}</p>
            <div class="subject-meta mt-12">
              <span>👤 ${escapeHtml(a.creator || 'System')}</span>
              ${a.course ? `<span>📚 ${escapeHtml(a.course)}</span>` : ''}
              <span>🕐 ${timeAgo(a.createdAt)}</span>
            </div>
          </div>`).join('') || emptyState('📢', 'No announcements', 'Post your first announcement.')
      }
      </div>`;
    },
  });

  function openAnnouncementModal() {
    Modal.open({
      title: 'New Announcement',
      body: `<div class="field"><label>Audience</label><select class="select" id="annAudience">
        <option value="all">Everyone</option><option value="students">All Students</option><option value="teachers">All Teachers</option><option value="department">Department</option></select></div>
      <div class="field hide" id="annDeptWrap"><label>Department</label><select class="select" id="annDept"></select></div>
      <div class="field"><label>Title</label><input class="input" id="annTitle" placeholder="e.g. Midterm schedule announced"></div>
      <div class="field"><label>Message</label><textarea class="textarea" id="annBody" rows="4"></textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="annSave">Publish</button>`,
    });
    const ov = Modal.current;
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    api('GET', '/api/departments').then(r => {
      ov.querySelector('#annDept').innerHTML = r.data.map(d => `<option value="${d._id}">${escapeHtml(d.name)}</option>`).join('');
    });
    ov.querySelector('#annAudience').addEventListener('change', () => {
      ov.querySelector('#annDeptWrap').classList.toggle('hide', ov.querySelector('#annAudience').value !== 'department');
    });
    ov.querySelector('#annSave').onclick = async () => {
      const payload = {
        title: ov.querySelector('#annTitle').value,
        body: ov.querySelector('#annBody').value,
        audience: ov.querySelector('#annAudience').value,
      };
      if (payload.audience === 'department') payload.departmentId = ov.querySelector('#annDept').value;
      try {
        await api('POST', '/api/announcements', payload);
        Toast.show('Published', 'Announcement sent to the selected audience.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
  }

  async function deleteAnnouncement(id) {
    if (!await confirmDialog({ title: 'Delete announcement?', message: 'This announcement will be permanently removed.', confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/announcements/${id}`);
      Toast.show('Deleted', 'Announcement removed.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= SETTINGS ================= */
  App.route('settings', {
    title: 'Settings',
    async render() {
      const res = await api('GET', '/api/settings');
      const s = res.data;
      const uni = s.university || {};
      const email = s.email || {};
      const sec = s.security || {};
      const att = s.attendance || { threshold: 70 };
      const sys = s.system || {};
      return `
      <div class="page-head"><div><h1>System Settings</h1><p>University profile, email, security and attendance rules</p></div></div>
      <div class="card mb-20">
        <div class="card-head"><h3>🏛️ University Information</h3></div>
        <div class="form-grid">
          <div class="field" style="grid-column:1/-1;display:flex;align-items:center;gap:16px">
            <div id="stUniLogoPreview" style="width:60px;height:60px;border-radius:12px;background:var(--bg-soft);display:flex;align-items:center;justify-content:center;border:1px solid var(--card-border);overflow:hidden">
              ${uni.logo ? `<img src="${uni.logo}" style="width:100%;height:100%;object-fit:cover">` : '<span style="font-size:24px">🏛️</span>'}
            </div>
            <div>
              <button class="btn btn-sm btn-outline" onclick="document.getElementById('stLogoInput').click()">Upload Logo</button>
              <input type="file" id="stLogoInput" accept="image/*" class="hide">
              <input type="hidden" id="stUniLogo" value="${escapeHtml(uni.logo || '')}">
              <div class="text-xs text-3 mt-4">Max 2MB. Recommended size: 256x256</div>
            </div>
          </div>
          <div class="field"><label>University Name</label><input class="input" id="stUniName" value="${escapeHtml(uni.name || '')}"></div>
          <div class="field"><label>Short Name</label><input class="input" id="stUniShort" value="${escapeHtml(uni.shortName || '')}"></div>
          <div class="field"><label>Address</label><input class="input" id="stUniAddress" value="${escapeHtml(uni.address || '')}"></div>
          <div class="field"><label>Contact Email</label><input class="input" id="stUniEmail" value="${escapeHtml(uni.contactEmail || '')}"></div>
          <div class="field"><label>Phone</label><input class="input" id="stUniPhone" value="${escapeHtml(uni.phone || '')}"></div>
          <div class="field"><label>Website</label><input class="input" id="stUniWeb" value="${escapeHtml(uni.website || '')}"></div>
          <div class="field"><label>Session</label><input class="input" id="stUniSession" value="${escapeHtml(uni.session || '')}"></div>
        </div>
      </div>
      <div class="card mb-20">
        <div class="card-head"><h3>📅 Attendance Rules</h3></div>
        <div class="form-grid">
          <div class="field"><label>Minimum Attendance (%)</label><input class="input" id="stAttThreshold" type="number" value="${att.threshold ?? 70}" min="0" max="100"></div>
        </div>
        <p class="text-xs text-3">Students below this percentage are flagged as at-risk and become eligible for automatic warning emails.</p>
      </div>
      <div class="card mb-20">
        <div class="card-head"><h3>🔒 Security</h3></div>
        <div class="form-grid">
          <div class="field"><label>Session Lifetime (hours)</label><input class="input" id="stSecHours" type="number" value="${sec.sessionLifetimeHours ?? 8}" min="1"></div>
          <div class="field"><label>Self-Registration</label><select class="select" id="stReg"><option value="1" ${sec.allowRegistration ? 'selected' : ''}>Enabled</option><option value="0" ${!sec.allowRegistration ? 'selected' : ''}>Disabled</option></select></div>
        </div>
      </div>
      <div class="card mb-20">
        <div class="card-head"><h3>📧 Email Configuration</h3></div>
        <div class="form-grid">
          <div class="field"><label>Transport</label><select class="select" id="stMailTransport"><option value="log" ${email.transport === 'log' ? 'selected' : ''}>Log only (dev)</option><option value="smtp" ${email.transport === 'smtp' ? 'selected' : ''}>SMTP</option></select></div>
          <div class="field"><label>From Address</label><input class="input" id="stMailFrom" value="${escapeHtml(email.fromAddress || '')}"></div>
          <div class="field"><label>From Name</label><input class="input" id="stMailName" value="${escapeHtml(email.fromName || '')}"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>⚙️ System</h3></div>
        <div class="form-grid">
          <div class="field"><label>Current Semester</label><input class="input" id="stSysSem" value="${escapeHtml(sys.semester || '')}"></div>
          <div class="field"><label>Application Mode</label><select class="select" id="stSysMode"><option value="live" ${sys.applicationMode === 'live' ? 'selected' : ''}>Live</option><option value="maintenance" ${sys.applicationMode === 'maintenance' ? 'selected' : ''}>Maintenance</option></select></div>
        </div>
      </div>
      <div class="mt-20 flex gap-8">
        <button class="btn btn-primary" id="stSave">💾 Save Settings</button>
      </div>`;
    },
    after() {
      document.getElementById('stSave').onclick = async () => {
        const q = (n) => document.getElementById(n);
        const payload = {
          university: {
            name: q('stUniName').value, shortName: q('stUniShort').value, address: q('stUniAddress').value,
            contactEmail: q('stUniEmail').value, phone: q('stUniPhone').value, website: q('stUniWeb').value,
            session: q('stUniSession').value, logo: q('stUniLogo').value
          },
          attendance: { threshold: parseInt(q('stAttThreshold').value) || 70 },
          security: { sessionLifetimeHours: parseInt(q('stSecHours').value) || 8, allowRegistration: q('stReg').value === '1' },
          email: { transport: q('stMailTransport').value, fromAddress: q('stMailFrom').value, fromName: q('stMailName').value },
          system: { semester: q('stSysSem').value, applicationMode: q('stSysMode').value },
        };
        const btn = q('stSave');
        btn.disabled = true; btn.textContent = 'Saving…';
        try {
          await api('PUT', '/api/settings', payload);
          Toast.show('Saved', 'System settings updated.', 'success');
          btn.disabled = false; btn.textContent = '💾 Save Settings';
          setTimeout(() => location.reload(), 1000); // Reload to apply logo changes
        } catch (e) { Toast.show('Error', e.message, 'error'); btn.disabled = false; btn.textContent = '💾 Save Settings'; }
      };

      const logoInput = document.getElementById('stLogoInput');
      logoInput.onchange = async () => {
        if (!logoInput.files[0]) return;
        const fd = new FormData();
        fd.append('files[]', logoInput.files[0]);
        fd.append('folder', 'system');
        try {
          const res = await api('POST', '/api/upload', fd);
          if (res.data && res.data[0]) {
            document.getElementById('stUniLogo').value = res.data[0].url;
            document.getElementById('stUniLogoPreview').innerHTML = `<img src="${res.data[0].url}" style="width:100%;height:100%;object-fit:cover">`;
          }
        } catch (e) { Toast.show('Error', 'Failed to upload logo', 'error'); }
      };
    },
  });

  /* ================= PROFILE ================= */
  App.route('profile', {
    title: 'My Profile',
    async render() {
      const me = App.user();
      let full = null;
      try { const r = await api('GET', '/api/auth/me'); full = r.data; } catch (e) {}
      const f = full || me;
      return `
      <div class="page-head"><div><h1>My Profile</h1><p>Manage your administrator account</p></div></div>
      <div class="grid grid-3">
        <div class="card">
          <div style="display:flex;flex-direction:column;align-items:center;padding:10px 0">
            <div id="pAvatarPreview" style="display:flex;justify-content:center">${avatarHtml(me.fullName, me.avatar, 'xl')}</div>
            <b class="mt-12" style="font-size:17px">${escapeHtml(me.fullName)}</b>
            <span class="badge badge-brand mt-8">Administrator</span>
            <button class="btn btn-sm btn-outline mt-16" onclick="document.getElementById('avatarInput').click()">📷 Choose Photo</button>
            <input type="file" id="avatarInput" accept="image/*" class="hide">
          </div>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Personal Information</h3></div>
          <div class="form-grid">
            <div class="field"><label>Full Name</label><input class="input" id="pName" value="${escapeHtml(f.profile?.fullName || me.fullName)}"></div>
            <div class="field"><label>Email</label><input class="input" value="${escapeHtml(me.email)}" disabled></div>
            <div class="field"><label>Phone</label><input class="input" id="pPhone" value="${escapeHtml(f.profile?.phone || '')}"></div>
            <div class="field"><label>Address</label><input class="input" id="pAddress" value="${escapeHtml(f.profile?.address || '')}"></div>
            <div class="field"><label>Gender</label><select class="select" id="pGender"><option value="">Select</option><option value="Male" ${f.profile?.gender === 'Male' ? 'selected' : ''}>Male</option><option value="Female" ${f.profile?.gender === 'Female' ? 'selected' : ''}>Female</option><option value="Other" ${f.profile?.gender === 'Other' ? 'selected' : ''}>Other</option></select></div>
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
      const avatarInput = document.getElementById('avatarInput');
      avatarInput.onchange = () => {
        if (avatarInput.files[0]) {
          const reader = new FileReader();
          reader.onload = e => {
            document.getElementById('pAvatarPreview').innerHTML = `<img src="${e.target.result}" style="width:80px;height:80px;border-radius:50%;object-fit:cover">`;
          };
          reader.readAsDataURL(avatarInput.files[0]);
        }
      };

      document.getElementById('pSave').onclick = async () => {
        try {
          const fd = new FormData();
          fd.append('fullName', document.getElementById('pName').value);
          fd.append('phone', document.getElementById('pPhone').value);
          fd.append('address', document.getElementById('pAddress').value);
          fd.append('gender', document.getElementById('pGender').value);
          if (avatarInput.files[0]) fd.append('avatar', avatarInput.files[0]);
          
          await api('POST', '/api/profile', fd, { isForm: true });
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



  window.initApp = initApp;
  window.openDeptModal = openDeptModal;
  window.deleteDept = deleteDept;
  window.openProgramModal = openProgramModal;
  window.deleteProgram = deleteProgram;
  window.openCourseModal = openCourseModal;
  window.openEnrollModal = openEnrollModal;
  window.unenrollStudent = unenrollStudent;
  window.removeCourseResource = removeCourseResource;
  window.openStudentModal = openStudentModal;
  window.toggleStudent = toggleStudent;
  window.deleteStudent = deleteStudent;
  window.importStudents = importStudents;
  window.exportStudents = exportStudents;
  window.openTeacherModal = openTeacherModal;
  window.toggleTeacher = toggleTeacher;
  window.resetPassword = resetPassword;
  window.deleteTeacher = deleteTeacher;
  if (typeof openAdminTicket !== 'undefined') window.openAdminTicket = openAdminTicket;
  window.openAnnouncementModal = openAnnouncementModal;
  window.deleteAnnouncement = deleteAnnouncement;
})();

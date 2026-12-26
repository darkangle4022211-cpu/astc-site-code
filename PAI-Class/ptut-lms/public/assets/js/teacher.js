/* ============================================================
   PTUT LMS — Teacher Portal
   ============================================================ */

(() => {
  const { api, Toast, Modal, confirmDialog, skeleton, emptyState, timeAgo, fmtDate, fmtDateTime, avatarHtml, escapeHtml, fileIcon, initials } = App;

  function setTitle(t) { Shell.updateTopbarTitle(t); }

  async function initApp() {
    const me = App.user();
    await Shell.renderShell({
      title: 'Teacher Dashboard',
      nav: [
        { label: 'Main', items: [
          { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
          { route: 'subjects', label: 'My Courses', icon: 'subjects' },
          { route: 'resources', label: 'Course Resources', icon: 'assignments', badge: 'AI' },
          { route: 'attendance', label: 'Attendance', icon: 'attendance' },
          { route: 'assignments', label: 'Assignments', icon: 'assignments', badge: 'AI' },
          { route: 'quizzes', label: 'Quizzes', icon: 'assignments', badge: 'AI' },
          { route: 'grading', label: 'Grading', icon: 'results', badge: 'AI' },
          { route: 'appeals', label: 'Attendance Appeals', icon: 'tickets' },
          { route: 'results', label: 'Results', icon: 'results' },
          { route: 'warnings', label: 'Attendance Warnings', icon: 'warnings' },
        ]},
        { label: 'Communication', items: [
          { route: 'messages', label: 'Messages', icon: 'chat' },
          { route: 'copilot', label: 'Executive Copilot', icon: 'dashboard', badge: 'AI' },
        ]},
        { label: 'Account', items: [
          { route: 'profile', label: 'Profile', icon: 'profile' },
        ]},
      ],
    });
    Shell.startPolling();
    setTitle('Teacher Dashboard');
  }

  async function myCourses() {
    const res = await api('GET', '/api/courses?teacherId=' + encodeURIComponent(App.user().id));
    return res.data;
  }

  /* ================= DASHBOARD ================= */
  App.route('dashboard', {
    title: 'Teacher Dashboard',
    async render() {
      const res = await api('GET', '/api/dashboard');
      const d = res.data;
      const me = App.user();
      const today = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'short' });

      const classesHtml = d.todayClasses.length ? d.todayClasses.map(t => `
        <div class="activity-item">
          <div class="activity-dot ic-brand">⏰</div>
          <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(t.course?.title || 'Class')}</b>
          <p class="line-clamp-1">${t.slot.startTime} – ${t.slot.endTime} · ${escapeHtml(t.slot.room || '')}</p></div>
          <button class="btn btn-sm btn-soft" onclick="App.navigate('attendance',{id:'${t.course?._id}'})">Mark</button>
        </div>`).join('') : emptyState('🎉', 'No classes today', 'Enjoy your free day or prepare your lessons.');

      const atRiskHtml = (d.atRiskStudents || []).slice(0, 5).map(r => `
        <div class="activity-item">
          <div class="activity-dot ic-danger">⚠️</div>
          <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(r.student?.profile?.fullName || 'Student')}</b>
          <p class="line-clamp-1">${escapeHtml(r.course?.title || '')} · ${r.percentage}%</p></div>
          <button class="btn btn-sm btn-ghost" onclick="App.navigate('warnings')">Warn</button>
        </div>`).join('') || emptyState('✅', 'All good', 'No students below the attendance threshold.');

      const leavesHtml = (d.leaveRequests || []).slice(0, 4).map(l => `
        <div class="activity-item">
          <div class="activity-dot ic-warning">🌴</div>
          <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(l.student?.fullName || 'Student')}</b>
          <p class="line-clamp-1">${escapeHtml(l.course?.title || '')} · ${escapeHtml(l.date || '')}</p></div>
          <button class="btn btn-sm btn-ghost" onclick="App.navigate('leaves')">Review</button>
        </div>`).join('') || emptyState('🌴', 'No leave requests', 'No pending leave requests.');

      const activityHtml = (d.recentActivity || []).map(a => `
        <div class="activity-item"><div class="activity-dot ic-gray">·</div>
        <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(a.action)}</b><small class="text-3">${timeAgo(a.createdAt)}</small></div></div>`).join('') || emptyState('·', 'No recent activity', 'Your actions will appear here.');

      return `
      <div class="welcome-banner anim-up">
        <h1>Welcome, ${escapeHtml(me.fullName.split(' ')[0])} 👋</h1>
        <p>${today} · ${d.courses.length} active course${d.courses.length === 1 ? '' : 's'} · ${d.totalStudents} students</p>
        <div class="wb-actions">
          <button class="btn" onclick="App.navigate('attendance')">📅 Mark Attendance</button>
          <button class="btn ghost-w" onclick="App.navigate('assignments')">📝 New Assignment</button>
        </div>
      </div>

      <!-- Urgent Action Center: filled asynchronously by teacher-grading.js -->
      <div id="actionCenter"></div>

      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '📚', label: 'My Courses', value: d.courses.length, icClass: 'ic-gradient' })}
        ${UI.statCard({ icon: '📝', label: 'Assignments', value: d.pendingAssignments, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📥', label: 'Unsubmitted Work', value: d.unsubmittedSubmissions, icClass: 'ic-warning', trend: 'Needs follow-up', trendType: 'warning' })}
        ${UI.statCard({ icon: '🧑‍🎓', label: 'Students', value: d.totalStudents, icClass: 'ic-pink' })}
      </div>

      <div class="grid grid-3">
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Today's Classes</h3><button class="btn btn-sm btn-ghost" onclick="App.navigate('attendance')">All →</button></div>
          ${classesHtml}
        </div>
        <div class="card">
          <div class="card-head"><h3>⚠️ At-Risk Students</h3><button class="btn btn-sm btn-ghost" onclick="App.navigate('warnings')">Manage →</button></div>
          ${atRiskHtml}
        </div>
        <div class="card">
          <div class="card-head"><h3>🌴 Pending Leave Requests</h3><button class="btn btn-sm btn-ghost" onclick="App.navigate('leaves')">Review →</button></div>
          ${leavesHtml}
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Recent Activity</h3></div>
          ${activityHtml}
        </div>
      </div>`;
    },
    after() {
      if (typeof window.renderActionCenter === 'function') window.renderActionCenter();
    },
  });

  /* ================= COURSE RESOURCES ================= */
  App.route('resources', {
    title: 'Course Resources',
    async render() {
      const courses = await myCourses();
      const courseList = Array.isArray(courses) ? courses : [];

      let allResources = [];
      courseList.forEach(c => {
        const resList = Array.isArray(c.resources) ? c.resources : [];
        resList.forEach(r => {
          allResources.push({ ...r, courseCode: c.courseCode, courseTitle: c.title, courseId: c._id });
        });
      });

      return `
      <div class="page-head flex justify-between items-center" style="flex-wrap:wrap;gap:12px">
        <div>
          <h1>Course Resources</h1>
          <p>Upload lecture slides, notes, PDFs & study materials. Uploaded files are automatically indexed into AI Vector DB for Copilot RAG.</p>
        </div>
        <button class="btn btn-brand btn-md" onclick="window.openUploadResourceModal()"><span style="font-size:18px">+</span> Upload Resource</button>
      </div>

      ${allResources.length === 0 ? emptyState('📁', 'No resources uploaded', 'Upload study materials, PDFs, slides, or links for your students.', '<button class="btn btn-brand btn-md mt-12" onclick="window.openUploadResourceModal()">+ Upload Resource</button>') : `
        <div class="grid grid-2 gap-16 mt-16">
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
                <span class="badge badge-brand">⚡ RAG Indexed</span>
              </div>

              ${r.content ? `<p class="text-sm text-2 line-clamp-3 bg-subtle p-12 rounded">${escapeHtml(r.content)}</p>` : ''}

              <div style="display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:12px;border-top:1px solid var(--border-color)">
                <span class="text-xs text-3">Uploaded ${timeAgo(r.createdAt || new Date())}</span>
                <div style="display:flex;gap:8px">
                  ${r.url || r.link ? `<a href="${escapeHtml(r.url || r.link)}" target="_blank" download class="btn btn-sm btn-soft">📥 Download</a>` : ''}
                  <button class="btn btn-sm btn-outline text-danger" onclick="deleteResource('${r.courseId}', '${r.id}')">🗑️ Remove</button>
                </div>
              </div>
            </div>
          `).join('')}
        </div>
      `}
      `;
    }
  });

  window.openUploadResourceModal = async function() {
    const courses = await myCourses();
    const courseList = Array.isArray(courses) ? courses : [];
    if (courseList.length === 0) {
      Toast.error('You must be assigned to at least one course to upload resources.');
      return;
    }

    Modal.show({
      title: 'Upload Course Resource',
      body: `
        <form id="upload-resource-form" style="display:flex;flex-direction:column;gap:14px">
          <div class="field">
            <label class="form-label required">Select Course</label>
            <select name="courseId" class="select" required>
              ${courseList.map(c => `<option value="${c._id}">${escapeHtml(c.courseCode)} - ${escapeHtml(c.title)}</option>`).join('')}
            </select>
          </div>
          <div class="field">
            <label class="form-label required">Resource Title</label>
            <input type="text" name="title" class="input" placeholder="e.g. Lecture 1: Data Structures Overview" required>
          </div>
          <div class="field">
            <label class="form-label required">Resource Type</label>
            <select name="type" class="select" required>
              <option value="pdf">📄 PDF Document</option>
              <option value="doc">📘 Word Document / Slides</option>
              <option value="study_material">📚 Study Material / Text Notes</option>
              <option value="link">🔗 External Resource Link</option>
            </select>
          </div>
          <div class="field">
            <label class="form-label">Upload File (PDF, DOCX, TXT, Slides, Images)</label>
            <input type="file" name="file" class="input" accept=".pdf,.docx,.doc,.txt,.ppt,.pptx,.png,.jpg,.jpeg">
            <small class="text-xs text-3 mt-4" style="display:block">⚡ File will be automatically converted &amp; indexed into AI RAG Vector DB.</small>
          </div>
          <div class="field">
            <label class="form-label">Or Text Notes / Summary Content</label>
            <textarea name="content" class="textarea" rows="3" placeholder="Type or paste study notes here..."></textarea>
          </div>
          <div class="field" style="margin-bottom:0">
            <label class="form-label">External Link (Optional)</label>
            <input type="url" name="link" class="input" placeholder="https://example.com/resource">
          </div>
        </form>
      `,
      confirmText: '⚡ Upload & Index for AI',
      async onConfirm() {
        const form = document.getElementById('upload-resource-form');
        if (!form.checkValidity()) {
          form.reportValidity();
          return false;
        }
        const formData = new FormData(form);
        const courseId = formData.get('courseId');
        
        Toast.show('Uploading...', 'Uploading file & indexing into AI RAG Vector DB', 'info');
        try {
          const res = await api('POST', `/api/courses/${courseId}/resources`, formData, { isForm: true });
          Toast.show('Resource Published!', 'Resource uploaded & indexed in AI Vector DB successfully.', 'success');
          App.route('resources');
          return true;
        } catch (e) {
          Toast.show('Upload Failed', e.message || 'Error publishing resource', 'error');
          return false;
        }
      }
    });
  };

  window.deleteResource = async function(courseId, resourceId) {
    if (!await confirmDialog('Remove Resource', 'Are you sure you want to remove this resource?')) return;
    try {
      const res = await api('DELETE', `/api/courses/${courseId}/resources`, { resourceId });
      if (res.success) {
        Toast.success('Resource removed.');
        App.route('resources');
      } else {
        Toast.error(res.message || 'Failed to remove resource');
      }
    } catch (e) {
      Toast.error('Error removing resource');
    }
  };

  /* ================= MY COURSES ================= */
  App.route('subjects', {
    title: 'My Courses',
    async render(params) {
      if (params.id) return await renderSubjectDetail(params.id);
      const courses = await myCourses();
      return `
      <div class="page-head"><div><h1>My Courses</h1><p>Courses you are teaching this semester</p></div></div>
      <div class="grid grid-3">
        ${courses.map(c => `
          <div class="card card-hover subject-card cursor anim-up" onclick="App.navigate('subjects',{id:'${c._id}'})">
            <div class="subject-top">
              <span class="subject-code">${escapeHtml(c.courseCode)}</span>
              <span class="badge badge-brand">${c.creditHours} CH</span>
            </div>
            <div><div class="subject-title">${escapeHtml(c.title)}</div>
              <p class="text-sm text-3 line-clamp-2 mt-8">${escapeHtml(c.description || '')}</p></div>
            <div class="subject-meta">
              <span>🧑‍🎓 ${c.studentCount} students</span>
              <span>🎓 Semester ${c.semester}</span>
            </div>
            <div style="display:flex;gap:8px;margin-top:4px;flex-wrap:wrap">
              <button class="btn btn-sm btn-soft" onclick="event.stopPropagation();App.navigate('subjects',{id:'${c._id}'})">Manage</button>
              <button class="btn btn-sm btn-outline" onclick="event.stopPropagation();App.navigate('attendance',{id:'${c._id}'})">Attendance</button>
              <button class="btn btn-sm btn-outline" onclick="event.stopPropagation();App.navigate('results',{id:'${c._id}'})">Results</button>
            </div>
          </div>`).join('') || emptyState('📚', 'No courses assigned', 'You are not assigned to any course yet. Contact the admin.')
      }
      </div>`;
    },
    after(mount, params) {
      if (params.id && typeof window.mountResourceIndexer === 'function') {
        window.mountResourceIndexer(params.id);
      }
    },
  });

  async function renderSubjectDetail(courseId) {
    const [courses, enrollRes] = await Promise.all([
      myCourses(),
      api('GET', `/api/courses/${courseId}/enrollments`),
    ]);
    const course = courses.find(c => c._id === courseId);
    if (!course) return emptyState('❌', 'Course not found', 'This course does not exist.');
    const enrollments = enrollRes.data || [];
    const resources = course.resources || [];
    const docs = resources.filter(r => r.type !== 'link');
    const links = resources.filter(r => r.type === 'link');

    return `
      <button class="btn btn-sm btn-ghost mb-16" onclick="App.navigate('subjects')">← All courses</button>
      <div class="card mb-20 anim-up">
        <div class="flex justify-between gap-16" style="flex-wrap:wrap">
          <div style="min-width:0">
            <span class="subject-code">${escapeHtml(course.courseCode)}</span>
            <h1 style="font-size:22px;font-weight:800;margin-top:2px">${escapeHtml(course.title)}</h1>
            <p class="text-2 text-sm mt-8">${escapeHtml(course.description || '')}</p>
            <div class="subject-meta mt-12">
              <span>🎓 Semester ${course.semester}</span>
              <span>⏱️ ${course.creditHours} Credit Hours</span>
              <span>🧑‍🎓 ${enrollments.length} enrolled</span>
            </div>
          </div>
          <div class="flex gap-8" style="flex-wrap:wrap">
            <button class="btn btn-primary" onclick="App.navigate('attendance',{id:'${courseId}'})">📅 Mark Attendance</button>
            <button class="btn btn-soft" onclick="openAssignmentModal(null,'${courseId}')">📝 New Assignment</button>
            <button class="btn btn-outline" onclick="App.navigate('results',{id:'${courseId}'})">🎓 Manage Results</button>
          </div>
        </div>
      </div>

      <div class="grid grid-3">
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>📂 Study Material</h3><button class="btn btn-sm btn-soft" id="addResBtn">+ Add link</button></div>
          <!-- Drag-and-drop upload that also indexes the file for the subject
               chatbot, with live per-document status underneath. -->
          <div id="resUpload" class="mb-16"></div>
          <div>${docs.length === 0 ? emptyState('📂', 'No material yet', 'Add notes, PDFs or study material for your students.') : docs.map(r => `
            <div class="activity-item"><div class="activity-dot ic-info">${fileIcon(r.title)}</div>
              <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(r.title)}</b><small class="text-3" style="display:block">${r.type}</small></div>
              <button class="btn btn-sm btn-ghost" onclick="removeResource('${courseId}','${r.id}')">✕</button></div>`).join('')}
          </div>
          <div class="divider"></div>
          <div class="card-head"><h3>🔗 Useful Links</h3></div>
          <div>${links.length === 0 ? emptyState('🔗', 'No links yet', 'Add external links for reference.') : links.map(r => `
            <div class="activity-item"><div class="activity-dot ic-warning">🌐</div>
              <div style="flex:1;min-width:0"><b style="font-size:13px">${escapeHtml(r.title)}</b></div>
              <a class="btn btn-sm btn-outline" href="${escapeHtml(r.link)}" target="_blank">Open</a>
              <button class="btn btn-sm btn-ghost" onclick="removeResource('${courseId}','${r.id}')">✕</button></div>`).join('')}
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h3>🧑‍🎓 Enrolled Students</h3><span class="badge badge-brand">${enrollments.length}</span></div>
          <div class="table-wrap">
            <table class="table"><thead><tr><th>Student</th><th>Roll</th><th></th></tr></thead>
            <tbody>${enrollments.map(e => `<tr>
              <td><div class="flex items-center gap-8">${avatarHtml(e.student.profile?.fullName, e.student.profile?.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(e.student.profile?.fullName || '')}</b></div></td>
              <td class="text-sm text-2">${escapeHtml(e.student.rollNumber || '')}</td>
              <td><button class="btn btn-sm btn-ghost" onclick="App.navigate('chat',{id:'${e.student._id}'})">💬</button></td>
            </tr>`).join('') || UI.rowEmpty(3, 'No students enrolled.')}</tbody></table>
          </div>
        </div>
      </div>`;
  }

  function removeResource(courseId, resourceId) {
    api('DELETE', `/api/courses/${courseId}/resources`, { resourceId }).then(() => { Toast.show('Removed', 'Resource removed.', 'success'); App.renderRoute(); }).catch(e => Toast.show('Error', e.message, 'error'));
  }

  /* ================= ATTENDANCE ================= */
  App.route('attendance', {
    title: 'Swipe Attendance',
    async render(params) {
      if (params.id) return await renderMarkSheet(params.id);
      const courses = await myCourses();
      return `
      <div class="page-head"><div><h1>Swipe Attendance</h1><p>Pick a course to mark attendance — swipe right = present, left = absent, down = leave</p></div>
      <button class="btn btn-soft" onclick="App.navigate('sessions')">📂 Session History</button>
      <button class="btn btn-primary" onclick="App.navigate('leaves')">🌴 Leave Requests</button></div>
      <div class="grid grid-3">
        ${courses.map(c => `
          <div class="card card-hover cursor anim-up" onclick="App.navigate('attendance',{id:'${c._id}'})">
            <div class="subject-top"><span class="subject-code">${escapeHtml(c.courseCode)}</span><span class="badge badge-brand">${c.studentCount} students</span></div>
            <div class="subject-title mt-8">${escapeHtml(c.title)}</div>
            <div class="flex gap-8 mt-12">
              <button class="btn btn-sm btn-primary" onclick="event.stopPropagation();App.navigate('attendance',{id:'${c._id}'})">📅 Mark Today</button>
              <button class="btn btn-sm btn-outline" onclick="event.stopPropagation();App.navigate('sessions',{id:'${c._id}'})">Sessions</button>
            </div>
          </div>`).join('') || emptyState('📚', 'No courses', 'You have no courses assigned.')
      }
      </div>`;
    },
    after(mount, params) { if (params.id) wireSwipeSheet(params.id); },
  });

  async function renderMarkSheet(courseId) {
    const today = new Date().toISOString().slice(0, 10);
    let data = { course: { title: '', code: '' }, date: today, students: [], sessionId: null, sessionStatus: null, sessionTitle: '' };
    try {
      const res = await api('GET', `/api/courses/${courseId}/attendance/mark?date=${today}`);
      data = res.data;
    } catch (e) { return emptyState('❌', 'Could not load', e.message); }

    return `
      <div class="page-head mb-12">
        <div><h1>Attendance — ${escapeHtml(data.course.code)}</h1><p>${escapeHtml(data.course.title)} · ${data.students.length} students enrolled</p></div>
        <div class="flex gap-8" style="flex-wrap:wrap">
          <button class="btn btn-ghost" onclick="App.navigate('subjects',{id:'${courseId}'})">← Course</button>
          <button class="btn btn-outline" onclick="App.navigate('sessions',{id:'${courseId}'})">📂 History</button>
        </div>
      </div>

      <!-- Shortcuts & Gestures Legend Banner -->
      <div class="card pad-sm mb-16" style="background:linear-gradient(135deg, #f5f0ff, #eef2ff);border:1px solid #d8b4fe">
        <div style="display:flex;flex-direction:column;gap:8px">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
              <b style="font-size:13.5px;color:var(--brand)">⌨️ Laptop Shortcuts &amp; 📱 Mobile Touch Gestures:</b>
              <span class="text-xs text-2">(Press keyboard keys or swipe cards below)</span>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;font-size:12px">
            <span class="badge badge-success" style="padding:5px 10px;font-weight:600">🟢 Present: <b>Ctrl+C</b> / <b>P</b> / <b>→</b> / <b>Right Swipe →</b></span>
            <span class="badge badge-danger" style="padding:5px 10px;font-weight:600">🔴 Absent: <b>Ctrl+X</b> / <b>A</b> / <b>←</b> / <b>Left Swipe ←</b></span>
            <span class="badge badge-warning" style="padding:5px 10px;font-weight:600">🟡 Leave: <b>Ctrl+Z</b> / <b>L</b> / <b>↑</b> / <b>Upper Swipe ↑</b></span>
          </div>
        </div>
      </div>

      ${data.sessionStatus === 'submitted' ? `<div class="notice success mb-16">✅ This session was already submitted on ${escapeHtml(data.date)} and cannot be edited.</div>` : ''}

      <div class="card pad-sm mb-16">
        <div class="flex gap-12 items-center flex-wrap">
          <div class="field" style="margin:0"><label>Date</label><input class="input" type="date" id="attDate" value="${escapeHtml(data.date)}"></div>
          <div class="field" style="margin:0;flex:1;min-width:180px"><label>Session Title</label><input class="input" id="attTitle" value="${escapeHtml(data.sessionTitle || '')}" placeholder="e.g. Lecture 12 / Lab Session"></div>
          <div class="flex gap-8">
            <button class="btn btn-outline" id="attSave" ${data.sessionStatus === 'submitted' ? 'disabled' : ''}>💾 Save Draft</button>
            <button class="btn btn-primary" id="attSubmit" ${data.sessionStatus === 'submitted' ? 'disabled' : ''}>✅ Submit Session</button>
          </div>
        </div>

        <!-- Real-Time Attendance Counters -->
        <div class="flex gap-12 items-center mt-12 pt-12 flex-wrap" style="border-top:1px solid var(--border)">
          <b class="text-xs text-3" style="text-transform:uppercase;letter-spacing:0.5px">Live Roster Status:</b>
          <span class="badge badge-success" id="countPresent" style="font-weight:700">🟢 Present: 0</span>
          <span class="badge badge-danger" id="countAbsent" style="font-weight:700">🔴 Absent: 0</span>
          <span class="badge badge-warning" id="countLeave" style="font-weight:700">🟡 Leave: 0</span>
          <span class="badge badge-gray" id="countUnmarked" style="font-weight:700">⚪ Unmarked: ${data.students.length}</span>
          <button class="btn btn-sm btn-ghost ml-auto" id="btnMarkAllPresent" style="font-weight:600">⚡ Mark All Present</button>
        </div>
      </div>

      <!-- Student Swipe / Card List -->
      <div class="swipe-list" id="swipeList">
        ${data.students.map((s, idx) => `
          <div class="swipe-card" data-student="${s.studentId}" data-status="${s.status || ''}" data-index="${idx}">
            <div class="swipe-bg left">🔴 ABSENT (Ctrl+X / ←)</div>
            <div class="swipe-bg up">🟡 LEAVE (Ctrl+Z / ↑)</div>
            <div class="swipe-bg right">🟢 PRESENT (Ctrl+C / →)</div>
            <div class="swipe-main p-12">
              <div class="flex items-center gap-12 flex-1">
                ${avatarHtml(s.fullName, s.avatar, 'md')}
                <div style="min-width:0">
                  <b style="font-size:14px;color:var(--text-1);display:block">${escapeHtml(s.fullName)}</b>
                  <span class="text-xs text-3">${escapeHtml(s.rollNumber || 'ST-00' + (idx+1))}</span>
                </div>
              </div>
              
              <!-- Quick Action Pills -->
              <div class="swipe-status flex gap-6 items-center">
                <button class="btn btn-sm btn-action-present ${s.status === 'present' ? 'active' : ''}" data-action="present">🟢 Present</button>
                <button class="btn btn-sm btn-action-absent ${s.status === 'absent' ? 'active' : ''}" data-action="absent">🔴 Absent</button>
                <button class="btn btn-sm btn-action-leave ${s.status === 'leave' ? 'active' : ''}" data-action="leave">🟡 Leave</button>
              </div>
            </div>
          </div>`).join('')}
      </div>`;
  }

  function wireSwipeSheet(courseId) {
    const list = document.getElementById('swipeList');
    if (!list) return;
    const saveBtn = document.getElementById('attSave');
    const submitBtn = document.getElementById('attSubmit');
    const titleInput = document.getElementById('attTitle');
    const dateInput = document.getElementById('attDate');
    const cards = Array.from(list.querySelectorAll('.swipe-card'));

    const updateCounts = () => {
      let p = 0, a = 0, l = 0, u = 0;
      cards.forEach(c => {
        const st = c.dataset.status;
        if (st === 'present') p++;
        else if (st === 'absent') a++;
        else if (st === 'leave') l++;
        else u++;
      });
      const elP = document.getElementById('countPresent');
      const elA = document.getElementById('countAbsent');
      const elL = document.getElementById('countLeave');
      const elU = document.getElementById('countUnmarked');
      if (elP) elP.textContent = `🟢 Present: ${p}`;
      if (elA) elA.textContent = `🔴 Absent: ${a}`;
      if (elL) elL.textContent = `🟡 Leave: ${l}`;
      if (elU) elU.textContent = `⚪ Unmarked: ${u}`;
    };

    const setCardStatus = (card, status) => {
      card.dataset.status = status;
      card.classList.toggle('marked', !!status);
      
      card.querySelectorAll('[data-action]').forEach(btn => {
        const act = btn.dataset.action;
        btn.classList.toggle('active', act === status);
      });

      updateCounts();
    };

    cards.forEach((card) => {
      const main = card.querySelector('.swipe-main');
      const bgLeft = card.querySelector('.swipe-bg.left');
      const bgRight = card.querySelector('.swipe-bg.right');
      const bgUp = card.querySelector('.swipe-bg.up');

      let sx = 0, sy = 0, dx = 0, dy = 0, dragging = false;

      card.querySelectorAll('[data-action]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const act = btn.dataset.action;
          setCardStatus(card, card.dataset.status === act ? '' : act);
        });
      });

      card.addEventListener('pointerdown', (e) => {
        if (['BUTTON', 'INPUT', 'SELECT'].includes(e.target.tagName)) return;
        sx = e.clientX; sy = e.clientY; dx = 0; dy = 0; dragging = true;
        main.style.transition = 'none';
      });

      card.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        dx = e.clientX - sx; dy = e.clientY - sy;

        if (Math.abs(dx) > Math.abs(dy)) {
          main.style.transform = `translateX(${Math.max(-120, Math.min(120, dx))}px)`;
          if (bgRight) bgRight.style.opacity = dx > 20 ? Math.min(1, dx / 60) : 0;
          if (bgLeft) bgLeft.style.opacity = dx < -20 ? Math.min(1, -dx / 60) : 0;
          if (bgUp) bgUp.style.opacity = 0;
        } else if (dy < 0) {
          main.style.transform = `translateY(${Math.max(-90, dy)}px)`;
          if (bgUp) bgUp.style.opacity = dy < -20 ? Math.min(1, -dy / 50) : 0;
          if (bgRight) bgRight.style.opacity = 0;
          if (bgLeft) bgLeft.style.opacity = 0;
        }
      });

      const resetPos = () => {
        dragging = false;
        main.style.transition = 'transform .2s ease-out';
        main.style.transform = '';
        if (bgRight) bgRight.style.opacity = 0;
        if (bgLeft) bgLeft.style.opacity = 0;
        if (bgUp) bgUp.style.opacity = 0;
      };

      card.addEventListener('pointerup', () => {
        if (!dragging) return;
        if (Math.abs(dx) > Math.abs(dy)) {
          if (dx >= 45) setCardStatus(card, 'present'); // Right swipe = Present
          else if (dx <= -45) setCardStatus(card, 'absent'); // Left swipe = Absent
        } else if (dy <= -40) { // Upper swipe = Leave
          setCardStatus(card, 'leave');
        }
        resetPos();
      });

      card.addEventListener('pointercancel', resetPos);
    });

    // Laptop Keyboard Shortcuts Listener
    const handleKeyDown = (e) => {
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;

      const isCtrl = e.ctrlKey || e.metaKey;
      const key = e.key.toLowerCase();

      let targetStatus = null;
      if ((isCtrl && key === 'c') || key === 'p' || e.key === 'ArrowRight') {
        targetStatus = 'present';
        e.preventDefault();
      } else if ((isCtrl && key === 'x') || key === 'a' || e.key === 'ArrowLeft') {
        targetStatus = 'absent';
        e.preventDefault();
      } else if ((isCtrl && key === 'z') || key === 'l' || e.key === 'ArrowUp') {
        targetStatus = 'leave';
        e.preventDefault();
      }

      if (targetStatus) {
        let firstUnmarked = cards.find(c => !c.dataset.status);
        if (!firstUnmarked) firstUnmarked = cards[0];
        if (firstUnmarked) {
          setCardStatus(firstUnmarked, targetStatus);
          firstUnmarked.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          firstUnmarked.style.transition = 'transform 0.15s';
          firstUnmarked.style.transform = 'scale(1.02)';
          setTimeout(() => { firstUnmarked.style.transform = ''; }, 150);
        }
      }
    };

    if (window._attKeyHandler) window.removeEventListener('keydown', window._attKeyHandler);
    window._attKeyHandler = handleKeyDown;
    window.addEventListener('keydown', handleKeyDown);

    // Mark All Present Button
    const btnMarkAll = document.getElementById('btnMarkAllPresent');
    if (btnMarkAll) {
      btnMarkAll.onclick = () => {
        cards.forEach(c => setCardStatus(c, 'present'));
      };
    }

    updateCounts();

    const doSave = async (submit) => {
      const records = cards.map(c => ({ studentId: c.dataset.student, status: c.dataset.status || 'present' }));
      const payload = { courseId, date: dateInput.value, sessionTitle: titleInput.value.trim() || 'Regular class', records };
      const btn = submit ? submitBtn : saveBtn;
      const old = btn.textContent;
      btn.disabled = true; btn.textContent = submit ? 'Submitting…' : 'Saving…';
      try {
        const res = await api('POST', '/api/attendance/save', payload);
        if (submit) {
          await api('POST', `/api/attendance/${res.data.sessionId}/submit`);
          Toast.show('Session submitted', 'Attendance saved and submitted. Absent students were notified.', 'success');
        } else {
          Toast.show('Draft saved', `${res.data.count} students marked.`, 'success');
        }
        App.renderRoute();
      } catch (e) {
        Toast.show('Error', e.message, 'error');
        btn.disabled = false; btn.textContent = old;
      }
    };

    saveBtn.onclick = () => doSave(false);
    submitBtn.onclick = () => doSave(true);
    dateInput.onchange = () => App.renderRoute();
  }

  /* ---------- Sessions history ---------- */
  App.route('sessions', {
    title: 'Attendance Sessions',
    async render(params) {
      const courses = await myCourses();
      if (params.id) {
        const res = await api('GET', `/api/courses/${params.id}/attendance/sessions`);
        const course = courses.find(c => c._id === params.id);
        const sessions = res.data;
        return `
        <div class="page-head"><div><h1>Sessions — ${escapeHtml(course?.courseCode || '')}</h1><p>${escapeHtml(course?.title || '')}</p></div>
        <button class="btn btn-ghost" onclick="App.navigate('attendance')">← All courses</button></div>
        <div class="card">
          <div class="table-wrap">
            <table class="table"><thead><tr><th>Date</th><th>Title</th><th>Present</th><th>Absent</th><th>Leave</th><th>Status</th><th></th></tr></thead>
            <tbody>${sessions.map(s => `<tr>
              <td><b style="font-size:13px">${escapeHtml(s.date)}</b></td>
              <td class="text-sm text-2">${escapeHtml(s.sessionTitle || '—')}</td>
              <td><span class="badge badge-success">${s.summary?.present ?? 0}</span></td>
              <td><span class="badge badge-danger">${s.summary?.absent ?? 0}</span></td>
              <td><span class="badge badge-warning">${s.summary?.leave ?? 0}</span></td>
              <td>${s.status === 'submitted' ? '<span class="badge badge-success">Submitted</span>' : '<span class="badge badge-gray">Draft</span>'}</td>
              <td><button class="btn btn-sm btn-ghost" onclick="openSessionDetail('${s._id}')">View</button></td>
            </tr>`).join('') || UI.rowEmpty(7, 'No attendance sessions yet.')}</tbody></table>
          </div>
        </div>`;
      }
      return `
      <div class="page-head"><div><h1>Attendance Sessions</h1><p>View past attendance records for your courses</p></div>
      <button class="btn btn-ghost" onclick="App.navigate('attendance')">← Back</button></div>
      <div class="grid grid-3">
        ${courses.map(c => `<div class="card card-hover cursor anim-up" onclick="App.navigate('sessions',{id:'${c._id}'})">
          <div class="subject-top"><span class="subject-code">${escapeHtml(c.courseCode)}</span></div>
          <div class="subject-title mt-8">${escapeHtml(c.title)}</div>
        </div>`).join('') || emptyState('📚', 'No courses', 'No courses assigned.')}
      </div>`;
    },
    after(mount, params) { if (params.id) wireSessionsAfter(); },
  });

  function wireSessionsAfter() {}

  async function openSessionDetail(id) {
    const res = await api('GET', `/api/attendance/${id}`);
    const { session, course, records } = res.data;
    Modal.open({
      title: 'Session — ' + session.date + (session.sessionTitle ? ' · ' + session.sessionTitle : ''),
      size: 'lg',
      body: `
        <div class="flex gap-8 mb-16">
          <span class="badge badge-brand">${escapeHtml(course?.courseCode || '')}</span>
          <span class="badge ${session.status === 'submitted' ? 'badge-success' : 'badge-gray'}">${session.status}</span>
        </div>
        <div class="table-wrap"><table class="table"><thead><tr><th>Student</th><th>Roll</th><th>Status</th></tr></thead>
        <tbody>${records.map(r => `<tr>
          <td><div class="flex items-center gap-8">${avatarHtml(r.fullName, r.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(r.fullName)}</b></div></td>
          <td class="text-sm text-2">${escapeHtml(r.rollNumber || '')}</td>
          <td><span class="badge ${r.status === 'present' ? 'badge-success' : r.status === 'absent' ? 'badge-danger' : 'badge-warning'}">${r.status}</span></td>
        </tr>`).join('') || UI.rowEmpty(3, 'No records.')}</tbody></table></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Close</button>`,
    });
    Modal.current.querySelector('[data-mclose]').onclick = () => Modal.close();
  }

  /* ---------- Leave requests ---------- */
  App.route('leaves', {
    title: 'Leave Requests',
    async render() {
      const res = await api('GET', '/api/leaves');
      const leaves = res.data;
      return `
      <div class="page-head"><div><h1>Leave Requests</h1><p>Approve or reject student leave requests</p></div></div>
      <div class="card">
        ${leaves.length === 0 ? emptyState('🌴', 'No leave requests', 'No students have requested leave yet.') : `
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Course</th><th>Date</th><th>Reason</th><th>Status</th><th></th></tr></thead>
          <tbody>${leaves.map(l => `<tr>
            <td><div class="flex items-center gap-8">${avatarHtml(l.student?.fullName, l.student?.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(l.student?.fullName || '')}</b></div></td>
            <td><b style="font-size:12.5px">${escapeHtml(l.course?.code || '')}</b></td>
            <td class="text-sm text-2">${escapeHtml(l.date || '')}</td>
            <td class="text-sm text-2" style="max-width:220px" title="${escapeHtml(l.reason)}"><span class="line-clamp-1">${escapeHtml(l.reason)}</span></td>
            <td><span class="badge ${l.status === 'approved' ? 'badge-success' : l.status === 'rejected' ? 'badge-danger' : 'badge-warning'}">${l.status}</span></td>
            <td>${l.status === 'pending' ? `<div class="flex gap-8"><button class="btn btn-sm btn-success" onclick="updateLeave('${l._id}','approved')">✓</button><button class="btn btn-sm btn-danger" onclick="updateLeave('${l._id}','rejected')">✕</button></div>` : '—'}</td>
          </tr>`).join('')}</tbody></table>
        </div>`}
      </div>`;
    },
  });

  async function updateLeave(id, status) {
    try {
      await api('PUT', `/api/leaves/${id}`, { status });
      Toast.show('Updated', 'Leave request ' + status + '.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= ASSIGNMENTS ================= */
  App.route('assignments', {
    title: 'Assignments',
    async render() {
      const res = await api('GET', '/api/assignments/teacher');
      const items = res.data;
      return `
      <div class="page-head"><div><h1>Assignments <span class="badge badge-brand">⚡ AI Auto-Graded</span></h1><p>Create and manage course assignments with automatic AI grading &amp; document inspection</p></div>
      <button class="btn btn-primary" onclick="openAssignmentModal()">+ New Assignment</button></div>
      <div class="grid grid-2">
        ${items.map(a => `
          <div class="card card-hover">
            <div class="flex justify-between gap-8 mb-8">
              <span class="subject-code">${escapeHtml(a.course?.code || '')}</span>
              <span class="badge ${a.status === 'draft' ? 'badge-gray' : 'badge-success'}">${a.status}</span>
            </div>
            <b style="font-size:15px">${escapeHtml(a.title)}</b>
            <p class="text-sm text-2 line-clamp-2 mt-8">${escapeHtml(a.description || '')}</p>
            <div class="subject-meta mt-12">
              <span>⏰ ${fmtDateTime(a.deadline)}</span>
              <span>🏆 ${a.maxMarks} marks</span>
              <span>📥 ${a.stats?.submitted ?? 0}/${a.stats?.enrolled ?? 0} submitted</span>
            </div>
            <div class="flex gap-8 mt-14" style="flex-wrap:wrap">
              <button class="btn btn-sm btn-primary" onclick="App.navigate('assignment-detail',{id:'${a._id}'})">📥 View Submissions</button>
              <button class="btn btn-sm btn-outline" onclick="openAssignmentModal('${a._id}')">✏️ Edit</button>
              <button class="btn btn-sm btn-danger-soft" onclick="deleteAssignment('${a._id}','${escapeHtml(a.title).replace(/'/g, "\\'")}')">🗑️</button>
            </div>
          </div>`).join('') || emptyState('📝', 'No assignments yet', 'Create your first assignment to get started.')
      }
      </div>`;
    },
  });

  async function openAssignmentModal(id, preselectCourse) {
    let a = null;
    if (id) {
      const res = await api('GET', `/api/assignments/${id}`);
      a = res.data.assignment;
    }
    const courses = await myCourses();
    const opts = courses.map(c => `<option value="${c._id}" ${(preselectCourse === c._id) || (a && a.courseId === c._id) ? 'selected' : ''}>${escapeHtml(c.courseCode)} — ${escapeHtml(c.title)}</option>`).join('');

    const ov = Modal.open({
      title: id ? 'Edit Assignment' : 'New Assignment',
      size: 'lg',
      body: `
        <div class="field"><label>Course</label><select class="select" id="asCourse">${opts}</select></div>
        <div class="field"><label>Title</label><input class="input" id="asTitle" value="${a ? escapeHtml(a.title) : ''}" placeholder="e.g. Assignment 1: Data Structures"></div>
        <div class="field"><label>Description</label><textarea class="textarea" id="asDesc" rows="3">${a ? escapeHtml(a.description || '') : ''}</textarea></div>
        <div class="field"><label>Instructions</label><textarea class="textarea" id="asInst" rows="2">${a ? escapeHtml(a.instructions || '') : ''}</textarea></div>
        <div class="form-grid">
          <div class="field"><label>Deadline</label><input class="input" type="datetime-local" id="asDeadline" value="${a ? toLocalInput(a.deadline) : ''}"></div>
          <div class="field"><label>Max Marks</label><input class="input" type="number" id="asMarks" value="${a ? a.maxMarks : 20}" min="1"></div>
          <div class="field"><label>Status</label><select class="select" id="asStatus"><option value="active" ${a && a.status === 'active' ? 'selected' : ''}>Active</option><option value="draft" ${a && a.status === 'draft' ? 'selected' : ''}>Draft</option></select></div>
        </div>
        ${a && a.attachments && a.attachments.length ? `<div class="field"><label>Current Attachments</label><div class="flex gap-8" style="flex-wrap:wrap">${a.attachments.map(f => `<div class="pill">${fileIcon(f.name)} ${escapeHtml(f.name)} <button class="uf-rm" style="display:inline;margin-left:6px" onclick="removeAssFile('${a._id}','${escapeHtml(f.url).replace(/'/g, "\\'")}')">✕</button></div>`).join('')}</div></div>` : ''}
        <div class="field"><label>Add Attachments</label><div id="asFiles"></div></div>
        <div class="field mt-12" style="background:#f8fafc;padding:12px;border-radius:10px;border:1px dashed var(--brand)">
          <label class="font-semibold" style="color:var(--brand);display:block;margin-bottom:6px">📤 Upload Teacher Sample Solution / Answer Key <span class="text-3 text-xs">(optional — AI &amp; OCR will grade student work against this key)</span></label>
          ${a && a.sampleSolutionFile ? `<div class="text-xs mb-8 text-success">✓ Current Sample Key: <b>${escapeHtml(a.sampleSolutionFile.name || 'Sample Solution')}</b></div>` : ''}
          <input class="input" type="file" id="asSampleFile" accept=".pdf,.png,.jpg,.jpeg,.docx,.txt,.md">
        </div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="asSave">${id ? 'Save Changes' : 'Create Assignment'}</button>`,
    });

    const fu = UI.fileUpload({ id: 'asUpload' });
    ov.querySelector('#asFiles').appendChild(fu.root);
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();

    ov.querySelector('#asSave').onclick = async () => {
      const btn = ov.querySelector('#asSave');
      const sampleFileInput = ov.querySelector('#asSampleFile');
      const payload = {
        courseId: ov.querySelector('#asCourse').value,
        title: ov.querySelector('#asTitle').value,
        description: ov.querySelector('#asDesc').value,
        instructions: ov.querySelector('#asInst').value,
        deadline: ov.querySelector('#asDeadline').value,
        maxMarks: ov.querySelector('#asMarks').value,
        status: ov.querySelector('#asStatus').value,
      };
      btn.disabled = true; btn.textContent = id ? 'Saving…' : 'Creating…';
      try {
        if (id) {
          const fd = new FormData();
          Object.entries(payload).forEach(([k, v]) => fd.append(k, v));
          if (sampleFileInput && sampleFileInput.files.length) {
            fd.append('sampleSolution', sampleFileInput.files[0]);
          }
          await api('PUT', `/api/assignments/${id}`, fd);
          if (fu.files.length) {
            const fdFiles = new FormData();
            fu.files.forEach(f => fdFiles.append('files[]', f, f.name));
            await api('POST', `/api/assignments/${id}/files`, fdFiles);
          }
        } else {
          const fd = new FormData();
          Object.entries(payload).forEach(([k, v]) => fd.append(k, v));
          fu.files.forEach(f => fd.append('files[]', f, f.name));
          if (sampleFileInput && sampleFileInput.files.length) {
            fd.append('sampleSolution', sampleFileInput.files[0]);
          }
          await api('POST', '/api/assignments', fd);
        }
        Toast.show('Saved', id ? 'Assignment updated.' : 'Assignment created and students notified.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) {
        Toast.show('Error', e.message, 'error');
        btn.disabled = false; btn.textContent = id ? 'Save Changes' : 'Create Assignment';
      }
    };
  }

  async function removeAssFile(assId, url) {
    try {
      await api('DELETE', `/api/assignments/${assId}/files`, { url });
      Toast.show('Removed', 'File removed.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  async function deleteAssignment(id, title) {
    if (!await confirmDialog({ title: 'Delete assignment?', message: `"${title}" and all student submissions will be permanently deleted.`, confirmText: 'Delete', danger: true })) return;
    try {
      await api('DELETE', `/api/assignments/${id}`);
      Toast.show('Deleted', 'Assignment deleted.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ---------- Assignment detail / submissions ---------- */
  App.route('assignment-detail', {
    title: 'Submissions',
    async render(params) {
      const [detailRes, subsRes] = await Promise.all([
        api('GET', `/api/assignments/${params.id}`),
        api('GET', `/api/assignments/${params.id}/submissions`),
      ]);
      const { assignment, course } = detailRes.data;
      const { submissions, pending } = subsRes.data;
      return `
      <div class="page-head"><div><h1>Submissions</h1><p>${escapeHtml(course?.title || '')} · ${escapeHtml(assignment.title)}</p></div>
      <button class="btn btn-ghost" onclick="App.navigate('assignments')">← All assignments</button></div>
      <div class="grid grid-4 mb-20">
        ${UI.statCard({ icon: '🧑‍🎓', label: 'Enrolled', value: submissions.length + pending.length, icClass: 'ic-info' })}
        ${UI.statCard({ icon: '📥', label: 'Submitted', value: submissions.length, icClass: 'ic-success' })}
        ${UI.statCard({ icon: '⏳', label: 'Pending', value: pending.length, icClass: 'ic-warning' })}
        ${UI.statCard({ icon: '🏆', label: 'Max Marks', value: assignment.maxMarks, icClass: 'ic-pink' })}
      </div>
      <div class="card mb-20">
        <div class="card-head"><h3>📥 Submitted (${submissions.length})</h3></div>
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Submitted</th><th>Version</th><th>AI Detection</th><th>Marks</th><th>Status</th><th></th></tr></thead>
          <tbody>${submissions.map(s => {
            const sub = s.submission;
            const aiFlag = sub.aiDetected
              ? `<span class="badge badge-danger" title="Flagged as AI-Generated Content">🚨 ${Math.round(sub.aiProbability || 85)}% AI</span>`
              : (sub.aiProbability >= 45
                ? `<span class="badge badge-warning" title="Likely AI-Assisted">⚠️ ${Math.round(sub.aiProbability)}% AI</span>`
                : `<span class="badge badge-success" title="Passed AI Detection Check">✅ Human</span>`);
            return `<tr>
            <td><div class="flex items-center gap-8">${avatarHtml(s.student.fullName, s.student.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(s.student.fullName)}</b><span class="text-xs text-3">${escapeHtml(s.student.rollNumber || '')}</span></div></td>
            <td class="text-sm text-2">${fmtDateTime(sub.submittedAt)}</td>
            <td class="text-sm">v${sub.version ?? 1}</td>
            <td class="text-sm">${aiFlag}</td>
            <td class="text-sm"><b>${sub.graded ? sub.marks + '/' + assignment.maxMarks : '—'}</b></td>
            <td>${sub.graded ? '<span class="badge badge-success">Graded</span>' : '<span class="badge badge-warning">Pending</span>'}</td>
            <td><button class="btn btn-sm btn-soft" onclick="openGradeModal('${sub._id}','${s.student.fullName}',${sub.marks ?? ''},${assignment.maxMarks},'${escapeHtml(sub.feedback || '').replace(/'/g, "\\'")}')">${sub.graded ? 'Re-grade' : 'Grade'}</button></td>
          </tr>`;
          }).join('') || UI.rowEmpty(7, 'No submissions yet.')}</tbody></table>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>⏳ Not yet submitted (${pending.length})</h3></div>
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Roll</th><th></th></tr></thead>
          <tbody>${pending.map(p => `<tr>
            <td><b style="font-size:12.5px">${escapeHtml(p.fullName)}</b></td>
            <td class="text-sm text-2">${escapeHtml(p.rollNumber || '')}</td>
            <td><button class="btn btn-sm btn-ghost" onclick="App.navigate('chat',{id:'${p.id}'})">💬 Remind</button></td>
          </tr>`).join('') || UI.rowEmpty(3, 'Everyone has submitted. 🎉')}</tbody></table>
        </div>
      </div>`;
    },
  });

  async function openGradeModal(subId, studentName, marks, maxMarks, feedback) {
    const ov = Modal.open({
      title: 'Grade & Review Submission — ' + escapeHtml(studentName),
      size: 'lg',
      onClose: 'sticky',
      body: `
        <div id="aiDetectorBanner" class="mb-16 pad-sm card" style="display:none"></div>

        <div class="mb-16 card pad-sm" style="background:#f8fafc;border:1px solid var(--border)">
          <b class="text-sm display-block mb-8" style="color:var(--brand)">📄 Student Submitted Document</b>
          <div id="subFilesList" class="flex gap-8 mb-12" style="flex-wrap:wrap">
            <span class="text-3 text-xs">Loading submission file…</span>
          </div>
          <div id="subSummaryBox" class="card pad-sm" style="background:#fff;font-size:13px;border:1px solid var(--border);display:none">
            <div class="flex justify-between items-center">
              <b class="text-xs text-3">🤖 AI Document OCR Extracted Text:</b>
              <button class="btn btn-xs btn-ghost" id="btnToggleOcrText">Show Extracted Text</button>
            </div>
            <div id="subOcrText" dir="auto" class="mt-8" style="white-space:pre-wrap;display:none;max-height:180px;overflow-y:auto;background:#f8fafc;padding:8px;border-radius:6px;font-size:12px;color:var(--text-2)"></div>
          </div>
        </div>

        <div class="field"><label>Marks (0 – ${maxMarks})</label><input class="input" type="number" id="grMarks" value="${marks ?? ''}" min="0" max="${maxMarks}" step="0.5"></div>
        <div class="field"><label>Teacher Feedback for Student</label><textarea class="textarea" id="grFeedback" rows="6" placeholder="Feedback for the student">${escapeHtml(feedback || '')}</textarea></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-primary" id="grSave">🚀 Publish Grade</button>`,
    });

    ov.querySelector('[data-mclose]').onclick = () => Modal.close();

    try {
      const res = await api('GET', `/api/submissions/${subId}`);
      const { submission, assignment } = res.data || {};
      const files = submission?.files || [];
      const filesEl = ov.querySelector('#subFilesList');
      const ocrEl = ov.querySelector('#subOcrText');
      const summaryBox = ov.querySelector('#subSummaryBox');
      const btnToggle = ov.querySelector('#btnToggleOcrText');
      const detectorBanner = ov.querySelector('#aiDetectorBanner');

      if (detectorBanner) {
        const prob = Math.round(submission?.aiProbability ?? (submission?.aiDetected ? 85 : 15));
        const isAi = submission?.aiDetected || prob >= 65;
        const reasons = submission?.aiDetectionReasons || [];

        detectorBanner.style.display = 'block';
        if (isAi) {
          detectorBanner.style.background = '#fef2f2';
          detectorBanner.style.border = '1px solid #fca5a5';
          detectorBanner.innerHTML = `
            <div class="flex items-center justify-between mb-4">
              <b style="color:#dc2626;font-size:14px">🚨 AI-Generated Content Flagged (${prob}% Probability)</b>
              <span class="badge badge-danger">Majority Content AI Generated</span>
            </div>
            <p class="text-xs text-2 mb-6">Stylometric analysis detected artificial LLM writing patterns in this document.</p>
            ${reasons.length ? `<ul style="margin:0;padding-left:18px;font-size:12.5px;color:#991b1b">${reasons.map(r => `<li>${escapeHtml(r)}</li>`).join('')}</ul>` : ''}
          `;
        } else {
          detectorBanner.style.background = '#f0fdf4';
          detectorBanner.style.border = '1px solid #86efac';
          detectorBanner.innerHTML = `
            <div class="flex items-center justify-between">
              <b style="color:#16a34a;font-size:13.5px">✅ AI Detection Check Passed (Human Written)</b>
              <span class="badge badge-success">${prob}% AI Score</span>
            </div>
          `;
        }
      }

      if (filesEl) {
        if (files.length) {
          filesEl.innerHTML = files.map((f, idx) => `
            <a class="btn btn-md btn-primary" href="/api/submissions/${subId}/download?index=${idx}" target="_blank" style="display:inline-flex;align-items:center;gap:8px;padding:8px 16px;font-weight:600">
              📥 <b>Download ${escapeHtml(f.name || 'Student Document')}</b>
            </a>
          `).join('');
        } else if (submission?.content) {
          filesEl.innerHTML = `<span class="badge badge-brand">Text Submission Provided</span>`;
        } else {
          filesEl.innerHTML = '<span class="text-xs text-3">No file attachments uploaded.</span>';
        }
      }

      const textContent = submission?.ocrText || submission?.content || '';
      if (textContent && textContent.trim() !== '') {
        summaryBox.style.display = 'block';
        ocrEl.innerHTML = escapeHtml(textContent);
        btnToggle.onclick = () => {
          if (ocrEl.style.display === 'none') {
            ocrEl.style.display = 'block';
            btnToggle.textContent = 'Hide Extracted Text';
          } else {
            ocrEl.style.display = 'none';
            btnToggle.textContent = 'Show Extracted Text';
          }
        };
      }

      if (submission?.marks != null) {
        ov.querySelector('#grMarks').value = submission.marks;
      }
      if (submission?.feedback) {
        ov.querySelector('#grFeedback').value = submission.feedback;
      }
    } catch (e) {
      const filesEl = ov.querySelector('#subFilesList');
      if (filesEl) filesEl.innerHTML = `<a class="btn btn-md btn-primary" href="/api/submissions/${subId}/download?index=0" target="_blank">📥 Download Student Document</a>`;
    }

    ov.querySelector('#grSave').onclick = async () => {
      const btn = ov.querySelector('#grSave');
      btn.disabled = true; btn.textContent = 'Publishing…';
      try {
        await api('POST', `/api/submissions/${subId}/grade`, {
          marks: ov.querySelector('#grMarks').value,
          feedback: ov.querySelector('#grFeedback').value
        });
        Toast.show('Grade Published', 'Grade and feedback published to the student.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) {
        Toast.show('Error', e.message, 'error');
        btn.disabled = false;
        btn.textContent = '🚀 Publish Grade';
      }
    };
  }

  /* ================= RESULTS ================= */
  App.route('results', {
    title: 'Results',
    async render(params) {
      const courses = await myCourses();
      if (params.id) return await renderCourseResults(params.id, courses);
      const res = await api('GET', '/api/results/teacher');
      const results = res.data;
      const perCourse = {};
      results.forEach(r => { (perCourse[r.courseId] = perCourse[r.courseId] || []).push(r); });
      return `
      <div class="page-head"><div><h1>Results</h1><p>Enter and publish results for your courses</p></div></div>
      <div class="grid grid-3">
        ${courses.map(c => {
          const rs = perCourse[c._id] || [];
          const published = rs.filter(r => r.status === 'published').length;
          return `<div class="card card-hover cursor anim-up" onclick="App.navigate('results',{id:'${c._id}'})">
            <div class="subject-top"><span class="subject-code">${escapeHtml(c.courseCode)}</span><span class="badge badge-brand">${c.studentCount ?? c.enrolledCount ?? c.studentsCount ?? 0} students</span></div>
            <div class="subject-title mt-8">${escapeHtml(c.title)}</div>
            <div class="subject-meta mt-12">
              <span>📝 ${rs.length} entered</span>
              <span>✅ ${published} published</span>
            </div>
            <button class="btn btn-sm btn-primary mt-12" onclick="event.stopPropagation();App.navigate('results',{id:'${c._id}'})">Manage Results</button>
          </div>`;
        }).join('') || emptyState('🎓', 'No courses', 'No courses assigned.')}
      </div>`;
    },
  });

  async function renderCourseResults(courseId, courses) {
    const res = await api('GET', `/api/courses/${courseId}/results`);
    const { course, rows } = res.data;
    return `
    <div class="page-head"><div><h1>Results — ${escapeHtml(course.courseCode)}</h1><p>${escapeHtml(course.title)}</p></div>
    <button class="btn btn-ghost" onclick="App.navigate('results')">← All courses</button></div>
    <div class="card">
      <div class="table-wrap">
        <table class="table"><thead><tr><th>Student</th><th>Components</th><th>Total</th><th>%</th><th>Grade</th><th>Status</th><th></th></tr></thead>
        <tbody>${rows.map(r => {
          const result = r.result;
          const comps = result ? (result.components || []).map(c => `${escapeHtml(c.name)} ${c.marks}/${c.maxMarks}`).join(' · ') : '—';
          return `<tr>
            <td><div class="flex items-center gap-8">${avatarHtml(r.student.fullName, r.student.avatar, 'sm')}<b style="font-size:12.5px">${escapeHtml(r.student.fullName)}</b><span class="text-xs text-3">${escapeHtml(r.student.rollNumber || '')}</span></div></td>
            <td class="text-xs text-2" style="max-width:220px">${comps}</td>
            <td class="text-sm"><b>${result ? result.totalMarks + '/' + result.maxMarks : '—'}</b></td>
            <td class="text-sm">${result ? result.percentage + '%' : '—'}</td>
            <td>${result ? `<span class="badge ${gradeBadge(result.grade)}">${result.grade}</span>` : '—'}</td>
            <td>${result ? (result.status === 'published' ? '<span class="badge badge-success">Published</span>' : '<span class="badge badge-gray">Draft</span>') : '<span class="badge badge-warning">Not entered</span>'}</td>
            <td><div class="flex gap-8">
              <button class="btn btn-sm btn-soft" onclick="openResultModal('${courseId}','${r.student.id}','${escapeHtml(r.student.fullName).replace(/'/g, "\\'")}',${JSON.stringify(result ? result.components : []).replace(/'/g, "\\'")},${result ? JSON.stringify(result.status) : '"none"'})">${result ? 'Edit' : 'Enter'}</button>
              ${result ? `<button class="btn btn-sm ${result.status === 'published' ? 'btn-outline' : 'btn-success'}" onclick="togglePublish('${result._id}', '${result.status}')">${result.status === 'published' ? 'Unpublish' : 'Publish'}</button>` : ''}
            </div></td>
          </tr>`;
        }).join('') || UI.rowEmpty(7, 'No students enrolled in this course.')}</tbody></table>
      </div>
    </div>`;
  }

  function gradeBadge(g) {
    if (['A+', 'A', 'B+'].includes(g)) return 'badge-success';
    if (['B', 'C+'].includes(g)) return 'badge-info';
    if (['C', 'D'].includes(g)) return 'badge-warning';
    return 'badge-danger';
  }

  async function openResultModal(courseId, studentId, studentName, components, status) {
    const rows = (components && components.length ? components : [
      { name: 'Mid Term', marks: '', maxMarks: 30 },
      { name: 'Final Term', marks: '', maxMarks: 60 },
      { name: 'Assignment', marks: '', maxMarks: 10 },
    ]);
    let compHtml = rows.map((c, i) => `<div class="res-row flex gap-8 items-center" data-i="${i}">
      <input class="input" data-f="name" value="${escapeHtml(c.name)}" placeholder="Component">
      <input class="input" type="number" data-f="marks" value="${c.marks ?? ''}" min="0" placeholder="Marks" style="max-width:110px">
      <input class="input" type="number" data-f="maxMarks" value="${c.maxMarks ?? ''}" min="1" placeholder="Max" style="max-width:110px">
      <button class="btn btn-sm btn-ghost" onclick="this.closest('.res-row').remove()">✕</button>
    </div>`).join('');

    const ov = Modal.open({
      title: `${status === 'published' ? 'Edit (already published)' : 'Enter'} result — ${studentName}`,
      size: 'lg',
      body: `
        <div class="field"><label>Session</label><input class="input" id="rsSession" value="Fall 2026"></div>
        <div class="field"><label>Components</label>
          <div class="card pad-sm" style="background:var(--bg-soft)">
            <div class="flex gap-8 items-center mb-8" style="font-size:12px;color:var(--text-3)"><div style="flex:1">Name</div><div style="width:110px">Obtained</div><div style="width:110px">Max</div><div style="width:32px"></div></div>
            <div id="resRows">${compHtml}</div>
            <button class="btn btn-sm btn-outline mt-8" id="resAddRow">+ Add Component</button>
          </div></div>
        <p class="text-xs text-3 mt-8">Total and grade are computed automatically. Use "Publish" to notify the student.</p>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button>
        <button class="btn btn-primary" id="resSaveDraft">Save Draft</button>
        <button class="btn btn-success" id="resSavePub">Save &amp; Publish</button>`,
    });
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    ov.querySelector('#resAddRow').onclick = () => {
      const wrap = ov.querySelector('#resRows');
      const div = document.createElement('div');
      div.className = 'res-row flex gap-8 items-center';
      div.style.cssText = 'margin-top:8px';
      div.innerHTML = `<input class="input" data-f="name" placeholder="Component"><input class="input" type="number" data-f="marks" min="0" placeholder="Marks" style="max-width:110px"><input class="input" type="number" data-f="maxMarks" min="1" placeholder="Max" style="max-width:110px"><button class="btn btn-sm btn-ghost" onclick="this.closest('.res-row').remove()">✕</button>`;
      wrap.appendChild(div);
    };
    const doSave = async (publish) => {
      const comps = Array.from(ov.querySelectorAll('#resRows .res-row')).map(r => ({
        name: r.querySelector('[data-f="name"]').value,
        marks: parseFloat(r.querySelector('[data-f="marks"]').value),
        maxMarks: parseFloat(r.querySelector('[data-f="maxMarks"]').value),
      })).filter(c => c.name && !isNaN(c.marks) && !isNaN(c.maxMarks));
      if (!comps.length) { Toast.show('Error', 'Add at least one valid component.', 'error'); return; }
      const btn = publish ? ov.querySelector('#resSavePub') : ov.querySelector('#resSaveDraft');
      btn.disabled = true;
      try {
        await api('POST', `/api/courses/${courseId}/results`, { studentId, components: comps, session: ov.querySelector('#rsSession').value, publish: publish });
        Toast.show('Saved', publish ? 'Result published to student.' : 'Result saved as draft.', 'success');
        Modal.close();
        App.renderRoute();
      } catch (e) { Toast.show('Error', e.message, 'error'); btn.disabled = false; }
    };
    ov.querySelector('#resSaveDraft').onclick = () => doSave(false);
    ov.querySelector('#resSavePub').onclick = () => doSave(true);
  }

  async function togglePublish(resultId, current) {
    try {
      await api('POST', `/api/results/${resultId}/${current === 'published' ? 'unpublish' : 'publish'}`);
      Toast.show('Updated', current === 'published' ? 'Result unpublished.' : 'Result published.', 'success');
      App.renderRoute();
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  /* ================= WARNINGS ================= */
  App.route('warnings', {
    title: 'Attendance Warnings',
    async render() {
      const [riskRes, histRes] = await Promise.all([api('GET', '/api/warnings/at-risk'), api('GET', '/api/warnings/history')]);
      const { threshold, students } = riskRes.data;
      const history = histRes.data;
      return `
      <div class="page-head"><div><h1>Attendance Warnings</h1><p>Students below the ${threshold}% attendance threshold across your courses</p></div>
      <button class="btn btn-soft" id="sendAllBtn">📨 Send Warnings to All</button></div>
      <div class="card mb-20">
        <div class="card-head"><h3>⚠️ At-Risk Students (${students.length})</h3></div>
        ${students.length === 0 ? emptyState('✅', 'All clear', 'No students are currently below the attendance threshold.') : `
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Course</th><th>Attendance</th><th>Last Warned</th><th></th></tr></thead>
          <tbody>${students.map(s => `<tr>
            <td><div class="flex items-center gap-8">${avatarHtml(s.student.profile?.fullName, s.student.profile?.avatar, 'sm')}<div><b style="font-size:12.5px">${escapeHtml(s.student.profile?.fullName || '')}</b><div class="text-xs text-3">${escapeHtml(s.student.rollNumber || '')}</div></div></div></td>
            <td><b style="font-size:12px">${escapeHtml(s.course?.courseCode || '')}</b><div class="text-xs text-3">${escapeHtml(s.course?.title || '')}</div></td>
            <td><span class="badge badge-danger">${s.percentage}%</span></td>
            <td class="text-sm text-3">${s.lastSentAt ? timeAgo(s.lastSentAt) : 'Never'}</td>
            <td><button class="btn btn-sm btn-soft" onclick="openWarningPreview('${s.student._id}','${s.course._id}','${escapeHtml(s.student.profile?.fullName || '').replace(/'/g, "\\'")}','${escapeHtml(s.student.email || '').replace(/'/g, "\\'")}',${s.percentage},'${s.lastSentAt ? timeAgo(s.lastSentAt) : ''}')">👁️ Preview &amp; Send</button></td>
          </tr>`).join('')}</tbody></table>
        </div>`}
      </div>
      <div class="card">
        <div class="card-head"><h3>📨 Warning History (${history.length})</h3></div>
        ${history.length === 0 ? emptyState('📨', 'No warnings sent yet', 'Warning emails you send will appear here.') : `
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Student</th><th>Course</th><th>Percentage</th><th>Sent</th><th>Status</th><th></th></tr></thead>
          <tbody>${history.map(h => `<tr>
            <td><b style="font-size:12.5px">${escapeHtml(h.student?.fullName || '')}</b><div class="text-xs text-3">${escapeHtml(h.to || '')}</div></td>
            <td class="text-sm text-2">${escapeHtml(h.course?.code || '')}</td>
            <td><span class="badge badge-warning">${h.percentage ?? '—'}%</span></td>
            <td class="text-sm text-3">${timeAgo(h.createdAt)}</td>
            <td><span class="badge ${h.status === 'sent' ? 'badge-success' : 'badge-warning'}">${h.status || 'queued'}</span></td>
            <td><button class="btn btn-sm btn-ghost" onclick="resendWarning('${h._id}')">↻ Resend</button></td>
          </tr>`).join('')}</tbody></table>
        </div>`}
      </div>`;
    },
    after() {
      const btn = document.getElementById('sendAllBtn');
      if (btn) btn.onclick = async () => {
        if (!await confirmDialog({ title: 'Send warnings to all?', message: 'An email will be sent to every at-risk student. Continue?', confirmText: 'Send All', danger: true })) return;
        btn.disabled = true; btn.textContent = 'Sending…';
        try {
          const res = await api('POST', '/api/warnings/send-all', { onlyNeverWarned: false });
          Toast.show('Done', `${res.data.sent.length} sent, ${res.data.skipped.length} skipped.`, 'success');
          App.renderRoute();
        } catch (e) { Toast.show('Error', e.message, 'error'); btn.disabled = false; btn.textContent = '📨 Send Warnings to All'; }
      };
    },
  });

  async function openWarningPreview(studentId, courseId, name, email, percentage, lastSent) {
    const ov = Modal.open({
      title: 'Warning Email — ' + name,
      size: 'lg',
      body: `<div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>`,
      footer: `<button class="btn btn-ghost" data-mclose>Cancel</button><button class="btn btn-danger" id="warnSend">📨 Send Warning</button>`,
      onClose: 'sticky',
    });
    ov.querySelector('[data-mclose]').onclick = () => Modal.close();
    let preview = null;
    try {
      const res = await api('GET', `/api/warnings/${studentId}/preview?courseId=${courseId}`);
      preview = res.data;
      const mbody = ov.querySelector('.modal-body');
      mbody.innerHTML = `
        <div class="card pad-sm mb-16" style="background:var(--danger-soft)">
          <div class="flex justify-between"><b class="text-sm danger">⚠️ Attendance: ${preview.percentage}%</b><span class="text-xs text-3">Last sent: ${lastSent || 'never'}</span></div>
        </div>
        <div class="field"><label>Recipient</label><input class="input" id="warnTo" value="${escapeHtml(email)}"></div>
        <div class="field"><label>Subject</label><input class="input" value="${escapeHtml(preview.subject)}" disabled></div>
        <div class="field"><label>Message Preview</label><div class="card pad-sm" style="background:var(--bg-soft);max-height:260px;overflow:auto;font-size:13px;white-space:pre-wrap">${escapeHtml(preview.body)}</div></div>`;
      ov.querySelector('#warnSend').onclick = async () => {
        const btn = ov.querySelector('#warnSend');
        btn.disabled = true; btn.textContent = 'Sending…';
        try {
          await api('POST', `/api/warnings/${studentId}/send`, { courseId, recipient: ov.querySelector('#warnTo').value });
          Toast.show('Sent', 'Warning email sent to ' + email, 'success');
          Modal.close();
          App.renderRoute();
        } catch (e) { Toast.show('Error', e.message, 'error'); btn.disabled = false; btn.textContent = '📨 Send Warning'; }
      };
    } catch (e) {
      const mbody = ov.querySelector('.modal-body');
      mbody.innerHTML = `<div class="empty"><div class="empty-ic">⚠️</div><b>Could not preview</b><p>${escapeHtml(e.message)}</p></div>`;
    }
  }

  async function resendWarning(id) {
    try {
      await api('POST', `/api/warnings/${id}/resend`);
      Toast.show('Resent', 'Warning email resent.', 'success');
    } catch (e) { Toast.show('Error', e.message, 'error'); }
  }

  let currentActiveConv = null;
  const renderMessagesRoute = {
    title: 'Messages',
    async render(params) {
      const [convRes, contactsRes] = await Promise.all([api('GET', '/api/chat'), api('GET', '/api/chat/contacts')]);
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
      currentActiveConv = openData ? { chat: openData.chat, partner: openData.partner, messages: openData.messages } : null;
      return renderChatLayout(convs, contacts, openData, params ? params.id : null);
    },
    after(mount, params) {
      if (currentActiveConv) {
        wireChat(currentActiveConv);
      }
    }
  };
  App.route('chat', renderMessagesRoute);
  App.route('messages', renderMessagesRoute);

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
    const noConv = contacts.filter(c => !convs.find(x => x.partner?.id === c.id));
    if (activeConvs.length) side += `<div class="side-section" style="margin-top:10px">Recent</div>` + activeConvs.map(c => chatContactHtml(c, activePartnerId === c.partner?.id)).join('');
    if (noConv.length) side += `<div class="side-section" style="margin-top:14px">Your Students</div>` + noConv.map(c => `<div class="chat-contact ${activePartnerId === c.id ? 'active' : ''}" onclick="App.navigate('messages',{id:'${c.id}'})">${avatarHtml(c.fullName, c.avatar, 'md')}<div class="cc-body"><b>${escapeHtml(c.fullName)}</b><p class="line-clamp-1">${escapeHtml(c.rollNumber || '')} · Start a conversation</p></div></div>`).join('');

    setTimeout(() => {
      if (activeConv) wireChat(activeConv);
    }, 0);

    return `
      <div class="chat-layout ${open ? 'show-chat' : ''}" style="margin-top:8px">
        <div class="chat-side">
          <div style="padding:14px 14px 6px"><b style="font-size:15px">Messages</b></div>
          <div class="chat-contacts">${side || emptyState('💬', 'No conversations', 'Message a student to get started.')}</div>
        </div>
        <div class="chat-main">
          ${activeConv ? `
            <div class="chat-head">
              <button class="btn btn-sm btn-ghost" onclick="App.navigate('messages')" style="display:none" id="chatBack">←</button>
              ${avatarHtml(activeConv.partner.fullName, activeConv.partner.avatar, 'md')}
              <div style="min-width:0"><b>${escapeHtml(activeConv.partner.fullName)}</b><div class="text-xs text-3">${escapeHtml(activeConv.partner.rollNumber || 'Student')}</div></div>
            </div>
            <div class="chat-body" id="chatBody">
              ${(activeConv.messages || []).map(m => msgHtml(m, activeConv.partner)).join('') || emptyState('💬', 'Say hello 👋', 'Start the conversation with ' + escapeHtml(activeConv.partner.fullName) + '.')}
            </div>
            <div class="chat-input">
              <textarea id="chatText" placeholder="Type a message…" rows="1"></textarea>
              <button class="btn btn-primary" id="chatSend" style="height:44px">➤</button>
            </div>` : `
            <div style="flex:1;display:grid;place-items:center">
              ${emptyState('💬', 'Select a conversation', 'Choose a student from the list to start chatting.')}
            </div>`}
        </div>
      </div>`;
  }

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

  /* ================= AI ASSISTANT ================= */
  App.route('assistant', {
    title: 'P-Ai Classroom',
    async render() {
      const suggs = [
        'Which students are at risk of low attendance?', 'What classes do I have today?',
        'How do I mark attendance?', 'What is the 70% attendance rule?',
        'How do I create an assignment?', 'How do I publish results?',
        'What does the attendance warning email contain?', 'How do I grade submissions?',
      ];
      return `
      <div class="page-head"><div><h1>P-Ai Classroom</h1><p>Ask about your courses, students, attendance and LMS features</p></div></div>
      <div class="ai-wrap">
        <div class="ai-chat">
          <div class="ai-head">
            <div class="ai-avatar">🤖</div>
            <div><b style="font-size:15px">PTUT P-Ai Classroom</b><div class="text-xs" style="color:var(--success)">● Online — ready to help</div></div>
          </div>
          <div class="ai-body" id="aiBody">
            <div class="ai-msg bot">Hello ${escapeHtml((App.user()?.fullName || '').split(' ')[0])}! 👋 I'm your P-Ai Classroom AI assistant. Ask me about your courses, at-risk students, attendance workflow, assignments, results, or how to use the LMS.</div>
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
            <p class="text-sm text-2">I answer from the PTUT knowledge base and your live teaching records. If I can't solve your issue, I automatically open a support ticket for you.</p>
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
        if (res.data.type === 'ticket') Toast.show('Support ticket created', 'Our team will get back to you soon.', 'info');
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
  window.askAI = (q) => { const i = document.getElementById('aiInput'); if (i) { i.value = q; setTimeout(() => { const send = document.getElementById('aiSend'); if (send) send.click(); }, 50); } };

  /* ================= PROFILE ================= */
  App.route('profile', {
    title: 'My Profile',
    async render() {
      const me = App.user();
      let full = null;
      try { const r = await api('GET', '/api/auth/me'); full = r.data; } catch (e) {}
      const f = full || me;
      return `
      <div class="page-head"><div><h1>My Profile</h1><p>Manage your account and preferences</p></div></div>
      <div class="grid grid-3">
        <div class="card">
          <div style="display:flex;flex-direction:column;align-items:center;padding:10px 0">
            ${avatarHtml(me.fullName, me.avatar, 'xl')}
            <b class="mt-12" style="font-size:17px">${escapeHtml(me.fullName)}</b>
            <span class="badge badge-brand mt-8">Teacher</span>
            <button class="btn btn-sm btn-outline mt-16" onclick="changeAvatar()">📷 Change Photo</button>
            <input type="file" id="avatarInput" accept="image/*" class="hide">
          </div>
          <div class="divider"></div>
          <div class="text-sm text-2" style="padding:4px 6px">
            <div class="flex justify-between mb-8"><span>Employee ID</span><b>${escapeHtml(f.employeeId || '—')}</b></div>
            <div class="flex justify-between mb-8"><span>Designation</span><b>${escapeHtml(f.designation || '—')}</b></div>
            <div class="flex justify-between mb-8"><span>Qualification</span><b>${escapeHtml(f.qualification || '—')}</b></div>
            <div class="flex justify-between"><span>Department</span><b>${escapeHtml(f.department?.name || '—')}</b></div>
          </div>
        </div>
        <div class="card" style="grid-column:span 2">
          <div class="card-head"><h3>Personal Information</h3></div>
          <div class="form-grid">
            <div class="field"><label>Full Name</label><input class="input" id="pName" value="${escapeHtml(f.profile?.fullName || me.fullName)}"></div>
            <div class="field"><label>Email</label><input class="input" value="${escapeHtml(me.email)}" disabled></div>
            <div class="field"><label>Phone</label><input class="input" id="pPhone" value="${escapeHtml(f.profile?.phone || '')}"></div>
            <div class="field"><label>Address</label><input class="input" id="pAddress" value="${escapeHtml(f.profile?.address || '')}"></div>
            <div class="field"><label>Designation</label><input class="input" id="pDesignation" value="${escapeHtml(f.designation || '')}"></div>
            <div class="field"><label>Qualification</label><input class="input" id="pQualification" value="${escapeHtml(f.qualification || '')}"></div>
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
      document.getElementById('pSave').onclick = async () => {
        try {
          await api('PUT', '/api/profile', {
            fullName: document.getElementById('pName').value,
            phone: document.getElementById('pPhone').value,
            address: document.getElementById('pAddress').value,
            designation: document.getElementById('pDesignation').value,
            qualification: document.getElementById('pQualification').value,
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
        await api('POST', '/api/profile/avatar', fd);
        Toast.show('Photo updated', 'Your profile picture has been changed.', 'success');
        await App.loadMe();
        App.renderRoute();
        Shell.renderShell && Shell.renderShell(shellConfig());
      } catch (e) { Toast.show('Error', e.message, 'error'); }
    };
    input.click();
  }
  function shellConfig() {
    return { title: 'Teacher Dashboard', nav: [
      { label: 'Main', items: [
        { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
        { route: 'subjects', label: 'My Courses', icon: 'subjects' },
        { route: 'attendance', label: 'Swipe Attendance', icon: 'attendance' },
        { route: 'assignments', label: 'Assignments', icon: 'assignments' },
        { route: 'quizzes', label: 'Quizzes', icon: 'assignments', badge: 'AI' },
        { route: 'results', label: 'Results', icon: 'results' },
        { route: 'warnings', label: 'Attendance Warnings', icon: 'warnings' },
      ]},
      { label: 'Communication', items: [
        { route: 'chat', label: 'Messages', icon: 'chat' },
        { route: 'assistant', label: 'P-Ai Classroom', icon: 'assistant', badge: 'AI' },
      ]},
      { label: 'Account', items: [ { route: 'profile', label: 'Profile', icon: 'profile' } ]},
    ]};
  }

  /* ---------- helpers ---------- */
  function toLocalInput(iso) {
    const d = new Date(iso);
    if (isNaN(d)) return '';
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
  }

  window.initApp = initApp;
  window.openAssignmentModal = openAssignmentModal;
  window.openGradeModal = openGradeModal;
  window.deleteAssignment = deleteAssignment;
  window.removeAssFile = removeAssFile;
  window.removeResource = removeResource;
  window.openSessionDetail = openSessionDetail;
  window.updateLeave = updateLeave;
  window.openResultModal = openResultModal;
  window.togglePublish = togglePublish;
  window.openWarningPreview = openWarningPreview;
  window.resendWarning = resendWarning;
})();

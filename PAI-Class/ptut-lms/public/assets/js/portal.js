/* ============================================================
   PTUT LMS — Portal shell (sidebar, topbar, notifications, profile)
   ============================================================ */

const Shell = (() => {
  const ICONS = {
    dashboard: '🏠', subjects: '📚', assignments: '📝', results: '🎓', attendance: '📅',
    chat: '💬', assistant: '🤖', profile: '👤', students: '🧑‍🎓', teachers: '👩‍🏫',
    departments: '🏛️', courses: '🗂️', users: '🔐', tickets: '🎫', warnings: '⚠️',
    settings: '⚙️', announcements: '📢', reports: '📊', leave: '🌴', logout: '🚪', help: '❓',
  };

  function icon(name) { return ICONS[name] || '•'; }

  async function fetchUser() {
    if (App.user()) return App.user();
    return await App.loadMe();
  }

  async function renderShell(config) {
    const me = await fetchUser();
    if (!me) return;

    const app = document.getElementById('app');
    if (!app) return;

    const brand = 'PAI Class';
    const shortName = 'PAI Class';

    let nav = '';
    let section = '';
    config.nav.forEach(group => {
      if (group.items.length === 0) return;
      if (group.label) nav += `<div class="side-section">${group.label}</div>`;
      group.items.forEach(item => {
        const badge = item.badge ? `<span class="side-badge">${item.badge}</span>` : '';
        nav += `<button class="side-link" data-route="${item.route}" onclick="App.navigate('${item.route}'); Shell.closeSidebar();">
          <span class="side-ic">${icon(item.icon)}</span><span>${item.label}</span>${badge}
        </button>`;
      });
    });

    app.innerHTML = `
      <div class="sidebar-overlay" id="sidebarOverlay" onclick="Shell.closeSidebar()"></div>
      <aside class="sidebar ${localStorage.getItem('ptut_sidebar') === '1' ? 'collapsed' : ''}" id="sidebar">
        <div class="side-brand" onclick="App.navigate('dashboard')" style="cursor:pointer">
          <div class="side-logo" style="padding:0;overflow:hidden;background:#09090b;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:18px">${(window.PTUT||{}).logo ? `<img src="${App.escapeHtml(window.PTUT.logo)}" style="width:100%;height:100%;object-fit:cover">` : 'P'}</div>
          <div><b>PAI Class</b><small>${App.escapeHtml((window.PTUT||{}).university || 'AI Classroom Platform')}</small></div>
        </div>
        <nav class="side-nav" id="sideNav">${nav}</nav>
        <div class="side-foot">
          <button class="side-collapse-btn" onclick="Shell.toggleCollapse()"><span style="font-size:17px">◀</span><span>Collapse</span></button>
        </div>
      </aside>
      <div class="main">
        <header class="topbar">
          <button class="menu-btn" onclick="Shell.openSidebar()">☰</button>
          <div class="topbar-title" id="topbarTitle">${App.escapeHtml(config.title)}</div>
          <div class="top-search">
            <span class="search-ic">🔍</span>
            <input id="globalSearch" placeholder="Search courses, students, teachers…" autocomplete="off">
            <div class="search-results hide" id="searchResults"></div>
          </div>
          <div class="topbar-right">
            <button class="icon-btn" id="notifBtn" title="Notifications">
              <span>🔔</span><span class="dot count hide" id="notifCount">0</span>
            </button>
            <div class="profile-menu">
              <button class="profile-trigger" id="profileTrigger">
                ${App.avatarHtml(me.fullName, me.avatar, 'sm')}
                <span class="chev">▾</span>
              </button>
              <div class="dropdown hide" id="profileDropdown"></div>
            </div>
          </div>
        </header>
        <main class="content" id="view"></main>
      </div>
      <aside class="notif-panel" id="notifPanel">
        <div class="notif-head">
          <h3 style="font-size:16px">Notifications</h3>
          <div class="flex gap-8">
            <button class="btn btn-sm btn-ghost" id="notifReadAll">Mark all read</button>
            <button class="icon-btn" id="notifClose">✕</button>
          </div>
        </div>
        <div class="notif-list" id="notifList"></div>
      </aside>
    `;

    wireTopbar(me, config);
    renderProfileDropdown(me);
    wireSearch();
    updateTopbarTitle(config.title);
  }

  function updateTopbarTitle(title) {
    const el = document.getElementById('topbarTitle');
    if (el) el.textContent = title;
  }

  function renderProfileDropdown(me) {
    const dd = document.getElementById('profileDropdown');
    const roleLabel = { student: 'Student', teacher: 'Teacher', admin: 'Administrator' }[me.role] || me.role;
    dd.innerHTML = `
      <div style="display:flex;align-items:center;gap:12px;padding:10px;border-bottom:1px solid var(--card-border);margin-bottom:6px">
        ${App.avatarHtml(me.fullName, me.avatar, 'md')}
        <div style="min-width:0"><b style="font-size:14px;display:block;overflow:hidden;text-overflow:ellipsis">${App.escapeHtml(me.fullName)}</b>
        <span class="text-3 text-xs">${roleLabel} · ${App.escapeHtml(me.email)}</span></div>
      </div>
      <button class="dropdown-item" onclick="App.navigate('profile')">👤 <span>My Profile</span></button>
      <button class="dropdown-item" onclick="Shell.openNotif()">🔔 <span>Notifications</span></button>
      <div class="dropdown-sep"></div>
      <button class="dropdown-item danger" onclick="Shell.logout()">🚪 <span>Logout</span></button>
    `;
    document.getElementById('profileTrigger').addEventListener('click', (e) => {
      e.stopPropagation();
      dd.classList.toggle('hide');
    });
  }

  async function logout() {
    try {
      await App.api('POST', '/api/auth/logout');
    } catch (e) {}
    window.location.href = '/login';
  }

  /* ---------------- Sidebar ---------------- */
  function toggleCollapse() {
    const sb = document.getElementById('sidebar');
    sb.classList.toggle('collapsed');
    document.body.classList.remove('sidebar-open');
    localStorage.setItem('ptut_sidebar', sb.classList.contains('collapsed') ? '1' : '0');
  }
  function openSidebar() { document.body.classList.add('sidebar-open'); document.getElementById('sidebarOverlay').classList.add('show'); }
  function closeSidebar() { document.body.classList.remove('sidebar-open'); document.getElementById('sidebarOverlay').classList.remove('show'); }

  /* ---------------- Notifications ---------------- */
  let notifOpen = false;
  function openNotif() {
    const p = document.getElementById('notifPanel');
    p.classList.add('open');
    notifOpen = true;
    loadNotifs();
  }
  function closeNotif() {
    document.getElementById('notifPanel').classList.remove('open');
    notifOpen = false;
  }

  async function loadNotifs() {
    const list = document.getElementById('notifList');
    list.innerHTML = App.skeleton(5);
    try {
      const res = await App.api('GET', '/api/notifications?limit=40');
      const items = res.data.items;
      list.innerHTML = items.length === 0
        ? App.emptyState('🔔', 'All caught up!', 'No notifications right now.')
        : items.map(n => {
            const icons = { assignment: '📝', attendance: '📅', grade: '🎓', message: '💬', announcement: '📢', ticket: '🎫', warning: '⚠️', course: '📚', leave: '🌴', result: '🎓', security: '🔒', account: '👤' };
            const ic = icons[n.type] || '🔔';
            const colorMap = { assignment: 'ic-info', attendance: 'ic-success', grade: 'ic-pink', message: 'ic-info', announcement: 'ic-warning', ticket: 'ic-brand', warning: 'ic-danger', course: 'ic-info', leave: 'ic-warning', result: 'ic-pink', security: 'ic-brand', account: 'ic-gray' };
            return `<div class="notif-item ${n.read ? '' : 'unread'}" onclick="Shell.notifClick('${n._id}', ${n.meta ? JSON.stringify(n.meta).replace(/'/g, "\\'") : '{}'})">
              <div class="notif-ic ${colorMap[n.type] || 'ic-info'}">${ic}</div>
              <div class="notif-body"><b>${App.escapeHtml(n.title)}</b><p>${App.escapeHtml(n.body)}</p>
              <span class="notif-time">${App.timeAgo(n.createdAt)}</span></div>
            </div>`;
          }).join('');
      setNotifCount(res.data.unreadCount);
    } catch (e) { list.innerHTML = App.emptyState('⚠️', 'Could not load', e.message); }
  }

  async function notifClick(id, meta) {
    try { await App.api('POST', `/api/notifications/${id}/read`); } catch (e) {}
    refreshNotifCount();
    if (meta.assignmentId) App.navigate('assignments');
    else if (meta.courseId && App.user().role === 'student') App.navigate('subjects', { id: meta.courseId });
    else if (meta.ticketId) App.navigate('tickets');
    else if (meta.chatId) App.navigate('chat', { id: meta.chatId });
    closeNotif();
  }

  async function refreshNotifCount() {
    try {
      const res = await App.api('GET', '/api/notifications/unread-count');
      setNotifCount(res.data.count);
    } catch (e) {}
  }

  function setNotifCount(n) {
    const el = document.getElementById('notifCount');
    if (!el) return;
    if (n > 0) { el.classList.remove('hide'); el.textContent = n > 9 ? '9+' : n; }
    else el.classList.add('hide');
  }

  /* ---------------- Global search ---------------- */
  function wireSearch() {
    const input = document.getElementById('globalSearch');
    const results = document.getElementById('searchResults');
    if (!input) return;
    input.addEventListener('input', App.debounce(async () => {
      const q = input.value.trim();
      if (q.length < 2) { results.classList.add('hide'); return; }
      try {
        const [students, courses] = await Promise.all([
          App.api('GET', '/api/students?search=' + encodeURIComponent(q) + '&perPage=6'),
          App.api('GET', '/api/courses?search=' + encodeURIComponent(q)),
        ]);
        let html = '';
        students.data.items.forEach(s => {
          html += `<button class="dropdown-item" onclick="Shell.go('${s._id}')">${App.avatarHtml(s.profile.fullName, s.profile.avatar, 'sm')} <span><b>${App.escapeHtml(s.profile.fullName)}</b><div class="text-xs text-3">${App.escapeHtml(s.rollNumber || '')} · Student</div></span></button>`;
        });
        courses.data.forEach(c => {
          html += `<button class="dropdown-item" onclick="Shell.goCourse('${c._id}')">📚 <span><b>${App.escapeHtml(c.title)}</b><div class="text-xs text-3">${App.escapeHtml(c.courseCode)} · Course</div></span></button>`;
        });
        results.innerHTML = html || `<div class="empty" style="padding:18px"><b class="text-sm">No results</b></div>`;
        results.classList.remove('hide');
      } catch (e) {}
    }, 400));
    document.addEventListener('click', (e) => { if (!e.target.closest('.top-search')) results.classList.add('hide'); });
  }

  async function go(userId) {
    const me = App.user();
    if (me.role === 'admin') {
      if (me.role === 'admin') {
        const res = await App.api('GET', `/api/students/${userId}/profile`);
        if (res.data.role === 'student') App.navigate('student-detail', { id: userId });
      }
    } else {
      App.navigate('chat', { id: userId });
    }
  }

  async function goCourse(courseId) {
    const me = App.user();
    if (me.role === 'admin') App.navigate('courses');
    else if (me.role === 'teacher') App.navigate('subjects', { id: courseId });
    else App.navigate('subjects', { id: courseId });
  }

  /* ---------------- Topbar wiring ---------------- */
  function wireTopbar(me, config) {
    document.getElementById('notifBtn').addEventListener('click', () => notifOpen ? closeNotif() : openNotif());
    document.getElementById('notifClose').addEventListener('click', closeNotif);
    document.getElementById('notifReadAll').addEventListener('click', async () => {
      try { await App.api('POST', '/api/notifications/read-all'); App.Toast.show('Notifications', 'All marked as read.'); loadNotifs(); setNotifCount(0); } catch (e) {}
    });
    document.addEventListener('click', (e) => {
      if (notifOpen && !e.target.closest('.notif-panel') && !e.target.closest('#notifBtn')) closeNotif();
    });
    refreshNotifCount();
  }

  /* ---------------- Polling ---------------- */
  function startPolling() {
    setInterval(async () => {
      try {
        const res = await App.api('GET', '/api/chat/poll');
        if (res.data.unread > 0) setNotifCount(document.getElementById('notifCount').classList.contains('hide') ? res.data.unread : undefined);
      } catch (e) {}
    }, 8000);
  }

  return { renderShell, toggleCollapse, openSidebar, closeSidebar, openNotif, closeNotif, loadNotifs, notifClick, refreshNotifCount, logout, go, goCourse, startPolling, updateTopbarTitle };
})();

window.Shell = Shell;

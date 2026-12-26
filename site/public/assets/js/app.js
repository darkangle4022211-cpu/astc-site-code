/* ============================================================
   PTUT LMS — Core JS framework (API client, UI components, router)
   ============================================================ */

const App = (() => {
  let csrfToken = null;
  let currentUser = null;

  /* ---------------- CSRF token bootstrap ---------------- */
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  if (csrfMeta) csrfToken = csrfMeta.getAttribute('content');

  /* ---------------- API client ---------------- */
  async function api(method, url, body = null, { raw = false, isForm = false, timeout = 60000 } = {}) {
    const opts = { method, headers: {}, credentials: 'same-origin' };
    if (csrfToken) opts.headers['X-CSRF-Token'] = csrfToken;
    if (body) {
      if (body instanceof FormData || isForm) {
        opts.body = body;
      } else {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
    }
    const ctrl = new AbortController();
    const t = setTimeout(() => ctrl.abort(), timeout);
    opts.signal = ctrl.signal;
    try {
      const res = await fetch(url, opts);
      clearTimeout(t);
      let data = null;
      const text = await res.text();
      try { data = text ? JSON.parse(text) : null; } catch { data = null; }
      if (!res.ok) {
        if (res.status === 401) {
          App.sessionExpired();
          throw new ApiError((data && data.message) || 'Session expired.', res.status);
        }
        if (res.status === 419) {
          throw new ApiError((data && data.message) || 'Invalid security token. Please refresh the page.', 419);
        }
        if (data && data.errors) {
          const e = new ApiError((data && data.message) || 'Validation failed.', res.status);
          e.errors = data.errors;
          throw e;
        }
        throw new ApiError((data && data.message) || 'Request failed (' + res.status + ')', res.status);
      }
      if (raw) return { status: res.status, headers: res.headers, blob: () => res.blob(), text: () => text };
      return data;
    } catch (err) {
      clearTimeout(t);
      if (err.name === 'AbortError') throw new ApiError('Request timed out. Please try again.', 408);
      throw err;
    }
  }

  class ApiError extends Error {
    constructor(message, status) { super(message); this.status = status; this.errors = null; }
  }

  /* ---------------- Session ---------------- */
  function sessionExpired() {
    Toast.show('Session expired', 'Please log in again.', 'warning');
    setTimeout(() => { window.location.href = '/login'; }, 900);
  }

  async function loadMe() {
    try {
      const data = await api('GET', '/api/auth/me');
      currentUser = data.data;
      document.dispatchEvent(new CustomEvent('ptut:user', { detail: currentUser }));
      return currentUser;
    } catch (e) {
      if (e.status === 401) window.location.href = '/login';
      return null;
    }
  }

  function user() { return currentUser; }

  /* ---------------- Toast ---------------- */
  const Toast = {
    wrap: null,
    ensure() {
      if (!this.wrap) {
        this.wrap = document.createElement('div');
        this.wrap.className = 'toast-wrap';
        document.body.appendChild(this.wrap);
      }
      return this.wrap;
    },
    show(title, message = '', type = 'success', timeout = 4200) {
      const icons = { success: '✅', error: '❌', warning: '⚠️', info: '💡' };
      const el = document.createElement('div');
      el.className = 'toast';
      el.innerHTML = `
        <span class="toast-ic">${icons[type] || icons.info}</span>
        <div class="toast-body"><b></b><p></p></div>
        <button class="toast-close">✕</button>`;
      el.querySelector('b').textContent = title;
      el.querySelector('p').textContent = message;
      el.querySelector('.toast-close').onclick = () => this.dismiss(el);
      this.ensure().appendChild(el);
      setTimeout(() => this.dismiss(el), timeout);
      return el;
    },
    success(msg) { return this.show('Success', msg, 'success'); },
    error(msg) { return this.show('Error', msg, 'error'); },
    info(msg) { return this.show('Notice', msg, 'info'); },
    warning(msg) { return this.show('Warning', msg, 'warning'); },
    dismiss(el) {
      el.classList.add('leaving');
      setTimeout(() => el.remove(), 320);
    },
  };

  /* ---------------- Modal ---------------- */
  const Modal = {
    open({ title = '', body = '', footer = '', confirmText = '', cancelText = 'Cancel', onConfirm = null, size = '', onClose = null } = {}) {
      this.close();
      let footHtml = footer;
      if (!footHtml && confirmText) {
        footHtml = `
          <button class="btn btn-ghost modal-btn-cancel">${cancelText}</button>
          <button class="btn btn-brand modal-btn-confirm">${confirmText}</button>
        `;
      }
      const overlay = document.createElement('div');
      overlay.className = 'modal-overlay';
      overlay.innerHTML = `
        <div class="modal ${size}">
          <div class="modal-head">
            <h3></h3>
            <button class="icon-btn modal-x" aria-label="Close">✕</button>
          </div>
          <div class="modal-body"></div>
          ${footHtml ? `<div class="modal-foot"></div>` : ''}
        </div>`;
      overlay.querySelector('.modal-head h3').textContent = title;
      overlay.querySelector('.modal-body').innerHTML = body;
      if (footHtml) overlay.querySelector('.modal-foot').innerHTML = footHtml;
      overlay.querySelector('.modal-x').onclick = () => this.close();
      const cancelBtn = overlay.querySelector('.modal-btn-cancel');
      if (cancelBtn) cancelBtn.onclick = () => this.close();
      const confirmBtn = overlay.querySelector('.modal-btn-confirm');
      if (confirmBtn && onConfirm) {
        confirmBtn.onclick = async () => {
          confirmBtn.disabled = true;
          try {
            const res = await onConfirm();
            if (res !== false) this.close();
          } catch (err) {
            Toast.error(err.message || 'Action failed');
          } finally {
            confirmBtn.disabled = false;
          }
        };
      }
      const dialog = overlay.querySelector('.modal');
      if (dialog) {
        dialog.addEventListener('click', (e) => e.stopPropagation());
        dialog.addEventListener('mousedown', (e) => e.stopPropagation());
      }
      overlay.addEventListener('mousedown', (e) => { if (e.target === overlay && onClose !== 'sticky') this.close(); });
      document.body.appendChild(overlay);
      requestAnimationFrame(() => overlay.classList.add('open'));
      this.current = overlay;
      this.onClose = onClose;
      return overlay;
    },
    show(opts) { return this.open(opts); },
    body() { return this.current ? this.current.querySelector('.modal-body') : null; },
    footer() { return this.current ? this.current.querySelector('.modal-foot') : null; },
    close() {
      if (this.current) {
        this.current.classList.remove('open');
        setTimeout(() => this.current.remove(), 200);
        if (this.onClose && typeof this.onClose === 'function') this.onClose();
        this.current = null;
      }
    },
  };

  /* ---------------- Confirm ---------------- */
  function confirmDialog({ title = 'Are you sure?', message = '', confirmText = 'Confirm', danger = false }) {
    return new Promise((resolve) => {
      const ov = Modal.open({
        title,
        body: `<p class="text-2" style="font-size:13.5px">${message}</p>`,
        footer: `<button class="btn btn-ghost" data-c="no">Cancel</button>
                 <button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-c="yes">${confirmText}</button>`,
        size: 'sm',
        onClose: 'sticky',
      });
      ov.querySelector('[data-c="no"]').onclick = () => { Modal.close(); resolve(false); };
      ov.querySelector('[data-c="yes"]').onclick = () => { Modal.close(); resolve(true); };
    });
  }

  /* ---------------- Skeleton ---------------- */
  function skeleton(rows = 3) {
    let html = '';
    for (let i = 0; i < rows; i++) html += `<div class="skeleton" style="height:${70 + (i % 3) * 20}px;margin-bottom:14px"></div>`;
    return html;
  }

  function emptyState(icon, title, message, action = '') {
    return `<div class="empty">
      <div class="empty-ic">${icon}</div>
      <b>${title}</b>
      <p>${message}</p>
      ${action}
    </div>`;
  }

  /* ---------------- Formatting helpers ---------------- */
  function timeAgo(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (isNaN(d)) return '';
    const s = Math.floor((Date.now() - d.getTime()) / 1000);
    if (s < 60) return 'just now';
    if (s < 3600) return Math.floor(s / 60) + 'm ago';
    if (s < 86400) return Math.floor(s / 3600) + 'h ago';
    if (s < 86400 * 30) return Math.floor(s / 86400) + 'd ago';
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
  }

  function fmtDate(iso, opts = {}) {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return '—';
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', ...opts });
  }

  function fmtDateTime(iso) {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return '—';
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) + ' · ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
  }

  function initials(name = '') {
    return name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?';
  }

  function avatarHtml(name, url, size = 'md') {
    if (url) return `<img class="avatar avatar-${size}" src="${url}" alt="${name}">`;
    return `<span class="avatar avatar-${size}">${initials(name)}</span>`;
  }

  function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function fileIcon(name = '') {
    const ext = name.split('.').pop().toLowerCase();
    const map = { pdf: '📕', doc: '📘', docx: '📘', xls: '📗', xlsx: '📗', ppt: '📙', pptx: '📙', zip: '🗜️', rar: '🗜️', txt: '📄', png: '🖼️', jpg: '🖼️', jpeg: '🖼️', gif: '🖼️', webp: '🖼️' };
    return map[ext] || '📎';
  }

  function debounce(fn, ms = 300) {
    let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
  }

  /* ---------------- Dropdown helpers ---------------- */
  function closeDropdowns() {
    document.querySelectorAll('.dropdown.open').forEach(d => d.classList.remove('open'));
  }
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.profile-menu') && !e.target.closest('.icon-btn')) closeDropdowns();
  });

  /* ---------------- Global escape ---------------- */
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') Modal.close(); });

  /* ---------------- Router ---------------- */
  const routes = {}; // { name: { render: fn, title: str } }
  function route(name, def) { routes[name] = def; }
  let currentRoute = null;

  function navigate(name, params = {}) {
    if (routes[name]) {
      window.location.hash = name + (Object.keys(params).length ? '?' + new URLSearchParams(params).toString() : '');
    }
  }

  function routeParams() {
    const h = window.location.hash.slice(1) || '';
    const [name, qs] = h.split('?');
    return { name: name || '', params: Object.fromEntries(new URLSearchParams(qs)) };
  }

  async function renderRoute() {
    const { name, params } = routeParams();
    const def = routes[name] || Object.values(routes)[0];
    if (!def) return;
    currentRoute = name;
    const mount = document.getElementById('view');
    if (!mount) return;
    document.title = (def.title ? def.title + ' · ' : '') + 'PAI Class';
    mount.classList.add('view-loading');
    mount.innerHTML = `<div class="page-head"><h1 class="skeleton" style="width:220px;height:30px"></h1></div>${skeleton(4)}`;
    try {
      const html = await def.render(params);
      mount.classList.remove('view-loading');
      mount.innerHTML = html;
      markActiveNav();
      if (def.after) def.after(mount, params);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
      mount.classList.remove('view-loading');
      mount.innerHTML = `<div class="card" style="padding:40px;text-align:center">
        <div class="empty-ic" style="margin:0 auto 14px">😵</div>
        <b>Something went wrong</b>
        <p class="text-2 text-sm mt-8">${escapeHtml(e.message || 'An unexpected error occurred.')}</p>
      </div>`;
      if (!(e instanceof ApiError)) console.error(e);
    }
  }

  function markActiveNav() {
    document.querySelectorAll('.side-link').forEach(a => {
      const target = a.getAttribute('data-route');
      a.classList.toggle('active', target === currentRoute || (currentRoute && target && currentRoute.startsWith(target)));
    });
  }

  window.addEventListener('hashchange', renderRoute);

  /* ---------------- Boot ---------------- */
  async function boot({ authed = true, role = null } = {}) {
    if (authed) {
      const me = await loadMe();
      if (!me) return false;
      if (role && me.role !== role) { window.location.href = '/login'; return false; }
    }
    if (typeof window.initApp === 'function') {
      try { await window.initApp(); } catch (e) { console.error(e); }
    }
    renderRoute();
    return true;
  }

  return {
    api, ApiError, user, loadMe, Toast, Modal, confirmDialog, skeleton, emptyState,
    timeAgo, fmtDate, fmtDateTime, initials, avatarHtml, escapeHtml, fileIcon, debounce,
    route, navigate, renderRoute, currentRoute: () => currentRoute, boot,
  };
})();

window.App = App;

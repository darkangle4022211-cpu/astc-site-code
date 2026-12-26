/* ============================================================
   PTUT LMS — Reusable UI components
   ============================================================ */

const UI = (() => {

  /* ---------------- File upload dropzone ---------------- */
  function fileUpload({ id, multiple = true, accept = '.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar,.png,.jpg,.jpeg,.webp,.odt', maxSizeMB = 10, onChange = null }) {
    const root = document.createElement('div');
    const fid = id || 'fu_' + Math.random().toString(36).slice(2);
    root.innerHTML = `
      <div class="upload-drop" data-drop>
        <span class="up-ic">📤</span>
        <b>Click to upload or drag &amp; drop</b>
        <p>${accept.replace(/\./g, '').replace(/,/g, ', ').toUpperCase()} · max ${maxSizeMB} MB each</p>
        <input type="file" id="${fid}" ${multiple ? 'multiple' : ''} accept="${accept}" class="hide">
      </div>
      <div class="upload-files" data-list></div>`;
    const input = root.querySelector('input');
    const drop = root.querySelector('[data-drop]');
    const list = root.querySelector('[data-list]');
    const files = [];

    function add(filesToAdd) {
      Array.from(filesToAdd).forEach(f => {
        if (f.size > maxSizeMB * 1024 * 1024) {
          App.Toast.show('File too large', `${f.name} exceeds ${maxSizeMB} MB.`, 'error');
          return;
        }
        files.push(f);
        render();
      });
      if (onChange) onChange([...files]);
    }
    function remove(i) {
      files.splice(i, 1);
      render();
      if (onChange) onChange([...files]);
    }
    function render() {
      list.innerHTML = files.map((f, i) => `
        <div class="upload-file">
          <span class="uf-ic">${App.fileIcon(f.name)}</span>
          <b title="${f.name}">${App.escapeHtml(f.name)}</b>
          <span class="text-3 text-xs">${(f.size / 1024).toFixed(0)} KB</span>
          <button class="uf-rm" type="button">✕</button>
        </div>`).join('');
      list.querySelectorAll('.uf-rm').forEach((b, i) => b.onclick = () => remove(i));
    }
    drop.onclick = () => input.click();
    input.onchange = () => { add(input.files); input.value = ''; };
    ['dragover', 'dragenter'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('dragover'); }));
    drop.addEventListener('drop', e => { e.preventDefault(); add(e.dataTransfer.files); });

    return { root, get files() { return [...files]; }, clear() { files.length = 0; render(); } };
  }

  /* ---------------- Pagination ---------------- */
  function pagination({ page, total, perPage, onChange }) {
    const pages = Math.max(1, Math.ceil(total / perPage));
    if (pages <= 1) return '';
    let html = `<div class="flex items-center gap-8 mt-16" style="justify-content:space-between;flex-wrap:wrap">`;
    html += `<span class="text-sm text-3">Page ${page} of ${pages} · ${total} items</span><div class="flex gap-8">`;
    const prev = `<button class="btn btn-sm btn-outline" ${page <= 1 ? 'disabled' : ''} data-p="${page - 1}">← Prev</button>`;
    const next = `<button class="btn btn-sm btn-outline" ${page >= pages ? 'disabled' : ''} data-p="${page + 1}">Next →</button>`;
    html += prev + next + `</div></div>`;
    setTimeout(() => {
      const el = document.querySelector('[data-pager]');
      if (el) el.querySelectorAll('[data-p]').forEach(b => b.onclick = () => { if (!b.disabled) onChange(+b.dataset.p); });
    }, 0);
    return html;
  }

  /* ---------------- Stat card ---------------- */
  function statCard({ icon, label, value, trend, trendType = 'success', icClass = 'ic-gradient' }) {
    const trendHtml = trend ? `<span class="stat-trend" style="background:var(--${trendType}-soft);color:var(--${trendType})">${trend}</span>` : '';
    return `<div class="card stat-card anim-up">
      <div class="stat-top">
        <span class="stat-label">${label}</span>
        <div class="stat-ic ${icClass}">${icon}</div>
      </div>
      <div class="stat-value">${value}</div>
      ${trendHtml}
    </div>`;
  }

  /* ---------------- Simple bar chart ---------------- */
  function barChart(data, { color = 'var(--brand)', height = 140 } = {}) {
    if (!data || data.length === 0) return '<p class="text-3 text-sm" style="padding:20px;text-align:center">No data to display.</p>';
    const max = Math.max(...data.map(d => d.value), 1);
    let html = `<div class="flex items-end gap-8" style="height:${height}px;align-items:flex-end">`;
    data.forEach(d => {
      const h = Math.max(4, (d.value / max) * (height - 24));
      html += `<div style="flex:1;text-align:center">
        <div class="text-xs text-3" style="margin-bottom:4px">${d.value}</div>
        <div style="height:${h}px;background:${color};border-radius:8px 8px 3px 3px;opacity:.9"></div>
        <div class="text-xs text-3" style="margin-top:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${d.label}</div>
      </div>`;
    });
    return html + '</div>';
  }

  /* ---------------- Donut ring ---------------- */
  function ring(pct, { size = 96, color = 'var(--brand)', label = '%' } = {}) {
    const p = Math.max(0, Math.min(100, pct));
    return `<div class="ring" style="--p:${p};--size:${size}px;--thick:9px;background:conic-gradient(${color} calc(${p}*1%), var(--bg-soft) 0)">
      <div class="ring-val">${p}<small>${label}</small></div>
    </div>`;
  }

  /* ---------------- Empty table row ---------------- */
  function rowEmpty(cols, message = 'No records found.') {
    return `<tr><td colspan="${cols}" style="text-align:center;padding:30px;color:var(--text-3)">${message}</td></tr>`;
  }

  /* ---------------- Tag input (e.g. teacher assignment) ---------------- */
  function teacherSelect(containerId, { endpoint = '/api/teachers' } = {}) { /* reserved */ }

  return { fileUpload, pagination, statCard, barChart, ring, rowEmpty };
})();

window.UI = UI;

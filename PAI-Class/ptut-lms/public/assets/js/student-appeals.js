/* ============================================================
   PTUT LMS — Student: appeal an attendance mark
   ============================================================
   An appeal names one subject and one date, carries proof, and — if the
   teacher approves — actually corrects the attendance record. That last part
   is why this is separate from a support ticket.
   ============================================================ */

(() => {
  const { api, Toast, Modal, emptyState, escapeHtml, fmtDate } = App;

  App.route('appeals', {
    title: 'Attendance appeals',
    async render() {
      const [appealRes, courseRes] = await Promise.all([
        api('GET', '/api/appeals/mine'),
        api('GET', '/api/courses'),
      ]);
      const appeals = appealRes.data || [];
      const courses = courseRes.data || [];

      const badge = { pending: 'badge-warning', approved: 'badge-success', rejected: 'badge-danger' };

      return `
      <div class="page-head">
        <div><h1>Attendance appeals</h1><p>Contest a day you were marked absent, with proof</p></div>
        <div class="page-actions">
          <select class="select" id="apCourse" style="max-width:260px">
            <option value="">Choose a subject…</option>
            ${courses.map(c => `<option value="${c._id}">${escapeHtml(c.courseCode)} — ${escapeHtml(c.title)}</option>`).join('')}
          </select>
          <button class="btn btn-primary" id="apNew">Raise an appeal</button>
        </div>
      </div>

      ${appeals.length ? `<div class="grid grid-2">
        ${appeals.map(a => `
          <div class="card">
            <div class="flex justify-between gap-8 mb-8">
              <span class="subject-code">${escapeHtml(a.courseCode || '')}</span>
              <span class="badge ${badge[a.status] || 'badge-gray'}">${escapeHtml(a.status)}</span>
            </div>
            <b style="font-size:14px">${escapeHtml(a.date || '')}</b>
            <p class="text-sm text-2 mt-8" dir="auto">${escapeHtml(a.reason || '')}</p>
            <div class="subject-meta mt-12">
              <span>marked <b>${escapeHtml(a.currentStatus || '')}</b></span>
              <span>→ requested <b>${escapeHtml(a.requestedStatus || '')}</b></span>
              ${(a.attachments || []).length ? `<span>📎 ${a.attachments.length} file(s)</span>` : ''}
            </div>
            ${a.decisionNote ? `<div class="quiz-explain mt-12">Teacher's note: ${escapeHtml(a.decisionNote)}</div>` : ''}
          </div>`).join('')}
      </div>`
      : emptyState('📌', 'No appeals yet',
          'If your attendance was marked wrongly, pick the subject above and raise an appeal with proof.')}`;
    },
    after(mount) {
      const sel = mount.querySelector('#apCourse');
      mount.querySelector('#apNew').onclick = () => {
        if (!sel.value) { Toast.show('Pick a subject', 'Choose which subject the appeal is for.', 'warning'); return; }
        openAppealModal(sel.value);
      };
    },
  });

  /**
   * The student picks from dates they were actually marked absent, rather than
   * typing one. That removes the most common failure — appealing a date with
   * no session, or one they were already marked present for.
   */
  async function openAppealModal(courseId) {
    const ov = Modal.open({
      title: 'Raise an attendance appeal',
      size: 'sm',
      onClose: 'sticky',
      body: `<div id="apBody">${App.skeleton(2)}</div>`,
      footer: `<button class="btn btn-ghost" data-x>Cancel</button>
               <button class="btn btn-primary" data-send disabled>Submit appeal</button>`,
    });

    ov.querySelector('[data-x]').onclick = () => Modal.close();

    let dates = [];
    try {
      dates = (await api('GET', `/api/courses/${courseId}/appealable`)).data || [];
    } catch (e) {
      ov.querySelector('#apBody').innerHTML = `<p class="text-sm" style="color:var(--danger)">${escapeHtml(e.message)}</p>`;
      return;
    }

    const open = dates.filter(d => !d.appealed);
    if (!open.length) {
      ov.querySelector('#apBody').innerHTML = emptyState('✅', 'Nothing to appeal',
        'You have no unexplained absences in this subject, or you have already appealed them all.');
      return;
    }

    ov.querySelector('#apBody').innerHTML = `
      <div class="field">
        <label>Which date?</label>
        <select class="select" id="apDate">
          ${open.map(d => `<option value="${escapeHtml(d.date)}">${escapeHtml(d.date)} — marked ${escapeHtml(d.status)}</option>`).join('')}
        </select>
      </div>
      <div class="field">
        <label>What should it be?</label>
        <select class="select" id="apStatus">
          <option value="present">Present — I attended</option>
          <option value="leave">Leave — I had approved absence</option>
        </select>
      </div>
      <div class="field">
        <label>Why is the mark wrong?</label>
        <textarea class="textarea" id="apReason" rows="3" dir="auto"
          placeholder="e.g. I was in class but arrived late, or I was ill and have a medical certificate"></textarea>
      </div>
      <div class="field">
        <label>Proof <span class="text-3 text-xs">(optional — medical certificate, letter)</span></label>
        <div id="apProof"></div>
      </div>`;

    const fu = UI.fileUpload({ id: 'apFiles', multiple: false, accept: '.pdf,.png,.jpg,.jpeg,.webp,.docx', maxSizeMB: 10 });
    ov.querySelector('#apProof').appendChild(fu.root);

    const send = ov.querySelector('[data-send]');
    send.disabled = false;
    send.onclick = async () => {
      const reason = ov.querySelector('#apReason').value.trim();
      if (reason.length < 10) { Toast.show('Add a reason', 'Explain briefly why the mark is wrong.', 'warning'); return; }

      send.disabled = true;
      send.textContent = 'Submitting…';
      try {
        const fd = new FormData();
        fd.append('courseId', courseId);
        fd.append('date', ov.querySelector('#apDate').value);
        fd.append('requestedStatus', ov.querySelector('#apStatus').value);
        fd.append('reason', reason);
        fu.files.forEach(f => fd.append('proof[]', f));

        const res = await api('POST', '/api/appeals', fd, { isForm: true });
        Modal.close();
        Toast.show('Appeal submitted', res.message, 'success');
        App.renderRoute();
      } catch (e) {
        send.disabled = false;
        send.textContent = 'Submit appeal';
        Toast.show('Could not submit', e.message, 'error');
      }
    };
  }

  window.openAppealModal = openAppealModal;
})();

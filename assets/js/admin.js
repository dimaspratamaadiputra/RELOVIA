(() => {
  'use strict';
  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const confirmEl = $('#adminConfirmModal');
  if (confirmEl && window.bootstrap && bootstrap.Modal) {
    const modal    = bootstrap.Modal.getOrCreateInstance(confirmEl);
    const titleEl  = $('#adminConfirmTitle');
    const msgEl    = $('#adminConfirmMessage');
    const btnEl    = $('#adminConfirmSubmit');
    const icoWrap  = $('#adminConfirmIconWrap');
    const icoEl    = $('#adminConfirmIcon');

    let pendingAction = null;
    let cancelAction  = null;

    const openConfirm = ({ title, message, btnText, variant }, onConfirm, onCancel) => {
      const v = ['danger', 'primary', 'success', 'warning'].includes(variant) ? variant : 'danger';
      if (titleEl) titleEl.textContent = title || 'Konfirmasi Tindakan';
      if (msgEl)   msgEl.textContent   = message || 'Apakah Anda yakin ingin melanjutkan?';
      if (btnEl) {
        btnEl.textContent = btnText || 'Ya, Lanjutkan';
        btnEl.className = 'btn fw-semibold btn-' + (v === 'primary' ? 'glow' : v);
      }
      if (icoWrap && icoEl) {
        icoWrap.className = 'modal-ico-badge' + (v !== 'primary' ? ' modal-ico-' + v : '');
        icoEl.className = 'bi ' + (
          v === 'success' ? 'bi-check-circle' :
          v === 'warning' ? 'bi-exclamation-triangle' :
          v === 'primary' ? 'bi-shield-check' : 'bi-exclamation-octagon'
        );
      }
      pendingAction = onConfirm;
      cancelAction  = onCancel || null;
      modal.show();
    };

    if (btnEl) {
      btnEl.addEventListener('click', () => {
        const fn = pendingAction;
        pendingAction = null;
        cancelAction  = null;
        modal.hide();
        if (fn) fn();
      });
    }

    confirmEl.addEventListener('hidden.bs.modal', () => {
      if (cancelAction) {
        const fn = cancelAction;
        cancelAction = null;
        pendingAction = null;
        fn();
      }
    });

    $$('form[data-modal-confirm]').forEach((form) => {
      form.addEventListener('submit', (ev) => {
        if (form.dataset.confirmed === '1') {
          form.dataset.confirmed = '';
          return;
        }
        ev.preventDefault();
        openConfirm({
          title:   form.dataset.modalTitle   || 'Konfirmasi Tindakan',
          message: form.dataset.modalConfirm || 'Lanjutkan tindakan ini?',
          btnText: form.dataset.modalBtn     || 'Ya, Lanjutkan',
          variant: form.dataset.modalVariant || 'danger',
        }, () => {
          form.dataset.confirmed = '1';
          form.submit();
        });
      });
    });

    $$('select[data-modal-autosubmit]').forEach((sel) => {
      let prev = sel.value;
      sel.addEventListener('focus', () => { prev = sel.value; });
      sel.addEventListener('change', () => {
        const txt = sel.options[sel.selectedIndex]?.text || sel.value;
        openConfirm({
          title:   'Ubah Status Laporan',
          message: 'Ubah status laporan ini menjadi "' + txt + '"?',
          btnText: 'Simpan Status',
          variant: sel.value === 'closed' ? 'warning' : 'primary',
        }, () => {
          if (sel.form) sel.form.submit();
        }, () => {
          sel.value = prev;
        });
      });
    });
  }

  const fakeEl = $('#adminFakeDeleteModal');
  if (fakeEl && window.bootstrap && bootstrap.Modal) {
    const fakeModal = bootstrap.Modal.getOrCreateInstance(fakeEl);
    $$('[data-fake-delete]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const typeEl  = $('#fakeDelType');
        const idEl    = $('#fakeDelId');
        const retEl   = $('#fakeDelReturn');
        const lblEl   = $('#fakeDelItemLabel');
        const noteEl  = $('#fakeReasonNote');
        if (typeEl) typeEl.value = btn.dataset.type || '';
        if (idEl)   idEl.value   = btn.dataset.id   || '';
        if (retEl)  retEl.value  = btn.dataset.return || 'admin/reports.php';
        if (lblEl)  lblEl.textContent = (btn.dataset.code ? '[' + btn.dataset.code + '] ' : '') + (btn.dataset.title || '');
        if (noteEl) noteEl.value = '';
        fakeModal.show();
      });
    });
  }

  const catModalEl = $('#categoryModal');
  if (catModalEl && window.bootstrap && bootstrap.Modal) {
    const catModal = bootstrap.Modal.getOrCreateInstance(catModalEl);
    const idIn     = $('#catId');
    const nameIn   = $('#catName');
    const slugIn   = $('#catSlug');
    const iconIn   = $('#catIcon');
    const titleEl  = $('#categoryModalTitle');
    const submitEl = $('#catSubmitBtn');
    let slugTouched = false;

    const toSlug = (s) => s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

    if (slugIn && nameIn) {
      slugIn.addEventListener('input', () => { slugTouched = slugIn.value.trim() !== ''; });
      nameIn.addEventListener('input', () => {
        if (!slugTouched) slugIn.value = toSlug(nameIn.value);
      });
    }

    $$('[data-emoji-pick]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (iconIn) iconIn.value = btn.dataset.emojiPick || '📦';
      });
    });

    $$('[data-cat-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = btn.dataset.catOpen || 'create';
        if (mode === 'edit') {
          if (titleEl)  titleEl.textContent  = 'Edit Kategori';
          if (submitEl) submitEl.textContent = 'Simpan Perubahan';
          if (idIn)     idIn.value   = btn.dataset.id   || '';
          if (nameIn)   nameIn.value = btn.dataset.name || '';
          if (slugIn)   slugIn.value = btn.dataset.slug || '';
          if (iconIn)   iconIn.value = btn.dataset.icon || '📦';
          slugTouched = true;
        } else {
          if (titleEl)  titleEl.textContent  = 'Tambah Kategori Baru';
          if (submitEl) submitEl.textContent = 'Tambah Kategori';
          if (idIn)     idIn.value   = '';
          if (nameIn)   nameIn.value = '';
          if (slugIn)   slugIn.value = '';
          if (iconIn)   iconIn.value = '📦';
          slugTouched = false;
        }
        catModal.show();
      });
    });
  }

  $$('[data-timeseries-chart]').forEach((wrap) => {
    const canvas  = $('canvas', wrap);
    const tooltip = $('.chart-tooltip', wrap);
    if (!canvas || !canvas.getContext) return;

    let payload = null;
    try { payload = JSON.parse(wrap.dataset.chart || '{}'); } catch (_) { return; }
    const labels   = Array.isArray(payload.labels) ? payload.labels : [];
    const lost     = Array.isArray(payload.lost) ? payload.lost.map(Number) : [];
    const found    = Array.isArray(payload.found) ? payload.found.map(Number) : [];
    const reunited = Array.isArray(payload.reunited) ? payload.reunited.map(Number) : [];
    if (!labels.length) return;

    let mode = 'line';
    let hoverIdx = -1;

    const series = [
      { key: 'lost',     name: 'Barang Hilang',  color: '#2563eb', fill: 'rgba(37, 99, 235, 0.14)', data: lost },
      { key: 'found',    name: 'Barang Temuan',  color: '#06b6d4', fill: 'rgba(6, 182, 212, 0.14)', data: found },
      { key: 'reunited', name: 'Dikembalikan',   color: '#10b981', fill: 'rgba(16, 185, 129, 0.12)', data: reunited },
    ];

    const draw = () => {
      const rect = wrap.getBoundingClientRect();
      const w = Math.max(260, Math.floor(rect.width));
      const h = Math.max(220, Math.floor(rect.height));
      const dpr = window.devicePixelRatio || 1;
      canvas.width = w * dpr;
      canvas.height = h * dpr;
      const ctx = canvas.getContext('2d');
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      const pad = { top: 18, right: 16, bottom: 32, left: 36 };
      const cw = w - pad.left - pad.right;
      const ch = h - pad.top - pad.bottom;

      const maxRaw = Math.max(1, ...lost, ...found, ...reunited);
      const stepY  = maxRaw <= 4 ? 1 : maxRaw <= 10 ? 2 : maxRaw <= 25 ? 5 : Math.ceil(maxRaw / 5);
      const maxY   = Math.ceil(maxRaw / stepY) * stepY;

      ctx.font = '600 11px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textAlign = 'right';
      ctx.textBaseline = 'middle';
      for (let v = 0; v <= maxY; v += stepY) {
        const y = pad.top + ch - (v / maxY) * ch;
        ctx.strokeStyle = v === 0 ? '#cbd5e1' : '#eef2fa';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(w - pad.right, y);
        ctx.stroke();

        ctx.fillStyle = '#64748b';
        ctx.fillText(String(v), pad.left - 8, y);
      }

      const n = labels.length;
      const xAt = (i) => mode === 'bar'
        ? pad.left + ((i + 0.5) / n) * cw
        : (n === 1 ? pad.left + cw / 2 : pad.left + (i / (n - 1)) * cw);

      if (hoverIdx >= 0 && hoverIdx < n) {
        const hx = xAt(hoverIdx);
        ctx.strokeStyle = 'rgba(37, 99, 235, 0.25)';
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 4]);
        ctx.beginPath();
        ctx.moveTo(hx, pad.top);
        ctx.lineTo(hx, pad.top + ch);
        ctx.stroke();
        ctx.setLineDash([]);
      }

      if (mode === 'bar') {
        const groupW = Math.min(42, (cw / n) * 0.72);
        const barW   = Math.max(3, (groupW - 4) / series.length);
        for (let i = 0; i < n; i++) {
          const cx = xAt(i) - groupW / 2;
          series.forEach((s, si) => {
            const val = s.data[i] || 0;
            const bh  = (val / maxY) * ch;
            const bx  = cx + si * (barW + 2);
            const by  = pad.top + ch - bh;
            ctx.fillStyle = s.color;
            ctx.globalAlpha = hoverIdx === -1 || hoverIdx === i ? 0.92 : 0.45;
            ctx.beginPath();
            if (ctx.roundRect) ctx.roundRect(bx, by, barW, bh, [4, 4, 0, 0]);
            else ctx.rect(bx, by, barW, bh);
            ctx.fill();
            ctx.globalAlpha = 1;
          });
        }
      } else {
        series.forEach((s) => {
          const pts = labels.map((_, i) => ({ x: xAt(i), y: pad.top + ch - ((s.data[i] || 0) / maxY) * ch }));
          ctx.beginPath();
          ctx.moveTo(pts[0].x, pad.top + ch);
          pts.forEach((p) => ctx.lineTo(p.x, p.y));
          ctx.lineTo(pts[pts.length - 1].x, pad.top + ch);
          ctx.closePath();
          ctx.fillStyle = s.fill;
          ctx.fill();

          ctx.beginPath();
          pts.forEach((p, idx) => (idx === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y)));
          ctx.strokeStyle = s.color;
          ctx.lineWidth = 2.5;
          ctx.lineJoin = 'round';
          ctx.stroke();

          pts.forEach((p, idx) => {
            const active = idx === hoverIdx;
            ctx.beginPath();
            ctx.arc(p.x, p.y, active ? 5 : 3, 0, Math.PI * 2);
            ctx.fillStyle = active ? '#fff' : s.color;
            ctx.fill();
            if (active) {
              ctx.strokeStyle = s.color;
              ctx.lineWidth = 2.5;
              ctx.stroke();
            }
          });
        });
      }

      const maxLabels = Math.max(4, Math.floor(cw / 68));
      const skip = Math.max(1, Math.ceil(n / maxLabels));
      ctx.fillStyle = '#64748b';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'top';
      for (let i = 0; i < n; i++) {
        if (i % skip !== 0 && i !== n - 1) continue;
        ctx.fillText(labels[i], xAt(i), pad.top + ch + 10);
      }
    };

    const showTooltip = (idx, clientX, clientY) => {
      if (!tooltip || idx < 0 || idx >= labels.length) {
        if (tooltip) tooltip.classList.remove('show');
        return;
      }
      const rect = wrap.getBoundingClientRect();
      tooltip.replaceChildren();
      const head = document.createElement('div');
      head.className = 'fw-bold mb-1';
      head.textContent = labels[idx];
      tooltip.appendChild(head);

      series.forEach((s) => {
        const row = document.createElement('div');
        row.className = 'd-flex justify-content-between gap-3';
        const left = document.createElement('span');
        left.textContent = s.name;
        left.style.color = '#cbd5e1';
        const right = document.createElement('strong');
        right.textContent = String(s.data[idx] || 0);
        right.style.color = '#fff';
        row.append(left, right);
        tooltip.appendChild(row);
      });

      const leftPx = Math.min(Math.max(clientX - rect.left, 80), rect.width - 80);
      const topPx  = Math.max(clientY - rect.top, 60);
      tooltip.style.left = leftPx + 'px';
      tooltip.style.top  = topPx + 'px';
      tooltip.classList.add('show');
    };

    canvas.addEventListener('mousemove', (ev) => {
      const rect = canvas.getBoundingClientRect();
      const padL = 36, padR = 16;
      const cw = rect.width - padL - padR;
      const rel = (ev.clientX - rect.left - padL) / Math.max(1, cw);
      const rawIdx = mode === 'bar'
        ? Math.floor(rel * labels.length)
        : (labels.length <= 1 ? 0 : Math.round(rel * (labels.length - 1)));
      const idx = Math.max(0, Math.min(labels.length - 1, rawIdx));
      if (idx !== hoverIdx) {
        hoverIdx = idx;
        draw();
      }
      showTooltip(idx, ev.clientX, ev.clientY);
    });

    canvas.addEventListener('mouseleave', () => {
      hoverIdx = -1;
      draw();
      if (tooltip) tooltip.classList.remove('show');
    });

    const card = wrap.closest('.panel');
    if (card) {
      $$('[data-chart-mode]', card).forEach((btn) => {
        btn.addEventListener('click', () => {
          mode = btn.dataset.chartMode === 'bar' ? 'bar' : 'line';
          $$('[data-chart-mode]', card).forEach((b) => b.classList.toggle('active', b === btn));
          draw();
        });
      });
    }

    draw();
    window.addEventListener('resize', draw);
  });

  $$('[data-donut-chart]').forEach((wrap) => {
    const canvas = $('canvas', wrap);
    if (!canvas || !canvas.getContext) return;
    let d = null;
    try { d = JSON.parse(wrap.dataset.chart || '{}'); } catch (_) { return; }
    const values = Array.isArray(d.values) ? d.values.map(Number) : [];
    const colors = Array.isArray(d.colors) ? d.colors : [];
    const total  = values.reduce((a, b) => a + b, 0);

    const drawDonut = () => {
      const rect = wrap.getBoundingClientRect();
      const size = Math.max(150, Math.floor(Math.min(rect.width, rect.height)));
      const dpr = window.devicePixelRatio || 1;
      canvas.width = size * dpr;
      canvas.height = size * dpr;
      const ctx = canvas.getContext('2d');
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, size, size);

      const cx = size / 2, cy = size / 2;
      const r  = size * 0.41;
      const lw = size * 0.14;

      if (total === 0) {
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.strokeStyle = '#e3eaf8';
        ctx.lineWidth = lw;
        ctx.stroke();
      } else {
        let ang = -Math.PI / 2;
        values.forEach((v, i) => {
          if (v <= 0) return;
          const slice = (v / total) * Math.PI * 2;
          ctx.beginPath();
          ctx.arc(cx, cy, r, ang, ang + slice);
          ctx.strokeStyle = colors[i] || '#2563eb';
          ctx.lineWidth = lw;
          ctx.stroke();
          ang += slice;
        });
      }

      ctx.fillStyle = '#0a1a3f';
      ctx.font = '800 24px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(total), cx, cy - 7);

      ctx.fillStyle = '#5b6b8c';
      ctx.font = '600 11px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.fillText('Total Laporan', cx, cy + 14);
    };

    drawDonut();
    window.addEventListener('resize', drawDonut);
  });
})();

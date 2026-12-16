(() => {
  'use strict';
  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const base = document.body.dataset.base || '';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const nav = $('.site-nav');
  const toTop = $('#toTop');
  const onScroll = () => {
    if (nav) nav.classList.toggle('scrolled', window.scrollY > 24);
    if (toTop) toTop.classList.toggle('show', window.scrollY > 600);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
  if (toTop) toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

  const revealEls = $$('.reveal');
  if ('IntersectionObserver' in window && !reduceMotion) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) {
          const idx = revealEls.indexOf(en.target);
          en.target.style.transitionDelay = Math.min((idx % 8) * 60, 360) + 'ms';
          en.target.classList.add('in');
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.12 });
    revealEls.forEach((el) => io.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add('in'));
  }

  const counters = $$('[data-count]');
  const runCounter = (el) => {
    const target = parseInt(el.dataset.count, 10) || 0;
    if (reduceMotion || target === 0) { el.textContent = target.toLocaleString('id-ID'); return; }
    const dur = 1200, t0 = performance.now();
    const tick = (t) => {
      const p = Math.min((t - t0) / dur, 1);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };
  if ('IntersectionObserver' in window) {
    const co = new IntersectionObserver((entries) => {
      entries.forEach((en) => { if (en.isIntersecting) { runCounter(en.target); co.unobserve(en.target); } });
    }, { threshold: 0.4 });
    counters.forEach((el) => co.observe(el));
  } else {
    counters.forEach(runCounter);
  }

  $$('.js-live-search').forEach((form) => {
    const input = $('input[name="q"]', form);
    const typeSel = $('select[name="type"]', form);
    const list = $('.search-suggest', form);
    if (!input || !list) return;

    let timer = null, ctrl = null, items = [], cursor = -1;
    const close = () => { list.classList.remove('show'); list.replaceChildren(); items = []; cursor = -1; };

    const buildItem = (r) => {
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.href = r.url;
      const ico = document.createElement('span'); ico.className = 'sg-ico';
      if (r.image) { const im = document.createElement('img'); im.src = r.image; im.alt = ''; ico.appendChild(im); }
      else ico.textContent = r.icon || '📦';
      const main = document.createElement('span'); main.className = 'sg-main';
      const t = document.createElement('div'); t.className = 'sg-title'; t.textContent = r.title;
      const s = document.createElement('div'); s.className = 'sg-sub';
      s.textContent = (r.type === 'lost' ? 'Hilang' : 'Ditemukan') + ' · ' + r.category + ' · ' + r.location;
      main.append(t, s); a.append(ico, main); li.appendChild(a);
      return li;
    };

    const render = (results, q) => {
      list.replaceChildren();
      if (!results.length) {
        const li = document.createElement('li'); li.className = 'sg-empty';
        li.textContent = 'Tidak ada barang yang cocok dengan "' + q + '".';
        list.appendChild(li);
      } else {
        results.forEach((r) => list.appendChild(buildItem(r)));
        const all = document.createElement('li');
        const a = document.createElement('a'); a.className = 'sg-all';
        const params = new URLSearchParams({ q });
        if (typeSel && typeSel.value) params.set('type', typeSel.value);
        a.href = base + '/browse.php?' + params.toString();
        a.textContent = 'Lihat semua hasil untuk "' + q + '"';
        all.appendChild(a); list.appendChild(all);
      }
      items = $$('li a', list); cursor = -1;
      list.classList.add('show');
    };

    const search = async () => {
      const q = input.value.trim();
      if (q.length < 2) { close(); return; }
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      try {
        const params = new URLSearchParams({ q });
        if (typeSel && typeSel.value) params.set('type', typeSel.value);
        const res = await fetch(base + '/api/search.php?' + params.toString(), { signal: ctrl.signal, headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        render(data.results || [], q);
      } catch (err) {
        if (err.name !== 'AbortError') close();
      }
    };

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
    if (typeSel) typeSel.addEventListener('change', search);
    input.addEventListener('keydown', (ev) => {
      if (!items.length) return;
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault();
        cursor = ev.key === 'ArrowDown' ? (cursor + 1) % items.length : (cursor - 1 + items.length) % items.length;
        items.forEach((a, i) => a.classList.toggle('is-active', i === cursor));
        items[cursor].scrollIntoView({ block: 'nearest' });
      } else if (ev.key === 'Enter' && cursor >= 0) {
        ev.preventDefault(); window.location.href = items[cursor].href;
      } else if (ev.key === 'Escape') { close(); }
    });
    document.addEventListener('click', (ev) => { if (!form.contains(ev.target)) close(); });
  });

  const grid = $('#latestGrid');
  if (grid) {
    const cols = $$('.item-col', grid);
    const empty = $('#latestEmpty');
    const more = $('#latestMore');
    const state = { type: '', cat: '' };

    const apply = () => {
      let shown = 0;
      cols.forEach((c) => {
        const ok = (!state.type || c.dataset.type === state.type) && (!state.cat || c.dataset.cat === state.cat);
        c.classList.toggle('d-none', !ok);
        if (ok) { shown++; c.classList.add('in'); }
      });
      if (empty) empty.classList.toggle('d-none', shown > 0);
      if (more) {
        const p = new URLSearchParams();
        if (state.type) p.set('type', state.type);
        if (state.cat) p.set('cat', state.cat);
        const qs = p.toString();
        more.href = base + '/browse.php' + (qs ? '?' + qs : '');
      }
    };

    $$('[data-filter-type]').forEach((btn) => btn.addEventListener('click', () => {
      state.type = btn.dataset.filterType;
      $$('[data-filter-type]').forEach((b) => b.classList.toggle('active', b === btn));
      apply();
    }));
    $$('[data-filter-cat]').forEach((chip) => chip.addEventListener('click', (ev) => {
      ev.preventDefault();
      state.cat = chip.dataset.filterCat;
      $$('[data-filter-cat]').forEach((c) => c.classList.toggle('active', c === chip));
      apply();
    }));
  }

  const shareBtn = $('#shareBtn');
  if (shareBtn) {
    shareBtn.addEventListener('click', async () => {
      const data = { title: document.title, url: window.location.href };
      const label = $('span', shareBtn);
      const flash = (txt) => { if (!label) return; const old = label.textContent; label.textContent = txt; setTimeout(() => { label.textContent = old; }, 1800); };
      try {
        if (navigator.share) { await navigator.share(data); return; }
        await navigator.clipboard.writeText(data.url);
        flash('Tautan disalin!');
      } catch (_) { }
    });
  }

  $$('.item-media img, .detail-media img').forEach((img) => {
    img.addEventListener('error', () => { img.style.display = 'none'; });
  });
})();

(() => {
  'use strict';
  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  $$('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = $(btn.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const i = $('i', btn);
      if (i) i.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  });

  $$('[data-pw-meter]').forEach((input) => {
    const meter = $(input.dataset.pwMeter);
    if (!meter) return;
    input.addEventListener('input', () => {
      const v = input.value;
      let score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) score++;
      meter.dataset.level = v ? String(Math.max(1, score)) : '0';
    });
  });

  $$('[data-avatar-input]').forEach((input) => {
    const box = $(input.dataset.avatarInput);
    const img = box ? $('img', box) : null;
    const max = parseInt(input.dataset.maxBytes || '0', 10);
    input.addEventListener('change', () => {
      const f = input.files && input.files[0];
      if (!f || !box || !img) { if (box) box.classList.add('d-none'); return; }
      if (!/^image\/(jpeg|png|webp)$/.test(f.type) || (max && f.size > max)) {
        input.value = ''; box.classList.add('d-none');
        window.alert('Foto harus berformat JPG/PNG/WEBP dan maksimal ' + Math.round(max / 1048576) + ' MB.');
        return;
      }
      img.src = URL.createObjectURL(f);
      box.classList.remove('d-none');
    });
  });

  $$('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (!window.confirm(form.dataset.confirm)) ev.preventDefault();
    });
  });

  $$('.flash-stack .alert').forEach((al) => {
    setTimeout(() => {
      if (window.bootstrap && bootstrap.Alert) bootstrap.Alert.getOrCreateInstance(al).close();
    }, 6000);
  });
})();

(() => {
  'use strict';
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  $$('textarea[data-counter]').forEach((ta) => {
    const out = document.querySelector(ta.dataset.counter);
    if (!out) return;
    const upd = () => { out.textContent = String(ta.value.length); };
    ta.addEventListener('input', upd); upd();
  });

  $$('select[data-autosubmit]').forEach((sel) => {
    sel.addEventListener('change', () => {
      const txt = sel.options[sel.selectedIndex].text;
      if ((txt === 'CLOSED' || txt === 'COMPLETED') && !window.confirm('Ubah status laporan menjadi ' + txt + '?')) {
        sel.value = Array.from(sel.options).find((o) => o.defaultSelected)?.value ?? sel.value;
        return;
      }
      if (sel.form) sel.form.submit();
    });
  });
})();

(() => {
  'use strict';
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const roots = $$('[data-notif]');
  const pagePanel = document.querySelector('[data-notif-page]');
  if (!roots.length && !pagePanel) return;

  const base = document.body.dataset.base || '';
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const pollMs = Math.max(15, parseInt(document.body.dataset.notifPoll || '45', 10)) * 1000;
  let lastUnread = roots.length ? parseInt(roots[0].dataset.unread || '0', 10) : null;
  let busy = false;

  const call = async (path, post) => {
    const opts = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (post) {
      opts.method = 'POST';
      opts.headers['X-CSRF-Token'] = csrf;
      opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
      opts.body = new URLSearchParams(post).toString();
    }
    const res = await fetch(base + path, opts);
    if (res.status === 401) throw new Error('unauthorized');
    const data = await res.json();
    if (!res.ok || data.ok === false) throw new Error(data.error || ('HTTP ' + res.status));
    return data;
  };

  const setUnread = (n) => {
    $$('[data-notif-badge]').forEach((b) => { b.textContent = n > 99 ? '99+' : String(n); b.hidden = n <= 0; });
    $$('[data-unread-count]').forEach((el) => { el.textContent = String(n); if (el.classList.contains('nav-badge')) el.hidden = n <= 0; });
    const all = document.querySelector('[data-notif-readall-page]');
    if (all) all.disabled = n <= 0;
    roots.forEach((r) => { r.dataset.unread = String(n); });
  };

  const buildItem = (n) => {
    const a = document.createElement('a');
    a.className = 'notif-item' + (n.is_read ? '' : ' unread');
    a.href = n.url;
    const ico = document.createElement('span'); ico.className = 'tl-ico tl-' + n.color;
    const i = document.createElement('i'); i.className = 'bi ' + n.icon; ico.appendChild(i);
    const main = document.createElement('span'); main.className = 'ni-main';
    const t = document.createElement('div'); t.className = 'ni-title'; t.textContent = n.title;
    const m = document.createElement('div'); m.className = 'ni-msg'; m.textContent = n.message;
    const tm = document.createElement('div'); tm.className = 'ni-time'; tm.textContent = n.type_label + ' · ' + n.time_ago;
    main.append(t, m, tm);
    a.append(ico, main);
    if (!n.is_read) { const d = document.createElement('span'); d.className = 'dot-new'; a.appendChild(d); }
    return a;
  };

  const renderLists = (items) => {
    roots.forEach((root) => {
      const list = root.querySelector('[data-notif-list]');
      if (!list) return;
      list.replaceChildren();
      if (!items.length) {
        const e = document.createElement('div'); e.className = 'notif-empty'; e.textContent = 'Belum ada notifikasi.';
        list.appendChild(e);
      } else {
        items.forEach((n) => list.appendChild(buildItem(n)));
      }
    });
  };

  const toast = (n) => {
    let stack = document.querySelector('.toast-stack');
    if (!stack) { stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack); }
    const a = document.createElement('a'); a.className = 'toast-note'; a.href = n.url;
    const i = document.createElement('i'); i.className = 'bi ' + n.icon;
    const box = document.createElement('div');
    const t = document.createElement('div'); t.className = 'tn-t'; t.textContent = n.title;
    const m = document.createElement('div'); m.className = 'tn-m'; m.textContent = n.message;
    box.append(t, m); a.append(i, box); stack.appendChild(a);
    setTimeout(() => a.remove(), 7000);
  };

  const refresh = async () => {
    if (busy || !roots.length) return;
    busy = true;
    try {
      const d = await call('/api/notifications.php?action=summary&limit=8');
      renderLists(d.items);
      if (lastUnread !== null && d.unread > lastUnread) {
        const fresh = d.items.find((x) => !x.is_read);
        if (fresh) toast(fresh);
        roots.forEach((r) => { const b = r.querySelector('.notif-bell'); if (b) { b.classList.remove('ring'); void b.offsetWidth; b.classList.add('ring'); } });
      }
      lastUnread = d.unread;
      setUnread(d.unread);
    } catch (_) { }
    busy = false;
  };

  roots.forEach((r) => r.addEventListener('show.bs.dropdown', refresh));
  let timer = null;
  const loop = () => { clearTimeout(timer); timer = setTimeout(async () => { if (!document.hidden) await refresh(); loop(); }, pollMs); };
  if (roots.length) { refresh(); loop(); }
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });

  const readAll = async (ev) => {
    if (ev) ev.preventDefault();
    try {
      const d = await call('/api/notifications.php', { action: 'read_all' });
      lastUnread = d.unread; setUnread(d.unread);
      $$('.notif-row.unread').forEach((r) => { r.classList.remove('unread'); const dot = r.querySelector('.dot-new'); if (dot) dot.remove(); const b = r.querySelector('[data-notif-read]'); if (b) b.hidden = true; });
      refresh();
    } catch (err) { if (err.message !== 'unauthorized') window.alert('Gagal memperbarui notifikasi.'); }
  };
  $$('[data-notif-readall]').forEach((b) => b.addEventListener('click', readAll));
  $$('[data-notif-readall-form]').forEach((f) => f.addEventListener('submit', readAll));

  $$('[data-notif-read]').forEach((btn) => btn.addEventListener('click', async () => {
    const row = btn.closest('[data-notif-id]');
    if (!row) return;
    try {
      const d = await call('/api/notifications.php', { action: 'read', id: row.dataset.notifId });
      row.classList.remove('unread'); const dot = row.querySelector('.dot-new'); if (dot) dot.remove(); btn.hidden = true;
      lastUnread = d.unread; setUnread(d.unread);
    } catch (err) { if (err.message !== 'unauthorized') window.alert('Gagal memperbarui notifikasi.'); }
  }));

  window.TemuvaroNotif = { refresh };
})();

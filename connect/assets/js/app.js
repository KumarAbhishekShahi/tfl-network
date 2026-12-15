/* TFL Connect — UI behaviour (vanilla JS, no build step) */
(function () {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const CSRF = $('meta[name="csrf"]')?.content || '';
  const store = {
    get(k, d) { try { const v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
  };
  const sstore = {
    get(k) { try { return JSON.parse(sessionStorage.getItem(k) || '[]'); } catch (e) { return []; } },
    set(k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
  };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const icons = () => { if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 2 } }); };
  window.TFL = { icons, post, toast };

  async function post(url, data = {}) {
    const body = new URLSearchParams({ ...data, _csrf: CSRF, ajax: '1' });
    const r = await fetch(url, { method: 'POST', body, headers: { 'X-CSRF-Token': CSRF, 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || 'Request failed');
    return j;
  }

  /* ---------- Theme ---------- */
  function setTheme(t) { document.documentElement.dataset.theme = t; store.set('tfl-theme', t); window.dispatchEvent(new Event('themechange')); }
  $$('[data-theme-toggle]').forEach((b) => b.addEventListener('click', () => setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark')));

  /* ---------- Mobile nav ---------- */
  $$('[data-nav-toggle]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('nav-open')));

  /* ---------- Dropdowns ---------- */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-dropdown]');
    $$('.dropdown.open').forEach((d) => { if (!t || d !== t.closest('.dropdown')) d.classList.remove('open'); });
    if (t) { e.preventDefault(); t.closest('.dropdown').classList.toggle('open'); }
  });

  /* ---------- Toasts ---------- */
  function toast(html, cls = 'success', ms = 4500) {
    const wrap = $('#toasts'); if (!wrap) return;
    const el = document.createElement('div');
    el.className = 'toast ' + cls;
    el.innerHTML = `<div class="t-body">${html}</div><button class="x" aria-label="Close">✕</button>`;
    wrap.appendChild(el); icons();
    const kill = () => { el.classList.add('out'); setTimeout(() => el.remove(), 260); };
    el.querySelector('.x').addEventListener('click', kill);
    if (ms) setTimeout(kill, ms);
    return el;
  }
  $$('[data-flash]').forEach((f) => toast(`<div class="t-title">${esc(f.dataset.flash)}</div>`, f.dataset.type === 'error' ? 'error' : 'success'));

  /* ---------- Modals ---------- */
  document.addEventListener('click', (e) => {
    const o = e.target.closest('[data-modal]');
    if (o) {
      e.preventDefault();
      const d = document.getElementById(o.dataset.modal); if (!d) return;
      // Prefill fields from data-set-* attributes
      Object.entries(o.dataset).forEach(([k, v]) => {
        if (!k.startsWith('set')) return;
        const name = k.slice(3).replace(/^[A-Z]/, (c) => c.toLowerCase()).replace(/[A-Z]/g, (c) => '_' + c.toLowerCase());
        const f = d.querySelector(`[name="${name}"]`);
        if (f) { f.value = v; f.dispatchEvent(new Event('change')); }
      });
      d.showModal(); icons();
      setTimeout(() => d.querySelector('[autofocus], textarea, input:not([type=hidden])')?.focus(), 50);
      $$('.dropdown.open').forEach((x) => x.classList.remove('open'));
    }
    if (e.target.closest('[data-close]')) e.target.closest('dialog')?.close();
  });
  $$('dialog.modal').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

  /* ---------- Confirm ---------- */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
  });

  /* ---------- Tabs ---------- */
  $$('[data-tabs]').forEach((tabs) => {
    const btns = $$('[data-tab]', tabs);
    const show = (id) => {
      btns.forEach((b) => b.classList.toggle('active', b.dataset.tab === id));
      $$('.tab-panel', tabs.parentElement).forEach((p) => p.classList.toggle('active', p.id === id));
      window.dispatchEvent(new Event('tabchange'));
    };
    btns.forEach((b) => b.addEventListener('click', () => { show(b.dataset.tab); history.replaceState(null, '', '#' + b.dataset.tab); }));
    const h = location.hash.slice(1);
    show(btns.some((b) => b.dataset.tab === h) ? h : btns[0]?.dataset.tab);
  });

  /* ---------- Repeatable rows ---------- */
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-rep-add]');
    if (add) {
      const box = document.getElementById(add.dataset.repAdd);
      const tpl = box.querySelector('.rep-row');
      const row = tpl.cloneNode(true);
      row.querySelectorAll('input').forEach((i) => (i.value = ''));
      box.appendChild(row); row.querySelector('input')?.focus(); icons();
    }
    const rm = e.target.closest('[data-rep-remove]');
    if (rm) {
      const row = rm.closest('.rep-row'); const box = row.parentElement;
      if (box.querySelectorAll('.rep-row').length > 1) row.remove(); else row.querySelectorAll('input').forEach((i) => (i.value = ''));
    }
  });

  /* ---------- Searchable selects ---------- */
  function enhanceSelect(sel) {
    if (sel.dataset.enhanced) return; sel.dataset.enhanced = '1';
    if (sel.options.length < 8) return;
    const f = document.createElement('input');
    f.type = 'search'; f.placeholder = 'Type to filter…'; f.className = 'select-filter'; f.style.marginBottom = '6px';
    sel.parentNode.insertBefore(f, sel);
    const opts = Array.from(sel.options).map((o) => ({ o, t: o.text.toLowerCase() }));
    f.addEventListener('input', () => {
      const q = f.value.toLowerCase().trim(); let first = null;
      opts.forEach(({ o, t }) => { const show = !q || t.includes(q) || o.value === ''; o.hidden = !show; if (show && o.value && !first) first = o; });
      if (q && first) sel.value = first.value;
    });
  }
  $$('select.js-search').forEach(enhanceSelect);

  /* ---------- Range outputs ---------- */
  $$('input[type=range][data-out]').forEach((r) => {
    const o = document.getElementById(r.dataset.out); const lbl = r.dataset.labels ? r.dataset.labels.split('|') : null;
    const upd = () => { if (o) o.textContent = lbl ? lbl[r.value - r.min] : r.value + (r.dataset.suffix || ''); };
    r.addEventListener('input', upd); upd();
  });

  /* ---------- Toggles (checkbox → POST) ---------- */
  document.addEventListener('change', async (e) => {
    const c = e.target.closest('.js-toggle');
    if (c) {
      try {
        await post(c.dataset.url);
        const row = c.closest('.list-item'); row?.querySelector('.title')?.classList.toggle('done', c.checked);
        toast(`<div class="t-title">${c.checked ? 'Marked done ✓' : 'Re-opened'}</div>`);
        refreshAlerts();
      } catch (err) { c.checked = !c.checked; toast(esc(err.message), 'error'); }
    }
    const s = e.target.closest('.js-status');
    if (s) {
      try { await post(s.dataset.url, { status: s.value }); toast('<div class="t-title">Status updated</div>'); }
      catch (err) { toast(esc(err.message), 'error'); }
    }
  });

  /* ---------- Count-up animation ---------- */
  $$('[data-count]').forEach((el) => {
    const end = parseFloat(el.dataset.count); if (isNaN(end)) return;
    const fmt = el.dataset.fmt; const dur = 900; const t0 = performance.now();
    const f = (v) => fmt === 'money' ? el.dataset.prefix + formatMoney(v) : Math.round(v).toLocaleString('en-IN');
    const step = (t) => { const p = Math.min(1, (t - t0) / dur); const e = 1 - Math.pow(1 - p, 3); el.textContent = f(end * e); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  });
  function formatMoney(v) {
    if (v >= 1e7) return (v / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr';
    if (v >= 1e5) return (v / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L';
    return Math.round(v).toLocaleString('en-IN');
  }

  /* ---------- Kanban drag & drop ---------- */
  let dragged = null;
  $$('.k-card[draggable]').forEach((c) => {
    c.addEventListener('dragstart', (e) => { dragged = c; c.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id); });
    c.addEventListener('dragend', () => { c.classList.remove('dragging'); $$('.k-col').forEach((k) => k.classList.remove('over')); });
  });
  $$('.k-col').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('over'); });
    col.addEventListener('dragleave', (e) => { if (!col.contains(e.relatedTarget)) col.classList.remove('over'); });
    col.addEventListener('drop', async (e) => {
      e.preventDefault(); col.classList.remove('over');
      if (!dragged || dragged.parentElement === col.querySelector('.k-cards')) return;
      const from = dragged.parentElement; const card = dragged;
      col.querySelector('.k-cards').prepend(card);
      try {
        await post(`/api/opportunities/${card.dataset.id}/stage`, { stage: col.dataset.stage });
        updateKanbanCounts();
        toast(`<div class="t-title">Moved to ${esc(col.dataset.label)}</div>${col.dataset.stage === 'won' ? '<div class="t-sub">🎉 Nice win — log a thank-you to the person who helped.</div>' : ''}`);
      } catch (err) { from.prepend(card); toast(esc(err.message), 'error'); }
    });
  });
  function updateKanbanCounts() {
    $$('.k-col').forEach((col) => {
      const cards = $$('.k-card', col); const n = col.querySelector('.k-head .n'); if (n) n.textContent = cards.length;
      const sum = cards.reduce((a, c) => a + parseFloat(c.dataset.value || 0), 0); const s = col.querySelector('.k-sum'); if (s) s.textContent = '₹' + formatMoney(sum);
    });
  }

  /* ---------- Command palette ---------- */
  const cmdk = $('#cmdk');
  if (cmdk) {
    const input = $('input', cmdk); const list = $('.cmdk-list', cmdk);
    const staticItems = JSON.parse($('#cmdk-static')?.textContent || '[]');
    let items = []; let sel = 0; let timer;
    const open = () => { cmdk.classList.add('open'); input.value = ''; render(staticItems.map((i) => ({ ...i }))); setTimeout(() => input.focus(), 10); };
    const close = () => cmdk.classList.remove('open');
    const render = (arr) => {
      items = arr; sel = 0; let g = ''; let html = '';
      arr.forEach((it, i) => {
        if (it.group !== g) { g = it.group; html += `<div class="cmdk-group">${esc(g)}</div>`; }
        const left = it.avatar ? it.avatar : `<span class="ico-bubble ${it.tone || ''}"><i data-lucide="${esc(it.icon || 'arrow-right')}"></i></span>`;
        html += `<a class="cmdk-item${i === 0 ? ' sel' : ''}" href="${esc(it.url)}" data-i="${i}" ${it.modal ? `data-modal="${esc(it.modal)}"` : ''}>${left}<div><b>${esc(it.label)}</b>${it.sub ? `<span>${esc(it.sub)}</span>` : ''}</div></a>`;
      });
      list.innerHTML = html || `<div class="empty"><img src="/assets/img/illustrations/empty-search.svg" alt=""><p>No matches. Try a skill, company or city.</p><a class="btn btn-sm" href="/match?q=${encodeURIComponent(input.value)}">Ask “who can help with ${esc(input.value)}?”</a></div>`;
      icons();
    };
    const move = (d) => { const els = $$('.cmdk-item', list); if (!els.length) return; els[sel]?.classList.remove('sel'); sel = (sel + d + els.length) % els.length; els[sel].classList.add('sel'); els[sel].scrollIntoView({ block: 'nearest' }); };
    input.addEventListener('input', () => {
      clearTimeout(timer); const q = input.value.trim();
      if (!q) { render(staticItems); return; }
      const local = staticItems.filter((i) => i.label.toLowerCase().includes(q.toLowerCase()));
      timer = setTimeout(async () => {
        try {
          const r = await fetch('/api/search?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'fetch' } }); const j = await r.json();
          render([...j.results, ...local, { group: 'Ask your network', label: `Who can help with “${q}”?`, url: '/match?q=' + encodeURIComponent(q), icon: 'sparkles', tone: 'amber' }]);
        } catch (e) { render(local); }
      }, 140);
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
      if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
      if (e.key === 'Enter') { e.preventDefault(); const a = $$('.cmdk-item', list)[sel]; if (a) { if (a.dataset.modal) { close(); a.click(); } else location.href = a.href; } }
    });
    list.addEventListener('click', (e) => { if (e.target.closest('[data-modal]')) close(); });
    cmdk.addEventListener('click', (e) => { if (e.target === cmdk) close(); });
    $$('[data-cmdk]').forEach((b) => b.addEventListener('click', open));
    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); cmdk.classList.contains('open') ? close() : open(); }
      if (e.key === 'Escape') { close(); closeDrawer(); }
      if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName) && !document.querySelector('dialog[open]')) { e.preventDefault(); open(); }
    });
  }

  /* ---------- Notifications ---------- */
  const drawer = $('#alerts-drawer'); const backdrop = $('#drawer-backdrop');
  let alerts = []; let filter = 'all';
  function openDrawer() { drawer?.classList.add('open'); backdrop?.classList.add('show'); renderAlerts(); }
  function closeDrawer() { drawer?.classList.remove('open'); backdrop?.classList.remove('show'); document.body.classList.remove('nav-open'); }
  $$('[data-alerts]').forEach((b) => b.addEventListener('click', openDrawer));
  backdrop?.addEventListener('click', closeDrawer);
  $$('[data-drawer-close]').forEach((b) => b.addEventListener('click', closeDrawer));
  $$('.drawer-filters button').forEach((b) => b.addEventListener('click', () => { filter = b.dataset.f; $$('.drawer-filters button').forEach((x) => x.classList.toggle('active', x === b)); renderAlerts(); }));

  const sevLabel = { overdue: ['Overdue', 'danger'], today: ['Today', 'warn'], soon: ['Upcoming', 'info'], nudge: ['Nudge', 'muted'] };
  function ctxHtml(ctx) {
    const map = { 'On me': 'me', 'On them': 'them', 'To share': 'share' };
    const parts = Object.entries(ctx || {}).map(([k, v]) => `<div class="${map[k] || ''}"><b>${esc(k)}</b><ul>${v.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>`);
    return parts.length ? `<div class="ac-ctx">${parts.join('')}</div>` : '';
  }
  function alertCard(a) {
    const [sl, sc] = sevLabel[a.severity] || ['', 'muted'];
    const det = Object.entries(a.details || {}).map(([k, v]) => `<div><b>${esc(k)}</b>${esc(v)}</div>`).join('');
    return `<div class="alert-card ${esc(a.severity)}" data-key="${esc(a.key)}"><span class="sev"></span>
      <div class="ac-top">${a.avatar || `<span class="ico-bubble"><i data-lucide="${esc(a.icon)}"></i></span>`}
        <div style="flex:1;min-width:0"><div class="ac-title">${esc(a.title)}</div><div class="ac-when"><span class="badge badge-${sc}">${sl}</span> ${esc(a.when)} · ${esc(a.when_rel)}</div></div></div>
      ${det ? `<div class="ac-details">${det}</div>` : ''}${ctxHtml(a.context)}
      <div class="ac-actions"><a class="btn btn-xs btn-primary" href="${esc(a.link)}"><i data-lucide="arrow-up-right"></i>Open</a>
        ${a.done_url ? `<button class="btn btn-xs" data-act="done" data-url="${esc(a.done_url)}"><i data-lucide="check"></i>Done</button>` : ''}
        <button class="btn btn-xs" data-act="snooze" data-days="1"><i data-lucide="alarm-clock"></i>Tomorrow</button>
        <button class="btn btn-xs" data-act="snooze" data-days="7">Next week</button>
        <button class="btn btn-xs btn-ghost" data-act="dismiss" title="Dismiss"><i data-lucide="x"></i></button></div></div>`;
  }
  function renderAlerts() {
    const body = $('#alerts-body'); if (!body) return;
    const groups = { all: () => true, overdue: (a) => a.severity === 'overdue', today: (a) => a.severity === 'today', soon: (a) => a.severity === 'soon', nudge: (a) => a.severity === 'nudge' };
    const list = alerts.filter(groups[filter] || groups.all);
    body.innerHTML = list.length ? list.map(alertCard).join('') : `<div class="empty"><img src="/assets/img/illustrations/empty-inbox.svg" alt=""><h3>All caught up</h3><p>No reminders here. Nice work keeping your network warm.</p></div>`;
    $$('.drawer-filters button').forEach((b) => { const n = alerts.filter(groups[b.dataset.f] || groups.all).length; b.querySelector('span').textContent = n ? ` ${n}` : ''; });
    icons();
  }
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const card = b.closest('[data-key]'); const key = card.dataset.key;
    try {
      if (b.dataset.act === 'done') await post(b.dataset.url);
      else await post('/api/alerts/action', { key, action: b.dataset.act, days: b.dataset.days || 1 });
      $$(`[data-key="${CSS.escape(key)}"]`).forEach((c) => { c.classList.add('gone'); setTimeout(() => c.remove(), 220); });
      alerts = alerts.filter((a) => a.key !== key); updateBadge(); setTimeout(renderAlerts, 230);
      toast(`<div class="t-title">${b.dataset.act === 'done' ? 'Done ✓' : b.dataset.act === 'dismiss' ? 'Dismissed' : 'Snoozed'}</div>`, 'success', 2200);
    } catch (err) { toast(esc(err.message), 'error'); }
  });
  function updateBadge() {
    const urgent = alerts.filter((a) => a.severity !== 'nudge').length;
    $$('[data-alert-count]').forEach((el) => { el.textContent = urgent > 99 ? '99+' : urgent; el.classList.toggle('hidden', urgent === 0); el.classList.toggle('pulse', alerts.some((a) => a.severity === 'overdue')); });
    document.title = (urgent ? `(${urgent}) ` : '') + document.title.replace(/^\(\d+\+?\)\s/, '');
  }
  function popNew(list) {
    const seen = sstore.get('tfl-seen');
    const fresh = list.filter((a) => (a.severity === 'overdue' || a.severity === 'today') && !seen.includes(a.key));
    const maxPop = window.innerWidth < 640 ? 1 : 3;
    fresh.slice(0, maxPop).forEach((a, i) => setTimeout(() => {
      const t = toast(`<div class="t-title">${esc(a.title)}</div><div class="t-sub">${esc(a.when)} · ${esc(a.when_rel)}</div>${ctxHtml(a.context).replace('ac-ctx', 't-ctx ac-ctx')}
        <div class="t-actions" data-key="${esc(a.key)}"><a class="btn btn-xs btn-primary" href="${esc(a.link)}">Open</a><button class="btn btn-xs" data-act="snooze" data-days="1">Snooze</button></div>`, 'sev-' + a.severity, 12000);
      if (t) t.dataset.key = a.key;
      if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        try { new Notification('TFL Connect — ' + (a.severity === 'overdue' ? 'Overdue' : 'Due today'), { body: a.title, icon: '/assets/img/icon-192.png', tag: a.key }); } catch (e) {}
      }
    }, 600 + i * 700));
    if (fresh.length > maxPop) setTimeout(() => toast(`<div class="t-title">+${fresh.length - maxPop} more reminders</div><div class="t-actions"><button class="btn btn-xs" data-alerts-open>Open notifications</button></div>`, 'sev-today', 9000), 3000);
    sstore.set('tfl-seen', [...seen, ...fresh.map((a) => a.key)]);
  }
  document.addEventListener('click', (e) => { if (e.target.closest('[data-alerts-open]')) openDrawer(); });
  async function refreshAlerts(pop = false) {
    if (!drawer) return;
    try {
      const r = await fetch('/api/alerts', { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
      if (!r.ok) return; const j = await r.json();
      alerts = j.alerts || []; updateBadge(); if (drawer.classList.contains('open')) renderAlerts(); if (pop) popNew(alerts);
    } catch (e) {}
  }
  window.TFL.refreshAlerts = refreshAlerts;
  if (drawer) { refreshAlerts(true); setInterval(() => refreshAlerts(true), 60000); document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshAlerts(true); }); }
  $$('[data-enable-push]').forEach((b) => {
    if (!('Notification' in window)) { b.remove(); return; }
    if (Notification.permission === 'granted') b.textContent = 'Desktop alerts on ✓';
    b.addEventListener('click', async () => { const p = await Notification.requestPermission(); b.textContent = p === 'granted' ? 'Desktop alerts on ✓' : 'Blocked in browser settings'; });
  });

  /* ---------- Copy buttons ---------- */
  document.addEventListener('click', (e) => {
    const c = e.target.closest('[data-copy]'); if (!c) return;
    navigator.clipboard?.writeText(c.dataset.copy).then(() => toast('<div class="t-title">Copied</div>', 'success', 1500));
  });

  /* ---------- Service worker (PWA) ---------- */
  if ('serviceWorker' in navigator && location.protocol === 'https:') navigator.serviceWorker.register('/sw.js').catch(() => {});

  icons();

  /* ---------- Keyboard shortcuts: / search · n quick add · g then d/p/f/c/o/m/n to navigate ---------- */
  (function () {
    let g = 0;
    document.addEventListener('keydown', (e) => {
      if (e.ctrlKey || e.metaKey || e.altKey) return;
      const t = e.target; if (t.matches && t.matches('input, textarea, select, [contenteditable]')) return;
      if (document.querySelector('dialog[open]')) return;
      const go = { d: '/', p: '/people', f: '/followups', c: '/commitments', o: '/opportunities', m: '/match', n: '/network', k: '/calendar' };
      if (g && Date.now() - g < 1200 && go[e.key]) { e.preventDefault(); g = 0; location.href = go[e.key]; return; }
      g = 0;
      if (e.key === '/') { e.preventDefault(); const b = document.querySelector('[data-cmdk]'); if (b) b.click(); }
      else if (e.key === 'n') { const b = document.querySelector('.topbar [data-dropdown]'); if (b) { e.preventDefault(); b.click(); } }
      else if (e.key === 'g') g = Date.now();
    });
  })();
})();

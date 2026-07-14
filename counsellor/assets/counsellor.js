/*!
 * IRME Counsellor workspace shell behaviour.
 * Independent of the activity tracker (activity.js) — no shared globals.
 * Progressive enhancement only: every page works without this file.
 */
(function () {
  'use strict';

  var root = document.querySelector('.counsellor-app');
  if (!root) { return; }
  var DESKTOP = 992;
  var LS_COLLAPSED = 'irme_c_sidebar_collapsed';

  function isMobile() { return window.innerWidth < DESKTOP; }

  /* ---------- sidebar collapse (desktop) + drawer (mobile) ---------- */
  try {
    if (localStorage.getItem(LS_COLLAPSED) === '1' && !isMobile()) { root.classList.add('c-collapsed'); }
  } catch (e) {}

  function toggleSidebar() {
    if (isMobile()) {
      openDrawer(!root.classList.contains('c-drawer-open'));
    } else {
      root.classList.toggle('c-collapsed');
      try { localStorage.setItem(LS_COLLAPSED, root.classList.contains('c-collapsed') ? '1' : '0'); } catch (e) {}
    }
  }
  function openDrawer(open) {
    root.classList.toggle('c-drawer-open', open);
    document.body.classList.toggle('c-noscroll', open);
  }

  on('#c-sidebar-toggle', 'click', function (e) { e.preventDefault(); toggleSidebar(); });
  on('#c-sidebar-close', 'click', function (e) { e.preventDefault(); openDrawer(false); });
  on('.c-backdrop', 'click', function () { openDrawer(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      openDrawer(false);
      closeMenus();
    }
  });
  window.addEventListener('resize', function () { if (!isMobile()) { openDrawer(false); } });

  /* ---------- profile dropdown ---------- */
  var menuBtns = root.querySelectorAll('[data-c-menu]');
  Array.prototype.forEach.call(menuBtns, function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var menu = document.getElementById(btn.getAttribute('data-c-menu'));
      if (!menu) { return; }
      var isOpen = menu.classList.contains('open');
      closeMenus();
      menu.classList.toggle('open', !isOpen);
      btn.setAttribute('aria-expanded', String(!isOpen));
    });
  });
  function closeMenus() {
    Array.prototype.forEach.call(root.querySelectorAll('.c-menu.open'), function (m) { m.classList.remove('open'); });
    Array.prototype.forEach.call(root.querySelectorAll('[data-c-menu]'), function (b) { b.setAttribute('aria-expanded', 'false'); });
  }
  document.addEventListener('click', closeMenus);

  /* ---------- copy phone ---------- */
  root.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-c-copy]') : null;
    if (!btn) { return; }
    e.preventDefault();
    var val = btn.getAttribute('data-c-copy') || '';
    var done = function () { flash(btn, 'Copied'); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(val).then(done).catch(function () { legacyCopy(val); done(); });
    } else { legacyCopy(val); done(); }
  });
  function legacyCopy(text) {
    try {
      var ta = document.createElement('textarea');
      ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      document.execCommand('copy'); document.body.removeChild(ta);
    } catch (e) {}
  }
  function flash(btn, msg) {
    var old = btn.getAttribute('aria-label') || btn.title || '';
    btn.classList.add('c-copied');
    var live = document.getElementById('c-live');
    if (live) { live.textContent = msg; }
    setTimeout(function () { btn.classList.remove('c-copied'); }, 1200);
  }

  /* ---------- conditional outcome fields (lead detail) ---------- */
  function refreshConditional() {
    var checked = root.querySelector('input[name="outcome"]:checked, select[name="outcome"]');
    var val = '';
    if (checked) { val = checked.value; }
    var sel = root.querySelector('select[name="outcome"]');
    if (sel) { val = sel.value; }
    if (!val) { return; }
    Array.prototype.forEach.call(root.querySelectorAll('[data-show-for]'), function (el) {
      var list = (el.getAttribute('data-show-for') || '').split(/\s+/);
      var show = list.indexOf(val) !== -1;
      el.classList.toggle('show', show);
      // toggle required flag stored in data-req-for
      Array.prototype.forEach.call(el.querySelectorAll('[data-req-when]'), function (f) {
        var reqList = (f.getAttribute('data-req-when') || '').split(/\s+/);
        f.required = show && reqList.indexOf(val) !== -1;
      });
    });
  }
  Array.prototype.forEach.call(root.querySelectorAll('input[name="outcome"], select[name="outcome"]'), function (el) {
    el.addEventListener('change', refreshConditional);
  });
  refreshConditional();

  /* ---------- submit-once guard + save-and-next intent ---------- */
  Array.prototype.forEach.call(root.querySelectorAll('form[data-c-guard]'), function (form) {
    form.addEventListener('submit', function () {
      // let native validation run first
      if (typeof form.checkValidity === 'function' && !form.checkValidity()) { return; }
      Array.prototype.forEach.call(form.querySelectorAll('button[type="submit"], input[type="submit"]'), function (b) {
        b.disabled = true;
        b.classList.add('is-loading');
      });
      // re-enable shortly after in case the browser blocks navigation (bfcache)
      setTimeout(function () {
        Array.prototype.forEach.call(form.querySelectorAll('button[type="submit"], input[type="submit"]'), function (b) { b.disabled = false; b.classList.remove('is-loading'); });
      }, 4000);
    });
  });
  // capture which submit button was used (Save vs Save & Next)
  Array.prototype.forEach.call(root.querySelectorAll('button[name="save_action"]'), function (b) {
    b.addEventListener('click', function () {
      var form = b.form || b.closest('form');
      if (!form) { return; }
      var hidden = form.querySelector('input[name="save_action_value"]');
      if (hidden) { hidden.value = b.value; }
    });
  });

  /* ---------- read-more on long notes ---------- */
  root.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('.c-readmore') : null;
    if (!t) { return; }
    var note = t.previousElementSibling;
    if (note && note.classList.contains('c-tl-note')) {
      note.classList.remove('is-clamped');
      t.style.display = 'none';
    }
  });
  Array.prototype.forEach.call(root.querySelectorAll('.c-tl-note'), function (n) {
    if (n.scrollHeight > n.clientHeight + 4 && n.classList.contains('is-clamped')) {
      var b = n.nextElementSibling;
      if (b && b.classList.contains('c-readmore')) { b.style.display = 'inline-block'; }
    } else {
      var b2 = n.nextElementSibling;
      if (b2 && b2.classList.contains('c-readmore')) { b2.style.display = 'none'; }
    }
  });

  function on(sel, ev, fn) {
    var el = root.querySelector(sel);
    if (el) { el.addEventListener(ev, fn); }
  }
})();

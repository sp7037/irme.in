/*!
 * IRME Counsellor activity tracker (privacy-preserving).
 *
 * Reports only FACTS to the server: tab visible/hidden, whether interaction
 * happened recently, a coarse page id, and a diagnostic client timestamp.
 * The SERVER is authoritative for all time accounting.
 *
 * PRIVACY: never captures key values, typed text, clipboard, mouse coordinates,
 * screenshots, or anything outside this dashboard. Interaction is reduced to a
 * timestamp of "something happened" — no content, no coordinates.
 *
 * Multi-tab: all tabs of the same login publish {visible, lastInteraction}.
 * One elected leader tab sends the heartbeat using the OR/max of every tab, so
 * a hidden leader still reports Active when another tab is visible and used.
 * Leadership is refreshed on a fast timer so a closed leader is replaced quickly
 * and only one heartbeat stream normally runs. Falls back safely without
 * BroadcastChannel/localStorage (a lone tab acts as its own leader).
 */
(function () {
  'use strict';

  var CFG = window.IRME_CAF || {};
  var ENDPOINT = CFG.endpoint;
  var CSRF = CFG.csrf || '';
  var PAGE = CFG.page || 'dashboard';
  if (!ENDPOINT) { return; }

  // Debug logging (auto-enabled on localhost via IRME_CAF.debug; silent in production).
  var DEBUG = !!CFG.debug;
  function dbg() { if (DEBUG && window.console) { try { console.log.apply(console, ['[CAF ' + new Date().toLocaleTimeString() + ']'].concat([].slice.call(arguments))); } catch (e) {} } }
  dbg('tracker init — if this line repeats every few seconds, the PAGE is reloading (not the tracker).');
  window.addEventListener('pagehide', function () { dbg('pagehide — page is unloading/navigating/reloading now'); });

  var INTERVAL = (CFG.interval && CFG.interval >= 15 ? CFG.interval : 60) * 1000;         // data heartbeat cadence
  var INTERACT_WINDOW = (CFG.interaction_window && CFG.interaction_window >= 30 ? CFG.interaction_window : 75) * 1000;
  var LEADER_REFRESH = 2000;   // how often the leader refreshes its lock / others try to claim
  var LEADER_TTL = 6000;       // lock is stale after this (> LEADER_REFRESH, so no flapping)
  var TAB_TTL = 90000;         // a peer's published signals are fresh for this long
  var PUBLISH_EVERY = 3000;    // republish own signals at least this often

  var LEADER_KEY = 'irme_caf_leader';
  var TAB_PREFIX = 'irme_caf_tab_';

  var TAB_ID = 'tab_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
  var hasLS = (function () { try { localStorage.setItem('irme_caf_t', '1'); localStorage.removeItem('irme_caf_t'); return true; } catch (e) { return false; } })();
  var bc = (typeof BroadcastChannel !== 'undefined') ? new BroadcastChannel('irme_caf') : null;

  var visible = (document.visibilityState === 'visible');
  var lastInteraction = visible ? Date.now() : 0;
  var peers = {};              // id -> {visible, lastInteraction, ts}
  var lastPublish = 0;

  // --- interaction signals (timestamp only, never content) ----------------
  function markInteract() {
    lastInteraction = Date.now();
    publishSelf(false);
  }
  var lastMove = 0, lastScroll = 0;
  function onMove() { var t = Date.now(); if (t - lastMove > 4000) { lastMove = t; markInteract(); } }
  function onScroll() { var t = Date.now(); if (t - lastScroll > 4000) { lastScroll = t; markInteract(); } }

  window.addEventListener('keydown', markInteract, { passive: true });
  window.addEventListener('click', markInteract, { passive: true });
  window.addEventListener('mousedown', markInteract, { passive: true });
  window.addEventListener('touchstart', markInteract, { passive: true });
  window.addEventListener('pointermove', onMove, { passive: true });
  window.addEventListener('mousemove', onMove, { passive: true });
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('focus', function () { visible = (document.visibilityState === 'visible'); markInteract(); });
  window.addEventListener('blur', function () { publishSelf(true); });
  document.addEventListener('visibilitychange', function () {
    visible = (document.visibilityState === 'visible');
    if (visible) { markInteract(); } else { publishSelf(true); }
  });

  // --- cross-tab publish / receive ---------------------------------------
  function publishSelf(force) {
    var now = Date.now();
    if (!force && (now - lastPublish) < 800) { return; } // throttle bursts
    lastPublish = now;
    var data = { id: TAB_ID, visible: visible, lastInteraction: lastInteraction, ts: now };
    if (hasLS) { try { localStorage.setItem(TAB_PREFIX + TAB_ID, JSON.stringify(data)); } catch (e) {} }
    if (bc) { try { bc.postMessage({ type: 'signal', data: data }); } catch (e) {} }
  }
  if (bc) {
    bc.onmessage = function (ev) {
      var m = ev.data || {};
      if (m.type === 'signal' && m.data && m.data.id && m.data.id !== TAB_ID) { peers[m.data.id] = m.data; }
      else if (m.type === 'update') { renderStatus(m.state, m.today, false); }
    };
  }

  function aggregate() {
    var now = Date.now();
    var agg = { visible: visible, lastInteraction: lastInteraction };
    Object.keys(peers).forEach(function (k) {
      var s = peers[k];
      if (s && (now - s.ts) < TAB_TTL) {
        if (s.visible) { agg.visible = true; }
        if (s.lastInteraction > agg.lastInteraction) { agg.lastInteraction = s.lastInteraction; }
      } else { delete peers[k]; }
    });
    if (hasLS) {
      for (var i = 0; i < localStorage.length; i++) {
        var key = localStorage.key(i);
        if (key && key.indexOf(TAB_PREFIX) === 0 && key !== (TAB_PREFIX + TAB_ID)) {
          try {
            var s2 = JSON.parse(localStorage.getItem(key));
            if (s2 && (now - s2.ts) < TAB_TTL) {
              if (s2.visible) { agg.visible = true; }
              if (s2.lastInteraction > agg.lastInteraction) { agg.lastInteraction = s2.lastInteraction; }
            } else { localStorage.removeItem(key); } // expire stale/abandoned tabs
          } catch (e) {}
        }
      }
    }
    agg.interacted = (now - agg.lastInteraction) < INTERACT_WINDOW;
    return agg;
  }

  // --- leader election (fast refresh so no flapping / quick failover) ------
  function readLeader() { if (!hasLS) { return null; } try { return JSON.parse(localStorage.getItem(LEADER_KEY)); } catch (e) { return null; } }
  function claimOrRefreshLeadership() {
    if (!hasLS) { return true; } // no coordination available: act alone
    var l = readLeader();
    var now = Date.now();
    if (!l || (now - l.ts) > LEADER_TTL) {
      try { localStorage.setItem(LEADER_KEY, JSON.stringify({ id: TAB_ID, ts: now })); } catch (e) {}
      var chk = readLeader();
      return !!(chk && chk.id === TAB_ID);
    }
    if (l.id === TAB_ID) {
      try { localStorage.setItem(LEADER_KEY, JSON.stringify({ id: TAB_ID, ts: now })); } catch (e) {}
      return true;
    }
    return false;
  }

  // --- heartbeat ----------------------------------------------------------
  function buildBody(agg) {
    var body = new URLSearchParams();
    body.set('csrf_token', CSRF);                 // session-bound token; also works via sendBeacon body
    body.set('visible', agg.visible ? 'true' : 'false');
    body.set('interacted', agg.interacted ? 'true' : 'false');
    body.set('page', PAGE);
    body.set('client_ts', String(Date.now()));    // diagnostic only; server clock is authoritative
    body.set('event', 'heartbeat');
    return body;
  }
  function sendHeartbeat(useBeacon) {
    var agg = aggregate();
    var body = buildBody(agg);
    dbg('beat ->', { visible: agg.visible, interacted: agg.interacted, beacon: !!useBeacon });
    if (useBeacon && navigator.sendBeacon) {
      try { navigator.sendBeacon(ENDPOINT, body); return; } catch (e) {}
    }
    var httpStatus = 0;
    fetch(ENDPOINT, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': CSRF },
      body: body.toString(),
      credentials: 'same-origin',
      keepalive: true
    }).then(function (r) {
      httpStatus = r.status;
      if (r.status === 401 || r.status === 403) { dbg('beat <- HTTP', r.status, '(auth/csrf rejected)'); renderStatus('offline', null, false); return null; }
      return r.json();
    }).then(function (j) {
      if (!j) { return; }
      if (!j.ok) { dbg('beat <- HTTP', httpStatus, 'error:', j.error || '(unknown)'); return; }
      dbg('beat <- HTTP', httpStatus, 'state:', j.state, 'today:', j.today);
      renderStatus(j.state || 'active', j.today || null, false);
      if (bc && j.today) { try { bc.postMessage({ type: 'update', state: j.state, today: j.today }); } catch (e) {} }
    }).catch(function (err) {
      dbg('beat FAILED (network/blocked):', err && err.message ? err.message : err);
      renderStatus('reconnecting', null, true); // recover on the next tick
    });
  }

  // Timers: leadership refresh (fast), publish (medium), data heartbeat (slow).
  setInterval(function () { claimOrRefreshLeadership(); }, LEADER_REFRESH);
  setInterval(function () { publishSelf(true); }, PUBLISH_EVERY);
  setInterval(function () { if (claimOrRefreshLeadership()) { sendHeartbeat(false); } }, INTERVAL);
  setTimeout(function () { if (claimOrRefreshLeadership()) { sendHeartbeat(false); } }, 1500);

  // Best-effort final ping on hide/close (leader only). Does NOT end the
  // session; the 10-min stale sweep is the real backstop for a closed browser.
  window.addEventListener('pagehide', function () { if (claimOrRefreshLeadership()) { sendHeartbeat(true); } cleanupSelf(); });
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden' && claimOrRefreshLeadership()) { sendHeartbeat(true); }
  });
  function cleanupSelf() { if (hasLS) { try { localStorage.removeItem(TAB_PREFIX + TAB_ID); } catch (e) {} } }

  // --- status widget rendering -------------------------------------------
  function setText(id, val) { var el = document.getElementById(id); if (el && val != null) { el.textContent = val; } }
  function renderStatus(state, today, isReconnecting) {
    var badge = document.getElementById('caf-status');
    if (badge) {
      var label = state ? state.charAt(0).toUpperCase() + state.slice(1) : 'Unknown';
      var cls = 'caf-badge';
      if (isReconnecting || state === 'reconnecting') { label = 'Reconnecting'; cls += ' caf-recon'; }
      else if (state === 'active') { cls += ' caf-active'; }
      else if (state === 'idle') { cls += ' caf-idle'; }
      else { cls += ' caf-offline'; }
      badge.className = cls;
      badge.textContent = label;
    }
    if (today) {
      setText('caf-active-time', today.active_hms);
      setText('caf-idle-time', today.idle_hms);
      setText('caf-session-time', today.session_hms);
      setText('caf-login-time', today.login_at_ist);
      setText('caf-sync-time', today.last_sync_ist);
    }
  }

  publishSelf(true);
})();

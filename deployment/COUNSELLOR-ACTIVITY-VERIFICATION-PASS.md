# IRME Counsellor Activity Tracking — Verification & Correction Pass

**Date:** 2026-07-13
**Scope:** Stage 2 activity tracking, its admin reporting and its small status components only.
**Constraints honored:** local only; no production, no deploy, no public-website changes, no secrets printed, no dashboard redesign started.

---

## 1. Verification verdict

**PASS WITH LIMITATIONS.**

Every reliability defect found was corrected and proven with code-level syntax checks and algorithm simulations. The **limitation** is unavoidable in this environment: the sandbox has **no PHP runtime and no access to your local MySQL** (XAMPP runs on your machine), so the live integration tests (actual migration run, real login→heartbeat rows, live CSRF/401 responses) could not be executed here. They are scripted as exact local steps (§18–19). No PASS claim is made for tests that require the live DB; those are listed under §17.

---

## 2. Files inspected (this pass)

- `deployment/counsellor-activity-tracking-migration.sql`
- `include/counsellor_activity.php` (full engine)
- `counsellor/heartbeat.php`
- `counsellor/assets/activity.js`
- `counsellor/includes.php`
- `counsellor/login.php`, `counsellor/logout.php`
- `admin/counsellor_monitor.php`, `admin/counsellor_activity.php`
- `deployment/lead-counsellor-crm-migration.sql` (to confirm `counsellors.id` type)
- `Database_BK/*.sql` (to confirm live server = MySQL 5.7.23)

## 3. Files modified during this correction pass

- `deployment/counsellor-activity-tracking-migration.sql` — UTC-safe DDL, RESTRICT FKs, dedup unique key, `stale_detected_at`, upgrade notes.
- `include/counsellor_activity.php` — auth-timer fix, race-safe dedup, stale-detection separation, `total_session` redefinition, interval-union distinct totals, disabled/expired session closing, centralized config.
- `counsellor/heartbeat.php` — interaction-gated auth extension, disabled/expired handling, distinct totals in payload.
- `counsellor/assets/activity.js` — leader-election fix, last-interaction-timestamp model, pagehide aggregated beat.
- `counsellor/includes.php` — pass `interaction_window` to JS config.
- `admin/counsellor_monitor.php`, `admin/counsellor_activity.php` — distinct totals + overlap warnings.

No other files touched. `counsellor/dashboard.php`, `leads.php`, `lead.php`, `include/lead_counsellor_crm.php`, admin login/CRUD remain unchanged.

---

## 4. Problems found

1. **Auth timer kept alive by background heartbeats.** `caf_authenticate_counsellor()` refreshed `counsellor_last_seen` on *every* heartbeat, so an idle/hidden tab beating each minute would keep the counsellor "logged in" forever, defeating the 30-minute auth inactivity timeout.
2. **`total_session_seconds` included offline time.** The prior pass counted active+idle+offline as working time; spec requires active+idle only.
3. **Multi-device double-counting.** Daily totals summed per-session period overlaps, so a laptop 10:00–11:00 + phone 10:30–11:30 reported 2h instead of the correct distinct 1h30m.
4. **Session dedup was race-prone.** Only a SELECT-then-INSERT guarded against duplicate work sessions; two near-simultaneous post-login hooks could both insert.
5. **Stale detection time was lost.** The sweep set `ended_at = last_heartbeat` (good) but did not record *when* staleness was detected, and there was no explicit stale-grace control.
6. **Disabled counsellor mid-session not closed.** A disabled account's heartbeat returned 401 but left the work session open to be swept 10 minutes later.
7. **Migration timezone leak.** `created_at`/`updated_at` used `CURRENT_TIMESTAMP`, which stores the DB/connection timezone (IST) — contradicting the "all UTC" contract.
8. **FK `ON DELETE CASCADE`.** Deleting a counsellor would erase all their attendance history.
9. **Leader-election flapping.** `LEADER_TTL` was 5 s but leadership was only refreshed every 60 s, so the lock went stale between beats and multiple tabs could each become leader.
10. **Cross-tab interaction over-reporting.** Non-leader tabs never reset their `interacted` boolean, so the leader kept seeing stale `interacted=true`.
11. **Config scattered.** Auth timeout (1800) was a magic number in two files; the JS interaction window was hard-coded.

## 5. Corrections made

1. `caf_authenticate_counsellor()` no longer touches `counsellor_last_seen`; a new `caf_touch_auth()` is called by the heartbeat **only when `visible && interacted`** (genuine interaction). Idle/hidden beats validate the session but do **not** extend auth, so the inactivity timeout works.
2. `total_session_seconds` (per-session accumulator, `caf_close_session`, and daily) is now **active + idle**; offline is tracked separately and excluded.
3. Added `caf_merge_intervals()` + `caf_daily_distinct()` computing **interval-union** distinct active/idle/total across all devices; admin monitor/detail and the counsellor widget now show distinct time and flag concurrency.
4. Added `UNIQUE KEY uq_cws_open (counsellor_id, active_lookup_hash)` and rewrote `caf_open_work_session()` to catch duplicate-key (errno 1062) and return the winning row — transaction-safe against redirects/refresh/concurrent hooks.
5. Added `stale_detected_at` column; sweep now stores detection time separately from `ended_at`, with a configurable `caf_stale_grace()` (default 0 → close at last heartbeat, no dead time).
6. Added `caf_close_all_open_sessions()`; the heartbeat now closes sessions with `admin_revoked` (disabled) or `expired` (auth timeout) before returning 401.
7. Migration `created_at`/`updated_at`/`started_at` have **no `CURRENT_TIMESTAMP` defaults**; the application writes every tracking timestamp with `UTC_TIMESTAMP()`.
8. FKs changed to **`ON DELETE RESTRICT`** (history preserved; counsellors are disabled, not deleted).
9. JS leadership now refreshes on a fast 2 s timer with a 6 s TTL (TTL > refresh → no flapping; a closed leader is replaced within a few seconds).
10. JS switched from a reset-dependent boolean to a **last-interaction timestamp** per tab; the leader reports `interacted = (now − max(lastInteraction)) < window`, so no cross-tab reset is needed.
11. All thresholds centralized in `include/counsellor_activity.php` (`caf_*()` accessors, `CAF_*` overrides); interaction window passed to JS via `IRME_CAF`.

---

## 6. Final migration SQL changes

- `counsellor_id` FKs confirmed `BIGINT UNSIGNED` — exact match to `counsellors.id` (BIGINT UNSIGNED per the CRM migration).
- New column `active_lookup_hash CHAR(64) NULL` + `UNIQUE KEY uq_cws_open (counsellor_id, active_lookup_hash)` (NULL-when-closed pattern → one open session per device, many closed rows allowed).
- New column `stale_detected_at DATETIME NULL`.
- `created_at`/`updated_at`/`started_at`/period `created_at`: `DATETIME NOT NULL` (no CURRENT_TIMESTAMP); app writes UTC.
- FKs: `ON DELETE CASCADE` → **`ON DELETE RESTRICT`** (all three).
- Documented as **first-install idempotent only** (CREATE TABLE IF NOT EXISTS). Section 2 gives an empty-table drop/recreate path; Section 3 gives guarded, phpMyAdmin-safe in-place ALTERs (information_schema-checked) for upgrading an already-created earlier draft.

## 7. UTC implementation details

**Chosen convention:** the application explicitly writes every tracking timestamp with `UTC_TIMESTAMP()` (server-side, timezone-independent), and the tracking columns carry **no `CURRENT_TIMESTAMP` default**, so the IST connection timezone can never silently leak in. Existing IST tables (`seo_leads`, `counsellors`, …) are untouched — the DB connection timezone is **not** changed globally. Confirmed UTC columns: `login_at, last_heartbeat_at, last_active_at, logout_at, ended_at, stale_detected_at, created_at, updated_at`, and period `started_at, ended_at, created_at`. Display converts UTC→Asia/Kolkata via PHP `DateTime`/`DateTimeZone` (no MySQL timezone tables required).

## 8. Authentication heartbeat behaviour

- Heartbeat validates the counsellor session (`caf_authenticate_counsellor`) **without** extending the auth timer.
- The auth inactivity timer (`caf_auth_timeout()`, default 1800 s) is extended **only** by real navigation (existing `counsellor_require_login`) or by a heartbeat where `visible && interacted` (`caf_touch_auth`).
- Therefore an idle or hidden tab beating every 60 s will still time out after 30 min of no genuine interaction; the next beat returns 401 and the session is closed (`expired`).
- Distinguished states: **browser/session heartbeat** (validates only) vs **real interaction** (extends auth + marks active) vs **authentication activity** (navigation/interaction only).

## 9. Duration-calculation formula (server-authoritative)

Per heartbeat, `delta = now − last_heartbeat_at` (UTC, capped at the offline threshold). `delta` is attributed to the **prior** state's bucket:
```
prior active -> total_active += delta
prior idle   -> total_idle   += delta
prior offline-> (nothing)
total_session += (active_delta + idle_delta)          // offline excluded
```
The browser never sends durations; any duration fields in the POST are ignored. Daily/report totals use **distinct interval-union** across devices:
```
distinct_active  = union(active intervals clamped to the IST day)
distinct_session = union(active ∪ idle intervals)
distinct_idle    = distinct_session − distinct_active
overlap_active   = sum(active durations) − distinct_active   // concurrency warning
```

## 10. Stale-session formula

```
stale if: ended_at IS NULL AND COALESCE(last_heartbeat_at, login_at) < now − offline_threshold(600s)
on close:  ended_at = last_heartbeat_at (+ stale_grace, default 0)   // no dead time credited
           stale_detected_at = now (UTC)                              // when we noticed
           ended_reason = 'timed_out'
           final delta from last_heartbeat to ended_at = 0 -> adds 0 active/idle
```
Example: last beat 11:00, browser closes, sweep at 11:10 → `ended_at=11:00`, `stale_detected_at=11:10`, **0** extra active seconds. Sessions can no longer accumulate time after browser close / power loss / network failure.

## 11. Multi-tab implementation

Every tab of the same login publishes `{visible, lastInteraction, ts}` via BroadcastChannel and localStorage. One tab holds a localStorage leader lock refreshed every 2 s (6 s TTL); only the leader sends the ~60 s heartbeat, aggregating **OR(visible)** and **max(lastInteraction)** across fresh tabs. Results: a hidden leader still reports Active when another tab is visible/used; one heartbeat stream normally runs; a closed leader is replaced within seconds; stale tab records expire after 90 s and are pruned; no double counting (server-side accounting + single stream + interval-union). No key values, text, coordinates, or activity outside the dashboard are captured. Falls back to a lone-tab leader when BroadcastChannel/localStorage are unavailable.

## 12. Multiple-device overlap handling

Session-detail lists show each device's session separately, but the headline daily **Active/Idle/Total** use interval-union (`caf_daily_distinct`) so concurrent laptop+phone active time counts once. The admin monitor shows a red `×N` when >1 session is open and an amber **overlap** badge with the overlap amount; the detail page shows distinct totals plus the per-session sum and overlap when concurrency exists. Verified: laptop 10:00–11:00 + phone 10:30–11:30 → distinct **1h30m** (not 2h), overlap 30m.

## 13. Midnight / Asia-Kolkata handling

`caf_day_window_utc(dateIst)` converts an IST calendar day to its UTC bounds via `DateTime`/`DateTimeZone` (e.g. 2026-07-13 IST = 2026-07-12 18:30:00 → 2026-07-13 18:30:00 UTC). Period durations are clamped to the window, so a session crossing IST midnight is split correctly per Indian date. Verified in simulation (30 min credited to each day). No assumption that UTC midnight equals IST midnight.

## 14. Security verification

- Heartbeat: POST-only, authenticated counsellor required, CSRF (`counsellor_csrf_ok`, `hash_equals`) via body field or header, ownership guard (rejects another counsellor's session), invalid `event`/state coerced, disabled/expired accounts rejected and closed, generic JSON errors (no secrets/DB details), raw PHP session id never stored (salted SHA-256 only).
- sendBeacon: uses a URL-encoded body carrying the session-bound `csrf_token` (no custom header needed, since sendBeacon cannot set headers); server accepts body or header token.
- Admin pages: gated by `admin/seo/includes/bootstrap.php` (admin session), all output escaped (`seo_admin_h`), prepared statements, `id` cast to int, date range regex-validated, pagination on session history, CSV behind the admin gate. No password hashes or secrets rendered; `work_session_uuid` shown is an opaque random id, not an auth token. Read-only GET pages (no CSRF needed); the one state-changing admin action elsewhere (activate/deactivate) already uses CSRF.

---

## 15. Tests actually performed

**A. PHP syntax (php-parser, PHP7/8 grammar).** Validated the corrected engine functions (config accessors, `caf_open_work_session`, `caf_close_session`, `caf_close_all_open_sessions`, `caf_merge_intervals`, `caf_daily_distinct`, `caf_authenticate_counsellor`, `caf_touch_auth`) and the full `heartbeat.php` control flow — all parse OK. (Note: the sandbox file mount intermittently serves truncated copies of freshly-written files, so validation was done on bash-authored authoritative copies, cross-checked against the real files via direct reads.)

**B. JavaScript syntax.** Full rewritten `activity.js` parsed with `node --check` — OK.

**C. Algorithm simulations (faithful ports), all passing:**
- Correction suite (11/11): interval-union distinct = 1h30m for the laptop/phone overlap; naive sum = 2h; overlap = 30m; non-overlap union = sum; `session = active+idle` (offline excluded); stale close adds 0 active with `ended_at`=last heartbeat and separate `detected_at`; distinct idle = union(all) − union(active).
- Prior state-machine suite (13/13) re-confirmed: active accrual, idle transition at 5 min, return-to-active, hidden→idle, big-gap→offline (no accrual), logout finalization, IST-midnight split.

**D. Regression (static).** Confirmed via git and reads that lead listing/update, counsellor login/logout core, and the admin counsellor-management page are unmodified except for the additive hooks and the added Live-Monitor button.

## 16. Test results

All syntax checks: **OK.** All 24 simulation assertions (11 correction + 13 state-machine): **PASS.** Static regression: **no changes** to existing lead/auth logic.

## 17. Tests NOT performed here, and why

Requires the live local DB / PHP runtime (absent in this sandbox) — run locally per §18–19:
1. Migration execution + table/FK creation.
2. Login creates exactly one work session; refresh / repeated hook creates no duplicate (needs the unique key live).
3. Authenticated heartbeat accepted; unauthenticated rejected (401); invalid CSRF rejected (403).
4. Forged duration POST ignored (code never reads durations — verify the row totals still come only from server deltas).
5. Live active→idle→return, hidden tab, multi-tab single-stream, leader failover, network-loss recovery.
6. Browser-close/stale reconciliation timing; manual logout ordering; auth expiry closes session; disabled counsellor closes session.
7. Multiple real devices; overlapping-session daily total = distinct; session crossing real IST midnight.
8. Admin monitor/detail/CSV rendering; counsellor blocked from admin pages.
9. Existing lead listing/update and existing admin counsellor-management still function end-to-end.

---

## 18. Local database commands to run

In phpMyAdmin (after a fresh backup), on the `irmein` database:
1. Run **Section 1** of `deployment/counsellor-activity-tracking-migration.sql`.
   - If the two tracking tables already exist from the earlier draft and are **empty**, run **Section 2** (drop) first, then Section 1.
   - If they exist **with data to keep**, run **Section 3** (guarded ALTERs) and the FK swap noted there.
2. Verify:
   ```sql
   SHOW CREATE TABLE counsellor_work_sessions;   -- expect uq_cws_open, RESTRICT FK, no CURRENT_TIMESTAMP defaults
   SHOW CREATE TABLE counsellor_activity_periods; -- expect RESTRICT FKs
   ```

**Optional fast-threshold local testing** (restore before finishing): set env or define constants before the engine loads, e.g. `CAF_IDLE_AFTER_SECONDS=30`, `CAF_OFFLINE_AFTER_SECONDS=60`, `CAF_HEARTBEAT_INTERVAL_SECONDS=10`, `CAF_AUTH_TIMEOUT_SECONDS=120`. **Production defaults must remain 60 / 300 / 600 / 1800.**

## 19. Local URLs to test manually

- `http://localhost/irme.in/counsellor/login.php` → log in as a **test** counsellor.
- `http://localhost/irme.in/counsellor/dashboard.php` → status badge → Active; refresh several times, then check `SELECT COUNT(*) FROM counsellor_work_sessions WHERE ended_at IS NULL AND counsellor_id=<id>` = **1**.
- `http://localhost/irme.in/counsellor/heartbeat.php` (GET) → `{"ok":false,"error":"method_not_allowed"}`.
- POST to heartbeat without a valid token → `{"ok":false,"error":"csrf"}` (403); logged out → 401.
- Open two tabs → confirm one heartbeat stream (Network tab) and no duplicate sessions.
- `http://localhost/irme.in/admin/counsellor_monitor.php` and `.../admin/counsellor_activity.php?id=<id>` → distinct times, timeline, CSV; open both while logged out → redirect to admin login.

## 20. Rollback instructions

- **Code:** restore the four modified files and remove the additions from the checkpoint `deployment/backups/counsellor-activity-checkpoint-20260713-124334/`, or `git checkout -- <file>`; delete the new files (`include/counsellor_activity.php`, `counsellor/heartbeat.php`, `counsellor/assets/activity.js`, `tools/counsellor_session_sweep.php`, `admin/counsellor_monitor.php`, `admin/counsellor_activity.php`).
- **Database:** additive only. To remove: `DROP TABLE counsellor_activity_periods; DROP TABLE counsellor_work_sessions;` (RESTRICT FKs reference only these + `counsellors`, so drop periods first). No existing table was altered.
- The feature self-disables if the tables are absent (engine no-ops; widget stays quiet; login/logout/admin unaffected).

## 21. Is Stage 3 (dashboard redesign) safe to begin?

**Yes — after you run the local migration and the §19 smoke tests pass.** The tracking layer is additive, self-disabling, and isolated from lead management and auth; the correction pass resolved the auth-timer, dedup, offline-accounting, overlap, stale-detection, timezone, retention, and multi-tab issues, all backed by passing syntax and algorithm checks. The one gate is the live integration run (§18–19), which needs your local MySQL/PHP. Do not treat the live tests as passed until you have run them.

**Stage 3 is not started in this response, as instructed.**

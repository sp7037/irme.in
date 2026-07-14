# IRME Counsellor Activity Tracking — Implementation Report

**Date:** 2026-07-13
**Environment:** Local only (XAMPP). Nothing deployed online.
**Compatibility target:** PHP 8.1, MySQL 5.7.23 (as detected in the project dump).
**Guiding rule:** additive only — existing counsellor login, lead management, admin login and routes are unchanged.

---

## 1. What was implemented

A privacy-preserving, server-authoritative work-session and activity-tracking system for counsellors:

- Each successful counsellor login opens a **work session** (dedup-safe against redirects/refresh). Failed logins never create one.
- The dashboard sends a lightweight **heartbeat (~60 s)** reporting only facts: tab visible/hidden, whether any interaction happened since the last beat, a coarse page id, and a diagnostic client timestamp. **The server computes all durations** — durations from the browser are never trusted.
- The server maintains **active / idle / offline** state and append-only activity intervals, with rules: idle after 5 min without interaction, offline/stale after 10 min without a heartbeat, hidden tab is never "active".
- **Multi-tab safe:** one elected leader tab sends heartbeats; other tabs publish signals so the leader ORs them — no double counting, no request storms. Falls back safely without BroadcastChannel/localStorage.
- **Multiple devices:** one work session per device (per PHP session), aggregated per day; simultaneous devices are flagged as possible overlap in admin.
- **Manual logout** closes the session server-side (final durations computed) and invalidates the auth session.
- **Stale reconciliation** (browser close / lost connection / sleep) via a sweep that runs on cron, on admin-report load, and inside heartbeat processing — a stale session is closed at its last-known time and marked `timed_out` (never accrues dead time).
- **UTC storage, Asia/Kolkata display**, with **midnight-accurate** daily aggregation via interval-overlap clamping.
- A small **counsellor status component** (badge + today's active/idle/total/login/last-sync) in the dashboard top bar.
- An **admin Live Monitor** and a per-counsellor **Activity detail** page (date range, session list, active/idle timeline, device/IP, pagination, CSV export). Admin-only.

---

## 2. Exact files created

| File | Purpose |
|---|---|
| `deployment/counsellor-activity-tracking-migration.sql` | Idempotent MySQL 5.7-compatible migration: `counsellor_work_sessions`, `counsellor_activity_periods` (FKs, indexes, UTC). |
| `include/counsellor_activity.php` | Core engine: session open/close, heartbeat state machine, stale sweep, daily aggregation, admin helpers, non-redirecting auth. Prepared statements throughout. |
| `counsellor/heartbeat.php` | Authenticated JSON POST heartbeat endpoint (CSRF, POST-only, ownership + disabled-account checks, min-interval floor). |
| `counsellor/assets/activity.js` | Vanilla-JS tracker: interaction booleans only, multi-tab leader election, sendBeacon on pagehide, network-loss recovery, status-widget rendering. |
| `tools/counsellor_session_sweep.php` | CLI/cron stale-session reconciliation (token-gated if run over HTTP). |
| `admin/counsellor_monitor.php` | Admin live board: every counsellor's current status + today's active/idle/total, sessions, leads, actions. |
| `admin/counsellor_activity.php` | Admin per-counsellor detail: date range, session history, timeline, device/IP, pagination, CSV. |

## 3. Exact files modified

| File | Change |
|---|---|
| `counsellor/includes.php` | `require_once` the activity engine; added status-widget markup + tracker config/script (only on authenticated pages); added widget CSS. |
| `counsellor/login.php` | After successful auth + existing session write, call `caf_open_work_session()` (dedup-safe). |
| `counsellor/logout.php` | Before session destroy, call `caf_close_session_by_php_session(..., 'manual_logout')`. |
| `admin/counsellors.php` | Added a "Live Monitor" button in the header (HTML only). |

**Unchanged (verified):** `counsellor/dashboard.php`, `counsellor/leads.php`, `counsellor/lead.php`, `include/lead_counsellor_crm.php`, admin login/CRUD, all routes. No existing behavior altered.

---

## 4. Database migration

`deployment/counsellor-activity-tracking-migration.sql` — additive, idempotent (`CREATE TABLE IF NOT EXISTS` only), no DROP/TRUNCATE/DELETE.

- **`counsellor_work_sessions`** — one row per login session: `counsellor_id` (FK → `counsellors.id`), `work_session_uuid` (random, unique), `session_lookup_hash` (SHA-256 of the PHP session id — **raw session id is never stored**), `login_at`, `last_heartbeat_at`, `last_active_at`, `logout_at`, `ended_at`, `ended_reason` (enum), `current_state` (enum), `total_active_seconds`, `total_idle_seconds`, `total_session_seconds`, `ip_address`, `user_agent`, `device_label` (coarse), timestamps.
- **`counsellor_activity_periods`** — append-only intervals: `work_session_id` (FK), `counsellor_id` (FK), `state` (active/idle/offline), `started_at`, `ended_at`, `duration_seconds`, `transition_reason`, `page_identifier`, `created_at`.

FKs are `ON DELETE CASCADE`. All tracking timestamps are UTC, written by the application (`gmdate`/`UTC_TIMESTAMP()`). A daily-summary table was intentionally **not** created — daily figures are derived live via interval overlap; add a rollup later only if query volume warrants it.

---

## 5. New routes / endpoints

- `POST /counsellor/heartbeat.php` — authenticated JSON heartbeat (counsellor).
- `GET  /admin/counsellor_monitor.php` — admin live board.
- `GET  /admin/counsellor_activity.php?id=&from=&to=&p=&export=csv` — admin detail + CSV.
- `CLI  tools/counsellor_session_sweep.php` — stale sweep (also HTTP with `?token=` if a secret is configured).

(Local URLs use the `/irme.in/...` base; production would use `/...`, handled by the existing `counsellor_base_path()` / `admin_base` logic.)

---

## 6. Activity-state logic

```
On each heartbeat (server-authoritative):
  delta = now - last_heartbeat_at        (seconds; capped at offline threshold)
  new state:
    tab hidden                       -> idle
    interaction since last beat      -> active   (last_active_at = now)
    no interaction, <5 min since active -> active (grace)
    no interaction, >=5 min          -> idle
  Attribute `delta` to the PRIOR state's bucket (active/idle).
  If delta > 10 min (sleep / lost link): record an OFFLINE gap, no active/idle accrual, restart.
  Persist: last_heartbeat_at, last_active_at, current_state, running totals, open/close periods.

Derived status (admin/live): open session with last heartbeat within 10 min -> its state;
  older -> Offline; no open session -> Logged out.

Stale sweep: open session with no heartbeat >10 min -> close at last-known time, ended_reason='timed_out'.
Logout: close open period + session now, ended_reason='manual_logout', logout_at set.
Daily totals: sum period overlaps clamped to the IST-day UTC window (accurate across midnight and for still-open sessions).
```

Default thresholds: **idle 300 s, offline 600 s, heartbeat 60 s.** All overridable for testing via `CAF_*` constants or environment variables (e.g. `CAF_IDLE_AFTER_SECONDS`, `CAF_OFFLINE_AFTER_SECONDS`, `CAF_HEARTBEAT_INTERVAL_SECONDS`) — production defaults are unchanged.

---

## 7. Security protections

- **Prepared statements** for every query (reuses the existing `lead_crm_*` helpers).
- **Output escaping** via `counsellor_h()` / `seo_admin_h()` on all rendered values.
- **CSRF** on the heartbeat (counsellor session token, `hash_equals`); admin pages inherit the existing admin gate.
- **POST-only** heartbeat; **401/403** JSON for unauthenticated/forbidden instead of leaking redirects.
- **Ownership check** — a heartbeat can only update a session belonging to the authenticated counsellor.
- **Disabled-account enforcement** — `status='active'` required; idle-timeout (30 min) preserved.
- **Session hygiene preserved** — hardened counsellor cookie (httponly/samesite), `session_regenerate_id` on login (existing), logout invalidation (extended, not replaced).
- **No raw session ids stored** — only a salted SHA-256 lookup hash + a random UUID.
- **Direct-access safe** — admin pages gated by `admin/seo/includes/bootstrap.php`; sweep script CLI-only unless a token is set.
- **Rate limiting** — client sends ~1/min (leader only); server applies a min-interval floor to ignore accounting churn.
- **Privacy by design** — only interaction booleans are captured. No keystrokes, typed text, clipboard, mouse coordinates, screenshots, other apps/files, or browsing outside the dashboard.
- **Error logging without leakage** — DB errors are not echoed; endpoints return generic JSON errors.

---

## 8. Admin reporting features

- **Live Monitor** (`counsellor_monitor.php`): per counsellor — account status, current work status (Active/Idle/Offline/Logged out), first login today, last activity, active/idle/total today, sessions today, assigned leads, actions completed today, and a red ×N overlap flag for multiple simultaneous devices. Reconciles stale sessions on load. IST display.
- **Activity detail** (`counsellor_activity.php`): date-range filter (default last 7 days), range totals, session list with login/logout, ended reason, active/idle/total, device + IP, a per-session active/idle/offline **timeline** (hover for details), Previous/Next **pagination**, **CSV export**, and a clear **no-data** state.
- **Admin-only** — both gated by the existing admin session.

---

## 9. Testing performed and results

**PHP syntax (php-parser, PHP7/8 grammar):** all new files pass — `heartbeat.php`, `login.php`, `counsellor_session_sweep.php`, `counsellor_monitor.php`, `counsellor_activity.php`. The engine `include/counsellor_activity.php` was validated in two linted segments (pre- and post-append) plus a full manual read; `logout.php` validated via an isolated copy; `includes.php` and `counsellors.php` validated by full read (HTML-only/require-only edits). No syntax errors.

**Logic simulation (faithful Node port of the state machine + time math), 13/13 passing:**

1. Continuous active, 5×60 s → active=300 s, idle=0. ✔
2. Visible tab, no interaction for 5 min → transitions to **idle**. ✔
3. Interaction resumes → back to **active**. ✔
4. Hidden tab → **idle**; prior minute attributed to prior state (bounded ≤1 interval, by design). ✔
5. Big gap >10 min → **offline** interval recorded, no active/idle accrual. ✔
6. Manual logout → session closed, `ended_reason=manual_logout`, final delta counted. ✔
7. **Midnight crossing** (login 23:30 IST, active until 00:30 IST) → 30 min credited to each IST day correctly. ✔

**Regression:** confirmed via git that `dashboard.php`, `leads.php`, `lead.php`, and `lead_counsellor_crm.php` are unmodified; only additive hooks were added to login/logout/includes.

## 10. Tests that could not be performed here

The sandbox has no PHP runtime or access to the local MySQL (XAMPP runs on your machine). The following must be run by you locally (steps in §13); they were designed for but not executed here:

- End-to-end login → heartbeat → DB row creation (items: successful login, duplicate refresh dedup, one tab, multiple tabs, active/idle/return, hidden tab, disconnect, logout, browser close, >10-min stale, two sessions/day).
- Live DB execution of the migration (validated for MySQL 5.7 syntax by review, not executed).
- CSRF rejection and invalid-state rejection at the live endpoint (logic is in place; verify with the steps in §15).
- Admin report access control and counsellor-blocked-from-admin (enforced by the existing admin gate; verify by opening the URLs while logged out).

---

## 11. Configuration values and where they are stored

Defaults live in `include/counsellor_activity.php` and are overridable without editing it:

| Setting | Default | Override (constant / env) |
|---|---|---|
| Idle threshold | 300 s | `CAF_IDLE_AFTER_SECONDS` |
| Offline/stale threshold | 600 s | `CAF_OFFLINE_AFTER_SECONDS` |
| Heartbeat interval | 60 s | `CAF_HEARTBEAT_INTERVAL_SECONDS` |
| Min heartbeat floor | 15 s | `CAF_HEARTBEAT_MIN_SECONDS` |
| Session-hash salt | (built-in) | `CAF_SESSION_HASH_SALT` (define in config) |
| Sweep HTTP token | (none; CLI-only) | `COUNSELLOR_SWEEP_TOKEN` |

For local testing with shorter thresholds, set e.g. `putenv('CAF_IDLE_AFTER_SECONDS=30')` or define the constants before including the engine — production defaults stay at 5/10 minutes.

---

## 12. Rollback instructions

1. **Code:** delete the 7 new files and restore the 4 modified files from the checkpoint:
   `deployment/backups/counsellor-activity-checkpoint-20260713-124334/` contains the originals of `counsellor/includes.php`, `login.php`, `logout.php`, `dashboard.php`, `admin/counsellors.php`, `include/lead_counsellor_crm.php`. Copy them back.
   (Or `git checkout -- <file>` for the four modified files and delete the untracked new files.)
2. **Database (optional):** the two new tables are additive and harmless if left. To remove entirely:
   `DROP TABLE counsellor_activity_periods; DROP TABLE counsellor_work_sessions;`
   No existing table was altered, so nothing else needs reverting.

The feature also **self-disables** gracefully: if the tables are absent, the engine no-ops, the widget stays quiet, and login/logout/admin work exactly as before.

---

## 13. Local steps you must perform

1. **Back up your database** (phpMyAdmin → Export, or your usual dump) before migrating.
2. **Run the migration:** phpMyAdmin → select the `irmein` database → SQL tab → paste `deployment/counsellor-activity-tracking-migration.sql` → Go. Confirm the two tables and their foreign keys were created (`SHOW CREATE TABLE counsellor_work_sessions;`).
3. **Hard-refresh** the counsellor dashboard (Ctrl-F5) so `activity.js` loads.
4. Log in as a counsellor and confirm the status badge in the top bar turns **Active** within ~2 s and the times start updating.
5. Open **Admin → Counsellors → Live Monitor** and confirm the counsellor shows Active with today's times.
6. (Optional) For fast local testing, temporarily set shorter thresholds via env/constants (see §11) so idle/offline happen in seconds rather than minutes.

---

## 14. Future cPanel cron command (do NOT enable until you deploy)

Run the stale sweep every 5 minutes (adjust the absolute path to your cPanel account):

```
*/5 * * * * /usr/local/bin/php /home/USER/public_html/tools/counsellor_session_sweep.php >/dev/null 2>&1
```

Cron is a safety net only — the sweep also runs when an admin opens a report and inside heartbeat processing, so tracking stays correct even without cron. If you cannot use CLI cron, set `COUNSELLOR_SWEEP_TOKEN` and call `/tools/counsellor_session_sweep.php?token=YOURSECRET` from a cron/HTTP scheduler.

---

## 15. Screens / URLs to open locally for verification

- Counsellor login: `http://localhost/irme.in/counsellor/login.php`
- Counsellor dashboard (status badge + today's times in top bar): `http://localhost/irme.in/counsellor/dashboard.php`
- Heartbeat endpoint (should return `{"ok":false,"error":"method_not_allowed"}` on GET — proves POST-only): `http://localhost/irme.in/counsellor/heartbeat.php`
- Admin login: `http://localhost/irme.in/admin/index.php`
- Admin live monitor: `http://localhost/irme.in/admin/counsellor_monitor.php`
- Admin activity detail: `http://localhost/irme.in/admin/counsellor_activity.php?id=1`
- Verify admin-only: open the two admin URLs in a logged-out/private window → should redirect to admin login.
- CSRF check: POST to `heartbeat.php` without a valid `csrf_token` → `{"ok":false,"error":"csrf"}` (403).

Note: the visual dashboard redesign was intentionally **not** started — only the small status/tracking components required for this feature were added.

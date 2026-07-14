# IRME Counsellor Module — Audit & Implementation Plan

**Stage:** Audit only. No source or database files were modified.
**Date:** 2026-07-13
**Scope:** Counsellor login, work-session/activity tracking, admin visibility, dashboard UX, lead workflow, security.

---

## 1. Executive Summary

IRME.in is a plain **PHP + MySQL (mysqli)** site running on Apache/XAMPP locally and cPanel in production. There is no framework. Two distinct auth systems coexist:

1. A **legacy admin panel** (`/admin`) built years ago — plaintext passwords, no CSRF, session fixation, and classic SQL-injection patterns in older pages.
2. A **modern counsellor CRM module** (`/counsellor` + `/admin/counsellor_*.php` + `include/lead_counsellor_crm.php`) that is genuinely well built — prepared statements everywhere, per-module hardened session cookie, CSRF tokens, bcrypt password hashing, login throttling, and an append-only activity log.

The counsellor CRM is a solid foundation. The gap for hiring a real work-from-home (WFH) counsellor is **not** rewriting it — it is:

- **No real work-session / active-idle time tracking.** A `counsellor_sessions` table exists and is written on login/logout, but there is no heartbeat, no active/idle measurement, and no server-side duration calculation. You currently cannot answer "how long did she actually work today?"
- **Thin admin visibility.** Counsellor Management shows lead counts and last login, but no live status (Active/Idle/Offline), no today's active/idle time, no session history, no device/IP timeline.
- **Functional but dated dashboard UX.** Bootstrap 4.6 top-nav layout, full page reloads for every action, a long single-form lead update with a mandatory notes textarea, no collapsible sidebar, no live status indicator, no working-time summary for the counsellor herself.
- **Legacy security debt** sits next to the clean module and must not be allowed to compromise it (shared admin session, plaintext admin passwords).

The recommended path is **additive**: build activity tracking as new tables + a small heartbeat endpoint + JS, extend Counsellor Management with a live monitor and reports, and modernize the counsellor dashboard UI **without** introducing a heavy JS framework (the project uses none). The legacy admin login should be hardened in a separate, carefully-tested pass because the whole admin panel depends on it.

**Top risks to fix before/with this work:** plaintext admin passwords (Critical), legacy admin SQL injection in `students.php` and similar (Critical/High), admin session fixation + weak cookie flags (High), production DB credentials and Razorpay live keys committed in `include/config.php` (High).

---

## 2. Existing Architecture

**Language / framework:** PHP (procedural, mysqli), no framework. Composer is present only for PHPMailer / Razorpay SDK (`composer.json`), not for app structure. Front-end is server-rendered PHP.

**Front controller / routing:** No router. Each page is a physical `.php` file. `.htaccess` rewrites clean SEO slugs to `seo_dispatcher.php`, and explicitly **skips** the app prefixes (`admin`, `center`, `students`, `shop`, …) so those folders are served directly. `counsellor` is not in the skip list but is served directly anyway because real files/dirs are matched before the SEO catch-all.

**CSS / design system:** Bootstrap (admin: 4.5.2 via CDN; counsellor: 4.6.2 via CDN) + Font Awesome 5.15.4 + inline `<style>` blocks. The admin header carries a custom CSS variable theme (`--primary-color`, sidebar gradients). No build step, no Tailwind, no SASS pipeline in use for these areas (a `center/scss` exists but is unrelated).

**JavaScript dependencies:** jQuery 3.6.0 + Bootstrap JS bundle (CDN), Font Awesome. No SPA framework (no React/Vue/Angular). DataTables is referenced in some legacy admin pages. This matters: **do not** introduce React — vanilla JS + small helpers is the correct fit.

**Database connection:**
- Public site: `include/config.php` — `mysqli_connect`, local tries DB names `irmein`/`irme_web`/`irmein_web` on ports 3310/3306 with `root`/no-password; production uses hardcoded `irmein_user` / `irmein_web`.
- Admin: `admin/include/config.php` — same pattern, separate file.
- Timezone: `date_default_timezone_set('Asia/Kolkata')` is set in config. **All `NOW()`/`created_at` timestamps are therefore written in IST (Asia/Kolkata), not UTC.**

**Sessions:**
- Counsellor module: hardened — `counsellor_secure_session_start()` sets `session_name('IRME_COUNSELLOR')`, `httponly`, `samesite=Lax`, `secure` when HTTPS; regenerates ID on login; 30-minute idle timeout via `counsellor_last_seen`.
- Admin / public: default `session_start()` (often `@session_start()`), default cookie name `PHPSESSID`, no explicit secure/httponly/samesite, **no `session_regenerate_id` on admin login** (session fixation).

**Cron / scheduled scripts:** None found for the CRM. Schema install/upgrade runs opportunistically on each request via `seo_leads_install_or_upgrade()` and `counsellor_require_ready()`. There is no cron marking stale sessions offline — a gap the new design must fill (a lightweight sweep, ideally cron; fallback is on-read reconciliation).

**CSRF protection:** Present and correct in the counsellor module (`counsellor_csrf` / `counsellor_csrf_ok` using `hash_equals`) and admin CRM pages (`lead_crm_admin_csrf` / `seo_admin_csrf`). **Absent** in legacy admin (`index.php` login, `students.php`, `enquiry.php`, etc.).

---

## 3. Authentication Flow Map

**Counsellor (modern, secure):**
```
/counsellor/login.php
  → counsellor_secure_session_start()  (IRME_COUNSELLOR cookie, httponly, samesite)
  → counsellor_require_ready($conn)     (ensures CRM tables exist)
  → POST: CSRF check → lookup by LOWER(email) OR mobile (prepared stmt)
  → locked_until / status='active' / password_verify(bcrypt)
  → on fail: failed_login_count++, lock 15 min after 5 fails
  → on success: session_regenerate_id(true); $_SESSION['counsellor_id'];
      UPDATE counsellors SET last_login_at=NOW(), failed_login_count=0;
      INSERT/UPDATE counsellor_sessions (session_id, ip, user_agent, last_seen_at)
  → redirect dashboard.php
Every protected page → counsellor_require_login($conn):
  id>0 && (now - last_seen <= 1800) && status='active' else destroy+redirect
/counsellor/logout.php → mark counsellor_sessions.revoked_at, clear cookie, session_destroy
```

**Admin (legacy, weak):**
```
/admin/index.php
  → @session_start() (default cookie, no hardening)
  → POST: SELECT * FROM admin WHERE username=? AND password=?   (prepared stmt, BUT plaintext password compare)
  → on match: $_SESSION['aid'|'type'|'userid'|'username'] set; NO session_regenerate_id (fixation)
  → redirect dashboard.php
Every admin page → if($_SESSION['aid']=='' && $_SESSION['type']=='') redirect index.php
  (note: '&&' + loose '==' — a subtly weak guard; both must be empty to redirect)
/admin/logout.php → session_destroy()
/admin/seo/includes/bootstrap.php → the modern admin CRM pages reuse the SAME admin session ($_SESSION['aid']) but add seo_admin_csrf.
```

Key point: the counsellor CRM admin screens (`counsellors.php`, `counsellor_add/edit/view.php`, `seo_leads.php`, `lead_reports.php`) are gated only by the **legacy admin session**. Hardening the admin login therefore protects the CRM too.

---

## 4. Counsellor Workflow Map (current)

```
Login → dashboard.php
  KPI task cards: New inquiries waiting / Follow-ups waiting today / Scheduled tomorrow
  Metric row: New, Contact Pending, Due Today, Tomorrow, Overdue, In Progress, Converted, Closed, Fake
  Lists: Not Contacted Yet · Today's Waiting Follow-ups · Tomorrow Scheduled · Overdue · Recently Assigned · Recent Activity
leads.php
  Filters: search (name/mobile/reference), status, due (first_contact/followup_today/today/tomorrow/overdue), course, city
  Rows: name, id/reference, status badge, contact line, "View/Update" + WhatsApp button (wa.me deep link)
lead.php?id=N
  Left: read-only lead information (mobile, email, course, location, source, reference, details)
  Right: single Update form — Status, follow-up date, follow-up time, contact method, lead quality,
         priority, conversion recommendation, converted amount, closure/fake reason, NOTES (required textarea)
  Below: Activity Timeline (append-only)
  Server: lead_crm_update_lead() validates, appends to notes, writes lead_activities, sets last_contacted_at=NOW()
profile.php / change_password.php / logout.php
```

**UX problems and friction identified:**

- **Calling is not a first-class action.** The mobile number is plain text; there is no one-tap `tel:` call button and no "log call outcome" quick action. A WhatsApp button exists but calling — the core job — does not.
- **Every action is a full page reload.** Opening a lead, saving an update, filtering — all reload. For a high-volume caller this is slow and loses scroll position.
- **Notes are mandatory on every save** (`<textarea required>`), even when the counsellor only wants to change status or reschedule. This forces busy-work and encourages junk notes.
- **The update form is long and undifferentiated.** Ten fields shown at once with no progressive disclosure (converted amount/type only matter for "converted"; closure reason only for closed/fake). Validation rules exist server-side but the form doesn't guide the user, so they hit errors after submitting.
- **No dedicated "call queue" mode.** The dashboard shows counts and lists, but the counsellor cannot flow lead-to-lead ("call this one → save → next") without returning to a list.
- **No self-visibility of working time.** The counsellor cannot see her own status or how much active time she has logged today — important for a WFH trust relationship.
- **Status vocabulary is large (19 statuses).** Powerful but overwhelming in a single dropdown; needs grouping.
- **No inline validation, loading, empty, or error states beyond Bootstrap alerts.** Timeline and lists render even when empty with only a small muted line.
- **Duplicate follow-up fields** (`followup_date` legacy DATE + `next_follow_up_at` DATETIME) are both maintained; fine internally but a source of confusion if surfaced.

---

## 5. Admin Workflow Map (current)

```
/admin/dashboard.php → KPI tiles incl. lead pending-first-contact & follow-up-today
/admin/counsellors.php  (Counsellor Management)
  Table: Code, Name, Contact, Status(active/inactive badge), Last login,
         Active leads, First contact, Follow-up today, Overdue, Conversions(+₹value)
  Actions: View / Edit / Activate-Deactivate (POST + CSRF)
/admin/counsellor_add.php   create (code, name, mobile, email, password≥8, designation, notes) → bcrypt
/admin/counsellor_edit.php  edit + optional password reset + status + unlock (resets failed_login_count/locked_until)
/admin/counsellor_view.php  per-counsellor stats + assigned/first-contact/followup-today lead lists
/admin/seo_leads.php        master lead list; filters incl. f_task, f_counsellor, f_assigned; assignment via lead_ajax.php
/admin/lead_ajax.php        JSON: render lead detail drawer, process update, assign/reassign
/admin/lead_reports.php     grouped reports (by status/source/course/city/counsellor/conversion) + CSV export + date range
/admin/lead_add.php         manual lead creation
```

**What exists:** counsellor CRUD, activate/disable, lead assignment + reassignment history (`lead_assignments`), per-counsellor performance snapshot, date-range reports with CSV export, append-only activity log (`lead_activities`).

**What is missing for a WFH hire:**
- **No live presence/status column** (Active/Idle/Offline/Logged out).
- **No time metrics:** today's active time, idle time, total logged-in duration, first login, last logout, session count.
- **No session history / active-idle timeline** view per counsellor per day.
- **No device/IP visibility** surfaced to admin (data is captured in `counsellor_sessions` but not shown).
- **Reports don't cover attendance/productivity by time**, only lead outcomes.
- **No pagination** on lead lists (hard `LIMIT 200/300`).

**Admin permissions:** a single `admin.type` column exists (all seeded as type `1`); there is no real RBAC. Every logged-in admin sees everything. Counsellor pages check only "is an admin logged in."

---

## 6. Database Tables Involved

**Auth / identity**
- `admin` — legacy admin accounts. **`password` stored in PLAINTEXT** (seed: `IRME123456`). Columns: id, type, username, email, password, status.
- `counsellors` — modern. bcrypt `password_hash`, `counsellor_code`, mobile/email unique, `status` enum(active/inactive), `last_login_at`, `failed_login_count`, `locked_until`, `created_by`, timestamps.

**Leads & CRM**
- `seo_leads` — central lead table (self-migrating). Relevant CRM columns: `status` (19-value enum), `assigned_counsellor_id`, `assigned_to`, `next_follow_up_at`, `followup_date` (legacy), `last_contacted_at`, `contact_method`, `lead_quality`, `priority`, `converted_value`, `conversion_type`, `closure_reason`, `closed_at`, `notes`, `reference_no`, contact/UTM fields, `ip_address`, `user_agent`, `created_at`, `updated_at`.
- `lead_assignments` — assignment/reassignment history (active/reassigned/completed/cancelled).
- `lead_activities` — append-only timeline (actor_type admin/counsellor/system, activity_type, old/new value, note, follow_up_at, created_at).
- `counsellor_sessions` — **exists but underused**: id, counsellor_id, session_id (unique), ip_address, user_agent, last_seen_at, created_at, revoked_at. Written on login/logout only. No heartbeat, no active/idle, no durations.

**Migration source of truth:** `deployment/lead-counsellor-crm-migration.sql` (and `-mysql-compatible.sql`). CRM tables are created by manual migration; `seo_leads` columns are auto-added on request.

---

## 7. Exact Relevant Files and Their Purpose

**Counsellor front-end**
- `counsellor/includes.php` — layout (Bootstrap 4.6 top-nav), `counsellor_require_ready`.
- `counsellor/login.php` — login + throttling + session write.
- `counsellor/logout.php` — revoke session, destroy.
- `counsellor/dashboard.php` — KPI cards, task lists.
- `counsellor/leads.php` — filterable assigned-lead list.
- `counsellor/lead.php` — lead detail + single update form + timeline.
- `counsellor/profile.php`, `counsellor/change_password.php`.

**Shared CRM library**
- `include/lead_counsellor_crm.php` — the heart: statuses, condition builders, prepared-statement helpers, `counsellor_secure_session_start`, `counsellor_require_login`, CSRF, `lead_crm_assign_lead`, `lead_crm_update_lead`, `lead_crm_log_activity`, `lead_crm_get_lead_detail`, base-path helper.
- `include/seo_leads_schema.php` — `seo_leads` install/upgrade + status enum.
- `include/seo_leads_admin_actions.php` — admin POST handlers (update/delete) with CSRF.
- `include/config.php` — DB connection, timezone, keys (contains secrets — see security).

**Admin CRM**
- `admin/seo/includes/bootstrap.php` — admin session gate + CSRF + admin_base + schema ensure.
- `admin/counsellors.php`, `counsellor_add.php`, `counsellor_edit.php`, `counsellor_view.php`.
- `admin/seo_leads.php`, `admin/lead_ajax.php`, `admin/seo_lead_view.php`, `admin/lead_add.php`, `admin/lead_reports.php`.
- `admin/index.php` (legacy login), `admin/dashboard.php`, `admin/logout.php`.

**Legacy (security-relevant examples)**
- `admin/students.php`, `admin/enquiry.php`, `admin/center.php`, `admin/marksheet.php` — old concatenated-SQL / no-CSRF patterns.

**Migrations / DB**
- `deployment/lead-counsellor-crm-migration.sql`, `deployment/lead-counsellor-crm-migration-mysql-compatible.sql`, `deployment/lead-counsellor-crm-verification.sql`.
- `Database_BK/*.sql` — full DB dumps (reference for schema).

---

## 8. Security Findings (classified)

### CRITICAL
1. **Plaintext admin passwords.** `admin.password` is stored and compared in cleartext (`WHERE username=? AND password=?`, seed `IRME123456`). Any DB read (backup, injection, insider) exposes admin credentials directly. The CRM admin panel — including all counsellor data — is protected only by this login.
2. **SQL injection in legacy admin pages.** e.g. `admin/students.php:12` — `"update students set status='".$acstat."' where id=".$id."` with `$id = trim($_GET['id'])` unsanitized. Similar concatenation patterns recur in older admin pages. Exploitable by any authenticated (or, depending on page guards, unauthenticated) request.

### HIGH
3. **Admin session fixation.** `admin/index.php` does not call `session_regenerate_id(true)` on successful login. A fixed session ID set before auth remains valid after.
4. **Weak admin/public session cookie config.** Default `PHPSESSID`, no explicit `httponly`, `secure`, or `samesite`. Susceptible to XSS cookie theft and CSRF on legacy pages.
5. **Secrets committed in `include/config.php`.** Production DB password (`Irmein@321`), **Razorpay live key + secret**, and webhook secret are hardcoded in a tracked file. If the repo is ever exposed, these leak. (The counsellor work is unrelated but this is in the blast radius.)
6. **No CSRF on legacy admin actions.** `students.php`, `enquiry.php`, status toggles, deletes via GET links — cross-site request forgery and CSRF-via-GET (state change on GET) are possible.
7. **No real RBAC.** Any admin session can add/edit counsellors, reassign leads, export data. No separation between super-admin and staff.

### MEDIUM
8. **Session lifetime / single-session.** Counsellor `counsellor_sessions` has a unique `session_id` but multiple concurrent logins/devices are not restricted or surfaced; there is no forced single-session or admin "revoke all sessions."
9. **DB errors suppressed, not logged.** `@mysqli_connect`, `@mysqli_query`, and `$conn=null` on failure hide failures; some legacy pages may still echo query errors. Standardize on logging, never echo.
10. **No login throttling on admin.** Counsellor login throttles (5 attempts → 15-min lock); admin login has no rate limit or lockout.
11. **Idle timeout is client-trusting for activity.** Current 30-min idle check is server-side (good), but there is no protection against a counsellor leaving the tab open to appear "logged in" — which the new active/idle design specifically must solve.

### LOW
12. **Mixed timezone assumption.** Everything is IST via `date_default_timezone_set`. Correct today, but the new tracking spec asks for UTC storage; mixing UTC (new tables) with IST (existing) needs a deliberate, documented convention.
13. **Verbose repo artifacts** (multiple `*.zip` backups up to 500 MB, `error_log`, `debug_log.txt`) checked into the working tree — housekeeping/information-exposure hygiene.
14. **Output encoding is good in the CRM** (`counsellor_h`, `seo_admin_h` use `htmlspecialchars`), so XSS risk is concentrated in legacy pages, not the new module. Keep it that way.

**Positive security notes (already correct in the CRM):** prepared statements throughout `lead_counsellor_crm.php`; bcrypt (`PASSWORD_DEFAULT`); CSRF with `hash_equals`; hardened counsellor cookie; login throttling; append-only audit log; consistent HTML-escaping.

---

## 9. UI/UX Problems (summary)

- Calling is not one-click; no `tel:` action, no quick "call outcome" logging.
- Full page reload on every interaction; no drawer/inline update.
- Mandatory notes on every save creates friction and junk data.
- Long, flat update form with no progressive disclosure or inline validation.
- No collapsible sidebar / modern shell; top-nav only.
- No counsellor-facing status indicator or today's working-time summary.
- No "work queue" flow (call → save → next).
- Large status list in one dropdown, no grouping.
- Weak empty/loading/success/error states.
- Not optimized for tablet/mobile calling posture; no keyboard shortcuts / accessible labels beyond defaults.

---

## 10. Recommended Activity-Tracking Architecture

**Principles**
- Server calculates all durations. JavaScript only reports *events and current visibility/interaction state* — never elapsed seconds.
- Store new tracking timestamps in **UTC** (`UTC_TIMESTAMP()` / explicit UTC), display in **Asia/Kolkata**. Document that existing `seo_leads`/`counsellors` timestamps remain IST; the new tracking tables are the UTC island, converted on display. (Alternative, if you prefer zero ambiguity: keep IST everywhere to match the existing system and store a fixed offset note. Pick one and document it — recommended: UTC for new tables per your spec.)
- Heartbeat accepted **only** from an authenticated counsellor session, validated against `counsellor_sessions`/work session, same-origin, CSRF-token or session-bound.

**State model per work session**
```
active  = tab visible AND interaction within last 5 min AND heartbeat within last 10 min
idle    = tab visible/valid session BUT no interaction for 5–10 min
offline = no heartbeat for >10 min (stale) OR loss of internet OR tab closed
ended   = explicit logout OR session expiry
```

**Heartbeat protocol (~60 s):**
- Browser posts `{ visible: bool, interacted_recently: bool, page }` to `heartbeat.php`.
- Server loads the open work session, computes the delta since `last_heartbeat_at`, and **attributes that delta to the previous state** (active/idle) before recording the new state — this is how durations are derived server-side.
- On `pagehide`/`beforeunload`, use `navigator.sendBeacon()` to post a final "closing" signal (best-effort; the 10-min stale rule is the real backstop).
- **Multi-tab:** the heartbeat is keyed by the **work session (counsellor + login session id)**, not by tab. Multiple tabs collapse to one session; "active" is the OR of tabs' visibility. Use a `localStorage` leader-election so only one tab actually sends heartbeats. This prevents double-counting.
- **Multiple devices / multiple logins:** each distinct login session id = one `counsellor_work_sessions` row. Daily summary sums across sessions but never double-counts overlapping wall-clock (overlap is expected and acceptable; report both "sum of active" and "distinct wall-clock" if needed).
- **Stale sweep:** a cron (e.g. every 2–5 min) closes sessions with `last_heartbeat_at` older than 10 min, setting `ended_reason='stale'` and finalizing durations. If cron is unavailable on the host, do the same reconciliation lazily whenever admin views the monitor or the counsellor's next heartbeat arrives.

**Privacy:** store only state transitions and coarse counters. **Never** store keystrokes, typed content, mouse coordinates, or screenshots. Interaction is reduced to a boolean "interacted in last N seconds" computed client-side from mouse/key/click/touch/scroll/focus events.

---

## 11. Proposed Database Changes (additive, new migration file)

All new; no changes to existing tables required. New file suggestion: `deployment/counsellor-activity-tracking-migration.sql`.

**`counsellor_work_sessions`** (one row per login session)
```
id BIGINT UNSIGNED PK
counsellor_id BIGINT UNSIGNED           -- FK → counsellors.id
session_token_hash CHAR(64)             -- SHA-256 of PHP session id (do not store raw)
login_at DATETIME (UTC)
last_heartbeat_at DATETIME (UTC) NULL
last_active_at DATETIME (UTC) NULL
logout_at DATETIME (UTC) NULL
ended_at DATETIME (UTC) NULL
ended_reason ENUM('logout','stale','expired','admin_revoked','replaced') NULL
status ENUM('active','idle','offline','ended') DEFAULT 'active'
total_active_seconds INT UNSIGNED DEFAULT 0
total_idle_seconds INT UNSIGNED DEFAULT 0
total_session_seconds INT UNSIGNED DEFAULT 0
ip_address VARCHAR(45) NULL
user_agent VARCHAR(255) NULL
device_info VARCHAR(255) NULL           -- parsed browser/OS/device (coarse)
created_at, updated_at DATETIME
KEY(counsellor_id, login_at), KEY(status), KEY(last_heartbeat_at)
```

**`counsellor_activity_periods`** (append-only state intervals)
```
id BIGINT UNSIGNED PK
work_session_id BIGINT UNSIGNED         -- FK → counsellor_work_sessions.id
counsellor_id BIGINT UNSIGNED
state ENUM('active','idle','offline')
started_at DATETIME (UTC)
ended_at DATETIME (UTC) NULL            -- NULL = currently open
duration_seconds INT UNSIGNED NULL      -- filled when closed, server-computed
source VARCHAR(40) NULL                 -- 'heartbeat','visibility','logout','stale','login'
page VARCHAR(120) NULL                  -- dashboard route id (optional)
created_at DATETIME
KEY(work_session_id), KEY(counsellor_id, started_at), KEY(state)
```

**`counsellor_daily_activity_summary`** (optional rollup — add only if the monitor gets slow)
```
id, counsellor_id, activity_date DATE,
first_login_at, last_logout_at,
total_active_seconds, total_idle_seconds, total_session_seconds,
session_count,
UNIQUE(counsellor_id, activity_date)
```
Recommendation: **defer the summary table**. Derive daily figures live from `counsellor_work_sessions` + `counsellor_activity_periods` first; introduce the rollup (populated by the same cron) only if query volume warrants it.

Field selection note: fields above are trimmed to what this project can populate. `device_info` is coarse UA parsing only. No raw session id is stored (hashed).

---

## 12. Proposed Backend Files and Endpoints

- `counsellor/heartbeat.php` — POST endpoint. Auth via `counsellor_require_login` (or a lightweight session check to keep it cheap), CSRF/session-bound, JSON in/out. Computes deltas, attributes to prior state, updates work session + open activity period, returns `{status, today_active_seconds, today_idle_seconds}` so the counsellor's own status widget can update.
- `include/counsellor_activity.php` — new library: `caf_open_work_session()`, `caf_apply_heartbeat()`, `caf_close_session($reason)`, `caf_sweep_stale()`, `caf_daily_summary($counsellorId, $date)`, plus UTC↔IST display helpers. Keep it prepared-statement-only, mirroring `lead_counsellor_crm.php` style.
- Hook into existing `counsellor/login.php` (call `caf_open_work_session`) and `counsellor/logout.php` (call `caf_close_session('logout')`) — small additive edits, not rewrites.
- `tools/counsellor_session_sweep.php` — CLI/cron script calling `caf_sweep_stale()`; also callable from admin monitor load as a fallback.
- Admin: `admin/counsellor_monitor.php` (live status board), `admin/counsellor_activity.php?id=&date=` (per-counsellor day: session history + active/idle timeline + device/IP), and CSV export params on both. Extend `admin/counsellors.php` with live-status + today's-time columns.
- Optional: `admin/counsellor_sessions_revoke.php` — admin action to revoke a session (sets `revoked_at`, `ended_reason='admin_revoked'`) for the "force logout" capability.

**Endpoint security:** heartbeat must reject unauthenticated requests, verify the posting session matches an open work session, rate-limit implicitly by the 60 s cadence, and ignore/clamp any client-sent duration (never trust it).

---

## 13. Proposed Frontend Files and Scripts

- `counsellor/assets/activity.js` — vanilla JS (no framework): tracks visibility (`visibilitychange`), interaction (mouse/key/click/touch/scroll/focus → debounced boolean), multi-tab leader election via `localStorage` + `storage` events, sends heartbeat every ~60 s (only the leader tab), `sendBeacon` on `pagehide`. Updates the on-screen status pill and today's-time counter from the heartbeat response.
- `counsellor/assets/app.css` — extracted styles for the modernized shell (collapsible sidebar, KPI cards, work-queue, drawer, sticky action bar, status/loading/empty states, responsive).
- Modernized `counsellor/includes.php` layout: collapsible sidebar + clean topbar + **status indicator** (Active/Idle/Offline) + **today's working-time summary**.
- Enhanced `counsellor/lead.php` (or a drawer partial) loaded via `fetch()` for minimal reloads: one-click `tel:` call button, quick "log call outcome" (connected / no answer / busy / switched off) that logs an activity **without** forcing a notes essay, progressive-disclosure update form (conversion/closure fields appear only for relevant statuses), grouped status picker, inline validation, WhatsApp action retained.
- Work-queue view: "call → save → next" flow over the priority queue (first-contact, due today, overdue).
- Keep jQuery/Bootstrap (already loaded) but write new logic in vanilla JS or minimal jQuery — **no React/Vue**.

---

## 14. Implementation Sequence

1. **Backup** (see §17) — DB dump + zip of `counsellor/`, `admin/`, `include/`.
2. **DB migration** — add the three tracking tables via new SQL file, run manually after backup (mirrors the existing CRM migration discipline). Verify with `SHOW CREATE TABLE`.
3. **Activity backend** — `include/counsellor_activity.php` + `heartbeat.php`; wire `login.php`/`logout.php`. Test server-side duration math with unit-style scripts before any UI.
4. **Heartbeat JS** — `activity.js` with multi-tab leader election; verify no double counting across tabs/devices.
5. **Stale sweep** — cron script + lazy fallback; confirm offline detection at the 10-min boundary.
6. **Admin visibility** — extend `counsellors.php`; add `counsellor_monitor.php` + `counsellor_activity.php` (timeline, device/IP, CSV, pagination), Asia/Kolkata display.
7. **Counsellor UI/UX** — modern shell (sidebar, status pill, today's-time), then lead workflow (drawer, `tel:` call, quick outcomes, progressive form).
8. **Security hardening pass (separate, tested):** admin password hashing + migration path, admin `session_regenerate_id`, hardened admin cookie, CSRF on legacy admin actions, move secrets to env, admin login throttle.
9. **QA + acceptance** against the testing plan; then production deploy following the existing `deployment/` playbook.

Each step is additive and independently deployable; the CRM keeps working if a later step is delayed.

---

## 15. Risks & Backward-Compatibility Concerns

- **Timezone split.** New UTC tables next to IST existing data. Mitigation: centralize conversion in helpers; label every admin timestamp with "IST"; add tests. If risk is unacceptable, store new tables in IST too (deviates from spec but removes ambiguity).
- **Heartbeat load.** ~1 request/min/counsellor is trivial at current scale but ensure the endpoint is lightweight (single indexed update, no schema-ensure on the hot path).
- **Shared hosting cron availability.** cPanel may or may not allow frequent cron. Mitigation: lazy reconciliation fallback so correctness never depends on cron.
- **Legacy admin coupling.** Hardening admin login touches the gate for the entire admin panel (dozens of pages). Do it in isolation with a rollback plan; convert plaintext→hash with a one-time "verify-then-rehash on next login" shim to avoid locking anyone out.
- **`seo_leads` auto-migration on request.** Existing behavior; the new tracking tables should be created by explicit migration (not on request) to avoid surprising ALTERs on the hot path.
- **Multiple concurrent sessions** are allowed today; adding tracking may reveal overlaps. Decide policy (allow + report, or enforce single session) before building the monitor.
- **No framework = manual consistency.** Keep new code in the established `lead_counsellor_crm.php` style (prepared statements, `*_h()` escaping, CSRF) to avoid reintroducing legacy weaknesses.

---

## 16. Testing Plan

- **Duration math (server):** scripted scenarios feeding synthetic heartbeats — continuous active, active→idle at 5 min, idle→offline at 10 min, logout mid-session; assert `total_active/idle/session_seconds` and period intervals. Never trust client durations (test that a forged duration is ignored).
- **Multi-tab:** open 3 tabs; confirm one heartbeat stream, no double counting, correct "active" when any tab visible.
- **Multi-device:** two devices logged in; confirm two work sessions, correct per-session and aggregate daily figures.
- **Network loss / tab close:** kill network / close tab; confirm `sendBeacon` best-effort + stale sweep marks offline at 10 min.
- **Timezone:** insert known UTC, assert Asia/Kolkata display (+5:30) across DST-free India; verify "today" boundaries use IST for the counsellor's day.
- **Security:** heartbeat rejects unauthenticated + cross-session posts; CSRF on all new POSTs; role check on admin monitor; SQLi attempts on new endpoints fail (prepared statements); no PII (keystrokes/coords) stored.
- **Regression:** existing counsellor login/lead-update/assignment flows unchanged; admin CRM pages unaffected.
- **UX:** `tel:` launches dialer on mobile; quick-outcome logs activity without notes; progressive form shows/hides correctly; empty/loading/error states render; keyboard nav + labels; tablet/mobile layout.
- **Load smoke:** simulate N counsellors heartbeating for the monitor query performance; add summary table only if needed.
- **Verification (high-stakes):** run the security hardening pass through an isolated review before production, mirroring the existing `deployment/*-security-audit.md` practice.

---

## 17. Files to Back Up Before Implementation

**Database**
- Full dump of the live DB (all tables) — especially `seo_leads`, `counsellors`, `lead_assignments`, `lead_activities`, `counsellor_sessions`, `admin`. (Follow the existing `Database_BK/` naming convention with a dated file.)

**Source (zip before editing)**
- `counsellor/` (entire folder)
- `include/lead_counsellor_crm.php`, `include/seo_leads_schema.php`, `include/seo_leads_admin_actions.php`, `include/config.php`
- `admin/counsellors.php`, `admin/counsellor_add.php`, `admin/counsellor_edit.php`, `admin/counsellor_view.php`
- `admin/seo_leads.php`, `admin/lead_ajax.php`, `admin/lead_reports.php`, `admin/lead_add.php`
- `admin/index.php`, `admin/dashboard.php`, `admin/logout.php`, `admin/include/config.php`, `admin/seo/includes/bootstrap.php`
- `.htaccess`
- Existing migration files under `deployment/` (for reference/rollback).

---

*End of audit. No files were modified. Awaiting go-ahead to begin implementation (recommended starting point: §14 step 1–3).*

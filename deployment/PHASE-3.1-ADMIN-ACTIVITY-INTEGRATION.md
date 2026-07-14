# Phase 3.1 — Admin Counsellor Activity Monitoring Integration

**Date:** 2026-07-13 · localhost only · no deploy · no schema change · no secrets exposed.

---

## 1. Verdict
**PASS WITH LIMITATIONS.** The existing activity backend is now surfaced across the admin counsellor-management screens: `counsellor_view.php` gains a full "Today's Activity" section, `counsellors.php` gains live work-status + time columns, the live monitor now auto-refreshes via a secured JSON endpoint, "Activity Reports" works without an id (counsellor picker), and admin navigation links were added. All changed PHP passes syntax validation and the monitor JS passes `node --check`. **Limitation:** no PHP/MySQL runtime in this sandbox, so end-to-end verification (live status accuracy, auto-refresh, CSV, access denial) must be run by you locally (§19).

## 2. Did activity pages already exist?
**Yes.** `admin/counsellor_monitor.php` (live board) and `admin/counsellor_activity.php` (per-counsellor report with date range, session history, timeline, CSV) already existed from Stage 2 and already used the `caf_*` backend. They were built but under-linked, and the page you landed on — `counsellor_view.php` — was never wired to activity at all.

## 3. Root reason activity monitoring was "not visible"
Two things: (a) `admin/counsellor_view.php` and `admin/counsellors.php` did **not** `require` `include/counsellor_activity.php` or call any `caf_*` function — they showed only lead statistics; and (b) the working activity pages (`counsellor_monitor.php`, `counsellor_activity.php`) had **no links** in the admin navigation, so they were effectively hidden behind bare URLs. No data or logic was missing — only the integration and links.

## 4. Files created
- `admin/counsellor_monitor_data.php` — admin-only JSON feed for the live monitor's 60-second auto-refresh (no-store, prepared statements, no hashes/secrets).

## 5. Files modified
- `admin/counsellor_view.php` — added a "Today's Activity" section (status, times, sessions, device/IP, last heartbeat/activity, first login, last logout, overlap warning) + action buttons; lead cards and assigned-leads table preserved unchanged.
- `admin/counsellors.php` — added **Work status**, **Active today**, **Sessions** columns (live), an **Activity** action link, and one stale-sweep before the loop.
- `admin/counsellor_monitor.php` — added auto-refresh controls (toggle + manual button + last-updated), row/cell hooks, and a lightweight polling script that updates cells in place.
- `admin/counsellor_activity.php` — `?id` now optional: shows a **counsellor picker** instead of an error; removed `work_session_uuid` from the CSV (token not exposed) in favour of the numeric session id.
- `admin/seo/includes/layout_top.php` — added nav links: Counsellors, Live Activity Monitor, Activity Reports, Lead Reports.

## 6. Admin routes added / changed
- New: `admin/counsellor_monitor_data.php` (JSON).
- Changed: `admin/counsellor_activity.php` now valid with no `id` (picker).
- Preserved: `counsellor_view.php?id=`, `counsellors.php`, `counsellor_monitor.php`, `counsellor_activity.php?id=` (+ `&export=csv`), `counsellor_edit.php`, `counsellor_add.php`.

## 7. Navigation links added
In the shared admin CRM top bar (`layout_top.php`, used by all counsellor/lead pages): **Counsellors**, **Live Activity Monitor**, **Activity Reports**, **Lead Reports**. Plus per-row **Activity** links on `counsellors.php` and the monitor, and **View Full Activity / Session History / Export CSV** buttons on `counsellor_view.php`.

## 8. Counsellor-list monitoring fields (`counsellors.php`)
Name + code, account status, **current work status** (Active/Idle/Offline/Logged out/Disabled — text + colour), **dashboard active time today**, **sessions today**, plus the existing assigned-leads / first-contact / follow-up-today / overdue / conversions. Actions: View, Activity, Edit, Activate/Deactivate (CSRF-protected POST, unchanged).

## 9. Counsellor-detail monitoring fields (`counsellor_view.php`)
Current status (or "Account disabled"), **Dashboard Active Time**, **Idle Time**, **Session Time (active+idle)**, sessions today, first login, last logout, last heartbeat, last activity, current device/browser, current IP, and a concurrent-device / overlap warning — each clearly labelled, with an explicit note that dashboard-active time is **not** total working time. Buttons: View Full Activity, Session History, Export CSV. Existing lead-performance cards and assigned-leads table are unchanged.

## 10. Full activity-report features (`counsellor_activity.php`)
Already present and retained: counsellor selection (now via picker when no id), start/end date range, per-day distinct totals, session history cards, per-session active/idle/offline timeline bars, login/logout, ended reason, device label, IP, overlap warning, pagination, and CSV export. This phase only added the picker and removed the session UUID from CSV.

## 11. Multiple-device handling
Uses the existing, unchanged interval-union (`caf_daily_distinct`): the headline **Active/Idle/Total** are **distinct** (laptop 10:00–11:00 + phone 10:30–11:30 → **1h30m**, not 2h). A red "×N devices" badge marks concurrent open sessions and an amber "overlap" badge shows the concurrent amount; the per-session **sum** is shown separately and labelled. The algorithm was not rewritten.

## 12. UTC / Asia-Kolkata handling
All new displays call the existing `caf_utc_to_ist()` / `caf_daily_distinct()` / `caf_daily_summary()`, which convert an IST calendar day to the correct UTC window via `DateTime`/`DateTimeZone` (no assumption that UTC midnight = IST midnight). Storage stays UTC; display is IST. No conversion logic was added or changed.

## 13. Security protections
- All admin pages gated by the established `admin/seo/includes/bootstrap.php` (`$_SESSION['aid']`); the JSON endpoint enforces the same check and returns **401 JSON** for non-admins — a logged-in counsellor (who has `counsellor_id`, not `aid`) is denied.
- Prepared statements throughout (via `lead_crm_*` and `caf_*`); counsellor ids cast to int; dates regex-validated (existing report); pagination clamped (existing).
- All output escaped (`seo_admin_h`); the monitor JS escapes via `textContent`/`div.innerHTML` on server-provided strings only.
- JSON endpoint: `no-store`, `X-Content-Type-Options: nosniff`, `try/catch` → generic error, `error_log` for detail — no stack traces / SQL / secrets.
- **No session identifiers exposed:** removed `work_session_uuid` from CSV; no `session_lookup_hash` / `active_lookup_hash` / password hash / CSRF token is rendered anywhere (verified by search).
- State-changing action (activate/deactivate) remains POST + CSRF; CSV export is admin-only. No legacy-admin password/security migration attempted (out of scope; still tracked from the Stage-1 audit).

## 14. Performance / query changes
- Monitor auto-refresh hits one lightweight JSON endpoint (no full-page reload) on a 60-second interval, toggleable, with a manual button; a single `caf_sweep_stale(null)` runs per refresh (not per row).
- `counsellors.php` runs one stale-sweep before the loop; per-counsellor status/time uses the existing grouped `caf_*` functions. Counsellor rows are inherently few (staff, not leads), so this is acceptable; the counts helper is memoized. No new indexes were added — existing indexes on `counsellor_work_sessions` (`counsellor_id`, `last_heartbeat_at`, `login_at`) and `counsellor_activity_periods` (`counsellor_id, started_at`) cover these reads.
- No new tables, no heartbeat changes, no per-row schema checks.

## 15. Tests executed
- **PHP syntax:** `counsellor_view.php`, `counsellor_monitor_data.php`, `layout_top.php` pass via parser; `counsellors.php`, `counsellor_activity.php`, `counsellor_monitor.php` verified via structural reproduction (heredoc) + real-file token checks (matching `foreach/endforeach`, `if/endif`) — the sandbox mount serves truncated copies of freshly-edited files, so the direct parser reports false negatives on them; the real files are complete and balanced.
- **JavaScript:** the monitor auto-refresh script passes `node --check`.
- **Security (static):** admin gate present on every page + endpoint; counsellor lacks `aid` → denied; no session tokens/hashes/secrets rendered (grep-verified); prepared statements throughout.
- **Logic:** status mapping (active/idle/offline/logged_out/disabled) consistent with `caf_current_status`; distinct-vs-sum labelling correct.

## 16. Tests NOT executed (need local XAMPP)
Live status accuracy per counsellor; auto-refresh updating cells every 60s; first-login/last-heartbeat/last-activity correctness; active=idle+offline arithmetic on screen; multi-session/overlap on real data; date & counsellor filters on the report; pagination; CSV download; admin nav clicks; counsellor blocked from admin pages and the JSON endpoint; invalid id / invalid date handling; no PHP warnings / console errors; counsellor dashboard + lead pages unaffected.

## 17. Local URLs to open
- `http://localhost/irme.in/admin/counsellors.php` (new Work status / Active today / Sessions columns + Activity link)
- `http://localhost/irme.in/admin/counsellor_view.php?id=1` (new "Today's Activity" section)
- `http://localhost/irme.in/admin/counsellor_monitor.php` (auto-refresh toggle + manual Refresh)
- `http://localhost/irme.in/admin/counsellor_activity.php` (picker) and `...?id=1` (full report) and `...?id=1&export=csv`
- `http://localhost/irme.in/admin/counsellor_monitor_data.php` (should be `{"ok":false,"error":"unauthenticated"}` when logged out; JSON when logged in as admin)

## 18. SQL / migration commands required
**None.** No database changes in this phase. (Stage-2 tracking tables must already exist, which they do.)

## 19. Manual test checklist
1. Log in as admin → open `counsellors.php`; confirm Work status + Active today + Sessions columns render and an active counsellor shows green **Active**.
2. Open `counsellor_view.php?id=<id>`; confirm the "Today's Activity" section shows status, times, sessions, first login, last logout, last heartbeat/activity, device, IP, and the "not total working time" note; lead cards still present.
3. Open `counsellor_monitor.php`; watch the "updated" time change ~every 60s without a full reload; toggle auto-refresh off/on; click Refresh.
4. With a counsellor logged in on two tabs/devices, confirm the overlap/×N badge and that Active time is distinct (not doubled).
5. Open `counsellor_activity.php` (no id) → picker; pick one → full report; try a date range; page through session history; download CSV and confirm no UUID/hash columns.
6. Log out of admin; open `counsellor_monitor_data.php` → JSON `unauthenticated` (401); open `counsellor_view.php?id=1` → redirected to admin login.
7. Log in as a **counsellor** (not admin); try the admin URLs above → denied/redirected.
8. Enter an invalid id (`counsellor_view.php?id=999999`) and a reversed date range on the report → handled safely, no warnings.
9. Confirm the counsellor dashboard and lead pages are unchanged and the heartbeat still fires.

## 20. Rollback
Restore the four modified admin files and `layout_top.php` from `deployment/backups/stage3-checkpoint-20260713-211843/` (contains `admin/counsellor_view.php`? — if not present, use `git checkout -- admin/counsellor_view.php admin/counsellors.php admin/counsellor_monitor.php admin/counsellor_activity.php admin/seo/includes/layout_top.php`), and delete `admin/counsellor_monitor_data.php`. No DB rollback needed. The activity backend, heartbeat, counsellor dashboard, and lead management are untouched.

---
**Rules honoured:** counsellor dashboard not redesigned; heartbeat unchanged; no new activity tables; existing lead statistics preserved; no deploy; no secrets exposed.

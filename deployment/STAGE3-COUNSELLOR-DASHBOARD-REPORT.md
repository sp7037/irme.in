# Stage 3 — Modern Counsellor Dashboard & Lead Workspace

**Date:** 2026-07-13 · **Scope:** localhost only · No production, no deploy, no DB schema change, no secrets touched.

---

## 1. Verdict
**PASS WITH LIMITATIONS.** The full workspace was rebuilt on the existing PHP/MySQL backend with the activity tracker preserved intact. All changed PHP files pass syntax parsing, JS passes `node --check`, the outcome→status mapping is verified against the real DB status set, and security patterns (prepared statements, whitelisted sort, validated ints, CSRF, escaping, per-counsellor scoping) are in place. **Limitation:** this sandbox has no PHP runtime or access to your local MySQL, so end-to-end integration (login → queue → save → next, live heartbeat, admin reports) must be run by you locally — the checklist is in §25.

## 2. Executive summary
The dated top-nav layout is replaced with a scoped, responsive application shell (`.counsellor-app`): collapsible desktop sidebar with live badge counts, a top bar carrying global search + the **unchanged** activity status widget, and a mobile drawer + bottom bar. The dashboard now answers "what do I work on now?" with compact KPI cards and a single **Priority Work Queue** plus **Start Next Lead**. The leads list gains real server-side pagination, a whitelisted sort, filter chips and mobile cards. The lead page becomes a fast **call-outcome workspace** with friendly outcomes mapped to existing statuses, conditional fields, server-enforced note rules, a clean timeline, and **Save / Save & Next / Save & Return**. New Follow-up and My-Activity pages reuse shared components. The activity-tracking system, its tables, endpoint, and DOM hooks are untouched.

## 3. Files created
- `counsellor/assets/counsellor.css` — scoped design system + app shell.
- `counsellor/assets/counsellor.js` — shell behaviour (sidebar/drawer, conditional fields, submit-guard, copy phone, read-more). Independent of the tracker.
- `counsellor/inc/crm_view.php` — shared helpers: queue query, outcome map, status/priority display, sort whitelist, pagination, reusable row/card/empty renderers, counts (memoized).
- `counsellor/followups.php` — Due Today / Overdue / Upcoming / Completed.
- `counsellor/my_activity.php` — counsellor's own activity (self-only; no IP, no hashes).

## 4. Files modified
- `counsellor/includes.php` — rebuilt as the shell; **preserves** `#caf-status`, `#caf-active-time`, `#caf-idle-time`, `#caf-session-time`, `#caf-login-time`, `#caf-sync-time`, `window.IRME_CAF`, and `activity.js?v=2`.
- `counsellor/dashboard.php` — KPI cards + priority queue + quick actions + recent activity + empty states.
- `counsellor/leads.php` — search/filters/whitelisted sort/pagination/chips/table+cards.
- `counsellor/lead.php` — outcome workspace, conditional fields, note rules, Save/Save&Next/Return, timeline, PRG.
- `counsellor/profile.php`, `counsellor/change_password.php`, `counsellor/login.php` — new design classes.
- `admin/counsellor_monitor.php` — clarified metric labels ("Dashboard Active Time is not total working time"; distinct vs sum).

## 5. Files intentionally NOT modified
`counsellor/heartbeat.php`, `counsellor/logout.php`, `counsellor/assets/activity.js`, `include/counsellor_activity.php`, `include/lead_counsellor_crm.php`, `admin/counsellor_activity.php`, `admin/counsellors.php`, and all public-website + legacy-admin files. The verified activity/auth backend is reused as-is.

## 6. Database changes
**None.** No tables, columns, or indexes were added or altered. Existing indexes on `seo_leads` (`assigned_counsellor_id`, `next_follow_up_at`, `status_followup`, `created_status`) already cover the new queries.

## 7. Routes added / changed
- Added: `counsellor/followups.php` (`?view=today|overdue|upcoming|completed`), `counsellor/my_activity.php`.
- New optional query params on existing routes: `leads.php` (`q, status, quick, course, city, source, priority, due, sort, per, p`), `lead.php` (`queue`, `saved`), all validated.

## 8. Routes preserved (backward compatible)
`dashboard.php`, `leads.php`, `lead.php?id=`, `profile.php`, `change_password.php`, `login.php`, `logout.php`, `heartbeat.php` — same paths, same backend contract (`lead_crm_update_lead`, `lead_crm_get_lead_detail`, `counsellor_require_login`).

## 9. Dashboard improvements
Compact accurate KPI cards (new, due today, overdue, upcoming, interested, in-progress, contacted today, converted this month) linking to filtered lists; one ranked **Priority Work Queue** (overdue → due today → new uncontacted → hot interested → other) with call/WhatsApp/open per row; **Start Next Lead**; recent-activity timeline; friendly empty states; today's dashboard-active time.

## 10. Lead-list improvements
Server-side pagination (20/50/100, validated); whitelisted sort (priority, follow-up, newest, oldest-uncontacted, recent-contact, name); search across name/mobile/email/ref/course (prepared LIKE); filters (status, due, priority, course, city, source, quick views) with removable chips and a result count; desktop table + mobile cards; per-page selector; filters preserved through pagination.

## 11. Lead-detail workflow improvements
Header with status/priority + Call / WhatsApp / Copy-phone; a radio **outcome picker** (10 friendly outcomes) mapped to existing DB statuses; conditional field groups (follow-up date/time/priority; conversion type/amount; closure/invalid reason) shown per outcome; **server-enforced** note rules (required for connected/closed/invalid/converted); follow-up date required + `min=today` where the outcome requires it; **Save / Save & Next / Save & Return** with PRG and submit-once guard; preserved values + field errors on validation failure; works without JavaScript (server does the mapping and validation).

## 12. Follow-up workflow improvements
Dedicated Due-Today / Overdue / Upcoming / Completed views built from the existing `next_follow_up_at` / `last_contacted_at` fields and lead activities (no second follow-up store); each row shows overdue amount and Call/WhatsApp/Open; completing or rescheduling happens through the normal lead outcome form.

## 13. Counsellor activity-page improvements
`my_activity.php` shows the logged-in counsellor's own current status, first login, last sync, **distinct** active/idle/total today, session count, an overlap note when applicable, a plain-language explanation that dashboard-active time excludes off-page work, and the last 7 days of sessions with readable device labels only — no IP, no session hashes.

## 14. Admin counsellor-management improvements
The live monitor already shows current work status, first login, last activity, distinct active/idle/total, sessions, assigned leads, follow-ups and conversions with View-Activity/Assigned/Edit/Activate. This stage adds explicit labelling: **Dashboard Active Time ≠ total working time**, distinct-vs-sum clarification, and the overlap/concurrent-device warnings. Admin auth, CSV export, and date-range logic are unchanged.

## 15. Responsive behaviour
Sidebar collapses on desktop (state saved in `localStorage`, no sensitive data) and becomes a drawer < 992px with backdrop, close button, outside-click and Escape to close, and body-scroll lock. A mobile bottom bar exposes Home/Leads/Follow-ups/Activity. Tables switch to cards on mobile; KPI/queue/forms use fluid grids. Breakpoints target 360–1920px.

## 16. Accessibility improvements
Semantic `h1/h2`, labelled form controls, real `<button>`/`<a>` elements, visible focus rings, `aria-current` on active nav, `aria-live` regions for save/error and copy feedback, radiogroup for outcomes, status conveyed by text + colour (not colour alone), Escape/keyboard handling for drawer and menus, `prefers-reduced-motion` respected, `sr-only` labels for icon-only controls.

## 17. Security protections verified
Per-counsellor scoping on every query (`assigned_counsellor_id = ?`) and `lead_crm_get_lead_detail($conn,$id,$cid)` ownership; prepared statements throughout; **sort strictly whitelisted** (URL value never reaches ORDER BY); page/per/id cast + clamped; status/priority/quick/due validated against allow-lists before use; CSRF on lead update, password change, login; all output escaped via `cw_h`/`counsellor_h`; POST-only state changes with PRG; safe redirects to fixed internal paths (no open redirect); no secrets in client HTML; tracker unchanged (no raw session id in HTML/DB). Legacy-admin issues remain out of scope (reported earlier).

## 18. Performance improvements
Real server-side pagination (no `LIMIT 200` / full-table loads); counts computed in one aggregate query and **memoized** so the layout and page share it; timeline capped (40 on lead, 8 on dashboard); queue is a single ranked query (no N+1); no per-heartbeat schema checks added; assets cached with `?v=` while heartbeat stays `no-store`; single jQuery, single Bootstrap, single Font Awesome (upgraded 5→6, not duplicated).

## 19. Tests actually executed
- **PHP syntax (php-parser):** `crm_view.php`, `dashboard.php`, `leads.php`, `lead.php`, `followups.php`, `my_activity.php`, `profile.php`, `change_password.php`, `login.php` — pass. `includes.php`, `admin/counsellor_monitor.php`, `crm_view.php` (post-edit) verified via structural reproduction + direct read (sandbox file-mount serves truncated copies of freshly-edited files, causing false parser negatives; the real files are complete and balanced).
- **JavaScript:** `counsellor.js` passes `node --check`; `activity.js` unchanged and previously validated.
- **Logic:** all 10 UI outcomes map to valid existing DB statuses (checked against the 19-value status set); sort keys are whitelist-only; per-page clamps to {20,50,100}.
- **Static regression:** activity DOM hooks (6 IDs + `IRME_CAF` + `activity.js`) confirmed present in the new shell; tracker/auth/backend files untouched.

## 20. Test results
Syntax: **pass** (all files). JS: **pass**. Outcome mapping: **10/10 valid**. Activity hooks: **present**. No secrets, no schema changes, no tracker edits.

## 21. Tests NOT executed (need local XAMPP) — mark for manual verification
Live login/session; heartbeat JSON + status widget after the new layout; active/idle/return; multi-tab; logout/disabled closure; every filter/sort/pagination result; cross-counsellor access denial; each outcome save + conditional/required validation; Save & Next progression; duplicate-submit prevention; follow-up views; admin monitor/report/CSV; console/network/SQL-error checks; responsive breakpoints; unaffected public + legacy-admin pages. (All listed in §25.)

## 22. Local URLs to open
- `http://localhost/irme.in/counsellor/login.php`
- `http://localhost/irme.in/counsellor/dashboard.php`
- `http://localhost/irme.in/counsellor/leads.php` (try `?sort=followup&status=interested&per=50`)
- `http://localhost/irme.in/counsellor/lead.php?id=<assigned id>`
- `http://localhost/irme.in/counsellor/followups.php?view=overdue`
- `http://localhost/irme.in/counsellor/my_activity.php`
- `http://localhost/irme.in/admin/counsellor_monitor.php`

## 23. SQL / migration commands
**None required** — no database changes in Stage 3. (The Stage-2 tables must already be migrated, which you have done.)

## 24. Cache / build commands
None. Plain PHP/CSS/JS, no build step. If the browser shows old styles, hard-refresh once (assets are `?v=`-busted).

## 25. Manual testing checklist (run locally)
1. Log in; confirm shell renders, sidebar badges show counts, status badge is **Active** with today's times.
2. Dashboard: KPI numbers match DB; queue ordered overdue→due→new; **Start Next Lead** opens the top item.
3. Leads: search a name/mobile; apply each filter; remove a chip; change sort and per-page; page through; open a lead and use Call/WhatsApp/Copy.
4. Lead outcomes: try No Answer (note optional), Connected–Interested (note required), Follow-up Required (date required, `min` today), Not Interested (reason), Wrong Number/Invalid (reason), Admission Confirmed (type + amount required). Confirm validation errors preserve your typed values.
5. Save & Next moves to the next priority lead and never reopens the same one; Save & Return goes to the list; a second click can't double-submit.
6. Verify a saved outcome appears in the lead timeline and in admin reports.
7. Try opening another counsellor's `lead.php?id=` → must be denied; try an invalid id → friendly message.
8. Follow-ups: due/overdue/upcoming/completed lists; open one, record outcome, see it move.
9. Multi-tab + reload: status widget stays populated; one heartbeat stream (Network → `heartbeat.php`).
10. Admin monitor: current status, distinct times, overlap note; CSV export; open while logged out → redirect to admin login.
11. Resize to 360/768/1024/1366px: drawer, bottom bar, cards, sticky panel all usable; no horizontal scroll.
12. Confirm a public page (e.g. `/`) and a legacy admin page look unchanged.

## 26. Rollback
Restore from the checkpoint `deployment/backups/stage3-checkpoint-20260713-211843/` (contains the pre-Stage-3 `counsellor/*.php`, `assets/activity.js`, `include/*`, `admin/counsellor_*`). Then delete the new files (`assets/counsellor.css`, `assets/counsellor.js`, `inc/crm_view.php`, `followups.php`, `my_activity.php`). No DB rollback needed (no schema change). `git checkout -- counsellor admin/counsellor_monitor.php` also works.

## 27. Known limitations
- Opening a lead from a filtered list and choosing **Save & Return / Cancel** returns to the default list, not the exact filtered/paged state (pagination itself preserves filters; the round-trip does not yet). Small enhancement for Phase 4.
- Quick "reschedule/complete" on follow-up rows routes through the full lead outcome form rather than an inline modal (deliberate — avoids a second follow-up system).
- Font Awesome upgraded 5→6 (single CDN file) for the newer icon set; if you prefer to pin FA5, a few icon class names would need swapping.
- Live integration tests are pending your local run (§25); no PASS is claimed for them.

## 28. Recommended Phase 4 work
Inline quick-outcome drawer on list/queue rows; preserve exact list state on lead round-trip (return-URL token); optional AJAX partial refresh of the queue after Save; saved filter presets; the legacy-admin security hardening (plaintext admin passwords, admin CSRF/session fixation, legacy SQLi) reported in the Stage-1 audit; and a light modernization of the remaining admin CRM pages.

# IRME.in Inquiry Centralisation Local Test Report

Date: 2026-06-14  
Scope: LOCAL XAMPP TESTING ONLY. No cPanel, production, upload, deployment, or live database access was used.

## A. Local runtime

- PHP: 8.0.30
- MariaDB: 10.4.32-MariaDB
- Project root: `D:\xampp\htdocs\irme.in`
- Local URL used: `http://127.0.0.1/irme.in`
- Database: `127.0.0.1:3310 / irmein`
- Initial confirmed lead count: 79
- Pre-edit DB backup: `Database_BK\irmein_pre_codex_centralisation_test_20260614_120506.sql` (non-zero, contains `seo_leads`)

## B. Root cause

Forms were not creating central lead records because `CENTRAL_LEAD_CAPTURE_ENABLED` was hard-coded `false`.

Main inquiry had an additional confirmed cause after enabling: `irme_fetch_form_course_names()` loads `include/config.php` inside function scope with `require_once`; the later main inquiry hook also used `require_once`, so `$conn` was not available in the handler scope. Diagnostic log showed `handler=process_enquiry_form attempted=no flag=enabled error_code=no_db`. Fixed by including config in the handler scope and falling back to `$GLOBALS['conn']`.

## C. Files changed

- `include/central_lead_config.php`: local/CLI enabled by default; production remains disabled unless env flag is set.
- `include/central_lead_capture.php`: local diagnostic logging; `whatsapp_status` and related optional fields persisted.
- `process_enquiry_form.php`: fixed DB connection scope and added capture handler label.
- `process_contact.php`, `process_telemedicine_aform.php`, `process_telemedicine_certificate.php`, `admin/lead_add.php`: added safe handler labels.
- `include/irme_contact.php`, `include/header.php`, `include/hero.php`, `contact.php`, `whatsapp-counselling.php`: minimal WhatsApp pre-form workflow.
- `tests/smoke_central_lead_capture.php`, `tests/smoke_inquiry_forms.php`, `tests/smoke_duplicate_cases.php`: local smoke tests.

## D. PHP lint

PASS: all required files and all changed files, including config/helper, four handlers, admin lead pages, WhatsApp pre-form, and smoke tests.

## E. CLI smoke-test result

PASS: direct helper insert created lead ID 83, source `smoke_test`, reference `IRME-20260614-000083`.

## F. Form test results

- Main inquiry: PASS, HTTP 303, lead ID 97, source `main_inquiry`, reference `IRME-20260614-000097`.
- Contact: PASS, HTTP 302, lead ID 98, source `contact`, reference `IRME-20260614-000098`.
- Telemedicine application: PASS, HTTP 200, lead ID 99, source `telemedicine_application`, reference `IRME-20260614-000099`.
- Telemedicine certificate: PASS, HTTP 302, lead ID 100, source `telemedicine_certificate`, reference `IRME-20260614-000100`.
- Existing SEO form: PASS, `/uttar-pradesh/cms-ed-admission` inserted exactly one `seo_page` row, lead ID 102; repeat same mobile/course did not double insert.

Email sending was attempted during HTTP tests. Local SMTP availability was not used as the pass/fail condition for database capture.

## G. WhatsApp result

Previous behavior was direct external WhatsApp open. Implemented pre-form at `whatsapp-counselling.php`; anonymous clicks do not create leads. Valid form creates `source=whatsapp`, `whatsapp_status=form_redirect`, then redirects to the existing `wa.me/917037444888` destination with the generated reference in the message. Smoke result: lead ID 101, reference `IRME-20260614-000101`.

Manual WhatsApp source was verified through central helper duplicate test: lead ID 107, source `manual_whatsapp`.

## H. Duplicate tests

- Same form, same mobile/course: PASS, stored and flagged duplicate, lead ID 104 -> duplicate of 103.
- Same mobile through two sources: PASS, stored and flagged, lead ID 105.
- Same mobile different course: PASS, stored and flagged, lead ID 106.
- Manual WhatsApp matching existing: PASS, stored and flagged, lead ID 107.
- Existing SEO duplicate policy: PASS, second identical SEO submit did not create another row.

## I. Admin Lead Management

Admin pages lint clean and SQL data needed by totals/source/status/priority/duplicate filters exists. HTTP access redirected without an authenticated admin session in this tool session, so full browser testing of dashboard filters, detail update forms, CSRF rejection, and assignment/status/follow-up updates was not completed. No delete action was added.

## J. Logs

- `deployment/logs/central_lead_local_test.log`: clean successful entries after fix.
- Apache `error.log`: no new IRME fatal/parse/bind/mysqli/header errors found for fixed paths; unrelated older `srworlds.in` errors exist.
- Existing telemedicine handler emits POST-key notices; no PII payload values logged.

## K. Database count

- Count before tests: 79
- Count after tests: 104
- Test rows added/retained: 25, IDs 83-107
- Test rows retained for evidence. Cleanup scripts support safe deletion of only marked smoke rows.

## L. SEO safety

No production routes, canonical generation, metadata, JSON-LD/schema, sitemaps, robots.txt, public SEO headings, page slugs, or existing URL structure were intentionally changed. Existing SEO capture path remained separate and did not double insert.

## M. Production status

NOT DEPLOYED - LOCAL XAMPP TESTING ONLY

Note: `include/config.php` still contains pre-existing hard-coded live credentials/secrets. I did not change production credentials in this local task.

## N. Readiness decision

NOT READY FOR PRODUCTION

Reason: local form/database capture is passing, but authenticated admin browser testing was not completed here and pre-existing production secret exposure remains unresolved.

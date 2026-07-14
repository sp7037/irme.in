# IRME Final Local UX and Inquiry Audit Report

Generated locally on 2026-06-14 for `D:\xampp\htdocs\irme.in` and `http://127.0.0.1/irme.in`.

Production was not accessed. cPanel was not accessed. No upload or deployment was performed. Production credentials and the production database `irmein_web` were not touched.

## A. Test Lead Cleanup

Initial preview file: `deployment/test-lead-cleanup-preview.md`.

- Initially identified from preview: 25 automated test rows, IDs 83-107.
- Classification used strict markers only: `source=smoke_test`, names beginning `IRME LOCAL SMOKE TEST`, `IRME LOCAL HTTP SMOKE TEST`, `IRME LOCAL DUPLICATE SMOKE TEST`, `IRME LOCAL SEO SMOKE TEST`, and/or `example.test`.
- Initial dry-run: 25 candidates, 0 deleted.
- Initial apply: 25 deleted.
- Post-smoke-test cleanup: 11 additional marked test rows, IDs 109-119.
- Post-smoke-test dry-run: 11 candidates, 0 deleted.
- Post-smoke-test apply: 11 deleted.
- Final dry-run: 0 candidates.
- Final `seo_leads` count: 79.
- Final remaining test markers: 0.
- Deleted IDs/references logged in `deployment/logs/centralisation_test_lead_cleanup.log`.

Confirmation: no legitimate lead was deleted by ID range. Rows were deleted only when strict test markers matched. Legitimate row `id=108`, source `whatsapp`, remained.

## B. Inquiry Entry-Point Inventory

Full inventory is in `deployment/inquiry-entry-point-audit.md`.

Active central CRM routes:

- `/enquiry.php`
- `/contact.php`
- `/apply_now.php`
- `/apply_now_tcertificate.php`
- `/lead-capture.php`
- `/whatsapp-counselling.php`
- `/admin/lead_add.php`

Active direct WhatsApp bypasses remain:

- SEO landing WhatsApp buttons/floats.
- Telemedicine center WhatsApp CTAs.
- CMS ED book/membership WhatsApp CTA.

Membership and center registration flows save elsewhere by design and were not converted during this audit.

## C. Central CRM Coverage

| Path | Result |
| --- | --- |
| Main inquiry | PASS |
| Contact | PASS |
| Telemedicine application | PASS |
| Telemedicine certificate | PASS |
| WhatsApp pre-form | PASS |
| SEO landing form | PASS, but legacy handler lacks `reference_no` |
| Admin manual lead | PASS |
| Direct public WhatsApp CTAs | FAIL for confirmed lead capture; anonymous clicks are not leads |
| Membership application/renewal | OUT OF SCOPE; saves to membership/payment flow |
| Public center form | PARTIAL; legacy center flow, not central CRM |

Smoke tests passed:

- `tests/smoke_central_lead_capture.php`
- `tests/smoke_duplicate_cases.php`
- `tests/smoke_inquiry_forms.php http://127.0.0.1/irme.in`

## D. Breadcrumb Audit

Fixed breadcrumb placement before the hero/title on:

- `bems.php`
- `bams.php`
- `dnys.php`
- `bnys.php`
- `bpt.php`
- `emt.php`
- `cms_ed.php`
- `telemedicine.php`

Breadcrumb JSON-LD, canonical URLs, slugs, headings, metadata, and schema content were not changed.

## E. Homepage Hero

Old issues:

- Weaker above-the-fold hierarchy than the ECCE visual reference.
- Smaller card-style composition.
- CTAs were less prominent.
- Trust indicators were not compactly visible in the hero.

Concepts considered:

1. Full-bleed institutional healthcare hero with strong headline, two CTAs, course chips, and a compact trust strip.
2. Split visual/information layout with right-side admission facts.
3. Minimal government notice-style hero with compact admissions links.

Chosen and implemented: concept 1.

Implemented changes:

- Full-bleed local hero poster/video remains.
- H1 intent preserved: `Primary Health Care & Telemedicine`.
- Primary CTA: `Start Enquiry`.
- Secondary CTA: `WhatsApp Counselling` via pre-form.
- Course chips: CMS ED, Telemedicine, BPT, EMT.
- Trust panel: 2026, Pan-India, Online.
- Mobile-only typography and width guards added to reduce clipping/CLS risk.

## F. Course-Page UX

Findings:

- Breadcrumbs appeared after hero on representative static course pages.
- Course CTA stack is consistent but direct WhatsApp buttons still bypass pre-form.
- Long mobile course headings needed safer wrapping.

Fixes:

- Breadcrumb order fixed on representative pages.
- Shared course hero mobile title/wrapping guard added.
- No SEO text, canonical, schema, slug, or metadata changes were made.

## G. Performance

Full severity table is in `deployment/irme-ux-performance-audit.md`.

Highest-priority deferred items:

- Public direct WhatsApp CTAs should be routed through a capture pre-form if every WhatsApp route must become a confirmed CRM lead.
- `admin/seo_leads.php` should receive query/index optimization before large-scale production growth.
- SEO `lead-capture.php` should be migrated to the central helper or reference generation should be added.

## H. Admin Duplicate Workflow

Recommended safe workflow:

1. Original lead remains primary.
2. Duplicate remains stored.
3. Admin can open original lead.
4. Duplicate can be marked reviewed or closed through CRM status/notes.
5. Communication history is preserved.

Implemented low-risk UI improvement:

- Duplicate badge now says `POSSIBLE DUPLICATE`.
- If `duplicate_of_lead_id` exists, the list shows an `Original #ID` link.

No genuine duplicate leads are automatically deleted.

## I. Admin Wording

Visible admin wording was aligned:

- Admin SEO layout navigation now shows `Lead Management`.
- Lead page heading already used `Lead Management`.
- Internal table/route names were not renamed.

## J. Responsive Test Results

Widths tested with local headless Chrome screenshots: 1920, 1366, 1024, 768, 430, 390, 360.

| Area | Result |
| --- | --- |
| Homepage hero | PASS after mobile type/width guards |
| BEMS hero and breadcrumb | PASS after breadcrumb move and mobile type guard |
| Telemedicine breadcrumb/hero | PASS |
| Inquiry form | PASS |
| WhatsApp pre-form | PASS |
| Lead Management unauthenticated boundary | PASS redirect/login boundary; authenticated internal UI verified by lint/source/DB smoke |
| Manual lead form | PASS by PHP lint/source/helper smoke; browser unauthenticated route redirects to login |

Screenshots saved in `deployment/qa/ux-audit-20260614/`.

## K. Files Changed

- `tests/cleanup_centralisation_test_leads.php` — CLI-only dry-run/apply cleanup script.
- `deployment/test-lead-cleanup-preview.md` — pre-delete test lead inventory.
- `deployment/inquiry-entry-point-audit.md` — inquiry inventory.
- `deployment/irme-ux-performance-audit.md` — performance/UX findings.
- `deployment/irme-final-ux-inquiry-audit-report.md` — final report.
- `include/hero.php` — homepage hero redesign.
- `css/gov-theme.css` — homepage/course/mobile UX guards.
- `include/course-hero.php` — shared mobile course hero wrapping.
- `bems.php`, `bams.php`, `dnys.php`, `bnys.php`, `bpt.php`, `emt.php`, `cms_ed.php`, `telemedicine.php` — breadcrumb order fix.
- `admin/seo/includes/layout_top.php` — visible admin nav wording.
- `admin/seo_leads.php` — duplicate badge/original link UI.

Generated local artifacts:

- DB backup: `Database_BK/irmein_pre_codex_ux_audit_20260614_134439.sql`
- File backups under `deployment/backups/`
- QA screenshots under `deployment/qa/ux-audit-20260614/`
- Cleanup log: `deployment/logs/centralisation_test_lead_cleanup.log`

## L. Files Not Changed

No canonical URLs, sitemap files, robots rules, page slugs, production config, production credentials, or schema content were intentionally changed in this audit.

## M. Production Status

NOT DEPLOYED — LOCAL XAMPP TESTING ONLY

## N. Readiness Decision

NOT READY FOR PRODUCTION

Reason: core central capture paths passed and local cleanup is complete, but direct public WhatsApp CTAs and the public center form still bypass central lead capture. Those are deferred product decisions and should be resolved before declaring every inquiry path production-ready.

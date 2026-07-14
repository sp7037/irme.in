# IRME Local UX and Performance Audit

Generated locally on 2026-06-14 for `http://127.0.0.1/irme.in`. Production was not accessed.

## Local Response Evidence

| Page | Local status | Approx. response time | Response size |
| --- | --- | ---: | ---: |
| Homepage | 200 | 696 ms | 121,719 bytes |
| BEMS | 200 | 169 ms | 72,058 bytes |
| Telemedicine | 200 | 173 ms | 65,798 bytes |
| Enquiry | 200 | 136 ms | 43,620 bytes |
| WhatsApp counselling | 200 | 124 ms | 36,604 bytes |
| Admin Lead Management | 302 unauthenticated redirect | 71 ms | 0 |
| Admin lead detail | 302 unauthenticated redirect | 37 ms | 0 |

## Critical

No critical local-only performance defects were confirmed.

## High

| File/page | Exact problem | Evidence | Recommended fix | Risk | Fixed now? |
| --- | --- | --- | --- | --- | --- |
| Public direct WhatsApp CTAs | Several public WhatsApp CTAs bypass pre-form capture, so performance analytics and CRM conversion data can undercount leads. | `include/seo_conversion_blocks.php`, `include/telemedicine_brand.php`, `include/irme_whatsapp_book.php` generate direct `wa.me` links. | Route public admission/TMC WhatsApp CTAs through `whatsapp-counselling.php` or a context-specific pre-form. | Medium: conversion behavior changes and must avoid hurting WhatsApp UX. | Deferred |

## Medium

| File/page | Exact problem | Evidence | Recommended fix | Risk | Fixed now? |
| --- | --- | --- | --- | --- | --- |
| `admin/seo_leads.php` | Lead list uses `SELECT *` for adaptive columns and runs multiple report aggregate queries on every page load. | `SELECT * FROM seo_leads ... LIMIT 500`; repeated `GROUP BY` queries for course, state, source, status, pages, conversion values. | Add indexes on filter/report columns and replace `SELECT *` with an explicit column map once schema is stable. Cache report widgets separately. | Medium: admin-only but grows with lead volume. | Deferred |
| `admin/seo_leads.php` | Source/filter queries may scan as lead volume grows. | `DISTINCT course`, `DISTINCT state`, `DISTINCT source`, and filtered `WHERE` clauses. | Confirm indexes for `created_at`, `source`, `course`, `state`, `mobile`, `status`, `is_possible_duplicate`, `duplicate_of_lead_id`. | Low/Medium: additive indexes need migration review. | Deferred |
| Homepage hero | The previous hero relied on a smaller glass-card composition and later CSS overrides could shrink or destabilize the refreshed layout. | CSS cascade contained older `.gov-hero-title`, `.gov-hero-card`, and mobile hero rules after the initial refresh block. | Added final hero guard and mobile text constraints. | Low: CSS-only. | Fixed |
| Static course heroes | Long mobile course titles could clip at 360-390px. | Headless Chrome screenshots showed BEMS title overflow. | Added shared mobile wrapping and conservative title sizing in `include/course-hero.php` and `css/gov-theme.css`. | Low: visual-only, SEO content unchanged. | Fixed |

## Low

| File/page | Exact problem | Evidence | Recommended fix | Risk | Fixed now? |
| --- | --- | --- | --- | --- | --- |
| Admin layout | Admin layout loads Bootstrap and Font Awesome from CDN. | `admin/seo/includes/layout_top.php` includes external CDN CSS/JS. | Bundle local admin assets for production reliability and remove render-blocking external dependency. | Low: admin-only; asset pipeline needed. | Deferred |
| SEO lead handler | SEO landing-page leads are central table rows but do not receive central `reference_no`. | `include/lead_capture.php` inserts into `seo_leads` directly. | Migrate SEO handler to `central_lead_capture()` or generate references after insert. | Medium: must preserve SEO form behavior. | Deferred |
| Breadcrumb markup | Static course pages had page-specific breadcrumb placement after hero. | BEMS and related course pages had breadcrumb below hero before this pass. | Moved breadcrumb before hero in representative static pages. | Low: markup order only. | Fixed |
| Homepage hero visual quality | Prior composition had weaker institutional hierarchy than ECCE reference. | Local visual comparison requested; IRME hero used a smaller text/card treatment. | Implemented premium full-bleed institutional hero with CTAs, course chips, and trust strip using existing local poster/video assets. | Low: content and SEO intent preserved. | Fixed |

## CLS And Asset Notes

- Homepage hero uses an eager poster image with `width`, `height`, `fetchpriority="high"`, and lazy video loading via `data-src-*`, which is good for LCP stability.
- Course hero and telemedicine hero images were visually checked at desktop and mobile widths. No speculative image compression changes were made.
- `body` already has `overflow-x:hidden`; mobile hero/course text now has extra wrapping guards.

## Responsive Evidence

Headless Chrome screenshots were saved under:

`deployment/qa/ux-audit-20260614/`

Widths captured: 1920, 1366, 1024, 768, 430, 390, 360 for homepage, BEMS, Telemedicine, Enquiry, WhatsApp pre-form, and unauthenticated admin routes. Additional mobile rechecks were captured after CSS fixes.

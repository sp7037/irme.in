# Final Homepage Change Report - 2026-06-15

Local target: `http://localhost/irme.in/`

## Files Updated

- `include/about-section.php`
- `include/home-popular-courses-2026.php`
- `include/telemedicine-section.php`
- `include/approvals-affiliations.php`
- `include/header.php`
- `include/footer.php`
- `include/foot.php`
- `include/irme_courses_catalog.php`
- `include/irme_course_faq_block.php`
- `include/cms_ed_book_seo_cta.php`
- `include/seo_conversion_blocks.php`
- `css/gov-theme.css`

Backups were created in `deployment/backups/homepage_final_20260615_063604/` before shared/homepage edits.

## UX Changes

- Rebuilt the "Most Popular Medical Courses" list as full-card links with inline SVG icons, stable dimensions, metadata, categories and visible focus states.
- Renamed admission hubs to "Community & Allied Health Admission Hubs - 2026" and removed the inaccurate pharmacy category from the homepage hub label.
- Added a dedicated IRME Telemedicine Portal CTA with the local `images/logos/IRME_Telemedicine_Logo.webp` asset and the external portal link `https://telemedicine.irme.in/`.
- Removed dead social `href="#"` footer links; unverified social profile links now route to contact instead of placeholder anchors.
- Fixed mobile header wrapping and topbar overflow found during screenshot QA.

## Verification Summary

- PHP lint: passed for all touched public PHP files plus `center.php` and `pay.php`.
- Local link checks: homepage, all popular course links, focused admission hubs and contact page returned HTTP 200.
- Central lead smoke tests: passed direct helper, duplicate cases, phase-next attribution/bypass guard and public inquiry forms.
- Cleanup: strict test leads removed; `seo_leads` returned to baseline `79`.
- Center guard: `center.id` remains `PRIMARY KEY AUTO_INCREMENT`; zero-id and zero-related-center checks remain `0`.
- Accessibility probe: 19 rendered images, 0 missing `alt` attributes.
- Performance/package probe: one external script remains, Bootstrap 5 bundle from jsDelivr. A matching public local Bootstrap 5 bundle was not present, so it was left in place to avoid breaking `data-bs-*` navigation behavior.

## Screenshots

- `deployment/qa/homepage-final-20260615/homepage-mobile-390.png`
- `deployment/qa/homepage-final-20260615/homepage-tablet-768.png`
- `deployment/qa/homepage-final-20260615/homepage-desktop-1366.png`

## Readiness Decision

Local packaging is ready for a controlled production upload of the listed files, subject to the existing production backup and database precheck plan. No production deployment, cPanel access, production credential use, or real Razorpay payment was performed.

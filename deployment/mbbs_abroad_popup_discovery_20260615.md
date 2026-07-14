# MBBS Abroad Popup Discovery - 2026-06-15

## Shared Layouts Found
- Public pages generally include `include/head.php`, `include/header.php`, `include/footer.php`, and/or `include/foot.php`.
- `include/foot.php` is the safest global end-of-body JavaScript include for pages that use the modern common layout.
- `include/footer.php` is shared by homepage, course pages, and dynamic SEO pages; it also renders existing SEO WhatsApp floating CTA when enabled.

## Dynamic SEO Templates Found
- Dynamic database SEO pages are routed through `seo_dispatcher.php`.
- `seo_dispatcher.php` resolves SEO data using `include/seo_router.php`, renders conversion blocks from `include/seo_conversion_blocks.php`, then includes `include/footer.php` and `include/foot.php`.

## Existing Lead Endpoint Found
- Existing SEO callback flow posts to `lead-capture.php`, which calls `include/lead_capture.php`.
- Existing WhatsApp pre-form flow posts through `whatsapp-counselling.php` and calls `central_lead_capture()`.
- Approved central lead service is `include/central_lead_capture.php`.

## Lead Table And Relevant Fields Found
- Existing central lead table: `seo_leads`.
- Core fields used by central capture: `name`, `mobile`, `source`, `course`, `state`, `city`, `page_url`.
- Optional mapped fields when present: `qualification`, `notes`, `inquiry_message`, `referrer_url`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`, `form_context`, `cta_location`, `consent`, `ip_address`, `user_agent`, `reference_no`, duplicate flags.

## Existing Safety Controls Found
- CSRF patterns exist in `lead_capture.php`, `whatsapp-counselling.php`, and admin lead pages.
- `central_lead_capture.php` validates name/mobile, uses prepared statements, generates references, flags possible duplicates, and uses a 10-minute exact repeat guard.
- Central capture does not create a second table.

## Existing CSS/JS Frameworks
- Bootstrap 5 is loaded through `include/head.php` / `include/foot.php` on modern pages.
- Existing pages also use custom CSS and some jQuery; the popup can use vanilla JavaScript only.

## Proposed Files To Modify Or Create
- Modify `include/foot.php` to render the reusable popup include globally.
- Create `include/mbbs_abroad_popup.php` for markup, CSS, CSRF token, exclusions, and lightweight JavaScript.
- Create `mbbs-abroad-popup-lead.php` as the AJAX endpoint that calls `central_lead_capture()`.

## Compatibility Risks
- Some older static course pages include their own scripts and may not include `include/foot.php`; the global popup will appear on pages using the common modern footer/foot stack.
- The central lead feature flag is local-enabled and production-disabled unless the environment explicitly enables it, matching existing central lead architecture.
- No database migration appears necessary for this popup because `central_lead_capture()` gracefully maps to existing columns.

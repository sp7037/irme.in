# IRME.in SEO strengthening — audit report (local-first)

**Date:** 2026-04-05  
**Site:** https://irme.in  
**Scope:** Dynamic SEO engine (`seo_dispatcher.php`, `include/seo_*.php`), `course_state_pages`, `seo_courses`, city query URLs.

---

## Phase 1 — Page categories (architecture)

| Category | How it is served | Primary data |
|----------|------------------|--------------|
| **A — Core course pages** | `/courses/{slug}` → `seo_courses` | `default_title_tpl`, `default_meta_description_tpl`, `default_h1_tpl`, `course_name` |
| **B — Course × state** | `/{state}/{course}-admission` → `course_state_pages` | `title`, `meta_description`, `h1`, `content_html`, `faq_json` |
| **B — Course × city** | Same path + `?city={city-slug}` → city resolver | Overrides when no city-specific DB row; see below |
| **State pages** | `/{state}` → `seo_states` | Fallbacks in `seo_location_seo_fallbacks()` |

**GSC “low CTR / 0-click”** rows are not in the repo; treat **published** `course_state_pages` and main `seo_courses` rows as the batch to improve first, then refine using Search Console after deploy.

---

## Phase 2–5 — What changed in code (Part A)

### 1. `include/seo_course_state_templates.php`

- **Titles:** `{Course} Admission 2026 in {State} | Fees, Eligibility, Scope | IRME` (with shorter fallback + `seo_trunc_title()`).
- **H1:** `{Course} Admission 2026 in {State}`.
- **Meta:** CTR-oriented copy with “Explore … admission 2026 …” pattern; `seo_trunc_meta()` at 160 chars.
- **FAQ JSON:** Five questions: what the course is, eligibility (state + year), duration/structure, career scope, IRME guidance — aligned with snippet-friendly intents.
- **Main course helpers:** `seo_course_main_page_title()`, `_meta()`, `_h1()` for empty `/courses/{slug}` fields.
- **City helpers:** `seo_city_course_page_*()` for course + `?city=` URLs when the city row does not carry bespoke SEO.
- **Content HTML:** Introduction mentions admission **2026** explicitly.

### 2. `include/seo_helpers.php`

- **`seo_resolve_row_to_view`:** `default_title_tpl` included in the title field chain; **service** pages get main-course fallbacks when title / meta / h1 are still empty.
- **`seo_build_city_resolved_seo`:** If the city row has **no** city-specific SEO but a **course** slug exists, **title / meta / h1 / intro** are generated from city templates (fixes state-level title bleeding into city SERPs).
- **Robots:** Relaxed incorrect blanket `noindex` for course+city pages that used `course_state` as source without a filled `seo_cities` SEO row. Indexing still blocked for: unpublished source, generic state+city without course, hardcoded fallback block, or thin content (`seo_city_has_minimum_content_signal`).

### 3. `include/seo_render.php`

- State **fallback** titles/meta include **2026** where applicable.
- Internal link anchor text: clearer “admission in {city}” and “— course overview” for parent links.

**Canonical / routing:** Unchanged logic paths; only copy and related-links labels.

---

## Part B — SQL files (review before live)

| File | Purpose |
|------|---------|
| `01_course_state_pages_title_meta_h1.sql` | Bulk `UPDATE` for `course_state_pages` title, meta, h1 from joined `seo_courses` + `seo_states` |
| `02_seo_courses_default_templates.sql` | Bulk `UPDATE` for `seo_courses` default_*_tpl fields |
| `03_faq_json_course_state_notes.sql` | No bulk FAQ (JSON risk); notes + safe alternatives |

**Order:** Run `01`, then `02` (or limit scope with `WHERE` on `course_slug` as commented in files).

**FAQ refresh:** Prefer deploying PHP template changes, then thin-row enrichment via `tools/seo_phase4_seed.php` (local) or admin edits for priority URLs.

---

## Phase 6 — Ten long-tail opportunities (recommendation only)

| # | Intent (example) | Suggested implementation |
|---|------------------|---------------------------|
| 1 | how to become an EMT in India | **Section** on main EMT course page + FAQ |
| 2 | BNYS course eligibility | **FAQ** on BNYS hub + course-state pages |
| 3 | CMS ED course details | **Main course page** section + internal links |
| 4 | paramedical courses after 12th | **Static hub** or expand `paramedical` course content |
| 5 | telemedicine course in India | **Telemedicine** program page + FAQ |
| 6 | career scope after BNYS | **FAQ + H2** on BNYS hub (avoid duplicating across all states) |
| 7 | emergency medical technician course details | **EMT** main page structured sections |
| 8 | rural / primary healthcare education | **Homepage or About** short section + one pillar link |
| 9 | integrative medicine education | **BNYS / relevant course** intro paragraph only if on-brand |
| 10 | course comparison (e.g. BPT vs DPT) | **New static comparison** page only if you can keep it unique |

---

## Phase 7 — 0-click page logic (checklist)

For URLs with impressions but no clicks, verify: title uniqueness vs siblings, meta “why click”, H1 match to query, first paragraph intent, FAQ coverage, internal links from hub/state/city blocks, and thin-content `noindex` rules for city URLs.

---

## Sample before / after (from templates + SQL shape)

### Main course page (`/courses/bnys` — illustrative)

| | Before (typical stub) | After |
|---|------------------------|-------|
| Title | BNYS … or generic | BNYS Admission 2026 \| Fees, Eligibility, Career Scope \| IRME |
| Meta | Short / empty | Explore BNYS admission 2026, fees, eligibility… (truncated to 160) |

### Course × state (`/karnataka/bnys-admission`)

| | Before | After |
|---|--------|-------|
| Title | … Admission in Karnataka \| Eligibility… | … Admission 2026 in Karnataka \| Fees, Eligibility, Scope \| IRME |
| H1 | … Admission in Karnataka | … Admission 2026 in Karnataka |

### Course × city (`…?city=bangalore`)

| | Before | After |
|---|--------|-------|
| Issue | Often inherited **state** title | **City** title: … Admission 2026 in Bangalore \| Fees, Eligibility \| IRME |
| Robots | Often **noindex** without city row | **Index** when content strong + not generic fallback |

---

## Part C — cPanel deployment

1. **Backup** live DB and `include/` (or full site zip).
2. Upload changed PHP files preserving paths:
   - `include/seo_course_state_templates.php`
   - `include/seo_helpers.php`
   - `include/seo_render.php`
3. **Do not** upload `database/seo_updates/*.sql` as public web files; run SQL only in phpMyAdmin.
4. Run SQL in order: `01` → `02` (after review; use optional `course_slug` filters).
5. **Verify:** sample course URL, course-state URL, course-state-city URL with `?city=`; view source for `<title>`, meta description, `FAQPage` JSON-LD; check `meta robots`.

---

## Risks & manual review

- **Bulk SQL** overwrites customized titles/metas; use optional `WHERE` filters.
- **Long `course_name`** values may need manual title shortening.
- **City pages:** indexing still blocked if content is thin or source is not publishable.
- **No destructive** `DELETE` or `DROP` in provided scripts.

---

## Confirmation

- No silent live DB changes were made from this environment; only **local code** and **reviewable SQL files** under `database/seo_updates/`.

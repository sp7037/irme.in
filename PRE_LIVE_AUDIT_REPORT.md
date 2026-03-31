# IRME.IN – Pre-Live Audit Report
## Config Compatibility, SEO & Speed Analysis

**Date:** February 8, 2026  
**Scope:** Frontend pages only (excluding admin/, students/ subfolders)  
**Purpose:** Ensure config works on both local and live, and identify SEO/speed improvements before going live.

---

## PART 1: CONFIG FILES – LOCAL vs LIVE COMPATIBILITY

### Summary: ✅ **CONFIGS ARE DUAL-ENVIRONMENT READY**

All main config files detect environment via `HTTP_HOST` and switch between local (XAMPP) and live (cPanel) settings automatically.

### 1.1 Main Site Config (`include/config.php`)

| Aspect | Local | Live | Status |
|--------|-------|------|--------|
| Detection | `localhost` or `127.0.0.1` | Any other host | ✅ Auto |
| DB Host | `127.0.0.1:3310` | `localhost` | ✅ |
| DB User | `root` | `irmein_user` | ✅ |
| DB Pass | (empty) | `Irmein@321` | ✅ |
| DB Name | `irme_web` | `irmein_web` | ✅ |
| Gzip | Enabled if available | Same | ✅ |
| Razorpay/PhonePe | Same live keys | Same | ⚠️ Use test keys locally for payment testing |

**Verdict:** Works on both environments. For local payment testing, consider separate Razorpay/PhonePe test credentials.

---

### 1.2 Shop Config (`shop/config.php`)

- Loads main `include/config.php`
- Sets `$BASE_URL` = `/irme.in` (local) or `` (live)
- Sets `$SHOP_BASE` = `/irme.in/shop` or `/shop`

**Verdict:** ✅ Dual-environment ready.

---

### 1.3 Admin Config (`admin/include/config.php`)

- Same detection and DB switching as main config
- Sets `$admin_base` = `/irme.in/admin` or `/admin`

**Verdict:** ✅ Dual-environment ready.

---

### 1.4 Other Configs

| File | Local/Live Switch | Verdict |
|------|-------------------|---------|
| `admin/marksheets/include/config.php` | Yes (localhost/127.0.0.1) | ✅ |
| `students/include/config.php` | Yes | ✅ |

---

### 1.5 Header/Footer Base URL

- `include/header.php`, `include/footer.php`, `include/head.php` all set `$BASE_URL` if not already set
- Links use `<?= $BASE_URL ?>/path` pattern

**Verdict:** ✅ Links will work on both local and live.

---

### 1.6 Config Recommendations

1. **Environment variables (optional)**  
   For better security, move DB credentials to a `.env` or `config.local.php` outside the web root and load them per environment. Current approach is fine for typical shared hosting.

2. **Payment keys**  
   Use Razorpay/PhonePe test keys for local; keep live keys only for production config.

3. **No changes required**  
   Current setup should work on live without code changes.

---

## PART 2: SEO AUDIT – FRONTEND PAGES

### 2.1 Pages Audited

| Page | Uses head.php | Custom Title | Custom Description | Custom Keywords |
|------|---------------|--------------|--------------------|-----------------|
| index.php | ✅ | ✅ | ✅ | ✅ |
| about.php | ✅ | ✅ | ✅ | ❌ (default) |
| contact.php | ✅ | ❌ | ❌ | ❌ |
| courses.php | ✅ | ✅ | ✅ | ✅ |
| cms_ed.php | ✅ | ✅ | ✅ | ✅ |
| dnys.php | ✅ | ✅ | ✅ | ✅ |
| bams.php | ✅ | ✅ | ✅ | ✅ |
| bems.php | ✅ | ✅ | ✅ | ✅ |
| bnys.php | ✅ | ✅ | ✅ | ✅ |
| bpt.php | ✅ | ✅ | ✅ | ✅ |
| emt.php | ✅ | ✅ | ✅ | ✅ |
| first-aid.php | ✅ | ✅ | ✅ | ✅ |
| cupping_therapy.php | ✅ | ✅ | ✅ | ✅ |
| telemedicine.php | ✅ | ✅ | ✅ | ✅ |
| telemedicine_course.php | ✅ | ✅ | ❌ | ❌ |
| telemedicine_center.php | ✅ | ✅ | ✅ | ❌ |
| approvals.php | ✅ | ✅ | ✅ | ✅ |
| admissions.php | ✅ | ✅ | ✅ | ✅ |
| enquiry.php | ✅ | ✅ | ✅ | ❌ |
| apply_now.php | ✅ | ✅ | ✅ | ❌ |
| apply_now_tcertificate.php | ✅ | ✅ | ✅ | ❌ |
| reviews.php | ✅ | ✅ | ✅ | ✅ |
| news-and-gallery.php | ✅ | ✅ | ✅ | ❌ |
| knowledgebase.php | ✅ | ✅ | ✅ | ✅ |
| shop/index.php | ✅ | ✅ | ✅ | ❌ |
| shop/checkout.php | ✅ | ✅ | ❌ | ❌ |
| shop/thank-you.php | ✅ | ✅ | ❌ | ❌ |
| verify_student.php | ❌ | Basic only | ❌ | ❌ |
| students.php | ❌ | ❌ | ❌ | ❌ |
| Privacy_Policy.html | ❌ | ❌ | ❌ | ❌ |
| terms_conditions.html | ❌ | ❌ | ❌ | ❌ |
| refund_policy.html | ❌ | ❌ | ❌ | ❌ |

---

### 2.2 SEO Strengths (Already in Place)

1. **Core meta tags**  
   - `head.php` outputs: `<title>`, `<meta name="description">`, `<meta name="keywords">`, `<link rel="canonical">`
2. **Canonical URLs**  
   - Generated from current request: `$scheme . '://' . $host . strtok($_SERVER["REQUEST_URI"], '?')`
3. **Sitemap**  
   - `sitemap.xml` lists main pages with priorities and changefreq
4. **robots.txt**  
   - Disallows `/admin/`, references sitemap
5. **Semantic HTML**  
   - Breadcrumbs, headings, `aria-label` used where applicable
6. **Schema**  
   - JSON-LD present on at least one page (mbbs_abroad)

---

### 2.3 SEO Gaps

| Issue | Pages Affected | Impact |
|-------|----------------|--------|
| Missing Open Graph tags | All | Poor social sharing previews |
| Missing Twitter Card tags | All | Poor Twitter sharing |
| contact.php uses default meta | contact.php | Generic title/description |
| No `pageKeywords` on several pages | 6+ pages | Less targeted search signals |
| Standalone HTML (no meta) | Privacy, Terms, Refund | Weak SEO and branding |
| verify_student.php not using head.php | verify_student | No canonical, generic meta |
| students.php custom layout | students.php | No unified meta/head |
| No Organization schema | Site-wide | Less rich results in search |
| No Course schema | Course pages | Missing course-specific rich results |

---

### 2.4 SEO Improvement Strategy (No Changes Yet)

1. **Add Open Graph and Twitter Card meta in `head.php`**
   - `og:title`, `og:description`, `og:url`, `og:image`, `og:type`, `og:site_name`
   - `twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`

2. **Improve pages with default meta**
   - contact.php: Custom title and description
   - shop/checkout.php, shop/thank-you.php: Custom descriptions
   - telemedicine_course.php, telemedicine_center.php: Add keywords

3. **Add `pageKeywords` where missing**
   - apply_now, enquiry, news-and-gallery, shop index, etc.

4. **Improve standalone pages**
   - Privacy, Terms, Refund: Use common header/head/footer with proper meta
   - Or at minimum: add `<title>`, meta description, canonical in each file

5. **Integrate verify_student.php and students.php**
   - Include `head.php` (and header/footer) so they share meta and structure

6. **Add JSON-LD schema**
   - Organization (site-wide)
   - EducationalOrganization
   - Course (on course pages)
   - BreadcrumbList where appropriate

7. **Breadcrumb links**
   - Ensure all use `$BASE_URL` (e.g. contact.php breadcrumb `index.php` → `<?= $BASE_URL ?>/index.php`)

---

## PART 3: SPEED OPTIMIZATION AUDIT

### 3.1 Current Setup

| Element | Status |
|---------|--------|
| Gzip (ob_gzhandler) | ✅ In config.php |
| mod_deflate (.htaccess) | ✅ |
| Browser caching (.htaccess) | ✅ CSS/JS/images 1 month, HTML 1 hour |
| Preconnect (head.php) | ✅ cdn.jsdelivr.net, cdnjs.cloudflare.com |
| Bootstrap (defer) | ✅ In foot.php |
| Video preload | `preload="metadata"` |
| Hero video fallback | 1.2s timeout, poster fallback |
| Critical CSS order | Bootstrap → site CSS → gov-theme |

---

### 3.2 Speed Concerns

| Issue | Location | Impact |
|--------|----------|--------|
| index.php disables cache | index.php lines 5–7 | Live pages revalidated every time, slower loads |
| Multiple CSS files | head.php (5 CSS) | More requests; no combined/minified CSS |
| No `loading="lazy"` policy | Various | Some below-fold images not lazy-loaded |
| Hero video autoplay | hero.php | Can delay LCP on slow connections |
| No resource hints for Font Awesome | head.php | Extra DNS/TLS for cdnjs |
| ETag removed in .htaccess | .htaccess | Reduces flexibility; may conflict with config.php ETag |
| config.php sets Cache-Control 1h | config.php | Overridden by index.php no-cache |

---

### 3.3 Asset Overview

**CSS (5 files):**
- default.css, navigation.css, style.css, responsive.css, gov-theme.css

**External:**
- Bootstrap 5.3.3 (cdn.jsdelivr.net)
- Font Awesome 6.5.0 (cdnjs.cloudflare.com)

**Scripts (foot.php):**
- Bootstrap bundle (defer)

**optimizations.css**
- Present and used in some pages (per OPTIMIZATION_REPORT.md)

---

### 3.4 Speed Improvement Strategy (No Changes Yet)

1. **index.php cache**
   - Remove or conditionally apply `no-store, no-cache` for production.
   - Keep no-cache only for local/dev.

2. **CSS**
   - Option A: Combine and minify into 1–2 files.
   - Option B: Add `media="print" onload="this.media='all'"` for non-critical CSS.
   - Inline critical above-the-fold CSS if needed.

3. **Images**
   - Use `loading="lazy"` for below-fold images site-wide.
   - Prefer WebP with JPEG/PNG fallback where possible.
   - Add `width` and `height` to avoid layout shift.

4. **Video**
   - Use `preload="metadata"` (already done) or `preload="none"` on slow networks.
   - Ensure poster image is optimized.

5. **Resource hints**
   - Add `dns-prefetch` or `preconnect` for Font Awesome CDN if not already present.

6. **Caching consistency**
   - Align config.php headers with .htaccess and index.php.
   - Avoid conflicting Cache-Control / ETag rules.

7. **Third-party scripts**
   - Load analytics/chat scripts asynchronously or deferred.
   - Avoid blocking main thread.

---

## PART 4: SUMMARY & PRIORITY ACTIONS

### Config (Part 1)

- **Verdict:** ✅ Configs are ready for both local and live.
- **Optional:** Use test payment keys locally and/or move secrets to `.env`.

---

### SEO (Part 2)

**Current state:** ~70%  
- Meta and canonical in place.
- Missing: OG/Twitter, some page-specific meta, schema, and integration of standalone/utility pages.

**Suggested priorities:**
1. Add OG and Twitter meta (high impact, low effort).
2. Add custom meta for contact, shop checkout, shop thank-you.
3. Add Organization and Course JSON-LD schema.
4. Improve standalone HTML pages (meta, structure).
5. Integrate verify_student and students pages with shared head/header/footer.

---

### Speed (Part 3)

**Current state:** ~75%  
- Compression, caching, preconnect, defer in place.
- Issues: index.php no-cache, multiple CSS files, image and video tuning.

**Suggested priorities:**
1. Remove or restrict no-cache on index.php for production.
2. Lazy-load below-fold images.
3. Combine/minify CSS where practical.
4. Resolve caching conflicts between PHP and .htaccess.

---

## PART 5: FILES TO REVIEW (When Implementing)

| Category | Files |
|----------|-------|
| Config | `include/config.php`, `shop/config.php`, `admin/include/config.php` |
| SEO head | `include/head.php` |
| SEO/meta | `contact.php`, `verify_student.php`, `students.php` |
| Caching | `index.php`, `include/config.php`, `.htaccess` |
| CSS | `include/head.php`, `css/*.css` |
| Images | Course pages, hero, shop, about, news |
| Schema | `include/head.php`, course pages, `include/mbbs_abroad.php` |
| Standalone | `Privacy_Policy.html`, `terms_conditions.html`, `refund_policy.html` |

---

**Report End**

*No code changes were made. This document is for planning and implementation reference.*

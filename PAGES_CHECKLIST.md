# Pages Requiring Optimization - Deployment Checklist

## Pages to Update

### High Priority (Important for visitors)

- [ ] **about.php** - About the institute
- [ ] **contact.php** - Contact form page
- [ ] **recognition.php** - Recognition/approvals page

### Medium Priority (Course-related)

- [ ] **students.php** - Student portal/form
- [ ] **enquirey.php** (enquiry.php?) - Inquiry form
- [ ] **pay.php** - Payment page
- [ ] **spay.php** - Student payment page

### Lower Priority (Verification/Success pages)

- [ ] **verify.php** - Verification page
- [ ] **success.php** - Success page
- [ ] **failure.php** - Failure page
- [ ] **thanku.php** - Thank you page
- [ ] **enqthanku.php** - Inquiry thank you page
- [ ] **stusuccess.php** - Student success page
- [ ] **sverify.php** - Student verify page

## Template to Apply Changes

### Step 1: Find the <head> section

```html
<!doctype html>
<html lang="en">
<head>
   <!-- FIND THIS SECTION -->
```

### Step 2: Update meta tags

Replace/Add:
```html
<meta name="description" content="[PAGE-SPECIFIC DESCRIPTION]">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<link rel="canonical" href="https://irme.in/[page-name].php">

<!-- Preconnect to external domains -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://embed.tawk.to">
<link rel="dns-prefetch" href="https://maps.googleapis.com">
```

### Step 3: Reorder CSS (Copy this exact order)

```html
<!--====== Critical CSS - Load First ======-->
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/default.css">

<!--====== Non-Critical CSS ======-->
<link rel="stylesheet" href="css/slick.css">
<link rel="stylesheet" href="css/animate.css">
<link rel="stylesheet" href="css/nice-select.css">
<link rel="stylesheet" href="css/jquery.nice-number.min.css">
<link rel="stylesheet" href="css/magnific-popup.css">
<link rel="stylesheet" href="css/font-awesome.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/responsive.css">

<!--====== Performance & Mobile Optimizations ======-->
<link rel="stylesheet" href="css/optimizations.css">
```

### Step 4: Update scripts (Add "defer" attribute)

Find all script tags at the bottom and add `defer`:

```html
<!-- BEFORE -->
<script src="js/bootstrap.min.js"></script>
<script src="js/slick.min.js"></script>

<!-- AFTER -->
<script src="js/bootstrap.min.js" defer></script>
<script src="js/slick.min.js" defer></script>
```

### Step 5: Fix Google Maps (If present)

```html
<!-- BEFORE -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC3Ip9iVC0nIxC6V14CKLQ1HZNF_65qEQ"></script>

<!-- AFTER -->
<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC3Ip9iVC0nIxC6V14CKLQ1HZNF_65qEQ"></script>
```

### Step 6: Fix YouTube embeds (If present)

```html
<!-- BEFORE -->
<iframe width="150" height="280" src="https://www.youtube.com/embed/..."></iframe>

<!-- AFTER -->
<div class="video-container" style="position: relative; width: 100%; padding-bottom: 56.25%; height: 0; overflow: hidden;">
    <iframe loading="lazy" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
        src="https://www.youtube.com/embed/..."
        frameborder="0"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        allowfullscreen>
    </iframe>
</div>
```

## Page-Specific Description Updates

### about.php
```
<meta name="description" content="Learn about Institute of Rural Medical Education. Discover our mission, values, team, and commitment to providing quality primary health care education in rural India.">
```

### contact.php
```
<meta name="description" content="Contact Institute of Rural Medical Education (IRME). Get in touch with us for inquiries about our medical courses. Call +91 88602 28211 or visit us in Saharanpur, Deoband.">
```

### recognition.php
```
<meta name="description" content="IRME Recognition & Approvals. IRME courses are recognized by WHO, IRMA, UGC, NSDC, and approved by the Supreme Court of India for medical practice.">
```

### students.php
```
<meta name="description" content="Student Portal - Institute of Rural Medical Education. Login to access your courses, materials, exams, and performance tracking. Apply now for medical courses.">
```

### enquirey.php
```
<meta name="description" content="Inquiry Form - Get information about CMS ED, BAMS, DNYS, and other medical courses at IRME. Fill out our inquiry form and we'll contact you within 24 hours.">
```

### pay.php
```
<meta name="description" content="Payment Page - Institute of Rural Medical Education. Secure payment for course fees, admissions, and other services. Multiple payment options available.">
```

## Batch Update Script (Optional)

### For Windows PowerShell:

```powershell
# Update CSS loading in a file
$files = @(
    "about.php",
    "contact.php",
    "recognition.php",
    "students.php"
)

foreach ($file in $files) {
    Write-Host "Checking $file..."
    # Manually check each file for CSS order
}
```

### For Bash (If using Linux/Mac):

```bash
#!/bin/bash
# Check if optimizations.css is included in each page

pages=(
    "about.php"
    "contact.php"
    "recognition.php"
    "students.php"
)

for page in "${pages[@]}"; do
    if ! grep -q "optimizations.css" "$page"; then
        echo "WARNING: $page missing optimizations.css"
    else
        echo "✓ $page has optimizations.css"
    fi
done
```

## Progress Tracking

### Done (✓):
- [x] index.php - Optimized
- [x] courses.php - Optimized
- [x] css/optimizations.css - Created
- [x] OPTIMIZATION_REPORT.md - Created
- [x] QUICK_REFERENCE.md - Created

### To Do:
- [ ] about.php - Apply template
- [ ] contact.php - Apply template
- [ ] recognition.php - Apply template
- [ ] students.php - Apply template
- [ ] enquirey.php - Apply template
- [ ] pay.php - Apply template
- [ ] spay.php - Apply template
- [ ] verify.php - Apply template
- [ ] success.php - Apply template
- [ ] failure.php - Apply template

### Testing After Each Update:
- [ ] Test on mobile (375px)
- [ ] Test on tablet (768px)
- [ ] Run PageSpeed check
- [ ] Verify all links work
- [ ] Check console for errors (F12)

## Quick Estimate

**Time per page:** 10-15 minutes
**Total pages:** ~10-12 pages
**Total time:** 2-3 hours for all pages
**Best approach:** Do high-priority pages first

## Verification Checklist

After updating each page:

```
For EACH page updated:
- [ ] CSS loads in correct order
- [ ] optimizations.css included
- [ ] Meta description updated
- [ ] Canonical URL uses HTTPS
- [ ] Scripts have defer attribute
- [ ] Google Maps has async defer (if present)
- [ ] YouTube embeds are responsive (if present)
- [ ] Test on mobile view (F12)
- [ ] Run PageSpeed audit
```

## Support While Updating

### If CSS looks broken:
1. Check CSS loading order
2. Verify bootstrap.min.css loads first
3. Check optimizations.css loads last
4. Clear cache (Ctrl+F5)

### If scripts don't work:
1. Check jQuery loads before other scripts
2. Verify jQuery doesn't have defer
3. Check browser console for errors (F12)
4. Check file paths are correct

### If layout is wrong:
1. Make sure optimizations.css is included
2. Check media queries are applied
3. Test at exact breakpoints (375px, 768px)
4. Clear cache and refresh

## Files Reference

**Location:** d:\xampp\htdocs\irme.in\

### Already Updated:
```
✓ index.php
✓ courses.php
✓ css/optimizations.css (NEW)
```

### Documentation Files (For Reference):
```
✓ OPTIMIZATION_REPORT.md (Detailed report)
✓ QUICK_REFERENCE.md (Quick guide)
✓ PAGES_CHECKLIST.md (This file)
```

### Still Need Updating:
```
about.php
contact.php
recognition.php
students.php
enquirey.php
pay.php
spay.php
verify.php
success.php
failure.php
thanku.php
enqthanku.php
stusuccess.php
sverify.php
version.php
```

## Next Steps

1. **Immediate:** Deploy current changes (index.php, courses.php)
2. **This Week:** Update high-priority pages
3. **Next Week:** Update remaining pages
4. **Ongoing:** Monitor performance metrics

---

**Total Optimization Time Estimate:** 3-4 hours for complete site
**Expected Performance Gain:** 20-30% faster page load
**Mobile Experience:** 95%+ compatibility with all devices

Good luck with the updates!

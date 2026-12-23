<?php
/**
 * Non-render-blocking stylesheet loader + critical CSS for public site head.
 */
if (!defined('IRME_CSS_VER')) {
    define('IRME_CSS_VER', '52');
}

if (!function_exists('irme_async_stylesheet')) {
    /**
     * Load a stylesheet without blocking first paint (preload → stylesheet on load).
     */
    function irme_async_stylesheet(string $href): void
    {
        $h = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
        echo '<link rel="preload" href="' . $h . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">' . "\n";
        echo '<noscript><link rel="stylesheet" href="' . $h . '"></noscript>' . "\n";
    }
}

if (!function_exists('irme_print_critical_above_fold_css')) {
    /**
     * Minimal CSS for header + hero first screen (until full CSS + gov-theme apply).
     */
    function irme_print_critical_above_fold_css(): void
    {
        echo '<style id="irme-critical-css">';
        // phpcs:ignore Generic.Files.LineLength.TooLong -- compact critical CSS
        echo <<<'CSS'
:root{--gov-red:#d9480f;--gov-blue:#003050;--gov-black:#021c2e;--gov-gold:#f15a22;--gov-soft:#f4f7fa}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0}
body.gov-body{background:#fff;color:#111;overflow-x:hidden;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
.gov-topbar{background:var(--gov-black);color:#fff;border-bottom:2px solid var(--gov-gold)}
.gov-toplink{color:#fff;text-decoration:none;opacity:.9}
.gov-brandbar{background:#fff;border-bottom:1px solid #e7e7e7}
.gov-logo{height:56px;width:auto;max-width:100%;object-fit:contain}
.gov-logo-lockup{display:none;height:78px;width:auto;max-width:min(460px,48vw)}
.gov-logo-mark{display:block;height:58px;width:58px}
@media (min-width:992px){.gov-logo-lockup{display:block}.gov-logo-mark{display:none}.gov-title-main{display:none}}
.gov-logo-who{height:40px;opacity:.9}
.gov-title-main{font-weight:800;letter-spacing:.5px;color:var(--gov-red);text-transform:uppercase;font-size:16px}
.gov-title-sub{font-size:12px;color:var(--gov-blue);opacity:.9}
.gov-title-trust{font-size:11px;color:#4a5568;font-weight:700}
.container{width:100%;max-width:1140px;margin-left:auto;margin-right:auto;padding-left:12px;padding-right:12px}
.row{--bs-gutter-x:1.5rem;--bs-gutter-y:0;display:flex;flex-wrap:wrap;margin-top:calc(-1 * var(--bs-gutter-y));margin-right:calc(-0.5 * var(--bs-gutter-x));margin-left:calc(-0.5 * var(--bs-gutter-x))}
.row>*{flex-shrink:0;width:100%;max-width:100%;padding-right:calc(var(--bs-gutter-x) * .5);padding-left:calc(var(--bs-gutter-x) * .5);margin-top:var(--bs-gutter-y)}
.row.g-2{--bs-gutter-x:0.5rem;--bs-gutter-y:0.5rem}
.row.g-3{--bs-gutter-x:1rem;--bs-gutter-y:1rem}
.row.g-4{--bs-gutter-x:1.5rem;--bs-gutter-y:1.5rem}
.col-6{flex:0 0 auto;width:50%}
.col-12{flex:0 0 auto;width:100%}
@media (min-width:576px){.col-sm-6{flex:0 0 auto;width:50%}}
@media (min-width:768px){
.col-md-3{flex:0 0 auto;width:25%}
.col-md-4{flex:0 0 auto;width:33.33333333%}
.col-md-6{flex:0 0 auto;width:50%}
.col-md-8{flex:0 0 auto;width:66.66666667%}
}
@media (min-width:992px){
.col-lg-2{flex:0 0 auto;width:16.66666667%}
.col-lg-3{flex:0 0 auto;width:25%}
.col-lg-4{flex:0 0 auto;width:33.33333333%}
.col-lg-5{flex:0 0 auto;width:41.66666667%}
.col-lg-6{flex:0 0 auto;width:50%}
.col-lg-7{flex:0 0 auto;width:58.33333333%}
.col-lg-8{flex:0 0 auto;width:66.66666667%}
}
.d-flex{display:flex!important}
.align-items-center{align-items:center!important}
.justify-content-between{justify-content:space-between!important}
.justify-content-end{justify-content:flex-end!important}
.text-end{text-align:right!important}
.text-center{text-align:center!important}
.gap-2{gap:.5rem!important}
.gap-3{gap:1rem!important}
.py-1{padding-top:.25rem!important;padding-bottom:.25rem!important}
.py-2{padding-top:.5rem!important;padding-bottom:.5rem!important}
.small{font-size:.875em!important}
.d-none{display:none!important}
.order-2{order:2!important}
.order-3{order:3!important}
@media (min-width:768px){
.d-md-inline{display:inline!important}
.order-md-2{order:2!important}
.order-md-3{order:3!important}
}
.section-pad{padding:3rem 0}
.bg-soft{background:var(--gov-soft)}
.cta-gov-section{background:rgba(255,255,255,.92);padding:60px 0}
.gov-navbar{background:linear-gradient(90deg,#003050,#0a4d78);border-top:1px solid rgba(255,255,255,.12);border-bottom:3px solid var(--gov-gold)}
.navbar{position:relative;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;padding:0}
.navbar-nav{display:flex;flex-direction:row;flex-wrap:wrap;justify-content:center;list-style:none;margin:0;padding:0;align-items:center}
.nav-link{display:block;padding:.85rem 1rem;color:#fff!important;font-weight:600;text-decoration:none}
.nav-link.active{background:rgba(255,255,255,.12)}
.gov-nav-apply{background:var(--gov-gold);color:#fff!important;border-radius:8px;font-weight:800!important}
.gov-nav-whatsapp{border:1px solid rgba(255,255,255,.45);background:rgba(255,255,255,.08);border-radius:8px;font-weight:800!important}
.navbar-toggler{background:transparent;border:0;padding:.25rem .5rem}
.gov-nav-mobilebar{display:none}
.gov-nav-mobile-cta{display:none}
@media (max-width:767.98px){
.gov-logo{height:44px}
.gov-title-trust,.gov-title-sub{display:none}
.gov-title-main{font-size:13px;line-height:1.25}
}
@media (max-width:991.98px){
.gov-nav-mobilebar{display:flex;width:100%;align-items:center;justify-content:space-between;gap:.75rem}
.gov-nav-mobile-cta{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:.5rem .95rem;border-radius:8px;background:var(--gov-gold);color:#fff!important;font-weight:800;text-decoration:none}
.gov-navbar .navbar-toggler{border:2px solid rgba(255,255,255,.92)!important;border-radius:8px;background:rgba(0,0,0,.38);padding:.5rem .65rem!important;min-width:44px;min-height:44px;display:inline-flex!important;align-items:center;justify-content:center}
.gov-navbar .navbar-toggler-icon{filter:none!important;background-image:none!important;width:1.35rem;height:2px;background:#fff;border-radius:2px;box-shadow:0 -6px 0 #fff,0 6px 0 #fff;display:inline-block;vertical-align:middle}
.navbar-collapse:not(.show){display:none}
}
@media (min-width:992px){
.navbar-expand-lg .navbar-toggler{display:none!important}
.navbar-expand-lg .navbar-collapse{display:flex!important;flex-basis:auto;justify-content:center}
}
.gov-hero{position:relative;width:100%;height:65vh;max-height:560px;min-height:420px;overflow:hidden;margin:0!important;padding:0!important}
.gov-hero-bg{position:absolute;inset:0;z-index:0}
.gov-hero-lcp{position:absolute;inset:0;z-index:0;width:100%;height:100%;object-fit:cover;object-position:70% 18%;display:block;pointer-events:none}
.gov-hero-video{position:absolute;inset:0;z-index:1;width:100%;height:100%;object-fit:cover;object-position:70% 18%;display:block;filter:brightness(1.18) contrast(1.08) saturate(1.12)}
@media (max-width:991.98px) and (min-width:576px){
.gov-hero-lcp,.gov-hero-video{object-position:70% 18%}
}
.gov-hero-overlay{position:absolute;inset:0;z-index:2;pointer-events:none}
.gov-hero::after{content:"";position:absolute;inset:0;z-index:1;background:linear-gradient(90deg,rgba(5,13,26,.94) 0%,rgba(11,31,58,.82) 42%,rgba(11,31,58,.28) 100%),linear-gradient(0deg,rgba(5,13,26,.55),rgba(5,13,26,.08) 48%,rgba(5,13,26,.28))}
.gov-hero-card{position:absolute;right:5%;top:50%;transform:translateY(-50%);width:min(560px,92%);max-width:560px;background:rgba(7,16,32,.5);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-radius:10px;padding:1.35rem 1.45rem;border:1px solid rgba(255,255,255,.22);box-shadow:0 22px 60px rgba(0,0,0,.32);pointer-events:auto;z-index:3;color:#fff}
.gov-hero-logo{display:flex;justify-content:center;margin-bottom:10px}
.gov-hero-logo img{max-width:120px;height:auto;display:block;filter:drop-shadow(0 2px 6px rgba(0,0,0,.45))}
.gov-hero-kicker{display:inline-block;font-weight:800;letter-spacing:.6px;text-transform:uppercase;font-size:12px;color:rgba(255,255,255,.92);border-left:4px solid var(--gov-gold);padding-left:.75rem;margin-bottom:.75rem}
.gov-hero-title{font-weight:900;line-height:1.1;margin:0 0 .75rem 0;text-shadow:0 10px 30px rgba(0,0,0,.35);font-size:clamp(1.55rem,3.4vw,2.35rem);color:#fff}
.gov-hero-subtitle{font-size:1.05rem;color:rgba(255,255,255,.92);max-width:56ch;margin-bottom:.5rem}
.gov-hero-trust{display:grid;grid-template-columns:1fr;gap:.38rem;margin:.85rem 0 .65rem;color:rgba(255,255,255,.92);font-size:.88rem}
.gov-hero-trust span{position:relative;padding-left:1rem}
.gov-hero-trust span:before{content:"";position:absolute;left:0;top:.58em;width:.4rem;height:.4rem;border-radius:50%;background:var(--gov-gold)}
.gov-hero-programs{display:flex;flex-wrap:wrap;gap:.5rem;margin:.5rem 0}
.gov-hero-programs .tag{display:inline-block;padding:.35rem .65rem;border:1px solid rgba(255,255,255,.35);border-radius:999px;background:rgba(0,0,0,.2);font-size:.85rem;font-weight:700}
.gov-hero-actions{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem}
.gov-btn{display:inline-block;padding:.5rem 1rem;border-radius:8px;font-weight:700;text-decoration:none;font-size:.9rem}
.gov-btn-primary{background:var(--gov-gold);color:#111;border:0}
.gov-btn-outline{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.6)}
.gov-btn-link{background:transparent;color:#fff;border:0;text-decoration:underline}
@media (max-width:991.98px){
.gov-hero{display:flex;flex-direction:column;height:auto;min-height:0;max-height:none}
.gov-hero-bg{position:relative;inset:auto;height:340px}
.gov-hero-lcp,.gov-hero-video{object-position:70% 18%}
.gov-hero::after{inset:0 0 auto 0;height:340px;background:linear-gradient(180deg,rgba(5,13,26,.08),rgba(5,13,26,.28))}
.gov-hero-overlay{position:relative;inset:auto;display:block;background:#0b1f3a}
.gov-hero-card{left:50%;right:auto;top:55%;transform:translate(-50%,-50%);width:94%}
}
@media (max-width:576px){
.gov-hero-bg,.gov-hero::after{height:248px}
.gov-hero-logo img{max-width:96px}
.gov-hero-title{font-size:1.85rem;color:#fff}
}
CSS;
        echo '</style>' . "\n";
    }
}

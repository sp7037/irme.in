<?php
require_once __DIR__ . '/irme_icons.php';
require_once __DIR__ . '/mbbs_abroad_popup.php';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script>
function trackWhatsAppClick(source) {
  if (typeof gtag !== 'undefined') {
    gtag('event', 'whatsapp_click', {
      event_category: 'engagement',
      event_label: source
    });
  }
}
function trackCTA(action) {
  if (typeof gtag !== 'undefined') {
    gtag('event', action, {
      event_category: 'conversion'
    });
  }
}
function trackLeadForm() {
  if (typeof gtag !== 'undefined') {
    gtag('event', 'lead_form_submit', {
      event_category: 'conversion',
      event_label: 'seo_callback_form'
    });
  }
}
</script>

<a href="#top" class="back-to-top" aria-label="Back to top" style="display:none; position:fixed; right:16px; bottom:16px; z-index:999;">
  <span class="btn btn-dark"><?= irme_icon_angle_up() ?></span>
</a>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.querySelector('.back-to-top');
  if (!btn) return;

  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      btn.style.display = (window.scrollY > 300) ? 'block' : 'none';
    });
  }, { passive: true });

  btn.addEventListener('click', function (e) {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
});
</script>
<script>
/* Hero video: homepage-only behavior — .gov-hero absent on other pages (early exit). */
(function () {
  var hero = document.querySelector('.gov-hero');
  if (!hero) return;

  var video = hero.querySelector('.gov-hero-video');
  if (!video) return;

  var webm = video.getAttribute('data-src-webm');
  var mp4 = video.getAttribute('data-src-mp4');
  var poster = video.getAttribute('data-fallback-poster');
  var isMobile = typeof window.matchMedia === 'function' && window.matchMedia('(max-width: 768px)').matches;

  function applyPosterFallback() {
    hero.classList.add('is-fallback');
    var bg = hero.querySelector('.gov-hero-bg');
    if (poster && bg) bg.style.backgroundImage = 'url(' + JSON.stringify(poster) + ')';
  }

  if (isMobile || (!webm && !mp4)) {
    hero.classList.add('gov-hero-poster-only');
    return;
  }

  function attachSourcesAndPlay() {
    try {
      if (video.querySelector('source')) return;

      if (webm) {
        var s1 = document.createElement('source');
        s1.src = webm;
        s1.type = 'video/webm';
        video.appendChild(s1);
      }
      if (mp4) {
        var s2 = document.createElement('source');
        s2.src = mp4;
        s2.type = 'video/mp4';
        video.appendChild(s2);
      }
      video.muted = true;
      video.setAttribute('muted', '');
      video.loop = true;
      video.setAttribute('loop', '');
      video.setAttribute('playsinline', '');
      video.load();

      var p = video.play();
      if (p && typeof p.catch === 'function') {
        p.catch(function () { applyPosterFallback(); });
      }

      video.addEventListener('error', function () { applyPosterFallback(); }, { once: true });
    } catch (e) {
      applyPosterFallback();
    }
  }

  function schedule() {
    if ('requestIdleCallback' in window) {
      window.requestIdleCallback(function () { attachSourcesAndPlay(); }, { timeout: 2800 });
    } else {
      window.setTimeout(attachSourcesAndPlay, 0);
    }
  }

  if (document.readyState === 'complete') {
    schedule();
  } else {
    window.addEventListener('load', schedule, { once: true });
  }
})();
</script>

</body>
</html>

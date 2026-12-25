<?php
declare(strict_types=1);

if (!function_exists('irme_mbbs_popup_h')) {
    function irme_mbbs_popup_h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('irme_mbbs_popup_should_render')) {
    function irme_mbbs_popup_should_render(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (strpos($host, 'mbbs.irme.in') !== false) {
            return false;
        }

        $uri = strtolower((string) ($_SERVER['REQUEST_URI'] ?? ''));
        $path = strtolower((string) parse_url($uri, PHP_URL_PATH));
        $script = strtolower((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $haystack = $path . ' ' . $script;
        $pathSegments = array_values(array_filter(explode('/', trim($path, '/')), static function ($part) {
            return $part !== '';
        }));
        $lastPathSegment = (string) end($pathSegments);
        if ($lastPathSegment === 'mbbs-abroad' || $lastPathSegment === 'mbbs-abroad.php') {
            return false;
        }

        $excludedPrefixes = [
            '/admin',
            '/counsellor',
            '/center',
            '/students',
            '/shop/checkout',
            '/checkout',
            '/membership',
        ];
        foreach ($excludedPrefixes as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return false;
            }
        }

        $excludedNeedles = [
            'login',
            'logout',
            'lead-capture',
            'process_',
            'api.php',
            'lead_ajax',
            'seo_leads',
            'payment',
            'callback',
            'thank',
            'receipt',
            'print',
            'invoice',
            'apply_now',
            'enquiry.php',
            'contact.php',
            'whatsapp-counselling',
            'mbbs-abroad-popup-lead',
        ];
        foreach ($excludedNeedles as $needle) {
            if (strpos($haystack, $needle) !== false) {
                return false;
            }
        }

        return true;
    }
}

if (!irme_mbbs_popup_should_render()) {
    return;
}

require_once __DIR__ . '/mbbs_abroad_popup_security.php';

if (!isset($BASE_URL)) {
    require_once __DIR__ . '/seo_helpers.php';
    $BASE_URL = seo_base_path();
}

$endpoint = rtrim((string) $BASE_URL, '/') . '/mbbs-abroad-popup-lead.php';
$landingUrl = rtrim((string) $BASE_URL, '/') . '/mbbs-abroad/?submitted=1';
$privacyUrl = rtrim((string) $BASE_URL, '/') . '/Privacy_Policy.html';
$csrfToken = irme_mbbs_popup_csrf_create();
$renderedAt = (string) time();
?>
<style>
.irme-mbbs-promo{position:fixed;right:0;top:50%;bottom:auto;z-index:998;display:block;width:min(360px,calc(100vw - 46px));font-family:inherit;transform:translate(108%,-50%);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .26s ease,transform .26s ease,visibility 0s linear .26s}
.irme-mbbs-promo.is-visible{transform:translate(0,-50%);opacity:1;visibility:visible;pointer-events:auto;transition:opacity .26s ease,transform .26s ease,visibility 0s linear 0s}
.irme-mbbs-tab{position:fixed;right:0;top:50%;z-index:997;display:none;writing-mode:vertical-rl;transform:translateY(-50%) rotate(180deg);border:0;border-radius:10px 0 0 10px;background:#0b5cab;color:#fff;box-shadow:0 14px 34px rgba(15,23,42,.2);font-weight:800;font-size:13px;letter-spacing:.2px;padding:14px 9px;cursor:pointer;overflow:hidden}
.irme-mbbs-tab.is-visible{display:inline-flex;align-items:center;justify-content:center}
.irme-mbbs-tab.is-visible::before{content:"";position:absolute;inset:-35%;background:linear-gradient(0deg,transparent,rgba(255,193,7,.24),rgba(255,111,97,.74),rgba(255,224,130,.32),transparent);transform:translateY(-120%);animation:irme-mbbs-tab-shine 4.8s ease-in-out infinite}
.irme-mbbs-tab.is-visible::after{content:"";position:absolute;inset:-3px;border-radius:12px 0 0 12px;border:2px solid rgba(255,111,97,.78);animation:irme-mbbs-tab-pulse 3.6s ease-in-out infinite;pointer-events:none}
.irme-mbbs-card,.irme-mbbs-modal-panel{background:#fff;border:1px solid rgba(15,23,42,.12);border-radius:14px;box-shadow:0 18px 48px rgba(15,23,42,.18);color:#172033}
.irme-mbbs-card{padding:16px 16px 14px;border-right:0;border-radius:14px 0 0 14px}
.irme-mbbs-close{position:absolute;right:10px;top:8px;border:0;background:#eef2f7;color:#172033;border-radius:999px;width:32px;height:32px;line-height:32px;text-align:center;font-size:20px;cursor:pointer}
.irme-mbbs-close:focus,.irme-mbbs-tab:focus,.irme-mbbs-btn:focus,.irme-mbbs-link:focus,.irme-mbbs-input:focus,.irme-mbbs-textarea:focus{outline:3px solid rgba(21,101,216,.28);outline-offset:2px}
.irme-mbbs-label{position:relative;display:inline-block;margin:0 36px 8px 0;padding:4px 9px;border-radius:999px;background:#eaf4ff;color:#0b5cab;font-size:12px;font-weight:700;overflow:hidden;isolation:isolate}
.irme-mbbs-label::after{content:"";position:absolute;inset:-45%;z-index:-1;background:linear-gradient(90deg,transparent,rgba(255,193,7,.18),rgba(255,111,97,.42),rgba(255,224,130,.22),transparent);transform:translateX(-125%);animation:irme-mbbs-label-shine 5.6s ease-in-out infinite}
.irme-mbbs-card h2,.irme-mbbs-modal-panel h2{margin:0 0 8px;font-size:22px;line-height:1.18;color:#10223f}
.irme-mbbs-card p,.irme-mbbs-modal-panel p{margin:0 0 12px;font-size:14px;line-height:1.45;color:#44546a}
.irme-mbbs-trust{font-size:12px;color:#596a80;margin-bottom:14px}
.irme-mbbs-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.irme-mbbs-btn{border:0;border-radius:999px;padding:10px 14px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
.irme-mbbs-btn-primary{background:#0b5cab;color:#fff}
.irme-mbbs-btn-primary:hover{color:#fff;background:#084984;text-decoration:none}
.irme-mbbs-btn-secondary{background:#edf5ff;color:#0b5cab}
.irme-mbbs-link{border:0;background:transparent;color:#0b5cab;font-weight:700;font-size:14px;cursor:pointer;padding:8px 4px}
.irme-mbbs-modal{position:fixed;inset:0;z-index:1055;display:none;background:rgba(15,23,42,.45);padding:12px;align-items:center;justify-content:center}
.irme-mbbs-modal.is-open{display:flex}
.irme-mbbs-modal-panel{position:relative;width:min(480px,100%);max-height:calc(100vh - 24px);overflow:auto;padding:18px}
.irme-mbbs-modal-panel .irme-mbbs-close{position:sticky;top:0;margin:-8px -8px 4px auto;display:block;z-index:2}
.irme-mbbs-grid{display:grid;gap:8px}
.irme-mbbs-field label{display:block;margin-bottom:4px;font-size:13px;font-weight:700;color:#25364d}
.irme-mbbs-input,.irme-mbbs-textarea{width:100%;border:1px solid #cfd8e3;border-radius:9px;padding:9px 10px;font:inherit;color:#172033;background:#fff}
.irme-mbbs-textarea{min-height:62px;resize:vertical}
.irme-mbbs-error{display:none;margin-top:4px;color:#b42318;font-size:12px}
.irme-mbbs-field.has-error .irme-mbbs-error{display:block}
.irme-mbbs-status{min-height:20px;margin:10px 0 0;font-size:13px}
.irme-mbbs-status.is-error{color:#b42318}
.irme-mbbs-status.is-success{color:#087443;font-weight:700}
.irme-mbbs-consent{font-size:12px;color:#596a80;line-height:1.4}
.mbbs-popup-hp{position:absolute!important;left:-10000px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important}
@media (max-width: 767px){
  .irme-mbbs-promo{right:0;left:auto;top:50%;bottom:auto;width:min(330px,calc(100vw - 42px))}
  .irme-mbbs-tab{right:0;top:50%;bottom:auto;writing-mode:vertical-rl;transform:translateY(-50%) rotate(180deg);border-radius:10px 0 0 10px;padding:13px 8px;max-height:72vh}
  .irme-mbbs-card{padding:14px}
  .irme-mbbs-card h2{font-size:20px}
  .irme-mbbs-modal{align-items:center;padding:10px}
  .irme-mbbs-modal-panel{border-radius:14px;padding:14px;max-height:calc(100vh - 20px)}
  .irme-mbbs-modal-panel .irme-mbbs-close{margin:-4px -4px 4px auto}
}
@media (prefers-reduced-motion: no-preference){
  .irme-mbbs-promo{transition:opacity .26s ease,transform .26s ease,visibility 0s linear .26s}
}
@media (prefers-reduced-motion: reduce){
  .irme-mbbs-promo{transition:none}
  .irme-mbbs-tab.is-visible::before,.irme-mbbs-tab.is-visible::after,.irme-mbbs-label::after{animation:none}
}
@keyframes irme-mbbs-tab-shine{0%,42%{transform:translateY(-120%)}58%,100%{transform:translateY(120%)}}
@keyframes irme-mbbs-tab-pulse{0%,100%{box-shadow:0 0 0 0 rgba(255,111,97,.34)}50%{box-shadow:0 0 0 8px rgba(255,193,7,0)}}
@keyframes irme-mbbs-label-shine{0%,38%{transform:translateX(-125%)}62%,100%{transform:translateX(125%)}}
</style>

<div class="irme-mbbs-promo" id="irme-mbbs-promo" role="dialog" aria-hidden="true" aria-labelledby="irme-mbbs-title" aria-describedby="irme-mbbs-desc" data-endpoint="<?= irme_mbbs_popup_h($endpoint) ?>" data-success-url="<?= irme_mbbs_popup_h($landingUrl) ?>">
  <div class="irme-mbbs-card">
    <button type="button" class="irme-mbbs-close" data-mbbs-close-card aria-label="Close MBBS Abroad popup">&times;</button>
    <span class="irme-mbbs-label">MBBS Abroad Guidance</span>
    <h2 id="irme-mbbs-title">Planning MBBS Abroad?</h2>
    <p id="irme-mbbs-desc">Compare popular universities, explore verified consultants and receive transparent guidance through IRME's dedicated MBBS Abroad platform.</p>
    <div class="irme-mbbs-trust">University comparison &bull; Verified consultant listings &bull; Student guidance</div>
    <div class="irme-mbbs-actions">
      <a class="irme-mbbs-btn irme-mbbs-btn-primary" href="https://mbbs.irme.in" target="_blank" rel="noopener">Explore MBBS Abroad</a>
      <button type="button" class="irme-mbbs-link" data-mbbs-open-form>Request Guidance</button>
    </div>
  </div>
</div>

<button type="button" class="irme-mbbs-tab" id="irme-mbbs-tab" aria-label="Open MBBS Abroad guidance" aria-expanded="false" data-mbbs-open-tab>MBBS Abroad</button>

<div class="irme-mbbs-modal" id="irme-mbbs-modal" aria-hidden="true">
  <div class="irme-mbbs-modal-panel" role="dialog" aria-modal="true" aria-labelledby="irme-mbbs-form-title" aria-describedby="irme-mbbs-form-help">
    <button type="button" class="irme-mbbs-close" data-mbbs-close-modal aria-label="Close guidance form">&times;</button>
    <h2 id="irme-mbbs-form-title">Get MBBS Abroad Guidance</h2>
    <p id="irme-mbbs-form-help">Share your mobile number and our team will contact you regarding university comparison, consultant selection and admission guidance.</p>
    <form id="irme-mbbs-form" action="<?= irme_mbbs_popup_h($endpoint) ?>" method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= irme_mbbs_popup_h($csrfToken) ?>">
      <input type="hidden" name="form_rendered_at" value="<?= irme_mbbs_popup_h($renderedAt) ?>">
      <input type="hidden" name="page_url" value="">
      <input type="hidden" name="referrer_url" value="">
      <input type="hidden" name="utm_source" value="">
      <input type="hidden" name="utm_medium" value="">
      <input type="hidden" name="utm_campaign" value="">
      <input type="hidden" name="utm_content" value="">
      <input type="hidden" name="utm_term" value="">
      <div class="mbbs-popup-hp" aria-hidden="true">
        <label for="mbbs_popup_company_fax">Leave this field empty</label>
        <input type="text" id="mbbs_popup_company_fax" name="mbbs_popup_company_fax" value="" tabindex="-1" autocomplete="new-password" inputmode="none">
      </div>
      <div class="irme-mbbs-grid">
        <div class="irme-mbbs-field" data-field="name">
          <label for="irme-mbbs-name">Student/Parent Name *</label>
          <input class="irme-mbbs-input" id="irme-mbbs-name" name="name" maxlength="120" autocomplete="name" required>
          <div class="irme-mbbs-error">Please enter a valid name.</div>
        </div>
        <div class="irme-mbbs-field" data-field="mobile">
          <label for="irme-mbbs-mobile">Mobile Number *</label>
          <input class="irme-mbbs-input" id="irme-mbbs-mobile" name="mobile" maxlength="16" inputmode="tel" autocomplete="tel" required>
          <div class="irme-mbbs-error">Please enter a valid 10-digit Indian mobile number.</div>
        </div>
        <div class="irme-mbbs-field">
          <label for="irme-mbbs-qualification">Current Qualification or Class</label>
          <input class="irme-mbbs-input" id="irme-mbbs-qualification" name="qualification" maxlength="150">
        </div>
        <div class="irme-mbbs-field">
          <label for="irme-mbbs-country">Preferred Country</label>
          <input class="irme-mbbs-input" id="irme-mbbs-country" name="preferred_country" maxlength="100">
        </div>
        <div class="irme-mbbs-field">
          <label for="irme-mbbs-message">Message</label>
          <textarea class="irme-mbbs-textarea" id="irme-mbbs-message" name="message" maxlength="1000"></textarea>
        </div>
      </div>
      <p class="irme-mbbs-consent">By submitting, you agree to be contacted by IRME regarding MBBS Abroad guidance. <a href="<?= irme_mbbs_popup_h($privacyUrl) ?>">Privacy Policy</a></p>
      <div class="irme-mbbs-actions">
        <button type="submit" class="irme-mbbs-btn irme-mbbs-btn-primary" id="irme-mbbs-submit">Request a Callback</button>
        <a class="irme-mbbs-btn irme-mbbs-btn-secondary" href="https://mbbs.irme.in" target="_blank" rel="noopener">Learn More About MBBS Abroad</a>
      </div>
      <div class="irme-mbbs-status" id="irme-mbbs-status" role="status" aria-live="polite"></div>
    </form>
  </div>
</div>

<script>
(function(){
  var promo = document.getElementById('irme-mbbs-promo');
  var tabButton = document.getElementById('irme-mbbs-tab');
  var modal = document.getElementById('irme-mbbs-modal');
  var form = document.getElementById('irme-mbbs-form');
  if (!promo || !modal || !form) return;

  var endpoint = form.getAttribute('action') || promo.getAttribute('data-endpoint');
  var successUrl = promo.getAttribute('data-success-url') || '/mbbs-abroad/?submitted=1';
  var autoPeekDelay = 1400;
  var autoHideDelay = 3000;
  var submitBtn = document.getElementById('irme-mbbs-submit');
  var statusBox = document.getElementById('irme-mbbs-status');
  var lastFocus = null;
  var autoHideTimer = null;

  function clearAutoHide() {
    if (autoHideTimer) {
      window.clearTimeout(autoHideTimer);
      autoHideTimer = null;
    }
  }
  function setTabExpanded(isExpanded) {
    if (tabButton) tabButton.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
  }
  function showPromo(options) {
    options = options || {};
    clearAutoHide();
    if (tabButton) tabButton.classList.remove('is-visible');
    setTabExpanded(true);
    promo.setAttribute('aria-hidden', 'false');
    promo.classList.add('is-visible');
    if (options.autoHide) {
      autoHideTimer = window.setTimeout(closePromo, autoHideDelay);
    }
  }
  function showTab() {
    setTabExpanded(false);
    if (tabButton) tabButton.classList.add('is-visible');
  }
  function closePromo() {
    clearAutoHide();
    promo.classList.remove('is-visible');
    promo.setAttribute('aria-hidden', 'true');
    showTab();
  }
  function openModal() {
    lastFocus = document.activeElement;
    clearHoneypot();
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    var name = document.getElementById('irme-mbbs-name');
    if (name) window.setTimeout(function(){ name.focus(); }, 20);
  }
  function closeModal() {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
  }
  function setFieldError(name, hasError) {
    var field = form.querySelector('[data-field="' + name + '"]');
    if (field) field.classList.toggle('has-error', !!hasError);
  }
  function clearHoneypot() {
    var honeypot = form.querySelector('[name="mbbs_popup_company_fax"]');
    if (honeypot) honeypot.value = '';
  }
  function normalizeIndianMobile(value) {
    var digits = String(value || '').replace(/\D+/g, '');
    if (digits.length === 12 && digits.indexOf('91') === 0) digits = digits.slice(2);
    if (digits.length === 11 && digits.charAt(0) === '0') digits = digits.slice(1);
    return digits;
  }
  function fillContext() {
    var params = new URLSearchParams(window.location.search || '');
    form.elements.page_url.value = window.location.href;
    form.elements.referrer_url.value = document.referrer || '';
    ['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(function(k){
      if (form.elements[k]) form.elements[k].value = params.get(k) || '';
    });
  }
  function validate() {
    var name = String(form.elements.name.value || '').trim();
    var mobile = normalizeIndianMobile(form.elements.mobile.value);
    var okName = name.length >= 2 && /[A-Za-z0-9]/.test(name);
    var okMobile = /^[6-9]\d{9}$/.test(mobile);
    setFieldError('name', !okName);
    setFieldError('mobile', !okMobile);
    if (okMobile) form.elements.mobile.value = mobile;
    return okName && okMobile;
  }
  function showStatus(message, type) {
    statusBox.textContent = message || '';
    statusBox.className = 'irme-mbbs-status' + (type ? ' is-' + type : '');
  }
  function showSuccessRedirect(message) {
    statusBox.textContent = '';
    statusBox.className = 'irme-mbbs-status is-success';
    var text = document.createElement('div');
    text.textContent = message || 'Thank you. Your MBBS Abroad guidance request has been received.';
    var link = document.createElement('a');
    link.className = 'irme-mbbs-btn irme-mbbs-btn-secondary';
    link.href = successUrl;
    link.textContent = 'Continue to MBBS Abroad Guide';
    link.style.marginTop = '8px';
    statusBox.appendChild(text);
    statusBox.appendChild(link);
  }
  showTab();
  if (!document.getElementById('irme-admission')) {
    window.setTimeout(function(){ showPromo({ autoHide: true }); }, autoPeekDelay);
  }
  promo.querySelector('[data-mbbs-close-card]').addEventListener('click', closePromo);
  if (tabButton) tabButton.addEventListener('click', function(){ showPromo({ autoHide: false }); });
  promo.querySelector('[data-mbbs-open-form]').addEventListener('click', function(){ clearAutoHide(); fillContext(); openModal(); });
  modal.querySelector('[data-mbbs-close-modal]').addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){ if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') {
      if (modal.classList.contains('is-open')) closeModal();
      else if (promo.classList.contains('is-visible')) {
        closePromo();
      }
    }
  });

  form.addEventListener('submit', function(e){
    e.preventDefault();
    fillContext();
    clearHoneypot();
    showStatus('', '');
    if (!validate()) return;
    if (submitBtn.disabled) return;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';
    fetch(endpoint, {
      method:'POST',
      body:new FormData(form),
      credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
    })
      .then(function(response){
        return response.json()
          .catch(function(){
            return { ok:false, message:'The server returned an invalid response.' };
          })
          .then(function(data){
            return { response: response, data: data || { ok:false } };
          });
      })
      .then(function(result){
        var response = result.response;
        var data = result.data;
        if (response.ok && data && data.ok) {
          clearAutoHide();
          if (tabButton) tabButton.classList.remove('is-visible');
          setTabExpanded(false);
          promo.classList.remove('is-visible');
          promo.setAttribute('aria-hidden', 'true');
          showSuccessRedirect('Thank you. Your MBBS Abroad guidance request has been received. Our team will contact you shortly.');
          form.reset();
          window.setTimeout(function(){ window.location.href = successUrl; }, 2200);
        } else {
          var errors = data && data.errors ? data.errors : {};
          setFieldError('name', !!errors.name);
          setFieldError('mobile', !!errors.mobile);
          if (window.console && typeof window.console.warn === 'function') {
            window.console.warn('MBBS popup submit failed', {
              status: response.status,
              message: data && data.message ? data.message : '',
              fields: Object.keys(errors)
            });
          }
          showStatus((data && data.message) || 'Unable to submit right now. Please try again.', 'error');
        }
      })
      .catch(function(error){
        if (window.console && typeof window.console.warn === 'function') {
          window.console.warn('MBBS popup submit failed', { status: 0, message: error && error.message ? error.message : 'network error', fields: [] });
        }
        showStatus('Unable to submit right now. Please try again.', 'error');
      })
      .then(function(){
        submitBtn.disabled = false;
        submitBtn.textContent = 'Request a Callback';
      });
  });
})();
</script>

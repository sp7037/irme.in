(function () {
  'use strict';

  var DOC_MAX = 1048576;   // 1 MB
  var PHOTO_MAX = 204800;  // 200 KB
  var DOC_EXT = ['jpg', 'jpeg', 'png', 'pdf'];
  var PHOTO_EXT = ['jpg', 'jpeg', 'png'];

  function extOf(name) {
    var p = name.lastIndexOf('.');
    return p >= 0 ? name.slice(p + 1).toLowerCase() : '';
  }

  function formatSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1048576).toFixed(2) + ' MB';
  }

  function validateAadhar(val) {
    val = (val || '').replace(/\s/g, '');
    if (!/^\d{12}$/.test(val)) return false;
    var d = [
      [0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],
      [3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],[5,9,8,7,6,0,4,3,2,1],
      [6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],
      [9,8,7,6,5,4,3,2,1,0]
    ];
    var p = [
      [0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],
      [8,9,1,6,0,4,3,5,2,7],[9,4,5,3,1,2,6,8,7,0],[4,2,8,6,5,7,3,9,0,1],
      [2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]
    ];
    var c = 0;
    var rev = val.split('').reverse().join('');
    for (var i = 0; i < rev.length; i++) {
      c = d[c][p[i % 8][parseInt(rev[i], 10)]];
    }
    return c === 0;
  }

  function validatePan(val) {
    return /^[A-Z]{5}[0-9]{4}[A-Z]$/.test((val || '').toUpperCase().replace(/\s/g, ''));
  }

  function showProcessingOverlay(totalBytes) {
    var overlay = document.getElementById('irme-reg-processing');
    if (!overlay) return;

    var statusEl = overlay.querySelector('.irme-reg-processing__status');
    var pctEl = overlay.querySelector('.irme-reg-processing__pct');
    var fillEl = overlay.querySelector('.irme-reg-processing__bar-fill');
    var pct = 0;
    var steps = [
      { until: 18, text: 'Checking your details…' },
      { until: 62, text: 'Uploading documents…' },
      { until: 88, text: 'Saving your application…' },
      { until: 96, text: 'Almost done…' }
    ];
    var tickMs = totalBytes > 2500000 ? 160 : totalBytes > 1000000 ? 130 : 100;
    var step = totalBytes > 2500000 ? 0.55 : totalBytes > 1000000 ? 0.85 : 1.15;

    overlay.hidden = false;
    document.body.classList.add('irme-reg-processing-active');

    function updateUi() {
      if (fillEl) fillEl.style.width = pct + '%';
      if (pctEl) pctEl.textContent = Math.round(pct) + '%';
      if (statusEl) {
        for (var i = 0; i < steps.length; i++) {
          if (pct <= steps[i].until) {
            statusEl.textContent = steps[i].text;
            break;
          }
        }
      }
    }

    updateUi();
  window.setInterval(function () {
      if (pct >= 96) return;
      pct = Math.min(96, pct + step);
      updateUi();
    }, tickMs);
  }

  function totalSelectedFileBytes(formEl) {
    var total = 0;
    formEl.querySelectorAll('input[type="file"]').forEach(function (inp) {
      if (inp.files && inp.files[0]) {
        total += inp.files[0].size || 0;
      }
    });
    return total;
  }

  function setFieldState(wrap, valid, msg) {
    wrap.classList.remove('is-valid', 'is-invalid');
    var err = wrap.querySelector('.irme-reg-error');
    if (valid) {
      wrap.classList.add('is-valid');
      if (err) err.textContent = '';
    } else {
      wrap.classList.add('is-invalid');
      if (err) err.textContent = msg || 'Invalid value';
    }
    return valid;
  }

  function setupFileZone(zone) {
    var input = zone.querySelector('input[type="file"]');
    var nameEl = zone.querySelector('.irme-file-name');
    var preview = zone.querySelector('.irme-file-preview');
    var maxBytes = parseInt(zone.dataset.maxBytes || String(DOC_MAX), 10);
    var allowed = (zone.dataset.allowed || 'jpg,jpeg,png,pdf').split(',');
    var required = zone.dataset.required !== '0';

    function validateFile(file) {
      if (!file) {
        if (!required) return { ok: true };
        return { ok: false, msg: 'This document is required.' };
      }
      var ext = extOf(file.name);
      if (allowed.indexOf(ext) === -1) {
        return { ok: false, msg: 'Allowed: ' + allowed.join(', ').toUpperCase() };
      }
      if (file.size > maxBytes) {
        return { ok: false, msg: 'Max size: ' + formatSize(maxBytes) };
      }
      return { ok: true };
    }

    function showFile(file) {
      var wrap = zone.closest('.irme-reg-field');
      var result = validateFile(file);
      if (!result.ok) {
        zone.classList.remove('has-file');
        if (nameEl) nameEl.textContent = '';
        if (preview) { preview.style.display = 'none'; preview.removeAttribute('src'); }
        if (wrap) setFieldState(wrap, false, result.msg);
        input.value = '';
        return;
      }
      if (!file) {
        zone.classList.remove('has-file');
        if (nameEl) nameEl.textContent = '';
        if (preview) { preview.style.display = 'none'; preview.removeAttribute('src'); }
        if (wrap && required) setFieldState(wrap, false, 'This document is required.');
        else if (wrap) setFieldState(wrap, true, '');
        return;
      }
      zone.classList.add('has-file');
      if (nameEl) nameEl.textContent = file.name + ' (' + formatSize(file.size) + ')';
      if (preview && ['jpg', 'jpeg', 'png'].indexOf(extOf(file.name)) !== -1) {
        var reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.style.display = 'inline-block';
        };
        reader.readAsDataURL(file);
      } else if (preview) {
        preview.style.display = 'none';
      }
      if (wrap) setFieldState(wrap, true, '');
    }

    input.addEventListener('change', function () {
      showFile(input.files[0] || null);
    });

    zone.addEventListener('dragover', function (e) {
      e.preventDefault();
      zone.classList.add('dragover');
    });
    zone.addEventListener('dragleave', function () {
      zone.classList.remove('dragover');
    });
    zone.addEventListener('drop', function (e) {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        showFile(input.files[0]);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('irme-student-reg-form');
    if (!form) return;

    document.querySelectorAll('[data-scroll-to]').forEach(function (link) {
      link.addEventListener('click', function (e) {
        var target = document.querySelector(this.getAttribute('data-scroll-to') || this.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });

    document.querySelectorAll('.irme-file-zone').forEach(setupFileZone);

    var serverBanner = document.getElementById('form-submit-banner');
    if (serverBanner && !serverBanner.hidden && serverBanner.textContent.trim() !== '') {
      serverBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    var aadharInput = form.querySelector('[name="aadhar"]');
    if (aadharInput) {
      aadharInput.addEventListener('blur', function () {
        var wrap = aadharInput.closest('.irme-reg-field');
        setFieldState(wrap, validateAadhar(aadharInput.value), 'Enter a valid 12-digit Aadhaar number.');
      });
    }

    var panInput = form.querySelector('[name="pan"]');
    if (panInput) {
      panInput.addEventListener('input', function () {
        panInput.value = panInput.value.toUpperCase();
      });
      panInput.addEventListener('blur', function () {
        var wrap = panInput.closest('.irme-reg-field');
        var val = panInput.value.trim();
        if (val === '' || validatePan(val)) {
          setFieldState(wrap, true, '');
        } else {
          setFieldState(wrap, false, 'Enter valid PAN (e.g. ABCDE1234F) or leave blank.');
        }
      });
    }

    var phoneInput = form.querySelector('[name="phone"]');
    if (phoneInput) {
      phoneInput.addEventListener('blur', function () {
        var wrap = phoneInput.closest('.irme-reg-field');
        setFieldState(wrap, validateMobile(phoneInput.value), 'Enter valid 10-digit Indian mobile number.');
      });
    }

    form.addEventListener('submit', function (e) {
      var ok = true;

      ['name', 'fathername', 'email', 'address', 'qualification'].forEach(function (n) {
        var el = form.querySelector('[name="' + n + '"]');
        if (!el || !el.value.trim()) {
          ok = false;
          setFieldState(el.closest('.irme-reg-field'), false, 'This field is required.');
        }
      });

      var courseSelect = form.querySelector('[name="courseid"]');
      if (courseSelect && (!courseSelect.value || courseSelect.value === '0')) {
        ok = false;
        setFieldState(courseSelect.closest('.irme-reg-field'), false, 'Please select a course.');
      }

      var gender = form.querySelector('[name="gender"]');
      if (gender && !gender.value) {
        ok = false;
        setFieldState(gender.closest('.irme-reg-field'), false, 'Please select gender.');
      }

      if (aadharInput && !validateAadhar(aadharInput.value)) {
        ok = false;
        setFieldState(aadharInput.closest('.irme-reg-field'), false, 'Enter a valid 12-digit Aadhaar number.');
      }

      if (panInput && panInput.value.trim() !== '' && !validatePan(panInput.value)) {
        ok = false;
        setFieldState(panInput.closest('.irme-reg-field'), false, 'Enter valid PAN (e.g. ABCDE1234F) or leave blank.');
      }

      if (phoneInput && !validateMobile(phoneInput.value)) {
        ok = false;
        setFieldState(phoneInput.closest('.irme-reg-field'), false, 'Enter valid 10-digit mobile number.');
      }

      document.querySelectorAll('.irme-file-zone[data-required="1"]').forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        var wrap = zone.closest('.irme-reg-field');
        if (!input.files || !input.files.length) {
          ok = false;
          setFieldState(wrap, false, 'This document is required.');
        }
      });

      if (!ok) {
        e.preventDefault();
        var banner = document.getElementById('form-submit-banner');
        if (banner) {
          banner.hidden = false;
          banner.className = 'irme-reg-alert error';
          banner.textContent = 'Please fix the highlighted fields below before submitting.';
          banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        var first = form.querySelector('.is-invalid');
        if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      var btn = form.querySelector('.irme-reg-submit');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Submitting…';
      }

      showProcessingOverlay(totalSelectedFileBytes(form));
    });
  });
})();

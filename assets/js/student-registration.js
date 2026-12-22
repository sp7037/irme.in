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

  function validateMobile(val) {
    return /^[6-9]\d{9}$/.test((val || '').replace(/\s/g, ''));
  }

  function validatePersonName(val) {
    var name = (val || '').trim().replace(/\s+/g, ' ');
    if (name.length < 2 || name.length > 80) return false;
    if (/https?:|www\.|\d/i.test(name)) return false;
    return /^[\p{L}][\p{L} .']*$/u.test(name);
  }

  function pinApiUrl(pin) {
    var base = (window.IRME_BASE_URL || '').replace(/\/$/, '');
    return base + '/shop/api/pincode.php?pincode=' + encodeURIComponent(pin);
  }

  function fillTownOptions(select, offices, selected) {
    select.innerHTML = '';
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = offices.length ? 'Select locality' : 'Enter PIN first';
    select.appendChild(placeholder);
    offices.forEach(function (name) {
      var opt = document.createElement('option');
      opt.value = name;
      opt.textContent = name;
      if (selected && selected === name) opt.selected = true;
      select.appendChild(opt);
    });
    var other = document.createElement('option');
    other.value = '__other__';
    other.textContent = 'Other / not listed';
    if (selected && selected !== '' && offices.indexOf(selected) === -1) {
      other.selected = true;
    }
    select.appendChild(other);
  }

  function setupPinLookup(form) {
    var pinInput = form.querySelector('[name="pin"]');
    var stateInput = form.querySelector('[name="state"]');
    var districtInput = form.querySelector('[name="district"]');
    var townSelect = form.querySelector('[name="town"]');
    var townOther = form.querySelector('[name="town_other"]');
    var hint = document.getElementById('reg-pin-hint');
    if (!pinInput || !stateInput || !districtInput || !townSelect) return;

    var timer = null;
    var lastPin = '';

    function setHint(text) {
      if (hint) hint.textContent = text;
    }

    function syncOther() {
      if (!townOther) return;
      var show = townSelect.value === '__other__';
      townOther.hidden = !show;
      townOther.required = show;
    }

    function lookup(pin) {
      if (pin === lastPin && stateInput.value && districtInput.value) return;
      lastPin = pin;
      setHint('Looking up PIN…');
      stateInput.value = '';
      districtInput.value = '';
      fetch(pinApiUrl(pin))
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (!data || !data.success) {
            setHint((data && data.error) ? data.error : 'PIN code not found. Please check the PIN.');
            fillTownOptions(townSelect, [], '');
            syncOther();
            setFieldState(pinInput.closest('.irme-reg-field'), false, 'PIN code not found.');
            return;
          }
          stateInput.value = data.state || '';
          districtInput.value = data.district || data.city || '';
          var offices = Array.isArray(data.offices) ? data.offices : [];
          var selected = townSelect.value === '__other__' && townOther ? townOther.value : townSelect.value;
          fillTownOptions(townSelect, offices, selected);
          syncOther();
          setHint('State and district filled from PIN ' + pin + '.');
          setFieldState(pinInput.closest('.irme-reg-field'), true, '');
          setFieldState(stateInput.closest('.irme-reg-field'), !!stateInput.value, 'State will fill from the PIN.');
          setFieldState(districtInput.closest('.irme-reg-field'), !!districtInput.value, 'District will fill from the PIN.');
        })
        .catch(function () {
          setHint('Could not look up this PIN. Please try again.');
        });
    }

    townSelect.addEventListener('change', function () {
      syncOther();
      var chosen = townSelect.value === '__other__' ? '' : townSelect.value;
      if (chosen) setFieldState(townSelect.closest('.irme-reg-field'), true, '');
    });
    if (townOther) {
      townOther.addEventListener('input', function () {
        if (townOther.value.trim()) setFieldState(townSelect.closest('.irme-reg-field'), true, '');
      });
    }
    var streetField = form.querySelector('[name="street"]');
    if (streetField) {
      streetField.addEventListener('input', function () {
        if (streetField.value.trim().length >= 5) {
          setFieldState(streetField.closest('.irme-reg-field'), true, '');
        }
      });
    }
    pinInput.addEventListener('input', function () {
      pinInput.value = pinInput.value.replace(/\D+/g, '').slice(0, 6);
      var pin = pinInput.value;
      clearTimeout(timer);
      if (pin.length !== 6) {
        lastPin = '';
        stateInput.value = '';
        districtInput.value = '';
        fillTownOptions(townSelect, [], '');
        syncOther();
        setHint('State and district fill automatically from the PIN.');
        return;
      }
      timer = setTimeout(function () { lookup(pin); }, 250);
    });

    syncOther();
    if (/^\d{6}$/.test(pinInput.value)) {
      lookup(pinInput.value);
    }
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

    var icon = zone.querySelector('.irme-file-icon i');
    var textEl = zone.querySelector('.irme-file-text');
    var statusEl = zone.querySelector('.irme-file-status');
    var defaultText = textEl ? textEl.textContent : 'Click or drag file here';

    function allowedLabel() {
      return allowed.map(function (ext) { return ext.toUpperCase(); }).join(', ');
    }

    function validateFile(file) {
      if (!file) {
        if (!required) return { ok: true };
        return { ok: false, msg: 'This document is required.' };
      }
      var ext = extOf(file.name);
      if (allowed.indexOf(ext) === -1) {
        return { ok: false, msg: 'This file format is not allowed. Please upload ' + allowedLabel() + ' only.' };
      }
      if (file.size > maxBytes) {
        return { ok: false, msg: 'You uploaded a file of ' + formatSize(file.size) + '. The allowed size is ' + formatSize(maxBytes) + ' or less. Please upload a smaller file.' };
      }
      return { ok: true };
    }

    function setZoneIdle() {
      zone.classList.remove('has-file', 'has-error');
      if (icon) icon.className = 'fa fa-cloud-upload-alt';
      if (textEl) textEl.textContent = defaultText;
      if (nameEl) nameEl.textContent = '';
      if (statusEl) statusEl.textContent = '';
      if (preview) { preview.style.display = 'none'; preview.removeAttribute('src'); }
    }

    function showFile(file) {
      var wrap = zone.closest('.irme-reg-field');
      var result = validateFile(file);
      if (!result.ok) {
        setZoneIdle();
        zone.classList.add('has-error');
        if (icon) icon.className = 'fa fa-exclamation-circle';
        if (textEl) textEl.textContent = 'Upload not accepted';
        if (statusEl) statusEl.textContent = result.msg;
        if (wrap) setFieldState(wrap, false, result.msg);
        input.value = '';
        return;
      }
      if (!file) {
        setZoneIdle();
        if (wrap && required) setFieldState(wrap, false, 'This document is required.');
        else if (wrap) wrap.classList.remove('is-valid', 'is-invalid');
        return;
      }
      zone.classList.remove('has-error');
      zone.classList.add('has-file');
      if (icon) icon.className = 'fa fa-check-circle';
      if (textEl) textEl.textContent = 'Uploaded successfully';
      if (nameEl) nameEl.textContent = file.name + ' (' + formatSize(file.size) + ')';
      if (statusEl) statusEl.textContent = 'This file is ready.';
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
    setupPinLookup(form);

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

    ['name', 'fathername'].forEach(function (n) {
      var el = form.querySelector('[name="' + n + '"]');
      if (!el) return;
      el.addEventListener('input', function () {
        if (validatePersonName(el.value)) {
          setFieldState(el.closest('.irme-reg-field'), true, '');
        }
      });
    });

    var courseSelectLive = form.querySelector('[name="courseid"]');
    if (courseSelectLive) {
      courseSelectLive.addEventListener('change', function () {
        var ready = courseSelectLive.value && courseSelectLive.value !== '0';
        setFieldState(courseSelectLive.closest('.irme-reg-field'), ready, 'Please select a course.');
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

      ['name', 'fathername'].forEach(function (n) {
        var el = form.querySelector('[name="' + n + '"]');
        var validName = !!(el && validatePersonName(el.value));
        if (!validName) ok = false;
        if (el) setFieldState(el.closest('.irme-reg-field'), validName, 'Enter a valid name using letters only.');
      });

      ['email', 'qualification'].forEach(function (n) {
        var el = form.querySelector('[name="' + n + '"]');
        var filled = !!(el && el.value.trim());
        if (!filled) ok = false;
        if (el) setFieldState(el.closest('.irme-reg-field'), filled, 'This field is required.');
      });

      var pinInput = form.querySelector('[name="pin"]');
      var stateInput = form.querySelector('[name="state"]');
      var districtInput = form.querySelector('[name="district"]');
      var townSelect = form.querySelector('[name="town"]');
      var townOther = form.querySelector('[name="town_other"]');
      var streetInput = form.querySelector('[name="street"]');
      var pinReady = !!(pinInput && /^\d{6}$/.test(pinInput.value) && stateInput && stateInput.value.trim() && districtInput && districtInput.value.trim());
      if (!pinReady) ok = false;
      if (pinInput) setFieldState(pinInput.closest('.irme-reg-field'), pinReady, 'Enter a valid PIN and wait for state and district.');
      var townValue = townSelect ? townSelect.value : '';
      if (townValue === '__other__') {
        townValue = townOther ? townOther.value.trim() : '';
      }
      if (!townValue) ok = false;
      if (townSelect) setFieldState(townSelect.closest('.irme-reg-field'), !!townValue, 'Select or enter your locality.');
      var streetReady = !!(streetInput && streetInput.value.trim().length >= 5);
      if (!streetReady) ok = false;
      if (streetInput) setFieldState(streetInput.closest('.irme-reg-field'), streetReady, 'Enter house number and street.');

      var courseSelect = form.querySelector('[name="courseid"]');
      var courseReady = !!(courseSelect && courseSelect.value && courseSelect.value !== '0');
      if (!courseReady) ok = false;
      if (courseSelect) setFieldState(courseSelect.closest('.irme-reg-field'), courseReady, 'Please select a course.');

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

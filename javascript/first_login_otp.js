(function () {
  var otpInput = document.getElementById('otp');
  var otpForm = document.getElementById('first-login-otp-form');
  var otpErr = document.getElementById('otp-error');
  var boxes = Array.prototype.slice.call(document.querySelectorAll('#otp-boxes .otp-box'));
  var note = document.getElementById('otp-success-note');

  if (note) {
    setTimeout(function () {
      note.style.transition = 'opacity 0.5s ease';
      note.style.opacity = '0';
      setTimeout(function () { note.style.display = 'none'; }, 500);
    }, 5000);
  }

  function setOtpError(message) {
    if (!otpErr) return;
    otpErr.textContent = message;
    otpErr.style.display = 'block';
    boxes.forEach(function (b) { b.classList.add('has-error'); });
  }

  function clearOtpError() {
    if (!otpErr) return;
    otpErr.textContent = '';
    otpErr.style.display = 'none';
    boxes.forEach(function (b) { b.classList.remove('has-error'); });
  }

  function syncOtpValue() {
    var v = boxes.map(function (b) { return b.value || ''; }).join('');
    if (otpInput) otpInput.value = v;
    boxes.forEach(function (b) {
      b.classList.toggle('filled', b.value !== '');
    });
  }

  if (otpForm && boxes.length) {
    otpForm.setAttribute('novalidate', 'novalidate');
    boxes.forEach(function (box, i) {
      box.addEventListener('input', function () {
        var v = box.value.replace(/[^0-9]/g, '');
        box.value = v;
        if (v !== '' && i < boxes.length - 1) {
          boxes[i + 1].focus();
        }
        clearOtpError();
        syncOtpValue();
      });

      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace') {
          if (box.value === '' && i > 0) {
            e.preventDefault();
            boxes[i - 1].focus();
            boxes[i - 1].value = '';
            syncOtpValue();
          }
        } else if (e.key === 'ArrowLeft' && i > 0) {
          e.preventDefault();
          boxes[i - 1].focus();
        } else if (e.key === 'ArrowRight' && i < boxes.length - 1) {
          e.preventDefault();
          boxes[i + 1].focus();
        }
      });

      box.addEventListener('paste', function (e) {
        e.preventDefault();
        var text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
        for (var k = 0; k < text.length && i + k < boxes.length; k++) {
          boxes[i + k].value = text[k];
        }
        var target = Math.min(i + text.length, boxes.length - 1);
        boxes[target].focus();
        clearOtpError();
        syncOtpValue();
      });
    });

    otpForm.addEventListener('submit', function (e) {
      // Resend submits this same form; it needs no code.
      if (e.submitter && e.submitter.name === 'action' && e.submitter.value === 'resend') return;
      syncOtpValue();
      var v = otpInput ? otpInput.value.trim() : '';
      if (!/^\d{6}$/.test(v)) {
        e.preventDefault();
        setOtpError('Please enter the complete 6-digit code.');
      }
    });

    if (boxes[0]) boxes[0].focus();
  }

  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    url.searchParams.delete('error');
    url.searchParams.delete('resent');
    url.searchParams.delete('resend');
    var cleaned = url.searchParams.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }

  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      window.location.replace(window.location.pathname + window.location.search);
    }
  });
})();

(function () {
  function pad(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function formatTime(seconds) {
    seconds = Math.max(0, seconds | 0);
    return pad(Math.floor(seconds / 60)) + ':' + pad(seconds % 60);
  }

  function startOtpCountdown() {
    var timer = document.getElementById('otp-timer');
    var countdown = document.getElementById('otp-countdown');
    var label = document.getElementById('otp-timer-label');
    if (!timer || !countdown) return;

    var expires = parseInt(timer.getAttribute('data-expires') || '0', 10);
    var form = document.getElementById('recover-otp-form') || document.getElementById('first-login-otp-form');
    var submitBtns = form ? form.querySelectorAll('button[type="submit"]') : [];
    var boxes = document.querySelectorAll('#otp-boxes .otp-box');
    var expired = false;
    var tickTimer = null;

    function setExpired() {
      if (expired) return;
      expired = true;
      if (tickTimer) clearInterval(tickTimer);
      timer.classList.add('is-expired');
      countdown.textContent = '00:00';
      if (label) label.textContent = 'Code expired';
      Array.prototype.forEach.call(submitBtns, function (btn) {
        btn.disabled = true;
      });
      Array.prototype.forEach.call(boxes, function (box) {
        box.disabled = true;
      });
    }

    function remaining() {
      return expires - Math.floor(Date.now() / 1000);
    }

    function tick() {
      var left = remaining();
      if (left <= 0) {
        setExpired();
        return;
      }
      countdown.textContent = formatTime(left);
    }

    if (!expires || remaining() <= 0) {
      setExpired();
      return;
    }

    tick();
    tickTimer = setInterval(tick, 250);

    if (form) {
      form.addEventListener('submit', function (e) {
        if (remaining() <= 0) {
          e.preventDefault();
          e.stopPropagation();
          setExpired();
        }
      }, true);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startOtpCountdown);
  } else {
    startOtpCountdown();
  }
})();

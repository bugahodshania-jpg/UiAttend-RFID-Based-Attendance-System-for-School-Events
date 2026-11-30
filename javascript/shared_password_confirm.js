/* Shared actor password confirmation.
   Injects a "Confirm with your password" modal and exposes requirePassword(formId).
   Used across Admin/SuperAdmin pages before completing sensitive actions
   (block, unblock, delete, approve, reject, etc.). */
(function () {
  var pendingFormId = null;

  var MODAL_CSS = [
    '.pwd-card { width: 100%; max-width: 440px; padding: 26px 28px 24px; text-align: left; box-sizing: border-box; }',
    '.pwd-card .confirm-icon { display: none; }',
    '.pwd-card .confirm-title { text-align: left; margin-bottom: 6px; }',
    '.pwd-card .confirm-text { text-align: left; margin-bottom: 18px; }',
    '.reason-label { display: block; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase;' +
      ' color: #64748b; margin: 0 0 8px; }',
    '.pwd-input { display: block; width: 100%; padding: 11px 14px; border: 1px solid #CBD5E1;' +
      ' border-radius: 2px; font-family: inherit; font-size: 0.86rem; color: #1e293b;' +
      ' background: #fff; box-sizing: border-box; }',
    '.pwd-input::placeholder { color: #94a3b8; }',
    '.pwd-input:focus { outline: none; border-color: #2563eb;' +
      ' box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.08); }',
    '.pwd-error { font-size: 0.78rem; color: #dc2626; margin: 8px 0 0; min-height: 1em; }',
    '.pwd-card .confirm-actions { justify-content: flex-end; margin-top: 22px; }',
    '.pwd-card .password-wrapper { position: relative; }',
    '.pwd-card .password-wrapper .pwd-input { padding-right: 44px; }',
    '.pwd-card .password-wrapper .pwd-toggle { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border: 0; background: transparent; color: #94a3b8; cursor: pointer; font-size: 0.9rem; }',
    '.pwd-card .password-wrapper .pwd-toggle:hover { color: #475569; }',
    '.pwd-card .password-wrapper .pwd-toggle:focus-visible { outline: 2px solid rgba(37, 99, 235, 0.35); outline-offset: 2px; }',
    '.pwd-card .password-wrapper .pwd-toggle svg { width: 18px; height: 18px; stroke: currentColor; }',
    '.pwd-card .password-wrapper .pwd-toggle .pwd-eye-open { display: none; }',
    '.pwd-card .password-wrapper .pwd-toggle[aria-pressed="true"] .pwd-eye-open { display: block; }',
    '.pwd-card .password-wrapper .pwd-toggle[aria-pressed="true"] .pwd-eye-closed { display: none; }'
  ].join('\n');

  function ensurePwdModal() {
    if (document.getElementById('pwd-modal')) return;

    var style = document.createElement('style');
    style.id = 'pwd-modal-style';
    style.textContent = MODAL_CSS;
    document.head.appendChild(style);

    var modal = document.createElement('div');
    modal.className = 'confirm-overlay';
    modal.id = 'pwd-modal';
    modal.setAttribute('aria-hidden', 'true');
    modal.innerHTML =
      '<div class="confirm-card pwd-card" role="dialog" aria-modal="true">' +
        '<h3 class="confirm-title">Confirm with your password</h3>' +
        '<p class="confirm-text">Enter your password to complete this action.</p>' +
        '<label class="reason-label" for="pwd-input">Your password</label>' +
        '<div class="password-wrapper">' +
          '<input type="password" class="pwd-input" id="pwd-input" placeholder="Enter your password" autocomplete="off">' +
          '<button type="button" class="pwd-toggle" id="pwd-eyeicon" aria-label="Show password" aria-pressed="false">' +
            '<svg class="pwd-eye-closed" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"></path><path d="M10.58 10.58A2 2 0 0 0 12 14a2 2 0 0 0 1.42-.58"></path><path d="M9.88 5.09A9.6 9.6 0 0 1 12 4c5 0 8.5 4.5 10 8a16.6 16.6 0 0 1-3.22 4.36"></path><path d="M6.61 6.61A16.3 16.3 0 0 0 2 12c1.5 3.5 5 8 10 8a9.7 9.7 0 0 0 4.12-.91"></path></svg>' +
            '<svg class="pwd-eye-open" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle></svg>' +
          '</button>' +
        '</div>' +
        '<p class="pwd-error" id="pwd-error" role="alert"></p>' +
        '<div class="confirm-actions">' +
          '<button type="button" class="confirm-btn confirm-cancel" id="pwd-cancel">Cancel</button>' +
          '<button type="button" class="confirm-btn confirm-reject" id="pwd-confirm">Confirm</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modal);
  }

  function closePwdModal() {
    var m = document.getElementById('pwd-modal');
    var input = document.getElementById('pwd-input');
    var err = document.getElementById('pwd-error');
    var eye = document.getElementById('pwd-eyeicon');
    if (!m) return;
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
    if (input) { input.value = ''; input.type = 'password'; }
    resetPwdToggle(eye);
    if (err) err.textContent = '';
    pendingFormId = null;
  }

  function requirePassword(formId) {
    var pwdModal = document.getElementById('pwd-modal');
    var input = document.getElementById('pwd-input');
    var err = document.getElementById('pwd-error');
    pendingFormId = formId;
    // close any other open confirm/reason overlay
    document.querySelectorAll('.confirm-overlay.open').forEach(function (o) {
      if (o.id !== 'pwd-modal') o.classList.remove('open');
    });
    if (input) { input.value = ''; input.type = 'password'; }
    var eye = document.getElementById('pwd-eyeicon');
    resetPwdToggle(eye);
    if (err) err.textContent = '';
    pwdModal.classList.add('open');
    pwdModal.setAttribute('aria-hidden', 'false');
    if (input) input.focus();
  }

  function submitPasswordConfirm() {
    var input = document.getElementById('pwd-input');
    var err = document.getElementById('pwd-error');
    var confirmBtn = document.getElementById('pwd-confirm');
    if (!input || !pendingFormId) return;
    var password = input.value.trim();
    if (!password) {
      if (err) err.textContent = 'Please enter your password.';
      return;
    }
    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Verifying\u2026';
    }
    if (err) err.textContent = '';
    var fd = new FormData();
    fd.append('password', password);
    var pendingForm = document.getElementById(pendingFormId);
    var confirmIntent = pendingForm ? (pendingForm.getAttribute('data-password-intent') || '') : '';
    if (confirmIntent) {
      var targetFieldName = pendingForm.getAttribute('data-password-target-field') || '';
      var targetField = targetFieldName ? pendingForm.elements[targetFieldName] : null;
      fd.append('confirm_intent', confirmIntent);
      fd.append('confirm_target_id', targetField ? targetField.value : '');
    }
    fetch('../../server/verify_actor_password.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (confirmBtn) {
          confirmBtn.disabled = false;
          confirmBtn.textContent = 'Confirm';
        }
        if (data && data.ok) {
          var formId = pendingFormId;
          var form = document.getElementById(formId);
          if (!form) return;
          if (confirmIntent) {
            var proofField = form.querySelector('[data-password-proof]');
            if (!proofField || !data.proof_token) {
              if (err) err.textContent = 'Password confirmation could not be completed. Please try again.';
              return;
            }
            proofField.value = data.proof_token;
          }
          closePwdModal();
          if (form.getAttribute('data-fetch-submit') === '1') {
            var action = form.getAttribute('action') || window.location.href;
            var method = (form.getAttribute('method') || 'POST').toUpperCase();
            fetch(action, {
              method: method,
              body: new FormData(form),
              credentials: 'same-origin',
              redirect: 'follow'
            }).then(function (res) {
              window.location.replace(res.url || action);
            }).catch(function () {
              HTMLFormElement.prototype.submit.call(form);
            });
          } else {
            HTMLFormElement.prototype.submit.call(form);
          }
        } else {
          if (err) err.textContent = (data && data.message) ? data.message : 'Incorrect password. Please try again.';
          if (input) { input.value = ''; input.focus(); }
        }
      })
      .catch(function () {
        if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm'; }
        if (err) err.textContent = 'Unable to verify. Please try again.';
      });
  }

  function resetPwdToggle(button) {
    var icon = button && button.querySelector ? button.querySelector('i') : button;
    if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
    if (button && button.setAttribute) {
      button.setAttribute('aria-label', 'Show password');
      button.setAttribute('aria-pressed', 'false');
    }
  }

  function togglePwdVisibility(button, input) {
    var icon = button && button.querySelector ? button.querySelector('i') : button;
    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    if (icon) {
      icon.classList.toggle('fa-eye-slash', !isHidden);
      icon.classList.toggle('fa-eye', isHidden);
    }
    button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
  }

  function init() {
    ensurePwdModal();
    var pwdConfirm = document.getElementById('pwd-confirm');
    var pwdCancel = document.getElementById('pwd-cancel');
    var pwdInput = document.getElementById('pwd-input');
    var pwdModal = document.getElementById('pwd-modal');
    if (pwdConfirm) pwdConfirm.addEventListener('click', submitPasswordConfirm);
    if (pwdCancel) pwdCancel.addEventListener('click', closePwdModal);
    var pwdEyeicon = document.getElementById('pwd-eyeicon');
    if (pwdEyeicon && pwdInput) {
      pwdEyeicon.addEventListener('click', function() {
        togglePwdVisibility(pwdEyeicon, pwdInput);
      });
    }
    if (pwdInput) {
      pwdInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); submitPasswordConfirm(); }
      });
      pwdInput.addEventListener('input', function () {
        var err = document.getElementById('pwd-error');
        if (err) err.textContent = '';
      });
    }
    if (pwdModal) {
      pwdModal.addEventListener('click', function (e) {
        if (e.target === pwdModal) closePwdModal();
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.requirePassword = requirePassword;
  window.closePwdModal = closePwdModal;
})();

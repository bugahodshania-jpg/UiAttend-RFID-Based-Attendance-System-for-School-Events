// Simple helpers adapted from register.js
function showErrorMessage(fieldId, message) {
  if (!message) return;
  var fieldInput = document.getElementById(fieldId);
  if (!fieldInput) return;
  var existing = document.getElementById(fieldId + '-error');
  if (existing) existing.remove();
  var errorDiv = document.createElement('div');
  errorDiv.id = fieldId + '-error';
  errorDiv.setAttribute('role', 'alert');
  // Compact inline style beneath the field
  errorDiv.style.color = '#dc2626';
  errorDiv.style.fontSize = '0.78rem';
  errorDiv.style.marginTop = '6px';
  errorDiv.style.marginBottom = '0';
  errorDiv.style.textAlign = 'left';
  errorDiv.style.whiteSpace = 'normal';
  errorDiv.textContent = message;
  // Prefer inserting after the nearest wrapping element
  var wrapper = fieldInput.closest ? fieldInput.closest('.password-wrapper') : null;
  var inputWrap = fieldInput.closest ? fieldInput.closest('.input-wrapper') : null;
  var anchorNode = wrapper || inputWrap || fieldInput;
  var container = anchorNode.parentNode;
  if (container && container.insertBefore) {
    container.insertBefore(errorDiv, anchorNode.nextSibling);
  } else if (fieldInput.parentNode) {
    fieldInput.parentNode.appendChild(errorDiv);
  }
}

function clearError(fieldId) {
  var el = document.getElementById(fieldId + '-error');
  if (el && el.parentNode) el.parentNode.removeChild(el);
}

function showAnswersBlockError(message) {
  var existing = document.getElementById('answers-error');
  if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
  var last = document.getElementById('a3');
  if (!last) return;
  // Place after the entire answers grid for better visual balance
  var formGroup = last.closest && last.closest('.form-group');
  var anchor = formGroup && formGroup.parentNode ? formGroup : null;
  if (!anchor) return;
  var div = document.createElement('div');
  div.id = 'answers-error';
  div.setAttribute('role', 'alert');
  // Compact, left-aligned error styling
  div.style.color = '#dc2626';
  div.style.fontSize = '12px';
  div.style.fontWeight = '500';
  div.style.marginTop = '6px';
  div.style.marginBottom = '12px';
  div.style.paddingBottom = '10px';
  div.style.textAlign = 'left';
  div.style.width = '100%';
  div.style.whiteSpace = 'normal';
  div.textContent = message;
  anchor.parentNode.insertBefore(div, anchor.nextSibling);
}

( function initRecover() {
  var params = new URLSearchParams(window.location.search);
  var step = params.get('step') || (document.getElementById('recover-otp-form') ? 'otp' : (document.getElementById('recover-answers-form') ? 'questions' : 'email'));
  var error = params.get('error');

  function showRecoveryAccessModal(status) {
    var modal = document.getElementById('recovery-blocked-modal');
    var close = document.getElementById('recovery-blocked-close');
    if (!modal || !close) return;
    var title = document.getElementById('recovery-blocked-title');
    var message = document.getElementById('recovery-blocked-message');
    var icon = modal.querySelector('.recovery-blocked-icon i');
    if (status === 'pending') {
      if (title) title.textContent = 'Account waiting for approval';
      if (message) message.textContent = 'Your account is waiting for Super Admin approval. You cannot reset your password until it is approved.';
      if (icon) icon.className = 'fa-solid fa-hourglass-half';
      modal.classList.add('recovery-blocked-overlay--pending');
    } else if (status === 'rejected') {
      if (title) title.textContent = 'Registration not approved';
      if (message) message.textContent = 'Your registration was rejected. You cannot reset this account’s password. Please contact the administrator.';
      if (icon) icon.className = 'fa-solid fa-circle-xmark';
    }
    var identifier = document.getElementById('identifier');
    if (identifier) identifier.value = '';
    modal.hidden = false;
    function dismiss() {
      modal.hidden = true;
      if (identifier) identifier.focus();
    }
    close.addEventListener('click', dismiss);
    modal.addEventListener('click', function(event) {
      if (event.target === modal) dismiss();
    });
    document.addEventListener('keydown', function(event) {
      if (event.key === 'Escape' && !modal.hidden) dismiss();
    });
    close.focus();
  }

  if (step !== 'otp') {
    sessionStorage.removeItem('uiattend_password_reset_ready');
  }

  function resetRecoveryFromOtpHistory() {
    if (step === 'otp' && sessionStorage.getItem('uiattend_password_reset_ready') === '1') {
      sessionStorage.removeItem('uiattend_password_reset_ready');
      window.location.replace('./recover.php?step=otp&error=expired');
      return true;
    }

    return false;
  }

  if (resetRecoveryFromOtpHistory()) return;

  window.addEventListener('pageshow', function() {
    resetRecoveryFromOtpHistory();
  });

  var navEntries = window.performance && window.performance.getEntriesByType
    ? window.performance.getEntriesByType('navigation')
    : [];
  var isReload = navEntries.length ? navEntries[0].type === 'reload'
    : window.performance && window.performance.navigation && window.performance.navigation.type === 1;

  if (step === 'otp' && isReload) {
    window.location.replace('./recover.php?back=1');
    return;
  }

  if (step === 'email') {
  // ==============================================
  // ID NUMBER / USERNAME (single "identifier" field)
  // ==============================================
  var idInput = document.getElementById('identifier');
  var idError = document.getElementById('identifier-error');
  var hint = document.getElementById('combined-hint');
  var form = document.getElementById('recover-email-form');
  if (form) { try { form.setAttribute('novalidate','novalidate'); } catch(e) {} }

  function setIdentifierError(message) {
    restoreHint();
    if (!idError) return;
    idError.textContent = message;
    idError.style.display = 'block';
  }

  function clearIdentifierError() {
    if (!idError) return;
    idError.textContent = '';
    idError.style.display = 'none';
  }

  function restoreHint() {
    if (!hint) return;
    if (hint.dataset.originalText) {
      hint.innerHTML = hint.dataset.originalText;
      hint.style.color = '';
    }
  }

  // Backend errors surfaced inline under the field (hint stays visible after submit)
  if (error === 'empty_identifier') {
    setIdentifierError('Please enter your ID Number or Username.');
  } else if (error === 'invalid_identifier') {
    setIdentifierError('Use your ID Number as xxxx-xxxx or your Username as firstname_lastname.');
  } else if (error === 'unknown_id') {
    setIdentifierError('No account found. Check your ID Number or Username and try again.');
  } else if (error === 'no_questions') {
    setIdentifierError('This account has no security questions set up. Contact support to recover it.');
  } else if (error === 'blocked' || error === 'pending' || error === 'rejected') {
    showRecoveryAccessModal(error);
  }

  // Show the error only once: remove it from the URL so reloads don't re-display it
  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    url.searchParams.delete('error');
    if (url.searchParams.get('step') === 'email') url.searchParams.delete('step');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }

  function validateIdentifier() {
    var raw = (idInput.value || '').trim();

    if (raw === '') {
      clearIdentifierError();
      restoreHint();
      return true;
    }

    // If it contains a dash, treat as an ID Number (xxxx-xxxx)
    if (raw.indexOf('-') !== -1) {
      if (/[A-Za-z]/.test(raw)) {
        setIdentifierError('ID Number does not contain letters.');
        return false;
      }
      if (/[^0-9-]/.test(raw)) {
        setIdentifierError('Only digits and a dash (-) are allowed in the ID Number.');
        return false;
      }
      if (!/^\d{4}-\d{4}$/.test(raw)) {
        setIdentifierError('Use your 8-digit ID Number in the format xxxx-xxxx.');
        return false;
      }
      clearIdentifierError();
      restoreHint();
      return true;
    }

    // Otherwise treat as a Username (firstname_lastname)
    if (/[A-Z]/.test(raw)) {
      setIdentifierError('Use your Username with lowercase letters only.');
      return false;
    }
    if (/\s/.test(raw)) {
      setIdentifierError('Spaces are not allowed in a Username.');
      return false;
    }
    if (!/^[a-z]{2,}_[a-z]{2,}$/.test(raw)) {
      setIdentifierError('Use your Username in the format firstname_lastname.');
      return false;
    }
    clearIdentifierError();
    restoreHint();
    return true;
  }

  if (idInput) {
    var identEye = document.getElementById('eyeicon-identifier');
    function toggleIdentifierVisibility() {
      if (!identEye) return;
      var hidden = idInput.type === 'password';
      idInput.type = hidden ? 'text' : 'password';
      identEye.classList.toggle('fa-eye-slash', !hidden);
      identEye.classList.toggle('fa-eye', hidden);
      identEye.setAttribute('aria-label', hidden ? 'Hide ID Number or Username' : 'Show ID Number or Username');
    }
    if (identEye) {
      identEye.addEventListener('click', toggleIdentifierVisibility);
      identEye.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggleIdentifierVisibility();
        }
      });
    }

    idInput.addEventListener('input', validateIdentifier);
    idInput.addEventListener('change', validateIdentifier);
    idInput.addEventListener('blur', validateIdentifier);

    form.addEventListener('submit', function(e) {
      var ok = validateIdentifier();
      if (!ok) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  }
  }

  if (step === 'questions') {    if (error === 'empty') {
      var msg = 'Please select all questions and fill in all answers.';
      ['q1','a1','q2','a2','q3','a3'].forEach(function(id){
        showErrorMessage(id, msg);
      });
    } else if (error === 'mismatch') {
      var wrong = parseInt(params.get('wrong') || '0', 10) || 0;
      var mm = wrong === 3 ? 'All 3 answers did not match. Try again.'
            : (wrong === 2 ? '2 answers did not match. Try again.'
            : (wrong === 1 ? '1 answer did not match. Try again.'
            : 'Answers did not match. Try again.'));
      // Ensure we clear any field-level errors first
      ['a1','a2','a3'].forEach(function(id){ clearError(id); });
      showAnswersBlockError(mm);
    }
    ['a1','a2','a3'].forEach(function(id){
      var i = document.getElementById(id);
      if (i) i.addEventListener('input', function(){
        clearError(id);
        var be = document.getElementById('answers-error');
        if (be && be.parentNode) be.parentNode.removeChild(be);
      });
    });

    if (error === 'otp_send_failed') {
      showAnswersBlockError('We could not send the verification code to your email right now. Please try again in a moment.');
    }
  }

  if (step === 'otp') {
    var otpInput = document.getElementById('otp');
    var otpForm = document.getElementById('recover-otp-form');
    var otpErr = document.getElementById('otp-error');
    var boxes = Array.prototype.slice.call(document.querySelectorAll('#otp-boxes .otp-box'));

    function setOtpError(message) {
      if (!otpErr) return;
      otpErr.textContent = message;
      otpErr.style.display = 'block';
    }
    function clearOtpError() {
      if (!otpErr) return;
      otpErr.textContent = '';
      otpErr.style.display = 'none';
    }

    function syncOtpValue() {
      var v = boxes.map(function(b){ return b.value || ''; }).join('');
      if (otpInput) otpInput.value = v;
      boxes.forEach(function(b, i) {
        b.classList.toggle('filled', b.value !== '');
        b.classList.toggle('has-error', otpErr && otpErr.style.display === 'block');
      });
    }

    if (error === 'empty') setOtpError('Please enter the 6-digit code.');
    else if (error === 'invalid') setOtpError('The OTP is incorrect. Please check your email and try again.');
    else if (error === 'expired') setOtpError('This code has expired. click the Resend to get a new one.');
    else if (error === 'send_failed') setOtpError('We could not send the code to your email right now. Use the Resend link to try again.');
    else if (error === 'resend_failed') setOtpError('We could not resend the code right now. Please try again in a moment.');

    if (otpForm && boxes.length) {
      otpForm.setAttribute('novalidate','novalidate');

      boxes.forEach(function(box, i) {
        box.addEventListener('input', function() {
          var v = box.value.replace(/[^0-9]/g, '');
          box.value = v;
          if (v !== '' && i < boxes.length - 1) {
            boxes[i + 1].focus();
          }
          clearOtpError();
          syncOtpValue();
        });

        box.addEventListener('keydown', function(e) {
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

        box.addEventListener('paste', function(e) {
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

      otpForm.addEventListener('submit', function(e){
        syncOtpValue();
        var v = otpInput ? otpInput.value.trim() : '';
        if (!/^\d{6}$/.test(v)) {
          e.preventDefault();
          e.stopPropagation();
          setOtpError('Please enter the complete 6-digit code.');
          boxes.forEach(function(b){ b.classList.add('has-error'); });
        }
      });
    }

    if (window.history && window.history.replaceState) {
      var oUrl = new URL(window.location.href);
      oUrl.searchParams.delete('error');
      oUrl.searchParams.delete('sent');
      oUrl.searchParams.delete('resent');
      var oClean = oUrl.searchParams.toString();
      var oCleanUrl = oUrl.pathname + (oClean ? '?' + oClean : '');
      window.history.replaceState({}, document.title, oCleanUrl);
    }
  }
})();

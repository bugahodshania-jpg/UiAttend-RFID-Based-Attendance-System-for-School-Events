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
  errorDiv.style.color = 'red';
  errorDiv.style.fontSize = '13px';
  errorDiv.style.marginTop = '2px';
  errorDiv.style.marginBottom = '0';
  errorDiv.style.textAlign = 'left';
  errorDiv.style.whiteSpace = 'normal';
  errorDiv.textContent = message;
  // Prefer inserting after password-wrapper if present; otherwise after the input
  var wrapper = fieldInput.closest ? fieldInput.closest('.password-wrapper') : null;
  var container = wrapper ? wrapper.parentNode : fieldInput.parentNode;
  var afterNode = wrapper || fieldInput;
  if (container && container.insertBefore) {
    container.insertBefore(errorDiv, afterNode.nextSibling);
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
  // Compact, centered error styling to match other pages
  div.style.color = '#dc2626';
  div.style.fontSize = '12px';
  div.style.fontWeight = '500';
  div.style.marginTop = '6px';
  div.style.marginBottom = '2px';
  div.style.textAlign = 'center';
  div.style.width = '100%';
  div.style.whiteSpace = 'normal';
  div.textContent = message;
  anchor.parentNode.insertBefore(div, anchor.nextSibling);
}

(function initRecover() {
  var params = new URLSearchParams(window.location.search);
  var step = params.get('step') || 'email';
  var error = params.get('error');

  if (step === 'email') {
  // ===============================
  // USERNAME LIVE VALIDATION
  // ===============================
  var usernameInput = document.getElementById('username');

  if (usernameInput) {
      function validateUsernameLive() {
          var raw = usernameInput.value.trim();

          if (!raw) {
              showErrorMessage('username', 'This field is required.');
              return false;
          }

          // Reject uppercase letters
          if (/[A-Z]/.test(raw)) {
              showErrorMessage('username', 'Uppercase letters are not allowed. Use lowercase only.');
              return false;
          }

          // Reject spaces
          if (/\s/.test(raw)) {
              showErrorMessage('username', 'Spaces are not allowed.');
              return false;
          }

          // Only letters and underscore allowed
          if (/[^a-z_]/.test(raw)) {
              showErrorMessage('username', 'Only lowercase letters and underscore (_) are allowed.');
              return false;
          }

          // Must be firstname_lastname format
          if (!/^[a-z]+_[a-z]+$/.test(raw)) {
              showErrorMessage('username', 'Use format: firstname_lastname');
              return false;
          }

          // No numbers allowed
          if (/\d/.test(raw)) {
              showErrorMessage('username', 'Numbers are not allowed.');
              return false;
          }

          // Ensure both parts are at least 2 characters
          var parts = raw.split('_');
          if (parts[0].length < 2 || parts[1].length < 2) {
              showErrorMessage('username', 'Each name must be at least 2 characters.');
              return false;
          }

          clearError('username');
          return true;
      }

      usernameInput.addEventListener('input', validateUsernameLive);
      usernameInput.addEventListener('change', validateUsernameLive);
      usernameInput.addEventListener('blur', validateUsernameLive);

      // Prevent form submission if username is invalid
      var formEl = document.getElementById('recover-email-form');
      if (formEl) {
          formEl.addEventListener('submit', function (e) {
              if (!validateUsernameLive()) {
                  e.preventDefault();
                  e.stopPropagation();
              }
          });
      }
  }

    // ID number stage (recover.php uses idnum now)
    var idInput = document.getElementById('idnum');
    var form = document.getElementById('recover-email-form');
    if (form) { try { form.setAttribute('novalidate','novalidate'); } catch(e) {} }

    if (error === 'empty_id') {
      showErrorMessage('idnum', 'This field is required');
    } else if (error === 'invalid_id') {
      showErrorMessage('idnum', 'Please enter ID in format: xxxx-xxxx');
    } else if (error === 'unknown_id') {
      showErrorMessage('idnum', 'ID not found');
    }

    if (idInput) {
      // Live validation: letters not allowed; only dash is allowed as special character; enforce xxxx-xxxx format
      function validateIdLive() {
        var raw = idInput.value || '';
        if (!raw) {
          showErrorMessage('idnum', 'This field is required');
          return false;
        }
        if (/[A-Za-z]/.test(raw)) {
          showErrorMessage('idnum', 'ID does not contain letters');
          return false;
        }
        if (/[^0-9-]/.test(raw)) {
          showErrorMessage('idnum', 'Dash (-) is the only allowed special character.');
          return false;
        }
        if (!/^\d{4}-\d{4}$/.test(raw)) {
          showErrorMessage('idnum', 'Please enter ID in format: xxxx-xxxx');
          return false;
        }
        clearError('idnum');
        return true;
      }

      idInput.addEventListener('input', validateIdLive);
      idInput.addEventListener('change', validateIdLive);
      idInput.addEventListener('blur', validateIdLive);

      // Prevent form submission if there is any validation error; only submit when format is correct
      var formEl = document.getElementById('recover-email-form');
      if (formEl && formEl.addEventListener) {
        formEl.addEventListener('submit', function(e){
          var ok = validateIdLive();
          if (!ok) {
            e.preventDefault();
            e.stopPropagation();
          }
        });
      }
    }
  }

  if (step === 'questions') {
    if (error === 'empty') {
      var msg = 'Please fill in all answers.';
      showErrorMessage('a1', msg);
      showErrorMessage('a2', msg);
      showErrorMessage('a3', msg);
    } else if (error === 'mismatch') {
      var mm = 'Answers did not match. Try again.';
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
  }
})();
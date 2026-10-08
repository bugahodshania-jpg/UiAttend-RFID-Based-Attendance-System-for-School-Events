// Disable browser back navigation while on the dashboard (logged-in state)
(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

// Sidebar toggle (mobile drawer) + account popover
document.addEventListener('DOMContentLoaded', function(){
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebar-overlay');
  var toggle  = document.getElementById('menu-toggle');

  function closeSidebar(){
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
  }

  if (toggle && sidebar && overlay) {
    toggle.addEventListener('click', function(){
      sidebar.classList.add('open');
      overlay.classList.add('show');
    });
    overlay.addEventListener('click', closeSidebar);
  }

  var profileBtn = document.getElementById('profile-btn');
  var popover    = document.getElementById('account-drawer');

  function closeAccount(){
    if (!popover) return;
    popover.classList.remove('open');
    popover.setAttribute('aria-hidden', 'true');
    if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
  }

  if (profileBtn && popover) {
    profileBtn.addEventListener('click', function(e){
      e.stopPropagation();
      var isOpen = popover.classList.toggle('open');
      popover.setAttribute('aria-hidden', String(!isOpen));
      profileBtn.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', function(e){
      if (!popover.classList.contains('open')) return;
      if (popover.contains(e.target)) return;
      closeAccount();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') closeAccount();
    });
  }

  // Profile information edit mode
  (function initProfileEdit(){
    var editBtn = document.getElementById('edit-profile-btn');
    var cancelBtn = document.getElementById('cancel-profile-edit');
    var closeBtn = document.getElementById('close-profile-edit');
    var modal = document.getElementById('profile-edit-modal');
    var editForm = document.getElementById('profile-edit-form');
    var profileError = document.getElementById('profile-notice-error');
    if (!editBtn || !modal || !editForm) return;

    function openModal(){
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
    }

    function closeModal(){
      editForm.reset();
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
    }

    editBtn.addEventListener('click', function(){
      openModal();
      var firstInput = document.getElementById('edit_first_name');
      if (firstInput) firstInput.focus();
    });

    if (cancelBtn) {
      cancelBtn.addEventListener('click', closeModal);
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', function(e){
      if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.classList.contains('open')) {
        closeModal();
      }
    });

    function updateAgeFromDob(){
      var dob = document.getElementById('edit_date_of_birth');
      var age = document.getElementById('edit_age');
      if (!dob || !age || !dob.value) return;
      var birthDate = new Date(dob.value + 'T00:00:00');
      var today = new Date();
      if (birthDate > today) return;
      var years = today.getFullYear() - birthDate.getFullYear();
      var hasBirthdayPassed = today.getMonth() > birthDate.getMonth() || (today.getMonth() === birthDate.getMonth() && today.getDate() >= birthDate.getDate());
      if (!hasBirthdayPassed) years--;
      age.value = String(Math.max(0, years));
    }

    var dobInput = document.getElementById('edit_date_of_birth');
    if (dobInput) {
      dobInput.addEventListener('change', updateAgeFromDob);
    }

    if (profileError) {
      openModal();
      var firstInputOnError = document.getElementById('edit_first_name');
      if (firstInputOnError) {
        setTimeout(function(){
          firstInputOnError.focus();
        }, 50);
      }
    }

    function validateAndConfirmSave(){
      var username = document.getElementById('edit_username');
      var email = document.getElementById('edit_email');
      var dob = document.getElementById('edit_date_of_birth');
      var age = document.getElementById('edit_age');
      var errors = [];

      if (!editForm.checkValidity()) errors.push('Please complete all required profile fields.');
      if (username && username.value && !/^[A-Za-z0-9_]{3,30}$/.test(username.value.trim())) {
        errors.push('Username must be 3-30 characters and use only letters, numbers, or underscores.');
      }
      if (email && email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        errors.push('Please enter a valid email address.');
      }
      if (dob && dob.value) {
        var pickedDate = new Date(dob.value + 'T00:00:00');
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (pickedDate > today) errors.push('Date of birth cannot be in the future.');
      }
      if (age && age.value !== '') {
        var ageValue = Number(age.value);
        if (!Number.isInteger(ageValue) || ageValue < 0 || ageValue > 120) {
          errors.push('Age must be a valid number from 0 to 120.');
        }
      }
      var schoolCollege = document.getElementById('edit_college');
      var schoolProgram = document.getElementById('edit_program');
      var schoolYear = document.getElementById('edit_year_level');
      var schoolRfid = document.getElementById('edit_rfid_uid');
      if (schoolCollege && !String(schoolCollege.value || '').trim()) errors.push('College is required.');
      if (schoolProgram && !String(schoolProgram.value || '').trim()) errors.push('Program is required.');
      if (schoolYear && !String(schoolYear.value || '').trim()) errors.push('Year is required.');
      if (schoolRfid && String(schoolRfid.value || '').trim()) {
        var rfidValue = String(schoolRfid.value || '').replace(/\s+/g, '').toUpperCase();
        schoolRfid.value = rfidValue;
        if (!/^[A-Z0-9]{8,20}$/.test(rfidValue)) {
          errors.push('RFID UID must be 8–20 letters or numbers, with no spaces.');
        }
      }

      if (errors.length) {
        alert(errors.join('\n'));
        return;
      }
      if (typeof requirePassword === 'function') {
        requirePassword('profile-edit-form');
      } else {
        HTMLFormElement.prototype.submit.call(editForm);
      }
    }

    var saveBtn = document.getElementById('save-profile-edit');
    if (saveBtn) {
      saveBtn.addEventListener('click', validateAndConfirmSave);
    }

    if (typeof window.closePwdModal === 'function') {
      var origClosePwd = window.closePwdModal;
      window.closePwdModal = function(){
        origClosePwd();
        document.body.classList.remove('modal-open');
      };
    }
  })();

  (function initProfileSecurityQuestions(){
    var openBtn = document.getElementById('edit-sq-btn');
    var cancelBtn = document.getElementById('cancel-profile-sq');
    var saveBtn = document.getElementById('save-profile-sq');
    var modal = document.getElementById('profile-sq-modal');
    var form = document.getElementById('profile-sq-form');
    var sqError = document.getElementById('sq-notice-error');
    var q1 = document.getElementById('sq_q1');
    var q2 = document.getElementById('sq_q2');
    var q3 = document.getElementById('sq_q3');
    if (!openBtn || !modal || !form) return;

    function openModal(){
      if (typeof window.openSecurityQuestionsModal === 'function') {
        window.openSecurityQuestionsModal();
      } else {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
      }
      refreshQuestionDisables();
    }

    function closeModal(){
      ['sq_q1','sq_a1','sq_q2','sq_a2','sq_q3','sq_a3'].forEach(clearFieldError);
      if (typeof window.closeSecurityQuestionsModal === 'function') {
        window.closeSecurityQuestionsModal();
      } else {
        form.reset();
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
      }
      refreshQuestionDisables();
    }

    function clearFieldError(fieldId){
      var existing = document.getElementById(fieldId + '-error');
      if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
    }

    function showFieldError(fieldId, message){
      var existing = document.getElementById(fieldId + '-error');
      if (existing) {
        existing.textContent = message;
        return;
      }
      var host = document.getElementById(fieldId);
      if (!host) return;
      var err = document.createElement('div');
      err.id = fieldId + '-error';
      err.className = 'sq-field-error';
      err.textContent = message;
      var wrapper = host.closest('.password-wrapper');
      if (wrapper && wrapper.parentNode) {
        wrapper.parentNode.insertBefore(err, wrapper.nextSibling);
      } else if (host.parentNode) {
        host.parentNode.insertBefore(err, host.nextSibling);
      }
    }

    function refreshQuestionDisables(){
      var selects = [q1, q2, q3];
      var chosen = selects.map(function(sel){ return sel && sel.value ? sel.value : ''; }).filter(Boolean);
      selects.forEach(function(sel){
        if (!sel) return;
        Array.prototype.forEach.call(sel.options, function(opt){
          if (!opt.value) return;
          opt.disabled = chosen.indexOf(opt.value) !== -1 && sel.value !== opt.value;
        });
      });
    }

    function validateAnswer(fieldId){
      var el = document.getElementById(fieldId);
      if (!el) return true;
      var raw = el.value || '';
      if (/^\s|\s$/.test(raw)) {
        showFieldError(fieldId, 'No leading or trailing spaces');
        return false;
      }
      var value = raw.trim();
      if (value === '') {
        clearFieldError(fieldId);
        return false;
      }
      if (!/^[A-Za-z0-9 .'-]+$/.test(value)) {
        showFieldError(fieldId, "Only letters, numbers, spaces, periods (.), apostrophes ('), or hyphens (-) allowed.");
        return false;
      }
      if (value.length < 3) {
        showFieldError(fieldId, 'Must be at least 3 characters');
        return false;
      }
      if (value.length > 50) {
        showFieldError(fieldId, 'Maximum of 50 characters only');
        return false;
      }
      clearFieldError(fieldId);
      return true;
    }

    function validateAndConfirmSave(){
      var order = ['sq_q1','sq_a1','sq_q2','sq_a2','sq_q3','sq_a3'];
      order.forEach(clearFieldError);
      for (var i = 0; i < order.length; i++) {
        var fieldId = order[i];
        var field = document.getElementById(fieldId);
        if (!field) continue;
        var val = (field.value || '').trim();
        if (field.tagName === 'SELECT') val = field.value;
        if (!val) {
          showFieldError(fieldId, 'This field is required');
          try { field.focus(); } catch (e) {}
          return;
        }
      }
      if ([q1.value, q2.value, q3.value].filter(function(v, idx, arr){ return arr.indexOf(v) !== idx; }).length) {
        showFieldError('sq_q3', 'Please choose three different security questions.');
        return;
      }
      var answerIds = ['sq_a1','sq_a2','sq_a3'];
      for (var j = 0; j < answerIds.length; j++) {
        if (!validateAnswer(answerIds[j])) {
          try { document.getElementById(answerIds[j]).focus(); } catch (e) {}
          return;
        }
      }
      if (typeof requirePassword === 'function') {
        requirePassword('profile-sq-form');
      } else {
        HTMLFormElement.prototype.submit.call(form);
      }
    }

    openBtn.addEventListener('click', function(e){
      if (e && e.stopPropagation) e.stopPropagation();
      openModal();
      if (q1) {
        try { q1.focus(); } catch (err) {}
      }
    });
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (saveBtn) saveBtn.addEventListener('click', validateAndConfirmSave);
    modal.addEventListener('click', function(e){
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });
    [q1, q2, q3].forEach(function(sel){
      if (!sel) return;
      sel.addEventListener('change', function(){
        clearFieldError(sel.id);
        refreshQuestionDisables();
      });
    });
    ['sq_a1','sq_a2','sq_a3'].forEach(function(fieldId){
      var el = document.getElementById(fieldId);
      if (!el) return;
      var handler = function(){ validateAnswer(fieldId); };
      el.addEventListener('input', handler);
      el.addEventListener('blur', handler);
    });
    if (sqError) {
      openModal();
      if (q1) {
        setTimeout(function(){ q1.focus(); }, 50);
      }
    }
    refreshQuestionDisables();
  })();

  // Password form: show/hide, strength + match hints, submit guard
  (function initPasswordForm(){
    var form = document.getElementById('pwd-form');
    if (!form) return;

    var currentInput = document.getElementById('current_password');
    var newInput = document.getElementById('new_password');
    var confirmInput = document.getElementById('confirm_password');
    var strengthHint = document.getElementById('strength-hint');
    var matchHint = document.getElementById('match-hint');
    var verifyHint = document.getElementById('verify-hint');
    var currentVerified = false;
    var verifyTimer = null;

    function passwordsAreSame(){
      return currentInput && newInput && currentInput.value !== '' && newInput.value !== '' && currentInput.value === newInput.value;
    }

    function updateStrengthHint(){
      if (!newInput || !strengthHint) return;
      var v = newInput.value;
      var score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      if (v === '') { strengthHint.textContent = 'Strength: —'; strengthHint.className = 'pwd-hint'; return; }
      if (passwordsAreSame()) {
        strengthHint.textContent = 'New password must be different from your current password.';
        strengthHint.className = 'pwd-hint weak';
        return;
      }
      if (score >= 4) { strengthHint.textContent = 'Strength: Strong'; strengthHint.className = 'pwd-hint strong'; }
      else if (score >= 2) { strengthHint.textContent = 'Strength: Medium'; strengthHint.className = 'pwd-hint'; }
      else { strengthHint.textContent = 'Strength: Weak'; strengthHint.className = 'pwd-hint weak'; }
    }

    function setLocked(locked){
      currentVerified = !locked;
      if (newInput) newInput.disabled = locked;
      if (confirmInput) { confirmInput.disabled = locked; confirmInput.value = ''; }
      if (matchHint) { matchHint.textContent = 'Must match the new password.'; matchHint.className = 'pwd-hint'; }
      if (strengthHint) { strengthHint.textContent = 'Strength: —'; strengthHint.className = 'pwd-hint'; }
    }

    function verifyCurrent(){
      if (verifyTimer) clearTimeout(verifyTimer);
      verifyTimer = setTimeout(function(){
        var v = currentInput.value;
        if (verifyHint) {
          if (v === '') {
            setLocked(true);
            verifyHint.textContent = 'Enter your current password to unlock the fields below.';
            verifyHint.className = 'pwd-hint';
            return;
          }
          verifyHint.textContent = 'Verifying current password\u2026';
          verifyHint.className = 'pwd-hint';
        }
        var body = new URLSearchParams();
        body.append('action', 'verify_password');
        body.append('current_password', v);
        fetch('Profile.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString() })
          .then(function(res){ return res.json(); })
          .then(function(data){
            if (data.ok) {
              setLocked(false);
              if (verifyHint) {
                verifyHint.textContent = data.message || 'Current password verified.';
                verifyHint.className = 'pwd-hint match-ok';
              }
            } else {
              setLocked(true);
              if (verifyHint) {
                verifyHint.textContent = data.message || 'Current password does not match.';
                verifyHint.className = 'pwd-hint match-bad';
              }
            }
          })
          .catch(function(){
            setLocked(true);
            if (verifyHint) {
              verifyHint.textContent = 'Could not verify your password. Please try again.';
              verifyHint.className = 'pwd-hint match-bad';
            }
          });
      }, 450);
    }

    // Eye toggles
    document.querySelectorAll('.eye-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var target = document.getElementById(this.getAttribute('data-target'));
        if (!target) return;
        var visible = this.classList.toggle('visible');
        target.type = visible ? 'text' : 'password';
      });
    });

    // Verify current password against the database before unlocking the fields
    if (currentInput) {
      currentInput.addEventListener('input', verifyCurrent);
      currentInput.addEventListener('input', updateStrengthHint);
      currentInput.addEventListener('change', verifyCurrent);
      if (currentInput.value !== '') verifyCurrent();
    }

    // Live strength evaluation
    if (newInput && strengthHint) {
      newInput.addEventListener('input', updateStrengthHint);
    }

    // Live match hint
    function checkMatch(){
      if (!confirmInput || !matchHint) return;
      var v = confirmInput.value;
      var n = newInput ? newInput.value : '';
      if (v === '') { matchHint.textContent = 'Must match the new password.'; matchHint.className = 'pwd-hint'; return; }
      if (v === n) { matchHint.textContent = 'Passwords match.'; matchHint.className = 'pwd-hint match-ok'; }
      else { matchHint.textContent = 'Passwords do not match yet.'; matchHint.className = 'pwd-hint match-bad'; }
    }

    if (confirmInput) {
      confirmInput.addEventListener('input', checkMatch);
      if (newInput) newInput.addEventListener('input', checkMatch);
    }

    // Submit guards (client side, server re-validates)
    form.addEventListener('submit', function(e){
      var errors = [];
      if (!currentVerified) errors.push('Verify your current password first.');
      if (!currentInput.value || !newInput.value || !confirmInput.value) errors.push('All password fields are required.');
      if (passwordsAreSame()) errors.push('New password must be different from your current password.');
      if (newInput.value !== confirmInput.value) errors.push('New password and confirmation do not match.');
      if (newInput.value.length > 0 && newInput.value.length < 8) errors.push('New password must be at least 8 characters long.');
      if (errors.length) {
        e.preventDefault();
        alert(errors.join('\n'));
      }
    });
  })();

  (function initSchoolProgramSelect() {
    var collegeEl = document.getElementById('edit_college');
    var programEl = document.getElementById('edit_program');
    var catalogNode = document.getElementById('school-catalog');
    if (!collegeEl || !programEl) return;
    var catalog = {};
    try {
      catalog = JSON.parse((catalogNode && catalogNode.textContent) || '{}') || {};
    } catch (e) {
      catalog = {};
    }
    function fillPrograms(selectedProgram) {
      var collegeName = collegeEl.value || '';
      var programs = (catalog[collegeName] || []).slice();
      var legacyCollege = programEl.getAttribute('data-legacy-college') || '';
      var legacyProgram = programEl.getAttribute('data-current') || '';
      if (collegeName && collegeName === legacyCollege && legacyProgram && programs.indexOf(legacyProgram) === -1) {
        programs.push(legacyProgram);
      }
      programEl.innerHTML = '';
      var first = document.createElement('option');
      first.value = '';
      first.textContent = programs.length ? 'Select program' : 'Select college first';
      programEl.appendChild(first);
      programs.forEach(function (name) {
        var opt = document.createElement('option');
        opt.value = name;
        opt.textContent = name;
        if (selectedProgram && selectedProgram === name) opt.selected = true;
        programEl.appendChild(opt);
      });
    }
    collegeEl.addEventListener('change', function () {
      fillPrograms('');
    });
  })();

  // Auto-dismiss toasts + strip toast query params from URL
  document.querySelectorAll('.toast-success').forEach(function(toast){
    setTimeout(function(){ toast.style.display = 'none'; }, 4000);
  });
  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    if (url.searchParams.has('password')) url.searchParams.delete('password');
    if (url.searchParams.has('error')) url.searchParams.delete('error');
    if (url.searchParams.has('profile')) url.searchParams.delete('profile');
    if (url.searchParams.has('info_error')) url.searchParams.delete('info_error');
    if (url.searchParams.has('sq')) url.searchParams.delete('sq');
    if (url.searchParams.has('sq_error')) url.searchParams.delete('sq_error');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});

// Global navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

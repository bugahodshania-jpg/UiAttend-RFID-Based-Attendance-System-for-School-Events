// password show
var eyeicon = document.getElementById('eyeicon');
var password = document.getElementById('password');
if (eyeicon && password) {
  eyeicon.onclick = function () {
    if (password.type === 'password') {
      password.type = 'text';
      eyeicon.classList.remove('fa-eye-slash');
      eyeicon.classList.add('fa-eye');
    } else {
      password.type = 'password';
      eyeicon.classList.remove('fa-eye');
      eyeicon.classList.add('fa-eye-slash');
    }
  };
}

// Simplified showErrorMessage (adapted from register.js)
function showErrorMessage(fieldId, message) {
  var fieldInput = document.getElementById(fieldId);
  if (!fieldInput) return;

  var existing = document.getElementById(fieldId + '-error');
  if (existing) existing.remove();

  var errorDiv = document.createElement('div');
  errorDiv.id = fieldId + '-error';
  errorDiv.style.color = 'red';
  errorDiv.style.fontSize = '13px';
  errorDiv.style.marginTop = '2px';
  errorDiv.textContent = message;

  // Insert after the input's parent to keep spacing consistent
  var parent = fieldInput.parentNode;
  if (parent && parent.parentNode) {
    // If the parent is a wrapper (like .password-wrapper), append after wrapper
    parent.parentNode.insertBefore(errorDiv, parent.nextSibling);
  } else if (fieldInput.nextSibling) {
    fieldInput.parentNode.insertBefore(errorDiv, fieldInput.nextSibling);
  } else {
    fieldInput.parentNode.appendChild(errorDiv);
  }
}

// One-time success modal after account activation
(function handleActivationSuccess() {
  var params = new URLSearchParams(window.location.search);
  if (params.get('setup') !== 'complete') return;
  var modal = document.getElementById('activationSuccessModal');
  if (modal) {
    if (params.get('awaiting_privileges') === '1') {
      var activationText = document.getElementById('activationSuccessText');
      if (activationText) activationText.textContent = 'Your setup is complete. Sign in with your username and new password when the Super Admin session is free.';
    }
    var closeModal = function () {
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
    };
    var closeBtn = document.getElementById('activationSuccessClose');
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeModal();
    });
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    try { closeBtn.focus(); } catch (e) {}
  }
  if (window.history && window.history.replaceState) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }
})();

// One-time success modal after password reset
(function handleResetSuccess() {
  var params = new URLSearchParams(window.location.search);
  var reset = params.get('reset');
  if (reset === 'success') {
    var modal = document.getElementById('resetSuccessModal');
    if (modal) {
      var closeModal = function () {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      };
      var closeBtn = document.getElementById('resetSuccessClose');
      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
      });
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      try { closeBtn.focus(); } catch (e) {}
    }
    if (window.history && window.history.replaceState) {
      var url = window.location.pathname;
      window.history.replaceState({}, document.title, url);
    }
  }
})();

// Required-field validation for login (inline, no refresh)
document.addEventListener('DOMContentLoaded', function(){
  var form = document.querySelector('form');
  var u = document.getElementById('username');
  var p = document.getElementById('password');
  if (!form) return;

  // Clear only the generic required message while typing
  form.addEventListener('input', function(ev){
    var t = ev.target;
    if (!t || (t.id !== 'username' && t.id !== 'password')) return;
    var v = (t.value || '').trim();
    if (v !== '') {
      var errEl = document.getElementById(t.id + '-error');
      if (errEl && /this field is required/i.test(errEl.textContent || '')) {
        if (errEl.parentNode) errEl.parentNode.removeChild(errEl);
      }
    }
  }, true);

  form.addEventListener('submit', function(e){
    var blocked = false;
    if (u && (u.value || '').trim() === '') {
      showErrorMessage('username', 'This field is required.');
      blocked = true;
    }
    if (p && (p.value || '').trim() === '') {
      showErrorMessage('password', 'This field is required.');
      blocked = true;
    }
    if (blocked) {
      e.preventDefault();
      if (u && (u.value || '').trim() === '') u.focus();
      else if (p) p.focus();
    }
  });
});

// One-time success modal after registration (shown on login page)
(function handleRegistrationSuccess() {
  var params = new URLSearchParams(window.location.search);
  var reg = params.get('registered');
  if (reg === 'success') {
    var modal = document.getElementById('regSuccessModal');
    if (modal) {
      var closeModal = function () {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      };
      var closeBtn = document.getElementById('regSuccessClose');
      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
      });
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      try { closeBtn.focus(); } catch (e) {}
    }
    if (window.history && window.history.replaceState) {
      var url = window.location.pathname;
      window.history.replaceState({}, document.title, url);
    }
  }
})();

// Resume back-button block if a lock deadline exists
(function resumeBackBlockFromDeadline(){
  try {
    var dl = parseInt((localStorage.getItem('lock_deadline')||'0'), 10);
    if (dl && dl > Date.now()) {
      if (window.history && window.history.pushState) {
        // Push two guard states to resist multiple back presses
        try {
          window.history.pushState(null, document.title, window.location.href);
          window.history.pushState(null, document.title, window.location.href);
        } catch(e) {}
        var backBlocker = function(){
          try { history.pushState(null, document.title, window.location.href); } catch(e) {}
          try { window.location.replace(window.location.pathname); } catch(e) {}
        };
        window.onpopstate = backBlocker;
        try { window.addEventListener('popstate', backBlocker, true); } catch(e) {}
        // Reapply on page show/visibility
        try { window.addEventListener('pageshow', backBlocker, true); } catch(e) {}
        try { document.addEventListener('visibilitychange', function(){ if (document.visibilityState === 'visible') backBlocker(); }, true); } catch(e) {}
      }
      // Prevent Backspace from navigating back when not typing
      try {
        document.addEventListener('keydown', function(e){
          var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
          if (e.key === 'Backspace' && tag !== 'input' && tag !== 'textarea') {
            e.preventDefault();
          }
        }, true);
      } catch(e) {}
    }
  } catch(e) {}
})();

// Map server error flags to UI messages
(function handleLoginErrors() {
  var params = new URLSearchParams(window.location.search);
  var err = params.get('error');
  var remainParam = params.get('remain');
  var remainSeconds = remainParam ? parseInt(remainParam, 10) : 0;
  var forgot = document.getElementById('forgot-section');
  var orSep = document.getElementById('or-separator');
  var lockoutBox = document.getElementById('lockout');

  if (!err) {
    // Reset consecutive error counter when no error
    try { sessionStorage.setItem('login_err_count', '0'); } catch (e) {}
    if (forgot) forgot.style.display = 'none';
    if (orSep) orSep.style.display = 'none';
    if (params.get('setup') === 'sent') {
      showErrorMessage('username', 'If the account uses an activation link, a new link is on its way. For a temporary password, ask the account creator to generate a new one.');
      if (window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, window.location.pathname);
      }
    }
    return;
  }

  // Show inline error messages
  switch (err) {
    case 'user':
      showErrorMessage('username', 'Username does not exist.');
      break;
    case 'inactive':
      showErrorMessage('username', 'Your account is inactive.');
      break;
    case 'pending':
      showErrorMessage('username', 'Your registration is awaiting admin approval.');
      break;
    case 'rejected':
      showErrorMessage('username', 'Your registration request was rejected.');
      break;
    case 'pass':
      showErrorMessage('password', 'Incorrect password.');
      break;
    case 'blocked':
      showErrorMessage('username', 'Your account has been blocked. Please contact the administrator.');
      break;
    case 'awaiting_privileges':
      var privilegesModal = document.getElementById('awaitingPrivilegesModal');
      if (privilegesModal) {
        var privilegesClose = document.getElementById('awaitingPrivilegesClose');
        var closePrivilegesModal = function () {
          privilegesModal.classList.remove('open');
          privilegesModal.setAttribute('aria-hidden', 'true');
        };
        if (privilegesClose) privilegesClose.addEventListener('click', closePrivilegesModal);
        privilegesModal.addEventListener('click', function (event) {
          if (event.target === privilegesModal) closePrivilegesModal();
        });
        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') closePrivilegesModal();
        });
        privilegesModal.classList.add('open');
        privilegesModal.setAttribute('aria-hidden', 'false');
        if (privilegesClose) privilegesClose.focus();
      }
      break;
    case 'sa_in_use':
      break;
    case 'sa_busy':
      break;
    case 'sa_session_expired':
    case 'session_expired':
      if (!document.getElementById('username-error')) {
        showErrorMessage('username', 'Your session expired. Please sign in again.');
      }
      break;
    case 'setup_pending':
      showErrorMessage('username', 'Finish account activation from your email. If the link expired, request a new one below.');
      break;
  }

  // Track consecutive errors and reveal Forgot Password after 2
  var count = 0;
  var skipErrCount = (err === 'awaiting_privileges' || err === 'sa_in_use' || err === 'sa_busy' || err === 'sa_session_expired' || err === 'session_expired' || err === 'setup_pending');
  if (!skipErrCount) {
  try { count = parseInt(sessionStorage.getItem('login_err_count') || '0', 10); } catch (e) {}
  count = isNaN(count) ? 0 : count;
  count += 1;
  try { sessionStorage.setItem('login_err_count', String(count)); } catch (e) {}

  if (count >= 2) {
    if (orSep) {
      orSep.style.display = 'flex';
      orSep.style.justifyContent = 'center';
      orSep.style.alignItems = 'center';
      orSep.style.margin = '8px 0 6px';
      // subtle color if not already styled by CSS
      orSep.style.color = orSep.style.color || '#9aa3b2';
    }
    if (forgot) {
      forgot.style.display = 'block';
      forgot.innerHTML = 'Forgot Password? <a href="./recover.php">Reset Here</a>';
    }
  }
  }

  // Clean the URL so the message doesn't persist on refresh, except when locked (we need `remain`)
  if (err !== 'locked' && window.history && window.history.replaceState) {
    var url = window.location.pathname;
    window.history.replaceState({}, document.title, url);
  }
})();

// Lockout handling: show countdown, disable UI and back button
(function handleLockout() {
  var params = new URLSearchParams(window.location.search);
  var err = params.get('error');
  var remainStr = params.get('remain');
  var remain = remainStr ? parseInt(remainStr, 10) : 0;
  var lockoutBox = document.getElementById('lockout');
  var form = document.querySelector('form');
  var navLinks = document.querySelectorAll('.nav-menu a, .logo-link');
  var registerLink = document.querySelector('.below a');
  var forgot = document.getElementById('forgot-section');
  var orSep = document.getElementById('or-separator');

  // Proceed even if lockoutBox is missing (UI message removed), we still need to disable interactions
  if (err !== 'locked' || !form) {
    return;
  }

  // Disable form elements
  var inputs = form.querySelectorAll('input, button');
  inputs.forEach(function (el) {
    el.disabled = true;
    el.classList.add('disabled');
    if (el.tagName === 'BUTTON') {
      el.style.opacity = '0.6';
      el.style.cursor = 'not-allowed';
    }
  });

  // Ensure Forgot Password UI is visible while locked
  if (orSep) {
    orSep.style.display = 'flex';
    orSep.style.justifyContent = 'center';
    orSep.style.alignItems = 'center';
  }
  if (forgot) {
    forgot.style.display = 'block';
  }

  // Disable nav interactions
  navLinks.forEach(function (a) {
    if (!a) return;
    a.setAttribute('aria-disabled', 'true');
    a.setAttribute('tabindex', '-1');
    a.dataset.href = a.getAttribute('href') || '';
    a.removeAttribute('href');
    a.style.pointerEvents = 'none';
    a.style.opacity = '0.6';
    a.style.cursor = 'not-allowed';
  });

  // Disable the Register link under the form while locked (Forgot Password remains active)
  if (registerLink) {
    registerLink.setAttribute('aria-disabled', 'true');
    registerLink.setAttribute('tabindex', '-1');
    registerLink.dataset.href = registerLink.getAttribute('href') || '';
    registerLink.removeAttribute('href');
    registerLink.style.pointerEvents = 'none';
    registerLink.style.opacity = '0.6';
    registerLink.style.cursor = 'not-allowed';
  }

  // Back button mitigation while locked
  try {
    if (window.history && window.history.pushState) {
      // Push two guard states to resist multiple back presses
      try {
        window.history.pushState(null, document.title, window.location.href);
        window.history.pushState(null, document.title, window.location.href);
      } catch(e) {}
      var backBlocker2 = function(){
        try { history.pushState(null, document.title, window.location.href); } catch(e) {}
        try { window.location.replace(window.location.pathname); } catch(e) {}
      };
      window.onpopstate = backBlocker2;
      try { window.addEventListener('popstate', backBlocker2, true); } catch(e) {}
      try { window.addEventListener('pageshow', backBlocker2, true); } catch(e) {}
      try { document.addEventListener('visibilitychange', function(){ if (document.visibilityState === 'visible') backBlocker2(); }, true); } catch(e) {}
    }
  } catch (e) {}

  // Determine remaining time using a persisted deadline if available
  var deadlineMs = 0;
  try { deadlineMs = parseInt((localStorage.getItem('lock_deadline')||'0'), 10) || 0; } catch(e) { deadlineMs = 0; }
  var now = Date.now();
  if (deadlineMs && deadlineMs > now) {
    // Recompute remain from persisted deadline (ignore URL remain)
    remain = Math.ceil((deadlineMs - now) / 1000);
  } else {
    // Seed a new deadline from the URL remain only if none exists
    if (!remain || isNaN(remain) || remain <= 0) {
      return; // nothing to count down
    }
    try { localStorage.setItem('lock_deadline', String(now + (remain*1000))); } catch(e) {}
    deadlineMs = now + (remain*1000);
  }

  // While locked, strip the `remain` param to avoid reseeding on refresh
  try {
    if (window.history && window.history.replaceState) {
      var cleaned = new URL(window.location.href);
      cleaned.searchParams.delete('remain');
      window.history.replaceState({}, document.title, cleaned.pathname + (cleaned.search ? ('?' + cleaned.searchParams.toString()) : ''));
      // Push a new state so immediate back navigations stay on this page
      try {
        window.history.pushState(null, document.title, window.location.href);
        window.history.pushState(null, document.title, window.location.href);
      } catch(e) {}
    }
  } catch(e) {}

  // No separate countdown element; inline error updates will show remaining time
  function updateInlineCountdown(s) {
    var t = Math.max(0, s|0);
    var errEl = document.getElementById('username-error');
    if (!errEl && typeof showErrorMessage === 'function') {
      // Create if missing
      try { showErrorMessage('username', 'Too many failed attempts. The account is locked for ' + t + ' seconds.'); } catch (e) {}
      errEl = document.getElementById('username-error');
    }
    if (errEl) errEl.textContent = 'Too many failed attempts. The account is locked for ' + t + ' seconds.';
  }
  // Deadline already persisted above if needed
  // initialize inline countdown if error element exists
  updateInlineCountdown(remain);
  var timer = setInterval(function () {
    remain -= 1;
    updateInlineCountdown(remain);
    if (remain <= 0) {
      clearInterval(timer);
      try { localStorage.removeItem('lock_deadline'); } catch(e) {}
      try {
        window.onpopstate = null;
        window.removeEventListener('popstate', backBlocker2, true);
      } catch(e) {}
      // Re-enable interactions by refreshing page (also clears err params)
      if (window.location && window.location.pathname) {
        window.location.replace(window.location.pathname);
      } else {
        window.location.reload();
      }
    }
  }, 1000);
})();

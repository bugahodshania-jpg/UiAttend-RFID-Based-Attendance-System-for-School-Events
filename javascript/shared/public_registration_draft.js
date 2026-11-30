(function () {
  'use strict';

  var registerKey = 'uiattend.publicRegistration.form.v1';
  var securityKey = 'uiattend.publicRegistration.security.v1';
  var maxAgeMs = 2 * 60 * 60 * 1000;

  function readDraft(key) {
    try {
      var draft = JSON.parse(sessionStorage.getItem(key) || 'null');
      if (draft && draft.savedAt && Date.now() - draft.savedAt < maxAgeMs) return draft;
      sessionStorage.removeItem(key);
    } catch (e) {}
    return null;
  }

  function saveDraft(key, draft) {
    try { sessionStorage.setItem(key, JSON.stringify(draft)); } catch (e) {}
  }

  function clearDrafts() {
    try {
      sessionStorage.removeItem(registerKey);
      sessionStorage.removeItem(securityKey);
    } catch (e) {}
  }

  var exited = false;
  function exitRegistration() {
    exited = true;
    clearDrafts();
  }

  function valuesFrom(form, names) {
    var values = {};
    names.forEach(function (name) {
      var field = form.elements.namedItem(name);
      if (field) values[name] = field.value;
    });
    return values;
  }

  function restoreValues(form, names, values) {
    if (!values || typeof values !== 'object') return;
    names.forEach(function (name) {
      var field = form.elements.namedItem(name);
      if (field && typeof values[name] === 'string') field.value = values[name];
    });
  }

  var registerForm = document.getElementById('registerForm');
  if (registerForm) {
    var registerNames = [
      'contact_number', 'email', 'fname', 'mname', 'lname', 'ename', 'bday', 'sex',
      'street', 'brgy', 'city', 'province', 'zipcode', 'country', 'uname', 'pass', 'repass'
    ];
    var registerDraft = readDraft(registerKey);
    var registerStep = registerDraft && registerDraft.step === 2 ? 2 : 1;
    if (registerDraft) {
      restoreValues(registerForm, registerNames, registerDraft.values);
      if (typeof calculateAge === 'function') calculateAge();
      document.addEventListener('DOMContentLoaded', function () {
        ['pass', 'repass'].forEach(function (name) {
          var field = registerForm.elements.namedItem(name);
          if (field && field.value) field.dispatchEvent(new Event('input', { bubbles: true }));
        });
      });
    }
    window.uiattendRegistrationDraftStep = registerStep;
    function saveRegistration() {
      if (exited) return;
      saveDraft(registerKey, {
        savedAt: Date.now(),
        step: registerStep,
        values: valuesFrom(registerForm, registerNames)
      });
    }
    window.uiattendRegistrationSetDraftStep = function (step) {
      registerStep = step === 2 ? 2 : 1;
      saveRegistration();
    };
    window.uiattendRegistrationClearDraft = exitRegistration;
    registerForm.addEventListener('input', saveRegistration);
    registerForm.addEventListener('change', saveRegistration);
    registerForm.addEventListener('submit', saveRegistration);
    window.addEventListener('pagehide', saveRegistration);
  }

  if (/\/login\.php$/i.test(location.pathname)) {
    clearDrafts();
  }

  var securityForm = document.getElementById('sqForm');
  if (securityForm && /\/registration_security_questions\.php$/i.test(location.pathname)) {
    var securityNames = ['q1', 'a1', 'q2', 'a2', 'q3', 'a3'];
    var username = securityForm.getAttribute('data-registration-username') || '';
    var securityDraft = readDraft(securityKey);
    if (securityDraft && securityDraft.username === username) {
      restoreValues(securityForm, securityNames, securityDraft.values);
      ['q1', 'q2', 'q3'].forEach(function (name) {
        var select = securityForm.elements.namedItem(name);
        if (select) select.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
    function saveSecurity() {
      if (exited) return;
      saveDraft(securityKey, {
        savedAt: Date.now(),
        username: username,
        values: valuesFrom(securityForm, securityNames)
      });
    }
    securityForm.addEventListener('input', saveSecurity);
    securityForm.addEventListener('change', saveSecurity);
    securityForm.addEventListener('submit', saveSecurity);
    window.addEventListener('pagehide', saveSecurity);
  }

  if (registerForm || (securityForm && /\/registration_security_questions\.php$/i.test(location.pathname))) {
    document.addEventListener('click', function (event) {
      if (event.target && event.target.closest && event.target.closest('a')) exitRegistration();
    }, true);
    window.addEventListener('pageshow', function (event) {
      if (event.persisted && exited) location.reload();
    });
  }

  window.uiattendClearPublicRegistrationDrafts = exitRegistration;
})();

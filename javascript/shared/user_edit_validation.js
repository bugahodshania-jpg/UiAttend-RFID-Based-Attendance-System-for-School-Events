(function () {
  'use strict';

  var form;
  var original = {};
  var fields = {
    'edit-userid-display': 'ID Number',
    'edit-role-display': 'Role',
    'edit-username-display': 'Username',
    'edit-email': 'Email',
    'edit-first-name': 'First Name',
    'edit-middle-name': 'Middle Name',
    'edit-last-name': 'Last Name',
    'edit-extension-name': 'Extension Name',
    'edit-dob': 'Birthdate',
    'edit-sex': 'Sex',
    'edit-street': 'Purok / Street',
    'edit-barangay': 'Barangay',
    'edit-city': 'City / Municipality',
    'edit-province': 'Province',
    'edit-zip': 'Zip Code',
    'edit-college': 'College',
    'edit-program': 'Program',
    'edit-year-level': 'Year'
  };

  function value(id) {
    var el = document.getElementById(id);
    return el ? String(el.value || '').trim() : '';
  }

  function error(id, message) {
    var el = document.getElementById(id);
    if (!el) return;
    var node = document.getElementById(id + '-error');
    if (!message) {
      if (node) node.remove();
      el.style.borderColor = '';
      el.removeAttribute('aria-invalid');
      return;
    }
    if (!node) {
      node = document.createElement('div');
      node.id = id + '-error';
      node.className = 'field-error';
      node.setAttribute('role', 'alert');
      (el.closest('.view-field') || el.parentNode).appendChild(node);
    }
    node.textContent = message;
    el.style.borderColor = '#dc2626';
    el.setAttribute('aria-invalid', 'true');
  }

  function changed(id) { return value(id) !== (original[id] || ''); }

  function birthdateError(raw) {
    if (!raw) return 'Birthdate is required.';
    if (!/^\d{4}-\d{2}-\d{2}$/.test(raw)) return 'Enter a valid birthdate.';
    var date = new Date(raw + 'T00:00:00');
    if (isNaN(date.getTime()) || date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0') !== raw) return 'Enter a valid birthdate.';
    var today = new Date();
    var age = today.getFullYear() - date.getFullYear() - (today.getMonth() < date.getMonth() || (today.getMonth() === date.getMonth() && today.getDate() < date.getDate()) ? 1 : 0);
    return age >= 18 ? '' : 'User must be at least 18 years old.';
  }

  function validate(id) {
    var el = document.getElementById(id);
    if (!el) return true;
    var v = value(id), label = fields[id], message = '';
    if (!changed(id)) { error(id, ''); return true; }
    if (id === 'edit-userid-display') message = 'ID Number cannot be changed here.';
    else if (id === 'edit-role-display' && !['User', 'Admin', 'SuperAdmin'].includes(v)) message = 'Choose a valid role.';
    else if (id === 'edit-username-display' && !/^[a-z]+_[a-z]+$/.test(v)) message = 'Use lowercase firstname_lastname format.';
    else if (id === 'edit-email' && (v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v))) message = 'Enter a valid email address (up to 100 characters).';
    else if (['edit-first-name', 'edit-middle-name', 'edit-last-name'].includes(id)) {
      if (!v && id !== 'edit-middle-name') message = label + ' is required.';
      else if (v && (v.length > 50 || !/^[\p{L} .'-]+$/u.test(v))) message = label + ' must contain letters and be at most 50 characters.';
    } else if (id === 'edit-extension-name' && !['', 'Jr.', 'Sr.', 'II', 'III', 'IV', 'V'].includes(v)) message = 'Choose a valid extension.';
    else if (id === 'edit-dob') message = birthdateError(v);
    else if (id === 'edit-sex' && !['Male', 'Female'].includes(v)) message = 'Choose a valid sex.';
    else if (['edit-street', 'edit-barangay', 'edit-city', 'edit-province'].includes(id)) {
      var max = id === 'edit-street' ? 100 : 50;
      if (!v || v.length > max || /[<>\x00-\x1f]/.test(v) || !/[\p{L}\p{N}]/u.test(v)) message = label + ' is required and must be at most ' + max + ' valid characters.';
    } else if (id === 'edit-zip' && !/^\d{4}$/.test(v)) message = 'Zip Code must be exactly 4 digits.';
    error(id, message);
    return !message;
  }

  function validateSchool() {
    if (!document.getElementById('edit-college')) return true;
    var ids = ['edit-college', 'edit-program', 'edit-year-level'];
    var schoolChanged = ids.some(changed);
    var roleChangedToStudent = changed('edit-role-display') && value('edit-role-display') === 'User';
    if (!schoolChanged && !roleChangedToStudent) {
      ids.forEach(function (id) { error(id, ''); });
      return true;
    }
    var ok = true;
    ids.forEach(function (id) {
      var message = value(id) ? '' : fields[id] + ' is required.';
      error(id, message);
      if (message) ok = false;
    });
    var college = document.getElementById('edit-college');
    var program = document.getElementById('edit-program');
    var year = document.getElementById('edit-year-level');
    if (ok && (!Array.from(college.options).some(function (o) { return o.value === college.value; }) || !Array.from(program.options).some(function (o) { return o.value === program.value; }))) {
      error('edit-program', 'Choose a program for the selected college.');
      ok = false;
    }
    if (ok && !Array.from(year.options).some(function (o) { return o.value === year.value; })) {
      error('edit-year-level', 'Choose a valid year level.');
      ok = false;
    }
    return ok;
  }

  window.captureEditInformationValues = function () {
    form = document.getElementById('edit-form');
    Object.keys(fields).forEach(function (id) {
      original[id] = value(id);
      error(id, '');
    });
  };

  window.validateEditInformation = function () {
    form = document.getElementById('edit-form');
    if (!form) return true;
    var firstInvalid = null;
    Object.keys(fields).forEach(function (id) {
      if (id.indexOf('edit-college') === 0 || id === 'edit-program' || id === 'edit-year-level') return;
      if (!validate(id) && !firstInvalid) firstInvalid = document.getElementById(id);
    });
    if (!validateSchool() && !firstInvalid) {
      var schoolId = ['edit-college', 'edit-program', 'edit-year-level'].find(function (id) { return document.getElementById(id + '-error'); });
      firstInvalid = document.getElementById(schoolId || 'edit-college');
    }
    if (firstInvalid) firstInvalid.focus();
    return !firstInvalid;
  };

  document.addEventListener('DOMContentLoaded', function () {
    form = document.getElementById('edit-form');
    if (!form) return;
    var birthdate = document.getElementById('edit-dob');
    if (birthdate) {
      var today = new Date();
      var latestBirthdate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
      birthdate.max = latestBirthdate.getFullYear() + '-' + String(latestBirthdate.getMonth() + 1).padStart(2, '0') + '-' + String(latestBirthdate.getDate()).padStart(2, '0');
    }
    Object.keys(fields).forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;
      function live() {
        if (id === 'edit-college' || id === 'edit-program' || id === 'edit-year-level' || id === 'edit-role-display') validateSchool();
        if (id !== 'edit-college' && id !== 'edit-program' && id !== 'edit-year-level') validate(id);
      }
      el.addEventListener('input', live);
      el.addEventListener('change', live);
    });
  });
}());

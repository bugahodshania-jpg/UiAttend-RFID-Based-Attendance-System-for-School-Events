(function () {
  function reasonState(value) {
    var normalized = String(value || '').trim().replace(/\s+/g, ' ');
    var words = normalized.match(/\p{L}[\p{L}\p{N}]*/gu) || [];
    var length = Array.from(normalized).length;
    var valid = length >= 20 && length <= 255 && words.length >= 3;
    var message = '';
    if (length < 20 && words.length < 3) message = 'Add more detail: use at least 20 characters and 3 words.';
    else if (length < 20) message = 'Add more detail: use at least 20 characters.';
    else if (words.length < 3) message = 'Use at least 3 words to explain the reason.';
    else if (length > 255) message = 'Keep the reason within 255 characters.';
    return { valid: valid, message: message };
  }

  window.deletionReasonIsValid = function (value) {
    return reasonState(value).valid;
  };

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-deletion-reason]').forEach(function (field) {
      var group = field.closest('.deletion-reason-field');
      if (!group) return;
      var count = group.querySelector('.deletion-reason-count');
      var error = group.querySelector('.deletion-reason-error');

      function update(showEmptyError) {
        var state = reasonState(field.value);
        var showError = !state.valid && (Boolean(field.value.trim()) || showEmptyError);
        field.setCustomValidity(state.message);
        field.setAttribute('aria-invalid', showError ? 'true' : 'false');
        group.classList.toggle('is-invalid', showError);
        count.textContent = Array.from(field.value).length + ' / 255';
        error.textContent = state.message;
        error.hidden = !showError;
      }

      field.addEventListener('input', function () { update(false); });
      field.addEventListener('blur', function () { update(Boolean(field.value.trim())); });
      field.addEventListener('invalid', function () { update(true); });
      update(false);
    });
  });
})();

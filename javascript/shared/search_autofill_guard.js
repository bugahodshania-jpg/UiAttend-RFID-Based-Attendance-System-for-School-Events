(function () {
  'use strict';

  function isSearchField(input) {
    return input instanceof HTMLInputElement &&
      (input.type === 'search' || /-search$/.test(input.id) || /search/i.test(input.getAttribute('placeholder') || ''));
  }

  function searchFields() {
    return Array.prototype.filter.call(document.querySelectorAll('input'), isSearchField);
  }

  function clearSearch(input) {
    if (input.value === '') return;
    input.value = '';
    input.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function isBrowserAutofill(input) {
    try {
      if (input.matches(':-webkit-autofill')) return true;
    } catch (error) {}
    try {
      return input.matches(':autofill');
    } catch (error) {
      return false;
    }
  }

  function resetSearches() {
    searchFields().forEach(function (input) {
      input.autocomplete = 'off';
      input.autocapitalize = 'off';
      input.spellcheck = false;
      input.readOnly = true;
      delete input.dataset.searchUserInput;
      clearSearch(input);
    });
  }

  function clearUntouchedSearches() {
    searchFields().forEach(function (input) {
      if (input.dataset.searchUserInput !== '1') clearSearch(input);
    });
  }

  function searchFromTarget(target) {
    if (isSearchField(target)) return target;
    var label = target && target.closest ? target.closest('label') : null;
    return label && isSearchField(label.control) ? label.control : null;
  }

  function unlockSearch(input) {
    input.readOnly = false;
  }

  // Leave search readonly until a person clicks, taps, or types in it.
  document.addEventListener('pointerdown', function (event) {
    var input = searchFromTarget(event.target);
    if (input && event.isTrusted) unlockSearch(input);
  }, true);

  document.addEventListener('keydown', function (event) {
    var input = searchFromTarget(event.target);
    if (!input || !event.isTrusted) return;
    unlockSearch(input);
    if (event.key.length === 1 || event.key === 'Backspace' || event.key === 'Delete') {
      input.dataset.searchUserInput = '1';
    }
  }, true);

  ['paste', 'drop', 'compositionstart'].forEach(function (eventName) {
    document.addEventListener(eventName, function (event) {
      var input = searchFromTarget(event.target);
      if (input && event.isTrusted) {
        unlockSearch(input);
        input.dataset.searchUserInput = '1';
      }
    }, true);
  });

  document.addEventListener('beforeinput', function (event) {
    var input = event.target;
    // Mobile keyboards may insert text without a keydown. A short insertion
    // after a tap is manual input; a whole saved username is not.
    if (isSearchField(input) && event.isTrusted && document.activeElement === input &&
        event.inputType === 'insertText' && typeof event.data === 'string' && event.data.length <= 2) {
      unlockSearch(input);
      input.dataset.searchUserInput = '1';
    }
  }, true);

  // Browsers may restore form values after the HTML has loaded, including on Back.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', resetSearches);
  } else {
    resetSearches();
  }
  window.addEventListener('pageshow', function () {
    resetSearches();
    setTimeout(clearUntouchedSearches, 250);
    setTimeout(clearUntouchedSearches, 1000);
  });

  document.addEventListener('focusin', function (event) {
    var input = event.target;
    if (isSearchField(input) && input.dataset.searchUserInput !== '1') clearSearch(input);
  }, true);

  document.addEventListener('focusout', function (event) {
    var input = event.target;
    if (!isSearchField(input)) return;
    input.readOnly = true;
  }, true);

  // Let any focused, editable search reach its page filter. Only reject input
  // that the browser filled while the field was locked or out of focus.
  document.addEventListener('input', function (event) {
    var input = event.target;
    if (!isSearchField(input)) return;
    if (input.value !== '' && (input.readOnly || document.activeElement !== input ||
        (input.dataset.searchUserInput !== '1' && isBrowserAutofill(input)))) {
      event.stopImmediatePropagation();
      clearSearch(input);
    } else if (document.activeElement === input && !input.readOnly) {
      input.dataset.searchUserInput = '1';
    }
  }, true);
})();

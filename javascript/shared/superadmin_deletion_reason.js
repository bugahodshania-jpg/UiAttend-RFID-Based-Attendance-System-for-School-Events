(function () {
  window.confirmSuperAdminDeletion = function (formId, confirmPassword) {
    var form = document.getElementById(formId);
    if (!form) return;
    var reason = form.elements.reason;
    if (!reason) return;
    reason.dispatchEvent(new Event('input', { bubbles: true }));
    if (!form.reportValidity()) {
      reason.focus();
      return;
    }
    if (confirmPassword && typeof window.requirePassword === 'function') {
      window.requirePassword(formId);
    } else if (!confirmPassword) {
      form.requestSubmit();
    }
  };
})();

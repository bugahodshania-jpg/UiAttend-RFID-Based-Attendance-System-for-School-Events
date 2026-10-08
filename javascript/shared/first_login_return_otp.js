(function () {
  if (document.body && document.body.getAttribute('data-setup-link-flow') === '1') {
    return;
  }

  var isOtpPage = /first_login_otp\.php$/i.test(window.location.pathname);

  function goToVerifyEmail() {
    window.location.replace('./first_login_otp.php?restart=1');
  }

  var navEntries = window.performance && window.performance.getEntriesByType
    ? window.performance.getEntriesByType('navigation')
    : [];
  var isReload = navEntries.length
    ? navEntries[0].type === 'reload'
    : !!(window.performance && window.performance.navigation && window.performance.navigation.type === 1);

  if (isReload) {
    if (!isOtpPage) {
      goToVerifyEmail();
    }
    return;
  }

  window.addEventListener('pageshow', function (event) {
    if (event.persisted && !isOtpPage) {
      goToVerifyEmail();
    }
  });
})();

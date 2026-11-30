(function () {
  var modal = document.getElementById('temporary-credentials-modal');
  if (!modal) return;
  var username = document.getElementById('temporary-credentials-username');
  var password = document.getElementById('temporary-credentials-password');
  var copy = document.getElementById('temporary-credentials-copy');
  var close = document.getElementById('temporary-credentials-close');

  if (copy) copy.addEventListener('click', function () {
    var content = 'Username: ' + username.value + '\nTemporary password: ' + password.value;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(content).then(function () {
        copy.textContent = 'Copied';
      }).catch(function () { copy.textContent = 'Select and copy the fields'; });
    } else {
      copy.textContent = 'Select and copy the fields';
    }
  });

  if (close) close.addEventListener('click', function () {
    password.value = '';
    modal.remove();
  });
  window.addEventListener('pagehide', function () {
    if (password) password.value = '';
  });
  if (close) close.focus();
})();

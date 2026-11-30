(function () {
  var nav = document.querySelector('.sidebar-nav');
  if (!nav) return;

  var storageKey = 'uiattend-admin-sidebar-scroll';
  try {
    var savedPosition = Number(sessionStorage.getItem(storageKey));
    if (Number.isFinite(savedPosition) && savedPosition >= 0) {
      nav.scrollTop = savedPosition;
    }
  } catch (error) {
    // The sidebar still works when browser storage is unavailable.
  }

  function savePosition() {
    try {
      sessionStorage.setItem(storageKey, String(nav.scrollTop));
    } catch (error) {
      // Navigation still works when browser storage is unavailable.
    }
  }

  nav.addEventListener('scroll', savePosition, { passive: true });
  window.addEventListener('pagehide', savePosition);
})();

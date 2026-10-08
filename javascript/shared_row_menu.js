function getMenuRow(el) {
  var row = el && el.closest ? el.closest('tr') : null;
  if (row) return row;
  var drawer = el && el.closest ? el.closest('.row-menu-drawer') : null;
  return (drawer && drawer._sourceRow) || null;
}

(function initRowActionMenus() {
  var activeMenu = null;
  var activeDrawer = null;

  function setExpanded(menu, open) {
    if (!menu) return;
    var btn = menu.querySelector('.btn-menu');
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function closeAllRowMenus() {
    if (activeDrawer && activeMenu && activeDrawer.parentNode !== activeMenu) {
      activeMenu.appendChild(activeDrawer);
    }
    if (activeDrawer) {
      activeDrawer.classList.remove('is-open');
      activeDrawer.setAttribute('aria-hidden', 'true');
      activeDrawer._sourceRow = null;
      activeDrawer.style.position = '';
      activeDrawer.style.top = '';
      activeDrawer.style.left = '';
      activeDrawer.style.right = '';
      activeDrawer.style.zIndex = '';
      activeDrawer.style.minWidth = '';
    }
    if (activeMenu) {
      activeMenu.classList.remove('open');
      setExpanded(activeMenu, false);
    }
    document.querySelectorAll('.row-menu.open').forEach(function(menu) {
      menu.classList.remove('open');
      setExpanded(menu, false);
    });
    document.querySelectorAll('.row-menu-drawer.is-open').forEach(function(drawer) {
      drawer.classList.remove('is-open');
      drawer.setAttribute('aria-hidden', 'true');
    });
    activeMenu = null;
    activeDrawer = null;
  }

  function positionRowMenu(btn, drawer) {
    var rect = btn.getBoundingClientRect();
    drawer.style.position = 'fixed';
    drawer.style.zIndex = '5000';
    drawer.style.left = 'auto';
    drawer.style.right = Math.max(8, window.innerWidth - rect.right) + 'px';
    drawer.style.top = (rect.bottom + 6) + 'px';
    drawer.style.minWidth = '196px';

    var dRect = drawer.getBoundingClientRect();
    if (dRect.bottom > window.innerHeight - 8) {
      drawer.style.top = Math.max(8, rect.top - dRect.height - 6) + 'px';
    }
    if (dRect.left < 8) {
      drawer.style.right = 'auto';
      drawer.style.left = '8px';
    }
  }

  function openRowMenu(menu) {
    var btn = menu.querySelector('.btn-menu');
    var drawer = menu.querySelector('.row-menu-drawer');
    if (!btn || !drawer) return;

    menu.classList.add('open');
    setExpanded(menu, true);
    drawer._sourceRow = menu.closest('tr');
    document.body.appendChild(drawer);
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    activeMenu = menu;
    activeDrawer = drawer;
    positionRowMenu(btn, drawer);
  }

  document.addEventListener('click', function(e) {
    var target = e.target;
    if (!target || !target.closest) return;
    var toggle = target.closest('.btn-menu');
    if (toggle) {
      e.preventDefault();
      e.stopPropagation();
      var menu = toggle.closest('.row-menu');
      var alreadyOpen = menu && menu.classList.contains('open');
      closeAllRowMenus();
      if (menu && !alreadyOpen) openRowMenu(menu);
      return;
    }
    if (target.closest('.row-menu-drawer')) {
      setTimeout(closeAllRowMenus, 0);
      return;
    }
    closeAllRowMenus();
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeAllRowMenus();
  });

  window.addEventListener('resize', closeAllRowMenus);
  window.addEventListener('scroll', closeAllRowMenus, true);
})();

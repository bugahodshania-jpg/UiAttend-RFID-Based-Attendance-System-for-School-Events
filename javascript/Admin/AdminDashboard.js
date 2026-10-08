// Disable browser back navigation while on the dashboard (logged-in state)
(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

// Sidebar toggle (mobile drawer)
document.addEventListener('DOMContentLoaded', function(){
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebar-overlay');
  var toggle  = document.getElementById('menu-toggle');

  function closeSidebar(){
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
  }

  if (toggle && sidebar && overlay) {
    toggle.addEventListener('click', function(){
      sidebar.classList.add('open');
      overlay.classList.add('show');
    });
    overlay.addEventListener('click', closeSidebar);
  }

  // Account popover (opens from the profile panel)
  var profileBtn = document.getElementById('profile-btn');
  var popover    = document.getElementById('account-drawer');

  function closeAccount(){
    if (!popover) return;
    popover.classList.remove('open');
    popover.setAttribute('aria-hidden', 'true');
    profileBtn.setAttribute('aria-expanded', 'false');
  }

  if (profileBtn && popover) {
    profileBtn.addEventListener('click', function(e){
      e.stopPropagation();
      var isOpen = popover.classList.toggle('open');
      popover.setAttribute('aria-hidden', String(!isOpen));
      profileBtn.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', function(e){
      if (!popover.classList.contains('open')) return;
      if (popover.contains(e.target)) return;
      closeAccount();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') closeAccount();
    });
  }
});

// Navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

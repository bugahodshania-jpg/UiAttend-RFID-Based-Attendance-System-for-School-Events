(function () {
  'use strict';
  var script = document.currentScript;
  var limit = Number(script.dataset.idleSeconds || 180) * 1000;
  var maxDuration = Number(script.dataset.maxSeconds || 0) * 1000;
  var startedAt = Number(script.dataset.startedAt || 0) * 1000;
  var scriptUrl = script.src;
  var activityUrl = new URL('../../server/session_activity.php', scriptUrl).href;
  var logoutUrl = new URL('../../server/logout.php?timeout=1', scriptUrl).href;
  var key = 'uiattend-portal-last-activity-' + startedAt;
  var lastActivity = Date.now();
  var lastHeartbeat = 0;
  var expired = false;

  function saveActivity() {
    try { localStorage.setItem(key, String(lastActivity)); } catch (e) {}
  }

  function latestActivity() {
    try {
      var stored = Number(localStorage.getItem(key));
      if (stored > lastActivity) lastActivity = stored;
    } catch (e) {}
    return lastActivity;
  }

  function signOut() {
    if (expired) return;
    expired = true;
    window.location.replace(logoutUrl);
  }

  function sessionExpired(now) {
    return now - latestActivity() >= limit ||
      (maxDuration > 0 && startedAt > 0 && now - startedAt >= maxDuration);
  }

  function heartbeat() {
    var now = Date.now();
    if (now - lastHeartbeat < 15000) return;
    lastHeartbeat = now;
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var headers = { 'X-Requested-With': 'XMLHttpRequest' };
    if (csrf) headers['X-CSRF-Token'] = csrf.content;
    fetch(activityUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      keepalive: true
    }).then(function (response) {
      if (response.status === 401 || response.status === 403) signOut();
    }).catch(function () {});
  }

  function recordActivity() {
    if (expired) return;
    var now = Date.now();
    if (sessionExpired(now)) {
      signOut();
      return;
    }
    lastActivity = now;
    saveActivity();
    heartbeat();
  }

  saveActivity(); // Loading a portal page is itself an activity.
  ['pointerdown', 'keydown', 'touchstart', 'scroll'].forEach(function (name) {
    document.addEventListener(name, recordActivity, { passive: true });
  });
  window.setInterval(function () {
    if (sessionExpired(Date.now())) signOut();
  }, 2000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && sessionExpired(Date.now())) signOut();
  });
  window.addEventListener('pageshow', function () {
    if (sessionExpired(Date.now())) signOut();
  });
})();

(function () {
  var ENDPOINT = '../../server/notifications.php';
  var STORAGE_KEY = 'uiattend_sa_notif_unread';
  var ACTIVITY_KEY = 'uiattend_sa_last_activity';
  var lastUnread = null;
  var lastActivityId = null;
  var pollTimer = null;
  var toastTimer = null;

  function $(id) {
    return document.getElementById(id);
  }

  function setOpen(open) {
    var btn = $('notif-btn');
    var panel = $('notif-panel');
    if (!btn || !panel) return;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) panel.removeAttribute('hidden');
    else panel.setAttribute('hidden', '');
  }

  function isOpen() {
    var btn = $('notif-btn');
    return btn && btn.getAttribute('aria-expanded') === 'true';
  }

  function updateBadge(count) {
    var badge = $('notif-badge');
    var n = parseInt(count, 10) || 0;
    if (!badge) return;
    badge.textContent = n > 99 ? '99+' : String(n);
    badge.classList.toggle('is-hidden', n <= 0);
  }

  function renderNotifications(items) {
    var list = $('notif-list');
    if (!list) return;
    if (!items || !items.length) {
      list.innerHTML = '<p class="notif-empty">No notifications yet.</p>';
      return;
    }
    list.innerHTML = items.slice(0, 5).map(function (item) {
      var status = item.status || '';
      var unread = item.is_read === 0 || item.is_read === '0' || item.is_read === false || status === 'Failed';
      return '<button type="button" class="notif-item' + (unread ? ' is-unread' : '') + '"' +
        ' data-id="' + item.id + '"' +
        ' data-link="' + encodeURIComponent(item.link || 'ActivityLogs.php') + '">' +
        '<span class="notif-item-dot" aria-hidden="true"></span>' +
        '<span class="notif-item-body">' +
          '<span class="notif-item-title"></span>' +
          '<span class="notif-item-msg"></span>' +
          '<span class="notif-item-meta">' +
            '<span class="notif-item-time"></span>' +
            '<span class="notif-item-status"></span>' +
          '</span>' +
        '</span>' +
      '</button>';
    }).join('');
    Array.prototype.forEach.call(list.querySelectorAll('.notif-item'), function (btn, i) {
      var item = items[i];
      if (!item) return;
      btn.querySelector('.notif-item-title').textContent = item.title || 'Notification';
      btn.querySelector('.notif-item-msg').textContent = item.message || '';
      btn.querySelector('.notif-item-time').textContent = item.time_label || '';
      var statusEl = btn.querySelector('.notif-item-status');
      var status = item.status || '';
      statusEl.textContent = status;
      statusEl.classList.toggle('is-failed', status === 'Failed');
      statusEl.classList.toggle('is-success', status === 'Success');
      statusEl.classList.toggle('is-action', status === 'Action needed');
    });
  }

  function showToast(item) {
    var toast = $('notif-live-toast');
    if (!toast || !item) return;
    var title = toast.querySelector('strong');
    var msg = toast.querySelector('span');
    if (title) title.textContent = item.title || 'New activity';
    if (msg) msg.textContent = item.message || '';
    toast.hidden = false;
    toast.setAttribute('data-link', item.link || 'ActivityLogs.php');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.hidden = true;
    }, 7000);
  }

  function pulseBell() {
    var btn = $('notif-btn');
    if (!btn) return;
    btn.classList.remove('has-new');
    void btn.offsetWidth;
    btn.classList.add('has-new');
  }

  function rememberUnread(count) {
    lastUnread = count;
    try { sessionStorage.setItem(STORAGE_KEY, String(count)); } catch (e) {}
  }

  function knownUnread() {
    if (lastUnread !== null) return lastUnread;
    try {
      var stored = sessionStorage.getItem(STORAGE_KEY);
      if (stored !== null) return parseInt(stored, 10) || 0;
    } catch (e) {}
    return null;
  }

  function rememberActivity(id) {
    lastActivityId = id;
    try { sessionStorage.setItem(ACTIVITY_KEY, String(id)); } catch (e) {}
  }

  function knownActivity() {
    if (lastActivityId !== null) return lastActivityId;
    try {
      var stored = sessionStorage.getItem(ACTIVITY_KEY);
      if (stored !== null) return parseInt(stored, 10) || 0;
    } catch (e) {}
    return null;
  }

  function applyPayload(data, announceNew) {
    if (!data || !data.ok) return;
    var unread = parseInt(data.unread, 10) || 0;
    var items = (data.notifications || []).slice(0, 5);
    var newestId = items.length ? (parseInt(items[0].activity_id, 10) || 0) : 0;
    var prevUnread = knownUnread();
    var prevAct = knownActivity();
    updateBadge(unread);
    renderNotifications(items);
    if (announceNew) {
      var hasNewActivity = prevAct !== null && newestId > prevAct;
      var hasNewAlert = prevUnread !== null && unread > prevUnread;
      if (hasNewActivity || hasNewAlert) {
        pulseBell();
        if (items[0]) showToast(items[0]);
      }
    }
    rememberUnread(unread);
    if (newestId) rememberActivity(newestId);
  }

  function fetchNotifications(announceNew) {
    return fetch(ENDPOINT + '?action=list', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) { applyPayload(data, !!announceNew); })
      .catch(function () {});
  }

  function openItem(itemEl) {
    if (!itemEl) return;
    var link = 'ActivityLogs.php';
    try {
      link = decodeURIComponent(itemEl.getAttribute('data-link') || '') || 'ActivityLogs.php';
    } catch (e) {}
    var rawId = itemEl.getAttribute('data-id') || '';
    var numId = parseInt(rawId, 10);
    if (numId > 0 && String(numId) === String(rawId)) {
      var body = new FormData();
      body.append('action', 'mark_read');
      body.append('id', String(numId));
      fetch(ENDPOINT, { method: 'POST', body: body, credentials: 'same-origin' })
        .catch(function () {})
        .then(function () { window.location.href = link; });
      return;
    }
    window.location.href = link;
  }

  function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function () {
      if (document.hidden) return;
      fetchNotifications(true);
    }, 8000);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var btn = $('notif-btn');
    var panel = $('notif-panel');
    var list = $('notif-list');
    if (!btn || !panel) return;

    if (!$('notif-live-toast')) {
      var liveToast = document.createElement('div');
      liveToast.id = 'notif-live-toast';
      liveToast.className = 'notif-live-toast';
      liveToast.hidden = true;
      liveToast.innerHTML = '<strong></strong><span></span>';
      document.body.appendChild(liveToast);
    }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = !isOpen();
      setOpen(open);
      if (open) fetchNotifications(false);
    });

    document.addEventListener('click', function (e) {
      if (!isOpen()) return;
      if (panel.contains(e.target) || btn.contains(e.target)) return;
      setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        setOpen(false);
        var toastEl = $('notif-live-toast');
        if (toastEl) toastEl.hidden = true;
      }
    });

    if (list) {
      list.addEventListener('click', function (e) {
        var item = e.target.closest('.notif-item');
        if (!item) return;
        e.preventDefault();
        openItem(item);
      });
    }

    var toast = $('notif-live-toast');
    if (toast) {
      toast.addEventListener('click', function () {
        toast.hidden = true;
        window.location.href = toast.getAttribute('data-link') || 'ActivityLogs.php';
      });
    }

    fetchNotifications(false);
    startPolling();
  });
})();

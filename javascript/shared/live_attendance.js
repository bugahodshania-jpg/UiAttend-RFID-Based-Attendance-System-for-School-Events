(function () {
  var apiUrl = '../../server/live_attendance_api.php';
  var eventSelect = document.getElementById('live-event-id');
  var schoolInput = document.getElementById('live-school-id');
  var form = document.getElementById('live-manual-form');
  var preview = document.getElementById('live-preview');
  var errorBox = document.getElementById('live-form-error');
  var okBox = document.getElementById('live-form-ok');
  var recordBtn = document.getElementById('live-record-btn');
  var lookupTimer = null;
  var sessionRecent = [];
  var errors = {
    auth: 'Please sign in again to record attendance.',
    required: 'Enter a student ID.',
    not_found: 'No student was found for that ID.',
    not_student: 'Only student accounts can be recorded.',
    out_of_scope: "This student is outside your organization's student scope.",
    not_approved: 'This account is not approved for attendance.',
    blocked: 'This account is blocked and cannot be recorded.',
    no_event: 'Select an approved event scheduled for today.',
    already_in: 'This student already has a sign-in for this session.',
    already_out: 'This student already has a sign-out for this session.',
    save: 'Could not save attendance. Please try again.'
  };

  function showError(code) {
    if (!errorBox) return;
    errorBox.hidden = false;
    errorBox.textContent = errors[code] || errors.save;
    if (okBox) {
      okBox.hidden = true;
      okBox.textContent = '';
    }
  }

  function showOk(message) {
    if (okBox) {
      okBox.hidden = false;
      okBox.textContent = message;
    }
    if (errorBox) {
      errorBox.hidden = true;
      errorBox.textContent = '';
    }
  }

  function clearMessages() {
    if (errorBox) {
      errorBox.hidden = true;
      errorBox.textContent = '';
    }
    if (okBox) {
      okBox.hidden = true;
      okBox.textContent = '';
    }
  }

  function eventId() {
    return eventSelect ? String(eventSelect.value || '') : '';
  }

  // "View Expected Attendees" always opens the event chosen in the Event box.
  var expectedLink = document.getElementById('live-expected-link');
  if (expectedLink && eventSelect) {
    eventSelect.addEventListener('change', function () {
      expectedLink.href = 'Expected_attendees.php?event_id=' + encodeURIComponent(eventId());
    });
  }

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = value || '';
  }

  // "Guest" tag for a student the event's organization does not cover.
  function guestTag() {
    var tag = document.createElement('span');
    tag.className = 'guest-tag';
    tag.textContent = 'Guest';
    return tag;
  }

  function renderLatest(record) {
    if (!record) return;
    var empty = document.getElementById('live-latest-empty');
    var body = document.getElementById('live-latest-body');
    var card = document.getElementById('live-latest');
    if (empty) empty.hidden = true;
    if (body) body.hidden = false;
    if (card) card.classList.add('has-record');

    setText('live-full-name', record.full_name);
    var nameEl = document.getElementById('live-full-name');
    if (nameEl && record.is_guest) nameEl.appendChild(guestTag());
    setText('live-user-id', record.public_user_id);
    setText('live-rfid', record.rfid_uid || '—');
    setText('live-college', record.college || '—');
    setText('live-program', record.program || '');
    setText('live-event', record.event_name || '');
    setText('live-organization', record.organization_name || '');
    setText('live-session', record.session || '');
    setText('live-timestamp', record.timestamp_label || '');

    var typeEl = document.getElementById('live-type');
    if (typeEl) {
      typeEl.textContent = record.type || '';
      typeEl.className = 'type-pill type-' + String(record.type || 'in').toLowerCase();
    }
    var statusEl = document.getElementById('live-status');
    if (statusEl) {
      statusEl.textContent = record.status || '';
      statusEl.className = 'status-pill ' + (record.status_class || '');
    }
    var photo = document.getElementById('live-photo');
    var fallback = document.getElementById('live-photo-fallback');
    if (photo) {
      if (record.photo_url) {
        photo.src = record.photo_url;
        photo.hidden = false;
        if (fallback) fallback.hidden = true;
      } else {
        photo.removeAttribute('src');
        photo.hidden = true;
        if (fallback) {
          fallback.hidden = false;
          fallback.textContent = String(record.full_name || 'S').charAt(0).toUpperCase();
        }
      }
    }
  }

  function renderRecent(items) {
    var list = document.getElementById('live-recent-list');
    if (!list) return;
    list.innerHTML = '';
    if (!items || !items.length) {
      var empty = document.createElement('li');
      empty.className = 'live-recent-empty';
      empty.setAttribute('data-empty', '1');
      empty.textContent = 'No attendance has been recorded yet today.';
      list.appendChild(empty);
      return;
    }
    items.forEach(function (item) {
      var li = document.createElement('li');
      var copy = document.createElement('div');
      copy.className = 'live-recent-copy';
      var name = document.createElement('strong');
      name.textContent = item.full_name || '';
      if (item.is_guest) name.appendChild(guestTag());
      var sub = document.createElement('span');
      var idPart = item.public_user_id || '';
      var cardPart = item.rfid_uid || 'No RFID';
      sub.textContent = idPart ? (idPart + ' · ' + cardPart) : cardPart;
      copy.appendChild(name);
      copy.appendChild(sub);
      var side = document.createElement('div');
      side.className = 'live-recent-side';
      var sess = document.createElement('span');
      sess.textContent = (item.session || '') + ' · ' + (item.type || '');
      var pill = document.createElement('span');
      pill.className = 'status-pill ' + (item.status_class || '');
      pill.textContent = item.status || '';
      side.appendChild(sess);
      side.appendChild(pill);
      li.appendChild(copy);
      li.appendChild(side);
      list.appendChild(li);
    });
  }

  function post(data) {
    var body = new URLSearchParams(data);
    return fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (res) {
      return res.json();
    });
  }

  function applyRecord(result, successCopy) {
    if (!result || !result.ok) {
      showError(result && result.error ? result.error : 'save');
      return;
    }
    renderLatest(result.record);
    sessionRecent.unshift(result.record);
    renderRecent(sessionRecent.slice(0, 12));
    showOk(successCopy);
  }

  function recordCode(code, successCopy) {
    if (!eventId()) {
      showError('no_event');
      return Promise.resolve();
    }
    if (!code) {
      showError('required');
      return Promise.resolve();
    }
    if (recordBtn) recordBtn.disabled = true;
    return post({
      action: 'record',
      event_id: eventId(),
      school_id: code
    }).then(function (result) {
      applyRecord(result, successCopy);
      return !!(result && result.ok);
    }).catch(function () {
      showError('save');
      return false;
    }).then(function (ok) {
      if (recordBtn) recordBtn.disabled = !eventId();
      return ok;
    });
  }

  function lookupSchoolId(code) {
    if (!/^\d{4}-\d{4}$/.test(code)) {
      if (preview) preview.hidden = true;
      return;
    }
    post({ action: 'lookup', school_id: code }).then(function (result) {
      if (!result || !result.ok || !result.student) {
        if (preview) preview.hidden = true;
        return;
      }
      document.getElementById('preview-name').textContent = result.student.full_name || '—';
      document.getElementById('preview-college').textContent = result.student.college || '—';
      document.getElementById('preview-program').textContent = result.student.program || '—';
      if (preview) preview.hidden = false;
    }).catch(function () {
      if (preview) preview.hidden = true;
    });
  }

  if (schoolInput) {
    schoolInput.addEventListener('input', function () {
      clearMessages();
      var value = String(schoolInput.value || '').trim();
      window.clearTimeout(lookupTimer);
      lookupTimer = window.setTimeout(function () {
        lookupSchoolId(value);
      }, 280);
    });
  }

  if (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var code = schoolInput ? String(schoolInput.value || '').trim() : '';
      recordCode(code, 'Attendance recorded and saved to Attendance Records.').then(function (ok) {
        if (!ok) return;
        if (schoolInput) {
          schoolInput.value = '';
          schoolInput.focus();
        }
        if (preview) preview.hidden = true;
      });
    });
  }

  function idPanelIsOpen() {
    var modal = document.getElementById('live-scan-modal');
    if (!modal) return true;
    return modal.classList.contains('open');
  }

  if (schoolInput && idPanelIsOpen()) {
    window.setTimeout(function () {
      schoolInput.focus();
    }, 80);
  }

  var lastLiveKey = '';

  function liveKey(items) {
    if (!items || !items.length) return '';
    return items.map(function (item) {
      return [item.timestamp, item.rfid_uid, item.status, item.type, item.full_name, item.public_user_id].join('|');
    }).join('~');
  }

  function refreshFromTerminal() {
    post({ action: 'recent' }).then(function (result) {
      if (!result || !result.ok || !result.recent) return;
      var key = liveKey(result.recent);
      if (key === lastLiveKey) return;
      lastLiveKey = key;
      sessionRecent = result.recent.slice(0, 12);
      renderRecent(sessionRecent);
      if (sessionRecent.length) {
        renderLatest(sessionRecent[0]);
      }
    }).catch(function () {});
  }

  refreshFromTerminal();
  window.setInterval(refreshFromTerminal, 2000);
})();

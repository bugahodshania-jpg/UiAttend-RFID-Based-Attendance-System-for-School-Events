<?php
/**
 * Live attendance status pill for the page header (topbar).
 * Include it inside <div class="topbar-right"> on pages under views/Admin, views/SuperAdmin
 * or views/User. It polls server/attendance_status.php every 5 seconds.
 */
if (!empty($GLOBALS['uiattendStatusPillRendered'])) {
    return;
}
$GLOBALS['uiattendStatusPillRendered'] = true;
?>
<?php $attStatusRound = in_array((string)($_SESSION['auth_role'] ?? ''), ['User', 'Student'], true); ?>
<div class="att-status<?php echo $attStatusRound ? ' att-status-round' : ''; ?>" id="att-status" data-state="checking">
    <button type="button" class="att-status-btn" id="att-status-btn" aria-haspopup="true" aria-expanded="false" aria-controls="att-status-panel">
        <span class="att-status-dot" aria-hidden="true"></span>
        <span class="att-status-label" id="att-status-label">Checking…</span>
    </button>
    <div class="att-status-panel" id="att-status-panel" role="dialog" aria-label="Attendance status" hidden>
        <div class="att-status-head">
            <strong id="att-status-title">Checking attendance status…</strong>
            <span class="att-status-live" aria-hidden="true">LIVE</span>
        </div>
        <p class="att-status-desc" id="att-status-desc"></p>
        <dl class="att-status-list">
            <div><dt>RFID reader</dt><dd id="att-status-reader">—</dd></div>
            <div><dt>Current event</dt><dd id="att-status-event">—</dd></div>
            <div><dt>Next event</dt><dd id="att-status-next">—</dd></div>
            <div><dt>Last card scan</dt><dd id="att-status-scan">—</dd></div>
        </dl>
        <p class="att-status-foot" id="att-status-foot">Updates every 5 seconds.</p>
    </div>
</div>
<style>
/* Admin and Student pages do not lay out the header's right side; keep the badge
   beside the date (and the notification bell) on one line everywhere. */
.topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: nowrap; }
.att-status { position: relative; flex: none; }
.att-status-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 7px 16px; border-radius: 2px; line-height: 1.4;
    border: 1px solid var(--att-border, #e2e8f0); background: var(--att-bg, #f8fafc);
    color: var(--att-fg, #475569); font: inherit; font-size: 0.8rem; font-weight: 600;
    cursor: pointer; white-space: nowrap; transition: background .2s, border-color .2s, color .2s;
}
/* Student pages use a rounded date box, so the badge matches it there. */
.att-status-round .att-status-btn { border-radius: 999px; }
.att-status-btn:hover { filter: brightness(0.98); }
.att-status-btn:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
.att-status-dot {
    width: 9px; height: 9px; border-radius: 50%; flex: none;
    background: var(--att-dot, #94a3b8); position: relative;
}
.att-status[data-state="online"] .att-status-dot::after {
    content: ""; position: absolute; inset: -4px; border-radius: 50%;
    border: 2px solid var(--att-dot); opacity: 0; animation: att-pulse 1.8s ease-out infinite;
}
@keyframes att-pulse { 0% { transform: scale(.5); opacity: .8; } 100% { transform: scale(1.4); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .att-status-dot::after { animation: none !important; } }

.att-status[data-state="online"]   { --att-bg: #ecfdf5; --att-border: #a7f3d0; --att-fg: #047857; --att-dot: #10b981; }
.att-status[data-state="standby"]  { --att-bg: #eff6ff; --att-border: #bfdbfe; --att-fg: #1d4ed8; --att-dot: #3b82f6; }
.att-status[data-state="offline"]  { --att-bg: #fef2f2; --att-border: #fecaca; --att-fg: #b91c1c; --att-dot: #ef4444; }
.att-status[data-state="no_reader"],
.att-status[data-state="unavailable"],
.att-status[data-state="checking"] { --att-bg: #f8fafc; --att-border: #e2e8f0; --att-fg: #64748b; --att-dot: #94a3b8; }

.att-status-panel {
    position: absolute; right: 0; top: calc(100% + 8px); z-index: 300;
    width: 300px; max-width: calc(100vw - 24px);
    background: #fff; border: 1px solid #e2e8f0; border-radius: 4px;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14); padding: 14px 16px; color: #0f172a;
}
.att-status-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.att-status-head strong { font-size: 0.9rem; }
.att-status-live { font-size: 0.6rem; font-weight: 700; letter-spacing: .08em; color: #64748b; border: 1px solid #e2e8f0; border-radius: 4px; padding: 1px 5px; }
.att-status-desc { margin: 6px 0 10px; font-size: 0.78rem; line-height: 1.45; color: #475569; }
.att-status-list { margin: 0; display: grid; gap: 7px; }
.att-status-list div { display: grid; grid-template-columns: 104px 1fr; gap: 8px; font-size: 0.78rem; }
.att-status-list dt { color: #64748b; }
.att-status-list dd { margin: 0; color: #0f172a; font-weight: 500; overflow-wrap: anywhere; }
.att-status-foot { margin: 10px 0 0; font-size: 0.68rem; color: #94a3b8; }
@media (max-width: 640px) {
    .att-status-label { display: none; }
    .att-status-btn { padding: 9px; }
}
</style>
<script>
(function () {
    var root = document.getElementById('att-status');
    if (!root || root.getAttribute('data-ready')) return;
    root.setAttribute('data-ready', '1');

    var ENDPOINT = '../../server/attendance_status.php';
    var POLL_MS = 5000;
    var btn = document.getElementById('att-status-btn');
    var panel = document.getElementById('att-status-panel');
    var $ = function (id) { return document.getElementById(id); };
    var data = null;          // last good snapshot
    var fetchedAt = 0;        // Date.now() when it arrived
    var timer = null;
    var inFlight = false;
    var stopped = false;

    function ago(seconds) {
        if (seconds === null || seconds === undefined) return null;
        seconds = Math.max(0, Math.round(seconds));
        if (seconds < 5) return 'just now';
        if (seconds < 60) return seconds + 's ago';
        if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
        return Math.floor(seconds / 86400) + 'd ago';
    }
    function duration(seconds) {
        seconds = Math.max(0, Math.round(seconds));
        var h = Math.floor(seconds / 3600), m = Math.ceil((seconds % 3600) / 60);
        if (m === 60) { h += 1; m = 0; }
        return h > 0 ? h + 'h ' + m + 'm' : (m > 0 ? m + 'm' : '<1m');
    }

    var COPY = {
        online:      ['Online', 'Attendance is open', 'The RFID reader is connected and accepting card scans for the current event.'],
        standby:     ['Online · No event', 'Reader online, no event open', 'The RFID reader is connected. Scans are recorded once an approved event starts.'],
        offline:     ['Offline', 'RFID reader offline', 'The server has not heard from the RFID reader recently. Check its power and Wi-Fi.'],
        no_reader:   ['No reader', 'No RFID reader connected yet', 'No RFID reader has contacted the server yet. Turn the reader on and connect it to Wi-Fi.'],
        unavailable: ['Unavailable', 'Status unavailable', 'The attendance server cannot be reached right now. It will retry automatically.'],
        checking:    ['Checking…', 'Checking attendance status…', '']
    };

    function render(state) {
        var copy = COPY[state] || COPY.checking;
        var elapsed = fetchedAt ? (Date.now() - fetchedAt) / 1000 : 0;
        var d = state === 'unavailable' ? null : data;
        root.setAttribute('data-state', state);
        $('att-status-label').textContent = copy[0];
        var desc = copy[2];
        if (state === 'offline' && d && d.event) {
            desc = 'The RFID reader is not responding while "' + d.event.name + '" is open. Card scans are not being recorded.';
        }
        $('att-status-title').textContent = copy[1];
        $('att-status-desc').textContent = desc;

        var reader = '—', ev = 'None open right now', next = '—', scan = '—';
        if (d && d.readers) {
            var r = d.readers;
            var seen = r.last_seen_seconds === null ? null : r.last_seen_seconds + elapsed;
            if (!r.known) reader = 'Never connected';
            else if (r.online) reader = 'Online' + (r.online > 1 ? ' (' + r.online + ' readers)' : '') + (seen !== null ? ' · seen ' + ago(seen) : '');
            else reader = 'Offline' + (seen !== null ? ' · last seen ' + ago(seen) : '');
            var scanAgo = r.last_scan_seconds === null ? null : r.last_scan_seconds + elapsed;
            scan = scanAgo === null ? 'No scans yet' : ago(scanAgo);
        }
        if (d && d.event) {
            var e = d.event;
            var left = e.ends_in_seconds - elapsed;
            ev = e.name + (e.session ? ' · ' + e.session : '') + (e.type ? ' (' + e.type + ')' : '')
                + ' · ' + (left > 0 ? e.punch_status + ', closes in ' + duration(left) : 'window closed');
        }
        if (d) {
            next = d.next_event ? d.next_event.name + ' at ' + d.next_event.starts : 'No more events today';
        }
        if (state === 'unavailable') { reader = 'Unknown'; ev = 'Unknown'; next = 'Unknown'; scan = 'Unknown'; }
        $('att-status-reader').textContent = reader;
        $('att-status-event').textContent = ev;
        $('att-status-next').textContent = next;
        $('att-status-scan').textContent = scan;
        $('att-status-foot').textContent = fetchedAt
            ? 'Updated ' + ago(elapsed) + ' · refreshes every 5 seconds.'
            : 'Refreshes every 5 seconds.';
        btn.title = copy[1];
    }

    function schedule(ms) {
        clearTimeout(timer);
        if (!stopped) timer = setTimeout(poll, ms);
    }

    function poll() {
        if (stopped || inFlight) return;
        if (document.hidden) return; // resumes on visibilitychange
        inFlight = true;
        var ctrl = window.AbortController ? new AbortController() : null;
        var abortTimer = ctrl ? setTimeout(function () { ctrl.abort(); }, 4500) : null;
        fetch(ENDPOINT + '?t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', signal: ctrl ? ctrl.signal : undefined })
            .then(function (res) {
                if (res.status === 401) { stopped = true; throw new Error('signed_out'); }
                return res.json().then(function (body) {
                    if (!res.ok || !body || !body.ok) throw new Error('unavailable');
                    return body;
                });
            })
            .then(function (body) {
                data = body;
                fetchedAt = Date.now();
                render(body.state);
            })
            .catch(function () { render('unavailable'); })
            .then(function () {
                if (abortTimer) clearTimeout(abortTimer);
                inFlight = false;
                schedule(POLL_MS);
            });
    }

    // Keep the "seen Xs ago" / "closes in" text moving between polls.
    setInterval(function () {
        if (data && root.getAttribute('data-state') !== 'unavailable' && !panel.hidden) render(data.state);
    }, 1000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { clearTimeout(timer); poll(); }
    });
    window.addEventListener('online', function () { clearTimeout(timer); poll(); });
    window.addEventListener('offline', function () { render('unavailable'); });

    function setOpen(open) {
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && data) render(root.getAttribute('data-state') === 'unavailable' ? 'unavailable' : data.state);
    }
    btn.addEventListener('click', function (e) { e.stopPropagation(); setOpen(panel.hidden); });
    document.addEventListener('click', function (e) { if (!root.contains(e.target)) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { setOpen(false); btn.focus(); } });

    render('checking');
    poll();
})();
</script>

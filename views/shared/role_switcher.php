<?php
// "Switch role / organization" in the profile menu (bottom-left account popover).
// Shown to students who administer organizations, and to Admin accounts with more than one
// organization. Choosing a target asks for the account's password; the switch itself is
// done and re-checked by server/switch_role.php.
// Included by the shared sidebars (Admin and User pages); renders once per page.
if (!empty($GLOBALS['uiattendRoleSwitchRendered'])) {
    return;
}
$roleSwitch = $GLOBALS['uiattendRoleSwitchAtLoad'] ?? null;
if (!$roleSwitch) {
    return;
}
$GLOBALS['uiattendRoleSwitchRendered'] = true;
?>
<div class="rs-overlay" id="role-switch-modal" hidden>
    <div class="rs-card" role="dialog" aria-modal="true" aria-labelledby="rs-title">
        <div class="rs-step" data-step="choose">
            <h3 id="rs-title">Switch role</h3>
            <p class="rs-sub">You are using: <strong><?php echo htmlspecialchars($roleSwitch['current']); ?></strong></p>
            <ul class="rs-list">
                <?php foreach ($roleSwitch['choices'] as $choice): ?>
                    <li>
                        <button type="button" class="rs-choice" data-target="<?php echo htmlspecialchars($choice['target']); ?>" data-label="<?php echo htmlspecialchars($choice['label']); ?>">
                            <span class="rs-choice-icon" aria-hidden="true">
                                <?php if ($choice['target'] === 'student'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"></path><path d="M6 12v5c3 2 9 2 12 0v-5"></path></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <?php endif; ?>
                            </span>
                            <span class="rs-choice-text">
                                <strong><?php echo htmlspecialchars($choice['label']); ?></strong>
                                <small><?php echo htmlspecialchars($choice['detail']); ?></small>
                            </span>
                            <svg class="rs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="rs-actions">
                <button type="button" class="rs-btn rs-btn-ghost" data-rs-close>Cancel</button>
            </div>
        </div>
        <form class="rs-step" data-step="confirm" hidden novalidate>
            <h3>Confirm it's you</h3>
            <p class="rs-sub">Enter your password to switch to <strong id="rs-target-label"></strong>.</p>
            <label for="rs-password" class="rs-label">Password</label>
            <input type="password" id="rs-password" class="rs-input" autocomplete="current-password" required>
            <p class="rs-error" id="rs-error" role="alert" hidden></p>
            <div class="rs-actions">
                <button type="button" class="rs-btn rs-btn-ghost" id="rs-back">Back</button>
                <button type="submit" class="rs-btn rs-btn-primary" id="rs-submit">Switch</button>
            </div>
        </form>
    </div>
</div>
<style>
.rs-overlay { position: fixed; inset: 0; z-index: 9000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, 0.45); }
.rs-overlay[hidden] { display: none; }
.rs-card { width: 100%; max-width: 440px; background: #fff; border-radius: 10px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25); padding: 22px 24px; font-family: inherit; color: #0f172a; }
.rs-card h3 { margin: 0 0 4px; font-size: 1.05rem; font-weight: 700; }
.rs-sub { margin: 0 0 16px; font-size: 0.85rem; color: #64748b; }
.rs-sub strong { color: #0f172a; }
.rs-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; max-height: 320px; overflow-y: auto; }
.rs-choice { display: flex; align-items: center; gap: 12px; width: 100%; padding: 11px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font: inherit; text-align: left; cursor: pointer; color: inherit; }
.rs-choice:hover, .rs-choice:focus-visible { border-color: #93c5fd; background: #eff6ff; outline: none; }
.rs-choice-icon { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; background: #ecfeff; color: #0e7490; }
.rs-choice-icon svg { width: 18px; height: 18px; }
.rs-choice-text { flex: 1; min-width: 0; }
.rs-choice-text strong { display: block; font-size: 0.9rem; }
.rs-choice-text small { display: block; margin-top: 2px; font-size: 0.76rem; color: #64748b; }
.rs-chevron { flex: 0 0 auto; width: 16px; height: 16px; color: #94a3b8; }
.rs-label { display: block; margin-bottom: 6px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b; }
.rs-input { width: 100%; box-sizing: border-box; height: 42px; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 6px; font: inherit; }
.rs-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
.rs-error { margin: 8px 0 0; font-size: 0.8rem; font-weight: 600; color: #dc2626; }
.rs-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
.rs-btn { height: 38px; padding: 0 16px; border-radius: 6px; font: inherit; font-size: 0.86rem; font-weight: 600; cursor: pointer; }
.rs-btn-ghost { border: 1px solid #e2e8f0; background: #fff; color: #475569; }
.rs-btn-primary { border: 0; color: #fff; background: linear-gradient(135deg, #2563eb, #10b981); }
.rs-btn-primary[disabled] { opacity: 0.6; cursor: wait; }
.account-item.rs-menu-item { width: 100%; border: 0; background: none; font: inherit; text-align: left; cursor: pointer; }
</style>
<script>
(function () {
  // This file is included inside the sidebar, before the account popover is in the page.
  function initRoleSwitcher() {
    var modal = document.getElementById('role-switch-modal');
    if (!modal) return;
    // Keep the modal outside the sidebar (which may be transformed on small screens).
    document.body.appendChild(modal);
    var chooseStep = modal.querySelector('[data-step="choose"]');
    var confirmStep = modal.querySelector('[data-step="confirm"]');
    var password = document.getElementById('rs-password');
    var error = document.getElementById('rs-error');
    var submit = document.getElementById('rs-submit');
    var target = '';

    function show(step) {
        chooseStep.hidden = step !== 'choose';
        confirmStep.hidden = step !== 'confirm';
    }
    function open() {
        show('choose');
        modal.hidden = false;
        var first = modal.querySelector('.rs-choice');
        if (first) first.focus();
    }
    function close() { modal.hidden = true; password.value = ''; error.hidden = true; }

    // Menu item at the top of the account popover's links.
    var body = document.querySelector('#account-drawer .account-body');
    if (body) {
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'account-item rs-menu-item';
        item.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            + '<polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path>'
            + '<polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>Switch role';
        item.addEventListener('click', open);
        body.insertBefore(item, body.firstChild);
    }

    modal.querySelectorAll('.rs-choice').forEach(function (btn) {
        btn.addEventListener('click', function () {
            target = btn.getAttribute('data-target');
            document.getElementById('rs-target-label').textContent = btn.getAttribute('data-label');
            password.value = '';
            error.hidden = true;
            show('confirm');
            password.focus();
        });
    });
    document.getElementById('rs-back').addEventListener('click', function () { show('choose'); });
    modal.querySelectorAll('[data-rs-close]').forEach(function (b) { b.addEventListener('click', close); });
    modal.addEventListener('click', function (event) { if (event.target === modal) close(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !modal.hidden) close(); });

    confirmStep.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!password.value) {
            error.textContent = 'Enter your password.';
            error.hidden = false;
            password.focus();
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Switching...';
        var data = new FormData();
        data.append('target', target);
        data.append('password', password.value);
        var token = document.querySelector('meta[name="csrf-token"]');
        if (token) data.append('csrf', token.getAttribute('content'));
        fetch('../../server/switch_role.php', { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'The switch failed. Reload the page and try again.' }; }); })
            .then(function (res) {
                if (res.ok && res.redirect) {
                    window.location.href = res.redirect;
                    return;
                }
                error.textContent = res.error || 'The switch failed. Try again.';
                error.hidden = false;
                password.value = '';
                password.focus();
                submit.disabled = false;
                submit.textContent = 'Switch';
            })
            .catch(function () {
                error.textContent = 'Could not reach the server. Check your connection and try again.';
                error.hidden = false;
                submit.disabled = false;
                submit.textContent = 'Switch';
            });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initRoleSwitcher);
  else initRoleSwitcher();
})();
</script>

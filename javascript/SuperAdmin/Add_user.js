(function () {
    var SERVER_BASE = '../../server/';

    function byId(id) {
        return document.getElementById(id);
    }

    function setInvalid(fieldInput, invalid) {
        if (!fieldInput) return;
        fieldInput.classList.toggle('is-invalid', !!invalid);
    }

    function showErrorMessage(fieldId, message) {
        var fieldInput = byId(fieldId);
        if (!fieldInput) return;
        clearErrorMessage(fieldId);

        var errorDiv = document.createElement('div');
        errorDiv.id = fieldId + '-error';
        errorDiv.className = 'field-error';
        errorDiv.textContent = message;

        var wrapper = fieldInput.closest('.password-wrapper');
        var target = wrapper || fieldInput;
        var formBox = fieldInput.closest('.form-box');
        if (formBox && target.parentNode === formBox) {
            formBox.insertBefore(errorDiv, target.nextSibling);
        } else if (target.parentNode) {
            target.parentNode.insertBefore(errorDiv, target.nextSibling);
        }
        setInvalid(fieldInput, true);
    }

    function clearErrorMessage(fieldId) {
        var existingError = byId(fieldId + '-error');
        if (existingError) existingError.remove();
        setInvalid(byId(fieldId), false);
    }

    function debounce(fn, delay) {
        var timer;
        return function () {
            var args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(null, args); }, delay);
        };
    }

    function postCheck(endpoint, payload, onDone) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', SERVER_BASE + endpoint, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4 || xhr.status !== 200) return;
            try {
                onDone(JSON.parse(xhr.responseText || '{}'));
            } catch (e) {}
        };
        xhr.send(payload);
    }

    function currentMonth() {
        return String(new Date().getMonth() + 1).padStart(2, '0');
    }

    function expectedTemporaryPassword() {
        var username = byId('user');
        var password = byId('pass');
        var parts = /^([a-z]+)_([a-z]+)$/.exec(username ? username.value.trim() : '');
        if (!parts) return '';
        var month = password ? (password.getAttribute('data-creation-month') || currentMonth()) : currentMonth();
        return parts[1].charAt(0).toUpperCase() + parts[1].slice(1) + '_'
            + parts[2].charAt(0).toUpperCase() + parts[2].slice(1) + month;
    }

    function updateTemporaryPasswordHint() {
        var password = byId('pass');
        if (!password) return;
        var example = expectedTemporaryPassword() || 'Firstname_Lastname' + (password.getAttribute('data-creation-month') || currentMonth());
        password.placeholder = example;
        var hint = byId('password-example');
        if (hint) hint.textContent = example;
        if (password.value) validatePassword(true);
    }

    function updateTemporaryPasswordState() {
        var role = byId('role');
        var row = byId('temporary-password-row');
        var password = byId('pass');
        if (!role || !row || !password) return;
        var required = role.value === 'Admin' || role.value === 'SuperAdmin';
        row.hidden = !required;
        password.disabled = !required;
        password.required = required;
        if (!required) {
            password.value = '';
            clearErrorMessage('pass');
        }
    }

    function bindField(id, validator, onValidInput) {
        var el = byId(id);
        if (!el) return;
        el.addEventListener('blur', function () { validator(false); });
        el.addEventListener('input', function () {
            validator(true);
            if (typeof onValidInput === 'function') onValidInput();
        });
        el.addEventListener('change', function () { validator(false); });
    }

    function validateRequiredValue(fieldId, raw, fromInput, label) {
        if (fromInput && String(raw || '').trim() === '') {
            clearErrorMessage(fieldId);
            return null;
        }
        if (!String(raw || '').trim()) {
            showErrorMessage(fieldId, (label || 'This field') + ' is required');
            return false;
        }
        return true;
    }

    function validateName(fieldId, fromInput) {
        var input = byId(fieldId);
        if (!input) return true;
        var nameValue = String(input.value || '');
        var filled = validateRequiredValue(fieldId, nameValue, fromInput, fieldId === 'lname' ? 'Last name' : 'First name');
        if (filled === null) return true;
        if (filled === false) return false;

        if (/^\s/.test(nameValue)) {
            showErrorMessage(fieldId, 'Spaces should not be inputted first');
            return false;
        }
        if (/\d/.test(nameValue)) {
            showErrorMessage(fieldId, 'Numbers are not allowed');
            return false;
        }
        if (/[^a-zA-Z\s]/.test(nameValue)) {
            showErrorMessage(fieldId, 'No special characters allowed');
            return false;
        }
        if (/\s{2,}/.test(nameValue)) {
            showErrorMessage(fieldId, 'Double spaces not allowed');
            return false;
        }
        if (nameValue.trim().length < 2) {
            showErrorMessage(fieldId, 'Must be at least 2 characters');
            return false;
        }
        if (nameValue.trim().length > 50) {
            showErrorMessage(fieldId, 'Maximum of 50 characters only');
            return false;
        }
        if (/^[a-z]/.test(nameValue)) {
            showErrorMessage(fieldId, 'First letter must be capital');
            return false;
        }
        if (/^[A-Z\s]+$/.test(nameValue)) {
            showErrorMessage(fieldId, 'All capital letters not allowed');
            return false;
        }
        if (!/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/.test(nameValue.trim())) {
            showErrorMessage(fieldId, 'Use proper capitalization (e.g. Juan)');
            return false;
        }
        clearErrorMessage(fieldId);
        return true;
    }

    function validateEmail(fromInput) {
        var input = byId('email');
        if (!input) return true;
        var raw = String(input.value || '');
        var filled = validateRequiredValue('email', raw, fromInput, 'Email');
        if (filled === null) return true;
        if (filled === false) return false;
        if (/^\s/.test(raw)) {
            showErrorMessage('email', 'Spaces should not be inputted first');
            return false;
        }
        if (/\s/.test(raw)) {
            showErrorMessage('email', 'Email should not contain spaces');
            return false;
        }
        var value = raw.trim();
        if (value.length > 100) {
            showErrorMessage('email', 'Maximum of 100 characters only');
            return false;
        }
        if (!/[A-Za-z0-9]/.test(value.charAt(0))) {
            showErrorMessage('email', 'Email must start with a letter or number');
            return false;
        }
        var atIndex = value.indexOf('@');
        if (atIndex === -1) {
            showErrorMessage('email', "Email must contain '@'");
            return false;
        }
        if ((value.match(/@/g) || []).length !== 1) {
            showErrorMessage('email', "Email must contain only one '@'");
            return false;
        }
        var local = value.slice(0, atIndex);
        var domain = value.slice(atIndex + 1);
        if (!local) {
            showErrorMessage('email', "Email must have text before '@'");
            return false;
        }
        if (!domain) {
            showErrorMessage('email', "Email must have text after '@'");
            return false;
        }
        if (!/[A-Za-z0-9]$/.test(local)) {
            showErrorMessage('email', 'Local part must not end with a special character');
            return false;
        }
        if (domain.indexOf('.') === -1) {
            showErrorMessage('email', "Email domain must contain '.' after '@'");
            return false;
        }
        if (/\.\./.test(value)) {
            showErrorMessage('email', 'Email must not contain consecutive dots');
            return false;
        }
        if (!/[A-Za-z]$/.test(value)) {
            showErrorMessage('email', /\d$/.test(value) ? 'Email should not end with a number' : 'Email should not end with a special character');
            return false;
        }
        if (!/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(value)) {
            showErrorMessage('email', 'Enter a valid email address');
            return false;
        }
        if (window.uiattendEmailDomain) {
            var domainStatus = uiattendEmailDomain.status(value);
            if (domainStatus !== 'ok') {
                showErrorMessage('email', uiattendEmailDomain.message(domainStatus));
                return false;
            }
        }
        clearErrorMessage('email');
        return true;
    }

    function validateUsername(fromInput) {
        var input = byId('user');
        if (!input) return true;
        var raw = String(input.value || '');
        var filled = validateRequiredValue('user', raw, fromInput, 'Username');
        if (filled === null) return true;
        if (filled === false) return false;
        if (/^\s/.test(raw)) {
            showErrorMessage('user', 'Spaces should not be inputted first');
            return false;
        }
        if (/\s/.test(raw)) {
            showErrorMessage('user', 'Username should not contain spaces');
            return false;
        }
        var value = raw.trim();
        if (value.length > 30) {
            showErrorMessage('user', 'Maximum of 30 characters only');
            return false;
        }
        if (/[^a-z_]/.test(value)) {
            showErrorMessage('user', 'Username can only contain lowercase letters and one underscore');
            return false;
        }
        if ((value.match(/_/g) || []).length !== 1) {
            showErrorMessage('user', "Username must contain exactly one underscore '_'");
            return false;
        }
        if (!/^[a-z]+_[a-z]+$/.test(value)) {
            showErrorMessage('user', 'Use lowercase firstname_lastname format');
            return false;
        }
        var parts = value.split('_');
        if (parts[0].length < 2 || parts[1].length < 2) {
            showErrorMessage('user', 'Each part of the username must be at least 2 characters');
            return false;
        }
        clearErrorMessage('user');
        return true;
    }

    function validatePassword(fromInput) {
        var input = byId('pass');
        if (!input) return true;
        var role = byId('role');
        if (role && role.value !== 'Admin' && role.value !== 'SuperAdmin') {
            clearErrorMessage('pass');
            return true;
        }
        var raw = String(input.value || '');
        var filled = validateRequiredValue('pass', raw, fromInput, 'Temporary password');
        if (filled === null) return true;
        if (filled === false) return false;
        var expected = expectedTemporaryPassword();
        if (!expected || raw !== expected) {
            showErrorMessage('pass', expected ? 'Use ' + expected + ' exactly.' : 'Enter a valid username first.');
            return false;
        }
        clearErrorMessage('pass');
        return true;
    }

    function validateRole(fromInput) {
        var input = byId('role');
        if (!input) return true;
        var filled = validateRequiredValue('role', input.value, fromInput, 'Role');
        if (filled === null) return true;
        if (filled === false) return false;
        clearErrorMessage('role');
        return true;
    }

    function checkEmailExists() {
        var input = byId('email');
        if (!input || !String(input.value || '').trim()) return;
        if (!validateEmail(true)) return;
        postCheck('check_email.php', 'email=' + encodeURIComponent(input.value.trim()), function (response) {
            if (response && response.allowed === false) {
                showErrorMessage('email', response.message || (window.uiattendEmailDomain ? uiattendEmailDomain.message(response.reason) : 'Enter a legitimate email domain.'));
                return;
            }
            if (response.exists === true) showErrorMessage('email', 'Email already exists. Please use a different email.');
        });
    }

    function checkUsernameExists() {
        var input = byId('user');
        if (!input || !String(input.value || '').trim()) return;
        if (!validateUsername(true)) return;
        postCheck('check_username.php', 'username=' + encodeURIComponent(input.value.trim()), function (response) {
            if (response.exists === true) showErrorMessage('user', 'Username already exists. Please choose a different username.');
        });
    }

    function validateAll() {
        var ok = true;
        if (!validateEmail(false)) ok = false;
        if (!validateUsername(false)) ok = false;
        if (byId('pass') && !validatePassword(false)) ok = false;
        if (!validateRole(false)) ok = false;
        if (byId('fname') && !validateName('fname', false)) ok = false;
        if (byId('lname') && !validateName('lname', false)) ok = false;
        return ok;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = byId('registerForm');
        var toggle = byId('passwordToggle');
        var pass = byId('pass');
        var cancel = byId('btnCancel');

        updateTemporaryPasswordHint();
        updateTemporaryPasswordState();

        bindField('email', validateEmail, debounce(checkEmailExists, 500));
        bindField('user', validateUsername, debounce(checkUsernameExists, 500));
        if (byId('user')) byId('user').addEventListener('input', updateTemporaryPasswordHint);
        if (byId('pass')) bindField('pass', validatePassword);
        bindField('role', validateRole);
        if (byId('role')) byId('role').addEventListener('change', updateTemporaryPasswordState);
        bindField('fname', function (fromInput) { return validateName('fname', fromInput); });
        bindField('lname', function (fromInput) { return validateName('lname', fromInput); });

        if (toggle && pass) {
            toggle.addEventListener('click', function () {
                var isPassword = pass.type === 'password';
                pass.type = isPassword ? 'text' : 'password';
                toggle.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
                toggle.innerHTML = '<i class="fa-solid ' + (isPassword ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
            });
        }

        if (cancel) cancel.addEventListener('click', goBack);

        var roleSel = byId('role');
        var overlay = byId('sa-role-modal');
        var titleEl = byId('sa-role-title');
        var textEl = byId('sa-role-text');
        var iconEl = byId('sa-role-icon');
        var cancelBtn = byId('sa-role-cancel');
        var continueBtn = byId('sa-role-continue');
        var lastRole = roleSel && roleSel.value === 'SuperAdmin' ? 'Admin' : (roleSel ? roleSel.value : 'Admin');
        var ignoreChange = false;

        function canAddSuperAdmin() {
            return roleSel && roleSel.getAttribute('data-can-add-superadmin') === '1';
        }

        function openModal() {
            if (!overlay) return;
            overlay.classList.add('open');
            overlay.setAttribute('aria-hidden', 'false');
        }

        function closeModal() {
            if (!overlay) return;
            overlay.classList.remove('open');
            overlay.setAttribute('aria-hidden', 'true');
        }

        function revertRole() {
            if (!roleSel) return;
            ignoreChange = true;
            roleSel.value = lastRole || 'Admin';
            ignoreChange = false;
            updateTemporaryPasswordState();
        }

        function showBlockedModal() {
            if (overlay) overlay.classList.add('is-blocked');
            if (iconEl) iconEl.classList.add('reject-icon');
            if (titleEl) titleEl.textContent = 'Cannot add a new Super Admin';
            if (textEl) textEl.textContent = 'Both Super Admin slots are occupied. A new Super Admin cannot be added.';
            if (cancelBtn) cancelBtn.style.display = 'none';
            if (continueBtn) continueBtn.textContent = 'OK';
            revertRole();
            openModal();
        }

        function showConfirmModal() {
            if (overlay) overlay.classList.remove('is-blocked');
            if (iconEl) iconEl.classList.remove('reject-icon');
            if (titleEl) titleEl.textContent = 'Add Super Admin';
            if (textEl) textEl.textContent = 'Create another Super Admin account. The new account will start as Inactive.';
            if (cancelBtn) cancelBtn.style.display = '';
            if (continueBtn) continueBtn.textContent = 'Continue';
            revertRole();
            openModal();
        }

        if (roleSel && overlay) {
            roleSel.addEventListener('change', function () {
                if (ignoreChange) return;
                if (roleSel.value !== 'SuperAdmin') {
                    lastRole = roleSel.value;
                    return;
                }
                if (!canAddSuperAdmin()) {
                    showBlockedModal();
                    return;
                }
                showConfirmModal();
            });

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function () {
                    revertRole();
                    closeModal();
                });
            }
            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    if (!canAddSuperAdmin()) {
                        revertRole();
                        closeModal();
                        return;
                    }
                    lastRole = 'SuperAdmin';
                    ignoreChange = true;
                    roleSel.value = 'SuperAdmin';
                    ignoreChange = false;
                    updateTemporaryPasswordState();
                    closeModal();
                });
            }
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) {
                    revertRole();
                    closeModal();
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay.classList.contains('open')) {
                    revertRole();
                    closeModal();
                }
            });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                if (overlay && overlay.classList.contains('open')) e.preventDefault();
                if (roleSel && roleSel.value === 'SuperAdmin' && !canAddSuperAdmin()) {
                    e.preventDefault();
                    showBlockedModal();
                    return;
                }
                if (!validateAll()) e.preventDefault();
            });
        }
    });
})();

const goBack = () => { window.location.href = "./Users_management.php"; };
const getDashboard = () => { window.location.href = "./SuperAdminDashboard.php"; };
const getHome = goBack;

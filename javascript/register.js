//User Format validation
const usernameInput = document.getElementById('user');
const form = document.querySelector('form');

// Only lowercase letters with exactly one underscore
const usernamePattern = /^[a-z]+_[a-z]+$/;

if (usernameInput) {
    usernameInput.addEventListener('input', () => {
        const value = usernameInput.value.trim();

        if (value === '') {
            clearErrorMessage('user');
            usernameInput.style.borderColor = '';
            return;
        }

        if (/[^a-z_]/.test(value)) {
            showErrorMessage('user', "Username can only contain lowercase letters. Numbers, dots, spaces, or other special characters are not allowed.");
            usernameInput.style.borderColor = 'red';
            return;
        }

        const underscoreCount = (value.match(/_/g) || []).length;
        if (underscoreCount !== 1) {
            showErrorMessage('user', "Username must contain exactly one underscore '_' between first and last name.");
            usernameInput.style.borderColor = 'red';
            return;
        }

        if (!usernamePattern.test(value)) {
            showErrorMessage('user', "Username must be in 'firstname_lastname' format (letters only, lowercase).");
            usernameInput.style.borderColor = 'red';
            return;
        }

        const parts = value.split('_');
        if (parts[0].length < 2 || parts[1].length < 2) {
            showErrorMessage('user', "Each part of the username must be at least 2 characters long.");
            usernameInput.style.borderColor = 'red';
            return;
        }

        clearErrorMessage('user');
        usernameInput.style.borderColor = 'green';
    });
}

if (form && usernameInput) {
    form.addEventListener('submit', (e) => {
        const value = usernameInput.value.trim();
        if (!usernamePattern.test(value)) {
            e.preventDefault();
            showErrorMessage('user', "Please fix your username format before continuing.");
            usernameInput.focus();
        }
    });
}

function validateRequiredOnBlur(fieldId, label) {
    var f = document.getElementById(fieldId);
    if (!f) return true;
    var v = (f.value || '').trim();
    if (f.tagName === 'SELECT') v = f.value;
    if (v === '') {
        showErrorMessage(fieldId, 'This field is required');
        return false;
    }
    clearErrorMessage(fieldId);
    return true;
}




//Age calculate and validation
function calculateAge() {
    var bdayInput = document.getElementById('bday');
    var ageInput = document.getElementById('age');
    if (!bdayInput || !ageInput) return;

    var bday = bdayInput.value;

    // If empty, clear age and any error
    if (!bday || bday.trim() === '') {
        ageInput.value = '';
        clearErrorMessage('age');
        // Allow user to continue filling other fields if birthdate is cleared
        toggleOtherInputsDisabledForAge(false);
        return;
    }

    var bdayDate = new Date(bday);
    // Guard invalid date
    if (isNaN(bdayDate.getTime())) {
        ageInput.value = '';
        showErrorMessage('age', 'Please enter a valid date of birth');
        // Disable other inputs while invalid date is present
        toggleOtherInputsDisabledForAge(true);
        return;
    }

    var today = new Date();
    var age = today.getFullYear() - bdayDate.getFullYear();
    var month = today.getMonth() - bdayDate.getMonth();
    if (month < 0 || (month === 0 && today.getDate() < bdayDate.getDate())) {
        age--;
    }

    ageInput.value = age;

    // Age validation - must be at least 18
    if (age < 18) {
        showErrorMessage('age', 'You must be at least 18 years old to register, please try again.');
        toggleOtherInputsDisabledForAge(true);
    } else {
        clearErrorMessage('age');
        toggleOtherInputsDisabledForAge(false);
    }
}

// Enable/disable other inputs when age is invalid
function toggleOtherInputsDisabledForAge(disabled) {
    // Do not disable any fields based on age; always ensure they remain enabled
    var all = document.querySelectorAll('input, select, textarea, button');
    for (var i = 0; i < all.length; i++) {
        var el = all[i];
        if (el) el.disabled = false;
    }
}

// Show error message below the field's input wrapper
function showErrorMessage(fieldId, message) {
    var fieldInput = document.getElementById(fieldId);
    if (!fieldInput) return;

    var existingError = document.getElementById(fieldId + '-error');
    if (existingError) {
        existingError.remove();
    }

    if (!message || !String(message).trim()) {
        return;
    }

    var errorDiv = document.createElement('div');
    errorDiv.id = fieldId + '-error';
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;

    var inputWrapper = fieldInput.closest('.input-icon-wrap, .password-wrapper');
    var insertAfter = inputWrapper || fieldInput;
    var formBox = fieldInput.closest('.form-box');

    if (formBox && insertAfter.parentNode === formBox) {
        formBox.insertBefore(errorDiv, insertAfter.nextSibling);
    } else if (insertAfter.parentNode) {
        insertAfter.parentNode.insertBefore(errorDiv, insertAfter.nextSibling);
    }
}

// Clear error message
function clearErrorMessage(fieldId) {
    var existingError = document.getElementById(fieldId + '-error');
    if (existingError) {
        existingError.remove();
    }
    // Also remove the full-width password error row if present
    if (fieldId === 'pass') {
        var passRow = document.getElementById('pass-error');
        if (passRow && passRow.parentNode) {
            passRow.parentNode.removeChild(passRow);
        }
    }
}

// =========================
// Address field validations
// =========================

// Validate place fields (no spaces, start with capital letter, allowed A-Za-z0-9.-)
function validateNoSpacePlace(fieldId, label) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    var rawValue = (input.value || '');
    var value = rawValue.trim();

    // Disallow leading spaces (before any trimming) for all address fields
    if (/^\s/.test(rawValue)) {
        showErrorMessage(fieldId, 'Spaces should not be inputted first');
        return false;
    }

    // On input: if empty, clear error so it doesn't stick while typing
    if (value === '') {
        // Decide required on blur/submit; clear for now
        clearErrorMessage(fieldId);
        return false;
    }

    // Determine if spaces are allowed for this field early for ordering rules
    var allowSpaces = (fieldId === 'city' || fieldId === 'province' || fieldId === 'country');

        // Disallow uppercase letters beyond the first letter of each word
    // and three consecutive repeated letters
    // Applies to street, brgy, city, province, country
    if (fieldId === 'street' || fieldId === 'brgy' || fieldId === 'city' || fieldId === 'province' || fieldId === 'country') {
        // For Barangay and Purok/Street: allow hyphen as a separator but only single hyphen between tokens
        if ((fieldId === 'brgy' || fieldId === 'street')) {
            if (/--+/.test(rawValue)) {
                showErrorMessage(fieldId, 'Only one hyphen allowed between words');
                return false;
            }
            if (/^-|-$/.test(rawValue.trim())) {
                showErrorMessage(fieldId, 'Hyphen cannot be at the start or end');
                return false;
            }
            // Disallow adjacent letter-number or number-letter without a hyphen, e.g., "P5" or "Poblacion7"
            // Allowed form: "P-5" or "Poblacion-7"
            if (/[A-Za-z]\d|\d[A-Za-z]/.test(rawValue) && !(/[A-Za-z]-\d|\d-[A-Za-z]/.test(rawValue))) {
                showErrorMessage(fieldId, 'Letters and numbers must be separated with a hyphen (-)');
                return false;
            }
        }
        // For City/Province/Country: hyphen cannot be at the start or end (trigger early)
        if (fieldId === 'city' || fieldId === 'province' || fieldId === 'country') {
            if (/^-|-$/.test(rawValue.trim())) {
                showErrorMessage(fieldId, 'Hyphen cannot be at the start or end');
                return false;
            }
        }
        // Periods cannot appear at the start or end (applies to all address fields)
        if (/^\./.test(value) || /\.$/.test(value)) {
            showErrorMessage(fieldId, 'Periods cannot be at the start or end');
            return false;
        }
        var incorrectCap = findIncorrectCapitalization(value);
        if (incorrectCap) {
            var positionText = getPositionText(incorrectCap.position);
            showErrorMessage(fieldId, 'The ' + positionText + ' character should NOT be capitalized, only the first letter of each word.');
            return false;
        }
        if (hasThreeRepeatedLetters(value) === true) {
            showErrorMessage(fieldId, 'Three consecutive same letters not allowed');
            return false;
        }
    }

    // If first character is lowercase, surface that error first (even if length < 2)
    if ((fieldId === 'street' || fieldId === 'brgy' || fieldId === 'city' || fieldId === 'province' || fieldId === 'country') && value.length >= 1) {
        if (/^[a-z]/.test(value)) {
            showErrorMessage(fieldId, 'First letter must be uppercase.');
            return false;
        }
        if (/^\d/.test(value)) {
            showErrorMessage(fieldId, 'Must start with a capital letter, not a number.');
            return false;
        }
    }

    // Early invalid character check so it shows before min-length when user types a single special char
    if (fieldId === 'street' || fieldId === 'brgy' || fieldId === 'city' || fieldId === 'province' || fieldId === 'country') {
        var invalidCharPattern = allowSpaces ? /[^A-Za-z .-]/ : /[^A-Za-z0-9.-]/;
        if (invalidCharPattern.test(value)) {
            showErrorMessage(fieldId, allowSpaces ? 'Only letters, periods, hyphens, or spaces allowed.'
                                                 : 'Only letters, numbers, periods, or hyphens allowed.');
            return false;
        }
    }

    // Minimum length rule for Purok/Street, Barangay, City, Province, and Country
    if ((fieldId === 'street' || fieldId === 'brgy' || fieldId === 'city' || fieldId === 'province' || fieldId === 'country') && value.length < 2) {
        showErrorMessage(fieldId, 'Must be at least 2 characters');
        return false;
    }

    // Maximum length rule (50 characters) for address fields
    if ((fieldId === 'street' || fieldId === 'brgy' || fieldId === 'city' || fieldId === 'province' || fieldId === 'country') && value.length > 50) {
        showErrorMessage(fieldId, 'Maximum of 50 characters only');
        return false;
    }

    // Allow spaces for city/province/country; others keep no-space rule
    // Additionally, disallow double spaces for allowed-space fields
    // allowSpaces already set above
    // For fields that disallow spaces entirely (street, brgy), detect any space immediately using rawValue
    if (!allowSpaces && /\s/.test(rawValue)) {
        showErrorMessage(fieldId, 'No spaces allowed. Use hyphen (-) instead.');
        return false;
    }
    if (allowSpaces && /\s{2,}/.test(rawValue)) {
        showErrorMessage(fieldId, 'Double spaces not allowed');
        return false;
    }

    

    // For City/Province/Country: ensure second and subsequent words start with capital letters
    if (allowSpaces) {
        var parts = value.split(/\s+/);
        if (parts.length > 1) {
            for (var wi = 1; wi < parts.length; wi++) {
                if (parts[wi] && !/^[A-Z]/.test(parts[wi])) {
                    showErrorMessage(fieldId, 'Second and later words must start with a capital letter.');
                    return false;
                }
            }
        }
    }

    // For city/province/country, numbers are not allowed
    if (allowSpaces && /\d/.test(value)) {
        showErrorMessage(fieldId, 'Numbers are not allowed');
        return false;
    }
    var re = allowSpaces ? /^[A-Z][A-Za-z .-]*$/ : /^[A-Z][A-Za-z0-9.-]*$/;
    if (!re.test(value)) {
        var msg = '';
        if (/^\d/.test(value)) msg = 'Must start with a capital letter, not a number.';
        else if (/^[a-z]/.test(value)) msg = 'First letter must be uppercase.';
        else if (!allowSpaces && /\s/.test(rawValue)) msg = 'No spaces allowed. Use hyphen (-) instead.';
        else msg = allowSpaces ? 'Only letters, periods, hyphens, or spaces allowed.'
                               : 'Only letters, numbers, periods, or hyphens allowed.';
        showErrorMessage(fieldId, msg);
        return false;
    }
    clearErrorMessage(fieldId);
    return true;
}

// ZIP code: exactly 4 digits
function validateZip4(fieldId) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    var value = (input.value || '').trim();
    if (value === '') { clearErrorMessage(fieldId); return false; }
    if (!/^\d{4}$/.test(value)) {
        showErrorMessage(fieldId, 'Zip Code must be 4 digits');
        return false;
    }
    clearErrorMessage(fieldId);
    return true;
}


// Email validation: basic pattern with '@' and domain
function validateEmail(fieldId) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    var raw = (input.value || '');
    // Leading space should trigger a specific error
    if (/^\s/.test(raw)) {
        showErrorMessage(fieldId, 'Spaces should not be inputted first');
        return false;
    }
    var value = raw.trim();
    // Do not show required here; keep it for submit/blur required helper
    if (value === '') { clearErrorMessage(fieldId); return false; }

    // 1) No spaces anywhere (use raw so it triggers immediately when a space is typed)
    if (/\s/.test(raw)) {
        showErrorMessage(fieldId, 'Email should not contain spaces');
        return false;
    }

    // Local part must not start with a special character (check first char before '@')
    var firstChar = value.charAt(0);
    if (firstChar && !/[A-Za-z0-9]/.test(firstChar)) {
        showErrorMessage(fieldId, 'Local part must not start with a special character');
        return false;
    }
    // 2) Must contain '@'
    var atIndex = value.indexOf('@');
    if (atIndex === -1) {
        showErrorMessage(fieldId, "Email must contain '@'");
        return false;
    }
    // 3) Local and domain parts must be non-empty
    var local = value.slice(0, atIndex);
    var domain = value.slice(atIndex + 1);
    if (local.length === 0) {
        showErrorMessage(fieldId, "Email must have text before '@'");
        return false;
    }
    if (domain.length === 0) {
        showErrorMessage(fieldId, "Email must have text after '@'");
        return false;
    }
    // Local part must not end with any special character (e.g., ., -, _, etc.)
    if (!/[A-Za-z0-9]$/.test(local)) {
        showErrorMessage(fieldId, 'Local part must not end with a special character');
        return false;
    }
    // 4) Domain must have a dot and not end with a dot
    var lastDotInDomain = domain.lastIndexOf('.');
    if (lastDotInDomain === -1) {
        showErrorMessage(fieldId, "Email domain must contain '.' after '@'");
        return false;
    }
    // Do not add a special-case message for ending with '.'; general end-of-email rule covers it
    // 5) No consecutive dots
    if (/\.\./.test(value)) {
        showErrorMessage(fieldId, 'Email must not contain consecutive dots');
        return false;
    }
    // 6) Domain labels must be non-empty
    var labels = domain.split('.');
    for (var i = 0; i < labels.length; i++) {
        if (!labels[i]) {
            showErrorMessage(fieldId, 'Email domain contains an empty label');
            return false;
        }
        // No additional hyphen boundary rule per request
    }

    // 7) Email must end with a letter (not a number or special character)
    var lastChar = value[value.length - 1];
    if (!/[A-Za-z]/.test(lastChar)) {
        showErrorMessage(fieldId, /\d/.test(lastChar) ? 'Email should not end with a number' : 'Email should not end with a special character');
        return false;
    }

    if (window.uiattendEmailDomain) {
        var domainStatus = uiattendEmailDomain.status(value);
        if (domainStatus !== 'ok') {
            showErrorMessage(fieldId, uiattendEmailDomain.message(domainStatus));
            return false;
        }
    }

    clearErrorMessage(fieldId);
    return true;
}

// Check if email already exists in database (AJAX)
function checkEmailExists(emailValue) {
    var emailInput = document.getElementById('email');
    if (!emailInput) return false;

    // Clear error if field is empty
    if (emailValue === '' || emailValue.trim() === '') {
        clearErrorMessage('email');
        return false;
    }

    // Require valid format before checking server (use our validator)
    if (!validateEmail('email')) {
        return false;
    }

    emailInput.setAttribute('data-validating', 'true');

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../server/check_email.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState == 4) {
            emailInput.removeAttribute('data-validating');
            if (xhr.status == 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.allowed === false) {
                        showErrorMessage('email', response.message || (window.uiattendEmailDomain ? uiattendEmailDomain.message(response.reason) : 'Enter a legitimate email domain.'));
                        return false;
                    }
                    if (response.exists === true) {
                        showErrorMessage('email', 'Email already exists. Please use a different email.');
                        return false;
                    } else {
                        // Keep any format error cleared if server says ok
                        clearErrorMessage('email');
                        return true;
                    }
                } catch (e) {
                    console.error('Error parsing email check response:', e);
                    return false;
                }
            }
        }
    };

    xhr.send('email=' + encodeURIComponent(emailValue));
    return false; // Assume invalid until we get a response
}


// Check for three consecutive repeated letters (case-insensitive)
function hasThreeRepeatedLetters(str) {
    var lowerStr = str.toLowerCase();
    for (var i = 0; i <= lowerStr.length - 3; i++) {
        if (lowerStr[i] === lowerStr[i + 1] && lowerStr[i] === lowerStr[i + 2]) {
            return true;
        }
    }
    return false;
}

// Check for incorrectly capitalized letters in name (only letters after first)
function findIncorrectCapitalization(nameValue) {
    var atStart = true; // start of first token
    for (var i = 0; i < nameValue.length; i++) {
        var ch = nameValue[i];
        if (ch === ' ' || ch === '-') { atStart = true; continue; }
        if (ch >= 'A' && ch <= 'Z') {
            if (!atStart) { return { position: i + 1, word: nameValue }; }
            atStart = false;
        } else if (ch >= 'a' && ch <= 'z') {
            atStart = false;
        } else {
            // other characters do not affect token start
        }
    }
    return null;
}

// Convert position number to text dynamically
function getPositionText(position) {
    var basic = ['', 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth'];
    
    if (position <= 10) {
        return basic[position];
    } else {
        // For positions 11+, use the number with appropriate suffix
        var lastDigit = position % 10;
        var suffix = 'th';
        
        if (lastDigit == 1 && position != 11) {
            suffix = 'st';
        } else if (lastDigit == 2 && position != 12) {
            suffix = 'nd';
        } else if (lastDigit == 3 && position != 13) {
            suffix = 'rd';
        }
        
        return position + suffix;
    }
}

// Name validation
function validateName(fieldId) {
    var nameInput = document.getElementById(fieldId);
    var nameValue = nameInput.value;
    var specialCharPattern = /[^a-zA-Z\s]/;
    var doubleSpacePattern = /\s{2,}/;
    var allCapsPattern = /^[A-Z\s]+$/;
    var properCasePattern = /^[A-Z][a-z]*(?:\s[A-Z][a-z]*)*$/;
    
    // If user typed only spaces or starts with a space, show the leading-space error
    if (/^\s/.test(nameValue)) {
        showErrorMessage(fieldId, 'Spaces should not be inputted first');
        return false;
    } else if (nameValue === '') {
        // Truly empty (no characters) -> no error while typing
        clearErrorMessage(fieldId);
        return true;
    } else if (nameValue.trim().length > 30) {
        showErrorMessage(fieldId, 'Maximum of 30 characters only');
        return false;
    } else if (/\d/.test(nameValue) == true) {
        showErrorMessage(fieldId, 'Numbers are not allowed');
        return false;
    } else if (specialCharPattern.test(nameValue) == true) {
        showErrorMessage(fieldId, 'No special characters allowed');
        return false;
    } else if (doubleSpacePattern.test(nameValue) == true) {
        showErrorMessage(fieldId, 'Double spaces not allowed');
        return false;
    } else if (/^[a-z]/.test(nameValue)) {
        showErrorMessage(fieldId, 'First letter of your name must be capital(e.g. John Doe)');
        return false;
    } else if (nameValue.trim().length < 2) {
        showErrorMessage(fieldId, 'Must be at least 2 characters');
        return false;
    } else if (allCapsPattern.test(nameValue) == true && nameValue.trim() != '') {
        showErrorMessage(fieldId, 'All capital letters not allowed');
        return false;

    } else if (properCasePattern.test(nameValue.trim()) == false && nameValue.trim() != '') {
        // Avoid redundancy: the lowercase-first-letter case is already handled earlier.
        // Here, only flag incorrect capitalization after the first letter.
        if (!(nameValue[0] >= 'a' && nameValue[0] <= 'z')) {
            var incorrectCap = findIncorrectCapitalization(nameValue);
            if (incorrectCap) {
                var positionText = getPositionText(incorrectCap.position);
                showErrorMessage(fieldId, 'The ' + positionText + ' character should NOT be capitalized, only the first letter of each word.');
            }
        }
        return false;
    } else {
        clearErrorMessage(fieldId);
    }
    
    return true;
}

// Extension name validation (allows Roman numerals)
function validateExtensionName(fieldId) {
    var extInput = document.getElementById(fieldId);
    var extValue = extInput.value;
    var romanNumeralPattern = /^[IVXLCDM]+$/;
    var specialCharPattern = /[^a-zA-Z\sIVXLCDM]/;
    var startsWithLowercase = /^[a-z]/;
    
    // Max length: 5 characters
    if (extValue && extValue.length > 5) {
        showErrorMessage(fieldId, 'Maximum of 5 characters only');
        return false;
    }

    if (extValue == '') {
        clearErrorMessage(fieldId);
        return true;
    } else if (romanNumeralPattern.test(extValue) == true) {
        // Valid Roman numeral - no error
        clearErrorMessage(fieldId);
        return true;
    } else if (/^(Jr|Sr)$/.test(extValue)) {
        // Allow exact Jr or Sr
        clearErrorMessage(fieldId);
        return true;
    } else if (specialCharPattern.test(extValue) == true) {
        showErrorMessage(fieldId, 'Only letters and Roman numerals allowed (I, II, III, etc.)');
        return false;
    } else if (startsWithLowercase.test(extValue) == true) {
        showErrorMessage(fieldId, 'First letter should not be small');
        return false;
    } else if (!/^(Jr|Sr)$/.test(extValue)) {
        // Reject any other alphabetic extension
        showErrorMessage(fieldId, 'Only Jr, Sr, or Roman numerals (I, II, III, IV, …) are allowed');
        return false;
    } else {
        clearErrorMessage(fieldId);
    }
    
    return true;
}

// ID format validation
function validateIdFormat() {
    var idInput = document.getElementById('id');
    if (!idInput || idInput.readOnly || idInput.disabled) {
        clearErrorMessage('id');
        return true;
    }
    var idValue = idInput.value;
    var idPattern = /^\d{4}-\d{4}$/;
    var letterPattern = /[a-zA-Z]/;
    var invalidSpecialPattern = /[^0-9-]/; // any special char other than dash
    
    if (idValue == '') {
        clearErrorMessage('id');
        return true;
    } else if (letterPattern.test(idValue) == true) {
        showErrorMessage('id', 'ID does not contain letters');
        return false;
    } else if (invalidSpecialPattern.test(idValue) == true) {
        showErrorMessage('id', 'Dash (-) is the only allowed special character.');
        return false;
    } else if (idPattern.test(idValue) == false) {
        showErrorMessage('id', 'Please enter ID in format: xxxx-xxxx');
        return false;
    } else {
        clearErrorMessage('id');
    }
    
    return true;
}

// Check if ID already exists in database
function checkIdExists(idValue) {
    if (idValue == '' || /^\d{4}-\d{4}$/.test(idValue) == false) {
        return;
    }
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../server/check_id.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState == 4 && xhr.status == 200) {
            var response = JSON.parse(xhr.responseText);
            
            if (response.exists == true) {
                showErrorMessage('id', 'ID already exists. Please use a different ID.');
            } else {
                clearErrorMessage('id');
            }
        }
    };
    
    xhr.send('id=' + encodeURIComponent(idValue));
}

// Check if username already exists in database
function checkUsernameExists(usernameValue) {
    var usernameInput = document.getElementById('user');
    
    // Clear error if field is empty
    if (usernameValue === '' || usernameValue.trim() === '') {
        clearErrorMessage('user');
        return false; // Return false to indicate no error
    }
    
    // Show loading state
    usernameInput.setAttribute('data-validating', 'true');
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../server/check_username.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState == 4) {
            usernameInput.removeAttribute('data-validating');
            
            if (xhr.status == 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    
                    if (response.exists === true) {
                        showErrorMessage('user', 'Username already exists. Please choose a different username.');
                        return false;
                    } else {
                        clearErrorMessage('user');
                        return true;
                    }
                } catch (e) {
                    console.error('Error parsing username check response:', e);
                    return false;
                }
            }
        }
    };
    
    xhr.send('username=' + encodeURIComponent(usernameValue));
    return false; // Assume invalid until we get a response
}



// ID validation logic
function handleIdValidation() {
    var idInput = document.getElementById('id');
    if (!idInput || idInput.readOnly || idInput.disabled) return;
    if (validateIdFormat() == true) {
        var idValue = idInput.value;
        if (idValue != '' && /^\d{4}-\d{4}$/.test(idValue) == true) {
            checkIdExists(idValue);
        }
    }
}

// Trim all name fields before form submission
function trimNameFields() {
    var nameFields = ['fname', 'mname', 'lname', 'ename'];
    for (var i = 0; i < nameFields.length; i++) {
        var field = document.getElementById(nameFields[i]);
        if (field) {
            field.value = field.value.trim();
        }
    }
}

// Password show/hide toggle
function bindPasswordToggle(iconId, inputId) {
    var icon = document.getElementById(iconId);
    var input = document.getElementById(inputId);
    if (!icon || !input) return;
    icon.onclick = function () {
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        icon.classList.toggle('fa-eye-slash', !hidden);
        icon.classList.toggle('fa-eye', hidden);
    };
}
bindPasswordToggle('eyeicon-register', 'pass');
bindPasswordToggle('eyeicon-repass', 'repass');

function syncPasswordMatchHint() {
    var passEl = document.getElementById('pass');
    var repassEl = document.getElementById('repass');
    var hint = document.getElementById('repass-match');
    var p1 = (passEl && passEl.value) || '';
    var p2 = (repassEl && repassEl.value) || '';
    var err = document.getElementById('repass-error');
    if (err && /password does not match/i.test(err.textContent || '')) {
        err.parentNode && err.parentNode.removeChild(err);
    }
    if (!hint) return p1 !== '' && p1 === p2;
    if (!p2) {
        hint.textContent = '';
        hint.style.color = '';
        return false;
    }
    if (p1 === p2) {
        hint.textContent = 'Passwords match';
        hint.style.color = '#16a34a';
        return true;
    }
    hint.textContent = 'Passwords do not match';
    hint.style.color = '#dc2626';
    return false;
}

// Run when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Allow navigating between fields even if there are errors
    var ALLOW_NAV_WITH_ERRORS = true;
    // ID validation
    var idInput = document.getElementById('id');
    if (idInput && !idInput.readOnly && !idInput.disabled) {
        var timeoutId;
        idInput.addEventListener('input', function() {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(handleIdValidation, 500);
        });
        idInput.addEventListener('blur', handleIdValidation);
    }
    
    // Birthdate / Age validation
    var bdayInput = document.getElementById('bday');
    var ageInput = document.getElementById('age');
    if (bdayInput) {
        bdayInput.addEventListener('input', function() {
            calculateAge();
        });
        bdayInput.addEventListener('blur', function() {
            calculateAge();
        });
        // Run once on load to set initial state
        calculateAge();
    }
    

    // Removed global focus guard to allow free navigation even when errors exist
    
    // Username validation
    var usernameInput = document.getElementById('user');
    if (usernameInput) {
        var usernameTimeoutId;
        
        // Removed username Tab trap to allow navigation while errors are present
        
        // Real-time validation with debounce
        usernameInput.addEventListener('input', function() {
            clearTimeout(usernameTimeoutId);
            
            // Clear error immediately when empty
            if (this.value === '') {
                clearErrorMessage('user');
                return;
            }
            
            // Min length: 2 characters before any server check
            if (this.value.trim().length < 2) {
                showErrorMessage('user', 'Must be at least 2 characters');
                return;
            } else {
                clearErrorMessage('user');
            }

            usernameTimeoutId = setTimeout(function() {
                checkUsernameExists(usernameInput.value);
            }, 500);
        });
        
        // Validate on blur
        usernameInput.addEventListener('blur', function() {
            clearTimeout(usernameTimeoutId);
            if (this.value.trim() === '') {
                clearErrorMessage('user');
                return;
            }
          
            // Must start with a letter
            if (this.value.trim().length < 2) {
                showErrorMessage('user', 'Must be at least 2 characters');
                return;
            }
            checkUsernameExists(this.value);
        });

        // Personal Information: wire up name field validations (first, middle, last)
        var nameFields = ['fname', 'mname', 'lname'];
        for (var nf = 0; nf < nameFields.length; nf++) {
            (function(fid){
                var el = document.getElementById(fid);
                if (!el) return;
                try { el.setAttribute('maxlength', '30'); el.setAttribute('autocomplete', 'off'); } catch(_) {}
                var handler = function(){ validateName(fid); };
                el.addEventListener('input', handler);
                el.addEventListener('keyup', handler);
                el.addEventListener('change', handler);
                el.addEventListener('blur', handler);
            })(nameFields[nf]);
        }

        // Prevent form submission if fields are empty (step-by-step) and preserve existing error logic
        var form = document.querySelector('form');
        if (form) {
            form.setAttribute('novalidate', 'novalidate');
            // Clear custom required message when any required field becomes non-empty
            form.addEventListener('input', function(ev){
                var t = ev.target;
                if (!t) return;
                var v = (t.value || '').trim();
                if (t.tagName === 'SELECT') v = t.value;
                // Only auto-clear the generic required message; keep specific validation errors
                if (v !== '') {
                    var errEl = document.getElementById(t.id + '-error');
                    if (errEl && /this field is required/i.test(errEl.textContent || '')) {
                        errEl.parentNode && errEl.parentNode.removeChild(errEl);
                    }
                }
            }, true);
            form.addEventListener('change', function(ev){
                var t = ev.target;
                if (!t) return;
                var v = (t.value || '').trim();
                if (t.tagName === 'SELECT') v = t.value;
                if (v !== '') {
                    var errEl = document.getElementById(t.id + '-error');
                    if (errEl && /this field is required/i.test(errEl.textContent || '')) {
                        errEl.parentNode && errEl.parentNode.removeChild(errEl);
                    }
                }
            }, true);

            form.addEventListener('submit', function(e) {
                // Clear previous required-only errors to avoid stale messages elsewhere
                var prevRequired = form.querySelectorAll('[id$="-error"]');
                for (var ci2 = 0; ci2 < prevRequired.length; ci2++) {
                    var errEl = prevRequired[ci2];
                    // Remove any error attached to currently empty fields to allow ordered progression
                    var fidFromErr = errEl.id.replace('-error','');
                    var fld = document.getElementById(fidFromErr);
                    var emptyNow = false;
                    if (fld) {
                        var vv = (fld.value || '').trim();
                        if (fld.tagName === 'SELECT') vv = fld.value;
                        emptyNow = (vv === '');
                    }
                    if (errEl && (emptyNow || /required/i.test(errEl.textContent || ''))) {
                        errEl.parentNode && errEl.parentNode.removeChild(errEl);
                    }
                }
                // Enforce a strict progression order regardless of DOM layout
                var requiredOrder = ['id','fname','lname','bday','sex','email','street','brgy','city','province','country','zipcode','rfid_uid','college','program','year_level','user','pass','repass'];
                for (var i = 0; i < requiredOrder.length; i++) {
                    var fid2 = requiredOrder[i];
                    var f = document.getElementById(fid2);
                    if (!f || f.readOnly || f.disabled) continue;
                    var v2 = (f.value || '').trim();
                    if (f.tagName === 'SELECT') v2 = f.value;
                    if (v2 === '') {
                        e.preventDefault();
                        window.__requiredStepFocusOverride = true;
                        showErrorMessage(fid2, 'This field is required');
                        f.focus();
                        setTimeout(function(){ window.__requiredStepFocusOverride = false; }, 0);
                        return;
                    }
                }

                var userErr = document.getElementById('user-error');
                var ageErr = document.getElementById('age-error');
                var emailErr = document.getElementById('email-error');
                var passErr = document.getElementById('pass-error');
                if (userErr || ageErr || emailErr) {
                    e.preventDefault();
                    if (ageErr && document.getElementById('bday')) {
                        document.getElementById('bday').focus();
                    } else if (emailErr && document.getElementById('email')) {
                        document.getElementById('email').focus();
                    } else if (usernameInput) {
                        usernameInput.focus();
                    }
                }
                var pVal = (passEl && passEl.value) || '';
                var rVal = (repassEl && repassEl.value) || '';
                if (pVal !== rVal) {
                    e.preventDefault();
                    syncPasswordMatchHint();
                    if (repassEl) repassEl.focus();
                    return;
                }
                if (hasSpace(pVal) || hasSpace(rVal) || passErr) {
                    e.preventDefault();
                    if (passEl) passEl.focus();
                }
            });
        }
    }
    
    // Address fields validation (live + on blur)
    var placeFields = [
        { id: 'street', label: 'Purok/Street' },
        { id: 'brgy',   label: 'Barangay' },
        { id: 'city',   label: 'City/Municipality' },
        { id: 'province', label: 'Province' },
        { id: 'country',  label: 'Country' }
    ];
    for (var p = 0; p < placeFields.length; p++) {
        (function(cfg){
            var el = document.getElementById(cfg.id);
            if (!el) return;
            el.addEventListener('input', function(){
                // live validate but do not force required while typing
                validateNoSpacePlace(cfg.id, cfg.label);
            });
            el.addEventListener('blur', function(){
                // On blur: if empty, clear any error (no required message here)
                var v = (this.value || '').trim();
                if (v === '') {
                    clearErrorMessage(cfg.id);
                    return;
                }
                // If not empty, validate pattern
                validateNoSpacePlace(cfg.id, cfg.label);
            });
        })(placeFields[p]);
    }

    // Zip code validation
    var zipEl = document.getElementById('zipcode');
    if (zipEl) {
        zipEl.addEventListener('input', function(){
            // keep only digits while typing optionally
            this.value = this.value.replace(/[^\d]/g, '');
            validateZip4('zipcode');
        });
        zipEl.addEventListener('blur', function(){
            var v = (this.value || '').trim();
            if (v === '') { clearErrorMessage('zipcode'); return; }
            validateZip4('zipcode');
        });
    }

    // Password strength indicator and match status
    var passEl = document.getElementById('pass');
    var repassEl = document.getElementById('repass');
    var passStrengthSpan = document.getElementById('pass-strength');
    var repassMatchSpan = document.getElementById('repass-match');

    function getPasswordStrength(p) {
        var s = (p || '').replace(/\s+/g, ''); // ignore spaces for strength
        if (!s) return '';
        var types = 0;
        if (/[a-z]/.test(s)) types++;
        if (/[A-Z]/.test(s)) types++;
        if (/[0-9]/.test(s)) types++;
        if (/[^A-Za-z0-9]/.test(s)) types++;
        if (s.length < 8 || types < 2) return 'Weak';
        if (s.length >= 12 && types >= 3) return 'Strong';
        return 'Medium';
    }

    function hasSpace(str) { return /\s/.test(str || ''); }

    function updatePasswordRequirements(val) {
        var checks = {
            'req-length': val.length >= 8,
            'req-upper': /[A-Z]/.test(val),
            'req-lower': /[a-z]/.test(val),
            'req-number': /[0-9]/.test(val),
            'req-special': /[^A-Za-z0-9]/.test(val)
        };
        for (var id in checks) {
            var el = document.getElementById(id);
            if (el) el.classList.toggle('met', checks[id]);
        }
        var bars = document.getElementById('strengthBars');
        if (bars) {
            bars.className = 'strength-bars';
            if (!val) return;
            var s = getPasswordStrength(val);
            if (s === 'Weak') bars.classList.add('weak');
            else if (s === 'Medium') bars.classList.add('medium');
            else if (s === 'Strong') bars.classList.add('very-strong');
        }
    }

    function updatePasswordStrength() {
        if (!passStrengthSpan) return;
        var val = (passEl && passEl.value) || '';
        updatePasswordRequirements(val);
        var strength = getPasswordStrength(val);
        // If user typed only spaces or starts with a space, surface the space error immediately
        if (!strength) {
            passStrengthSpan.textContent = '';
            passStrengthSpan.style.color = '';
            if (hasSpace(val)) {
                showErrorMessage('pass', 'Spaces are not allowed in password.');
                return;
            }
            clearErrorMessage('pass');
            return;
        }
        // Update indicator first based on current strength
        passStrengthSpan.textContent = strength ? (strength + ' Password') : '';
        passStrengthSpan.style.color = strength === 'Strong' ? '#16a34a' : (strength === 'Medium' ? '#f59e0b' : '#dc2626');

        // Granular validations (ordered)
        // Spaces must be rejected regardless of strength
        if (hasSpace(val)) {
            showErrorMessage('pass', 'Spaces are not allowed in password.');
            return;
        }

        if (val.length < 8) {
            showErrorMessage('pass', 'Password must be at least 8 characters long.');
            return;
        }
        if (val.length > 50) {
            showErrorMessage('pass', 'Password cannot exceed 50 characters.');
            return;
        }
        if (!/[A-Z]/.test(val)) {
            showErrorMessage('pass', 'Password must contain at least 1 uppercase letter.');
            return;
        }
        if (!/[a-z]/.test(val)) {
            showErrorMessage('pass', 'Password must contain at least 1 lowercase letter.');
            return;
        }
        if (!/[0-9]/.test(val)) {
            showErrorMessage('pass', 'Password must contain at least 1 number.');
            return;
        }
        // Allow a broad set of symbols
        if (!/[^A-Za-z0-9]/.test(val)) {
            showErrorMessage('pass', 'Password must contain at least 1 special character (!@#$%^&*).');
            return;
        }

        // All checks passed
        if (strength === 'Strong') {
            passStrengthSpan.textContent = 'Strong Password';
            passStrengthSpan.style.color = '#16a34a';
            if (usernameInput) usernameInput.style.borderColor = 'green';

        } else if (strength === 'Medium') {
            passStrengthSpan.textContent = 'Medium Password';
            passStrengthSpan.style.color = '#f59e0b';
        } else {
            passStrengthSpan.textContent = 'Weak Password';
            passStrengthSpan.style.color = '#dc2626';
        }
        clearErrorMessage('pass');
    }

    function updatePasswordMatch() {
        return syncPasswordMatchHint();
    }

    function validatePasswordMismatchError() {
        updatePasswordMatch();
    }

    // Server-side password reuse check (debounced)
    var passDupTimeoutId;
    function checkPasswordExists(password) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '../server/check_password.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                try {
                    var resp = JSON.parse(xhr.responseText || '{}');
                    if (resp && resp.exists === true) {
                        showErrorMessage('pass', 'This password is already used. Please choose a different password.');
                    } else {
                        // If the current error is the duplicate error, clear it.
                        var errEl = document.getElementById('pass-error');
                        if (errEl && /already used/i.test(errEl.textContent || '')) {
                            clearErrorMessage('pass');
                        }
                    }
                } catch (e) {
                    // Ignore parse errors
                }
            }
        };
        xhr.send('password=' + encodeURIComponent(password));
    }

    if (passEl) {
        passEl.addEventListener('input', function(){
            updatePasswordStrength();
            updatePasswordMatch();
            validatePasswordMismatchError();
            // Run duplicate check only when not Weak and length >= 8
            clearTimeout(passDupTimeoutId);
            var v = this.value || '';
            if (getPasswordStrength(v) !== 'Weak' && v.length >= 8 && !hasSpace(v)) {
                passDupTimeoutId = setTimeout(function(){ checkPasswordExists(v); }, 500);
            }
        });
        // Initialize on load in case of autofill
        updatePasswordStrength();
    }
    if (repassEl) {
        repassEl.addEventListener('input', function(){
            // If field is emptied, clear its error immediately (do not keep stale space/mismatch errors)
            if (((this.value || '').trim() === '')) {
                clearErrorMessage('repass');
            }
            updatePasswordMatch();
            validatePasswordMismatchError();
            // If spaces are present in either field, show a single error under Password
            var p1 = (passEl && passEl.value) || '';
            var p2 = (repassEl && repassEl.value) || '';
            if (hasSpace(p1) || hasSpace(p2)) {
                // Show space error only under the field that currently contains space
                if (hasSpace(p2)) {
                    showErrorMessage('repass', 'Spaces are not allowed in password.');
                }
                // Do not modify 'pass' errors here
            } else {
                // No spaces in either: clear only repass space error if present
                var repassErr = document.getElementById('repass-error');
                if (repassErr && /spaces are not allowed/i.test(repassErr.textContent || '')) {
                    repassErr.parentNode && repassErr.parentNode.removeChild(repassErr);
                }
                // Leave 'pass' errors untouched
            }
        }); 
    }

    // Email validation
    var emailEl = document.getElementById('email');
    if (emailEl) {
        var emailTimeoutId;
        emailEl.addEventListener('input', function(){
            // live validate but avoid required msg while typing
            clearTimeout(emailTimeoutId);
            validateEmail('email');
            // After format passes, debounce server check
            if (validateEmail('email')) {
                var that = this;
                emailTimeoutId = setTimeout(function(){
                    checkEmailExists(that.value);
                }, 500);
            }
        });
        emailEl.addEventListener('blur', function(){
            // On blur: if empty, clear error; required handled on submit
            var v = (this.value || '').trim();
            if (v === '') { clearErrorMessage('email'); return; }
            clearTimeout(emailTimeoutId);
            if (validateEmail('email')) {
                checkEmailExists(this.value);
            }
        });
    }

    // Name fields validation
    var nameFields = ['fname', 'mname', 'lname'];
    for (var i = 0; i < nameFields.length; i++) {
        var field = document.getElementById(nameFields[i]);
        if (field) {
            // Prevent tabbing out if there's an error on this specific field
            field.addEventListener('keydown', function(e) {
                if (e.key === 'Tab' && document.getElementById(this.id + '-error')) {
                    e.preventDefault();
                    this.focus();
                }
            });
            field.addEventListener('input', function() {
                validateName(this.id);
            });
            field.addEventListener('blur', function() {
                validateName(this.id);
            });
        }
    }
    
    // Extension name validation (special handling for Roman numerals)
    var extField = document.getElementById('ename');
    if (extField) {
        extField.addEventListener('input', function() {
            validateExtensionName(this.id);
        });
        extField.addEventListener('blur', function() {
            validateExtensionName(this.id);
        });
    }
    
    // Trim fields before form submission
    var form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            trimNameFields();
            // Final address validations
            var ok = true;
            for (var q = 0; q < placeFields.length; q++) {
                var id = placeFields[q].id, label = placeFields[q].label;
                ok = validateRequiredOnBlur(id, label) && validateNoSpacePlace(id, label) && ok;
            }
            // Email final validation
            ok = validateRequiredOnBlur('email', 'Email Address') && validateEmail('email') && ok;
            ok = validateRequiredOnBlur('zipcode', 'Zip Code') && validateZip4('zipcode') && ok;
            // Block if server-side duplicate error exists
            if (document.getElementById('email-error') && /exists/i.test(document.getElementById('email-error').textContent || '')) {
                ok = false;
            }
            if (!ok) e.preventDefault();
        });
    }
});

// Registration wizard (Steps 1–3)
document.addEventListener('DOMContentLoaded', function () {
    var wizardSteps = document.querySelectorAll('.wizard-step[data-step]');
    if (!wizardSteps.length) return;

    var currentStep = 1;
    var totalSteps = 3;
    var subtitles = {
        1: 'Fill in your personal information and address.',
        2: 'Add your RFID, school details, and a captured photo.',
        3: 'Secure your account with a username and password.'
    };

    var btnNext = document.getElementById('btnNext');
    var btnBack = document.getElementById('btnBack');
    var btnCancel = document.getElementById('btnCancel');
    var btnSubmit = document.getElementById('btnSubmit');
    var stepIndicator = document.getElementById('stepIndicator');
    var wizardSubtitle = document.getElementById('wizardSubtitle');
    var regForm = document.getElementById('registerForm');
    var collegeEl = document.getElementById('college');
    var programEl = document.getElementById('program');
    var rfidEl = document.getElementById('rfid_uid');
    var yearEl = document.getElementById('year_level');
    var photoDataEl = document.getElementById('photo_data');
    var videoEl = document.getElementById('school-camera');
    var previewEl = document.getElementById('school-photo-preview');
    var canvasEl = document.getElementById('school-photo-canvas');
    var placeholderEl = document.getElementById('school-photo-placeholder');
    var photoStage = document.querySelector('.photo-stage');
    var photoHint = document.getElementById('school-photo-hint');
    var btnStartCamera = document.getElementById('btnStartCamera');
    var btnCapturePhoto = document.getElementById('btnCapturePhoto');
    var btnRetakePhoto = document.getElementById('btnRetakePhoto');
    var btnUploadPhoto = document.getElementById('btnUploadPhoto');
    var photoFileEl = document.getElementById('school-photo-file');
    var cameraStream = null;
    var schoolCatalog = {};
    var catalogNode = document.getElementById('school-catalog');
    try {
        schoolCatalog = JSON.parse((catalogNode && catalogNode.textContent) || '{}') || {};
    } catch (e) {
        schoolCatalog = {};
    }

    var step1Fields = ['id', 'fname', 'lname', 'bday', 'sex', 'email', 'street', 'brgy', 'city', 'province', 'country', 'zipcode'];
    var step1PlaceFields = [
        { id: 'street', label: 'Purok/Street' },
        { id: 'brgy', label: 'Barangay' },
        { id: 'city', label: 'City/Municipality' },
        { id: 'province', label: 'Province' },
        { id: 'country', label: 'Country' }
    ];

    function fillPrograms(collegeName, selectedProgram) {
        if (!programEl) return;
        var programs = schoolCatalog[collegeName] || [];
        programEl.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = programs.length ? 'Select program' : 'Select college first';
        programEl.appendChild(first);
        programs.forEach(function (name) {
            var opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            if (selectedProgram && selectedProgram === name) opt.selected = true;
            programEl.appendChild(opt);
        });
        programEl.disabled = programs.length === 0;
    }

    function validateRfid() {
        if (!rfidEl) return false;
        var value = (rfidEl.value || '').replace(/\s+/g, '').toUpperCase();
        rfidEl.value = value;
        if (value === '') {
            showErrorMessage('rfid_uid', 'This field is required');
            return false;
        }
        if (!/^[A-Z0-9]{8,20}$/.test(value)) {
            showErrorMessage('rfid_uid', 'RFID UID must be 8–20 letters or numbers, with no spaces.');
            return false;
        }
        var err = document.getElementById('rfid_uid-error');
        if (err && /already registered|scan this card/i.test(err.textContent || '')) {
            return false;
        }
        clearErrorMessage('rfid_uid');
        return true;
    }

    function checkRfidExists(value) {
        if (!/^[A-Z0-9]{8,20}$/.test(value)) return;
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '../server/check_rfid.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText || '{}');
                    if (response.exists === true) {
                        showErrorMessage('rfid_uid', 'This RFID UID is already registered.');
                    } else if (response.scanned === false) {
                        showErrorMessage('rfid_uid', 'Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.');
                    } else if (validateRfid()) {
                        clearErrorMessage('rfid_uid');
                    }
                } catch (e) {}
            }
        };
        xhr.send('rfid_uid=' + encodeURIComponent(value));
    }

    function setPhotoMode(mode) {
        if (photoStage) {
            photoStage.classList.remove('is-idle', 'is-camera', 'is-captured');
            photoStage.classList.add('is-' + mode);
        }
        if (placeholderEl) placeholderEl.hidden = mode !== 'idle';
        if (videoEl) videoEl.hidden = mode !== 'camera';
        if (previewEl) {
            previewEl.hidden = mode !== 'captured';
            previewEl.style.display = mode === 'captured' ? 'block' : 'none';
        }
        if (canvasEl) canvasEl.hidden = true;
        // Open Camera and Upload Photo are always available; Capture and
        // Close Camera only appear while the camera is live.
        if (btnStartCamera) btnStartCamera.hidden = mode === 'camera';
        if (btnCapturePhoto) btnCapturePhoto.hidden = mode !== 'camera';
        if (btnRetakePhoto) btnRetakePhoto.hidden = mode !== 'camera';
        if (btnStartCamera) btnStartCamera.lastChild.textContent = hasSchoolPhoto() ? ' Retake with Camera' : ' Open Camera';
        if (btnUploadPhoto) btnUploadPhoto.lastChild.textContent = hasSchoolPhoto() ? ' Upload Another' : ' Upload Photo';
    }

    function hasSchoolPhoto() {
        return !!(photoDataEl && photoDataEl.value);
    }

    // Shows the saved photo if there is one, otherwise the empty placeholder.
    function showSavedPhotoOrIdle() {
        setPhotoMode(hasSchoolPhoto() ? 'captured' : 'idle');
    }

    var cameraRequestId = 0;

    function stopSchoolCamera() {
        cameraRequestId++; // ignore any camera request still waiting for permission
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (track) { track.stop(); });
            cameraStream = null;
        }
        if (videoEl) videoEl.srcObject = null;
    }

    // Starts the camera. The current photo (camera or uploaded) is kept until
    // a new one is captured, so closing the camera brings it back.
    function startSchoolCamera() {
        if (!videoEl) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (photoHint) photoHint.textContent = 'Camera is not supported in this browser. Click Upload Photo instead.';
            return;
        }
        stopSchoolCamera();
        var requestId = cameraRequestId;
        if (photoHint) photoHint.textContent = 'Starting camera... allow camera access when prompted.';
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 480 }, height: { ideal: 480 } }, audio: false }).then(function (stream) {
            if (requestId !== cameraRequestId) {
                // The user uploaded a photo, closed the camera, or left this step meanwhile.
                stream.getTracks().forEach(function (track) { track.stop(); });
                return;
            }
            cameraStream = stream;
            videoEl.srcObject = stream;
            setPhotoMode('camera');
            if (photoHint) photoHint.textContent = 'Center your face, then click Capture.';
        }).catch(function (err) {
            if (requestId !== cameraRequestId) return;
            var name = err && err.name ? err.name : '';
            var msg = 'Could not open the camera. Click Upload Photo instead.';
            if (name === 'NotAllowedError' || name === 'SecurityError') {
                msg = 'Camera access is blocked. Allow it in the browser (camera icon in the address bar), or click Upload Photo.';
            } else if (name === 'NotFoundError' || name === 'OverconstrainedError') {
                msg = 'No camera was found. Click Upload Photo instead.';
            } else if (name === 'NotReadableError') {
                msg = 'The camera is being used by another app. Close it and try again, or click Upload Photo.';
            }
            if (photoHint) photoHint.textContent = msg;
            showSavedPhotoOrIdle();
        });
    }

    function closeSchoolCamera() {
        stopSchoolCamera();
        showSavedPhotoOrIdle();
        if (photoHint) photoHint.textContent = hasSchoolPhoto()
            ? 'Camera closed. Your previous photo is kept.'
            : 'Open the camera or upload a JPG, PNG, or WEBP photo.';
    }

    function captureSchoolPhoto() {
        if (!videoEl || !canvasEl || !photoDataEl || !previewEl) return;
        if (!videoEl.videoWidth) {
            if (photoHint) photoHint.textContent = 'Wait for the camera to start, then capture again.';
            return;
        }
        setSchoolPhotoFromSource(videoEl, videoEl.videoWidth, videoEl.videoHeight, 'Captured photo');
        stopSchoolCamera();
        if (photoHint) photoHint.textContent = 'Photo captured. You can retake it or upload another photo.';
    }

    // Center-crops the source to the same 360x360 JPEG for camera and uploads.
    function setSchoolPhotoFromSource(source, sw, sh, altText) {
        var size = 360;
        canvasEl.width = size;
        canvasEl.height = size;
        var ctx = canvasEl.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);
        var crop = Math.min(sw, sh);
        var sx = (sw - crop) / 2;
        var sy = (sh - crop) / 2;
        ctx.drawImage(source, sx, sy, crop, crop, 0, 0, size, size);
        var dataUrl = canvasEl.toDataURL('image/jpeg', 0.85);
        photoDataEl.value = dataUrl;
        previewEl.alt = altText;
        previewEl.src = dataUrl;
        setPhotoMode('captured');
        clearErrorMessage('photo_data');
    }

    function uploadSchoolPhoto() {
        if (photoFileEl) {
            photoFileEl.value = '';
            photoFileEl.click();
        }
    }

    function handleSchoolPhotoFile() {
        var file = photoFileEl && photoFileEl.files ? photoFileEl.files[0] : null;
        if (!file || !canvasEl || !photoDataEl || !previewEl) return;
        if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            if (photoHint) photoHint.textContent = 'Choose a JPG, PNG, or WEBP image.';
            showErrorMessage('photo_data', 'Choose a JPG, PNG, or WEBP image.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            if (photoHint) photoHint.textContent = 'The image is larger than 10 MB. Choose a smaller photo.';
            showErrorMessage('photo_data', 'The image is larger than 10 MB.');
            return;
        }
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () {
            URL.revokeObjectURL(url);
            if (!img.naturalWidth || !img.naturalHeight) {
                if (photoHint) photoHint.textContent = 'That image could not be read. Try another photo.';
                return;
            }
            stopSchoolCamera();
            setSchoolPhotoFromSource(img, img.naturalWidth, img.naturalHeight, 'Uploaded photo');
            if (photoHint) photoHint.textContent = 'Photo uploaded. It is cropped to a square around the center.';
        };
        img.onerror = function () {
            URL.revokeObjectURL(url);
            if (photoHint) photoHint.textContent = 'That image could not be read. Try another photo.';
            showErrorMessage('photo_data', 'That image could not be read.');
        };
        img.src = url;
    }


    function validateSchoolStep() {
        if (!validateRfid()) {
            if (rfidEl) rfidEl.focus();
            return false;
        }
        if (!collegeEl || collegeEl.value === '') {
            showErrorMessage('college', 'This field is required');
            collegeEl && collegeEl.focus();
            return false;
        }
        clearErrorMessage('college');
        if (!programEl || programEl.value === '') {
            showErrorMessage('program', 'This field is required');
            programEl && programEl.focus();
            return false;
        }
        clearErrorMessage('program');
        if (!yearEl || yearEl.value === '') {
            showErrorMessage('year_level', 'This field is required');
            yearEl && yearEl.focus();
            return false;
        }
        clearErrorMessage('year_level');
        if (!photoDataEl || !photoDataEl.value) {
            if (photoHint) photoHint.textContent = 'Capture or upload a photo before continuing.';
            showErrorMessage('photo_data', 'Capture or upload a photo before continuing.');
            return false;
        }
        clearErrorMessage('photo_data');
        return true;
    }

    function updateStepUI() {
        wizardSteps.forEach(function (step) {
            var n = parseInt(step.getAttribute('data-step'), 10);
            step.classList.toggle('active', n === currentStep);
        });

        document.querySelectorAll('.stepper-item').forEach(function (item) {
            var n = parseInt(item.getAttribute('data-step'), 10);
            item.classList.remove('active', 'completed');
            if (n < currentStep) item.classList.add('completed');
            else if (n === currentStep) item.classList.add('active');
        });

        document.querySelectorAll('.stepper-line').forEach(function (line, idx) {
            line.classList.toggle('completed', idx < currentStep - 1);
        });

        if (stepIndicator) stepIndicator.textContent = 'Step ' + currentStep + ' of 4';
        if (wizardSubtitle) wizardSubtitle.textContent = subtitles[currentStep] || '';
        if (btnBack) btnBack.style.display = currentStep > 1 ? 'flex' : 'none';
        if (btnNext) btnNext.style.display = currentStep < totalSteps ? 'flex' : 'none';
        if (btnSubmit) btnSubmit.style.display = currentStep === totalSteps ? 'flex' : 'none';

        if (currentStep === 2) {
            if (photoDataEl && photoDataEl.value) setPhotoMode('captured');
            else startSchoolCamera();
        } else {
            stopSchoolCamera();
        }
    }

    // ----- Institutional student ID and contact number: format + live duplicate check -----
    var identityFields = {
        institutional_id: {
            taken: 'This institutional student ID is already registered. If it is yours, sign in instead.',
            format: function (v) {
                if (/\s/.test(v)) return 'Student ID must not contain spaces.';
                if (!/^[A-Za-z0-9-]+$/.test(v)) return 'Use only letters, numbers, and hyphens (e.g. 2023-0122).';
                if (v.length < 4) return 'Student ID is too short.';
                return '';
            }
        },
        contact_number: {
            taken: 'This contact number is already registered to another account.',
            format: function (v) {
                if (!/^[0-9+\-\s()]+$/.test(v)) return 'Use only numbers (e.g. 09171234567).';
                var digits = v.replace(/\D/g, '');
                if (digits.length < 10 || digits.length > 13) return 'Enter a valid contact number (e.g. 09171234567).';
                return '';
            }
        }
    };
    // Per field: value last confirmed by the server, whether it was taken, and any request in flight.
    var identityState = {};

    function identityValue(fid) {
        var el = document.getElementById(fid);
        return el ? (el.value || '').trim() : '';
    }

    // Returns '' when the value is acceptable so far, otherwise the error text shown.
    function validateIdentityFormat(fid, showRequired) {
        var v = identityValue(fid);
        if (v === '') {
            if (showRequired) showErrorMessage(fid, 'This field is required');
            else clearErrorMessage(fid);
            return showRequired ? 'required' : 'empty';
        }
        var msg = identityFields[fid].format(v);
        if (msg) {
            showErrorMessage(fid, msg);
            return msg;
        }
        var st = identityState[fid];
        if (st && st.value === v && st.exists) {
            showErrorMessage(fid, identityFields[fid].taken);
            return 'taken';
        }
        clearErrorMessage(fid);
        return '';
    }

    function checkIdentityExists(fid, done) {
        var v = identityValue(fid);
        var st = identityState[fid] || (identityState[fid] = {});
        if (st.xhr) st.xhr.abort();
        var xhr = new XMLHttpRequest();
        st.xhr = xhr;
        st.pending = v;
        xhr.open('POST', '../server/check_identity.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4 || st.xhr !== xhr) return;
            st.xhr = null;
            st.pending = null;
            var exists = false;
            if (xhr.status === 200) {
                try { exists = JSON.parse(xhr.responseText).exists === true; } catch (e) { exists = false; }
            }
            st.value = v;
            st.exists = exists;
            if (identityValue(fid) === v) validateIdentityFormat(fid, false);
            if (done) done();
        };
        xhr.send('field=' + encodeURIComponent(fid) + '&value=' + encodeURIComponent(v));
    }

    Object.keys(identityFields).forEach(function (fid) {
        var el = document.getElementById(fid);
        if (!el) return;
        var timer;
        el.addEventListener('input', function () {
            clearTimeout(timer);
            if (validateIdentityFormat(fid, false) !== '') return;
            timer = setTimeout(function () { checkIdentityExists(fid); }, 500);
        });
        el.addEventListener('blur', function () {
            clearTimeout(timer);
            var st = identityState[fid];
            var v = identityValue(fid);
            if (validateIdentityFormat(fid, false) !== '') return;
            if (st && (st.value === v || st.pending === v)) return;
            checkIdentityExists(fid);
        });
    });

    // Step 1 gate: format errors block; a value the server hasn't confirmed yet
    // is checked first, then onReady (e.g. moving to the next step) runs.
    function validateIdentityStep(onReady) {
        var fids = Object.keys(identityFields).filter(function (fid) { return document.getElementById(fid); });
        for (var i = 0; i < fids.length; i++) {
            if (validateIdentityFormat(fids[i], true) !== '') {
                document.getElementById(fids[i]).focus();
                return false;
            }
        }
        var unchecked = fids.filter(function (fid) {
            var st = identityState[fid];
            return !st || st.value !== identityValue(fid);
        });
        if (unchecked.length === 0) return true;
        if (!onReady) return false;
        if (btnNext) btnNext.disabled = true;
        var remaining = unchecked.length;
        unchecked.forEach(function (fid) {
            checkIdentityExists(fid, function () {
                if (--remaining > 0) return;
                if (btnNext) btnNext.disabled = false;
                var ok = fids.every(function (f) { return validateIdentityFormat(f, true) === ''; });
                if (ok) onReady();
                else {
                    var bad = fids.filter(function (f) { return document.getElementById(f + '-error'); })[0];
                    if (bad) document.getElementById(bad).focus();
                }
            });
        });
        return false;
    }

    function validateStep1(onIdentityReady) {
        trimNameFields();
        // These two sit at the top of the form, so report their format errors first.
        var identityIds = Object.keys(identityFields);
        for (var k = 0; k < identityIds.length; k++) {
            if (document.getElementById(identityIds[k]) && validateIdentityFormat(identityIds[k], true) !== '') {
                document.getElementById(identityIds[k]).focus();
                return false;
            }
        }
        for (var i = 0; i < step1Fields.length; i++) {
            var fid = step1Fields[i];
            var f = document.getElementById(fid);
            if (!f || f.readOnly || f.disabled) continue;
            var v = (f.value || '').trim();
            if (f.tagName === 'SELECT') v = f.value;
            if (v === '') {
                showErrorMessage(fid, 'This field is required');
                f.focus();
                return false;
            }
        }

        if (!validateIdFormat()) {
            document.getElementById('id').focus();
            return false;
        }
        if (!validateName('fname') || !validateName('lname')) return false;
        if (document.getElementById('mname') && document.getElementById('mname').value.trim()) {
            if (!validateName('mname')) return false;
        }
        if (document.getElementById('ename') && document.getElementById('ename').value.trim()) {
            if (!validateExtensionName('ename')) return false;
        }

        var ageErr = document.getElementById('age-error');
        if (ageErr) {
            document.getElementById('bday').focus();
            return false;
        }

        if (!validateEmail('email')) {
            document.getElementById('email').focus();
            return false;
        }
        var emailErr = document.getElementById('email-error');
        if (emailErr && /exists/i.test(emailErr.textContent || '')) {
            document.getElementById('email').focus();
            return false;
        }

        var ok = true;
        for (var p = 0; p < step1PlaceFields.length; p++) {
            var cfg = step1PlaceFields[p];
            ok = validateNoSpacePlace(cfg.id, cfg.label) && ok;
        }
        if (!ok) return false;

        if (!validateZip4('zipcode')) {
            document.getElementById('zipcode').focus();
            return false;
        }

        return validateIdentityStep(onIdentityReady);
    }

    function validateStep2() {
        var userEl = document.getElementById('user');
        var passEl = document.getElementById('pass');
        var repassEl = document.getElementById('repass');

        if (!userEl || userEl.value.trim() === '') {
            showErrorMessage('user', 'This field is required');
            if (userEl) userEl.focus();
            return false;
        }
        if (document.getElementById('user-error')) {
            userEl.focus();
            return false;
        }

        var pVal = (passEl && passEl.value) || '';
        var rVal = (repassEl && repassEl.value) || '';

        if (pVal === '') {
            showErrorMessage('pass', 'This field is required');
            passEl.focus();
            return false;
        }
        if (rVal === '') {
            showErrorMessage('repass', 'This field is required');
            repassEl.focus();
            return false;
        }
        if (pVal !== rVal) {
            syncPasswordMatchHint();
            repassEl.focus();
            return false;
        }
        if (document.getElementById('pass-error')) {
            passEl.focus();
            return false;
        }

        return true;
    }

    if (collegeEl) {
        collegeEl.addEventListener('change', function () {
            fillPrograms(collegeEl.value, '');
            if (collegeEl.value) clearErrorMessage('college');
        });
    }
    if (programEl) {
        programEl.addEventListener('change', function () {
            if (programEl.value) clearErrorMessage('program');
        });
    }
    if (yearEl) {
        yearEl.addEventListener('change', function () {
            if (yearEl.value) clearErrorMessage('year_level');
        });
    }
    if (rfidEl) {
        var rfidTimeout;
        rfidEl.addEventListener('input', function () {
            this.value = (this.value || '').replace(/\s+/g, '').toUpperCase();
            clearTimeout(rfidTimeout);
            if (this.value === '') {
                clearErrorMessage('rfid_uid');
                return;
            }
            clearErrorMessage('rfid_uid');
            if (!validateRfid()) return;
            rfidTimeout = setTimeout(function () {
                checkRfidExists(rfidEl.value);
            }, 400);
        });
        rfidEl.addEventListener('blur', function () {
            if ((this.value || '').trim() === '') {
                clearErrorMessage('rfid_uid');
                return;
            }
            if (validateRfid()) checkRfidExists(this.value);
        });
    }
    if (btnStartCamera) btnStartCamera.addEventListener('click', startSchoolCamera);
    if (btnCapturePhoto) btnCapturePhoto.addEventListener('click', captureSchoolPhoto);
    if (btnRetakePhoto) btnRetakePhoto.addEventListener('click', closeSchoolCamera);
    if (btnUploadPhoto) btnUploadPhoto.addEventListener('click', uploadSchoolPhoto);
    if (photoFileEl) photoFileEl.addEventListener('change', handleSchoolPhotoFile);
    window.addEventListener('pagehide', stopSchoolCamera);

    if (btnNext) {
        btnNext.addEventListener('click', function () {
            var goToStep2 = function () {
                currentStep = 2;
                updateStepUI();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            };
            if (currentStep === 1) {
                if (validateStep1(goToStep2)) goToStep2();
            } else if (currentStep === 2 && validateSchoolStep()) {
                currentStep = 3;
                updateStepUI();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    if (btnBack) {
        btnBack.addEventListener('click', function () {
            if (currentStep > 1) {
                currentStep--;
                updateStepUI();
            }
        });
    }

    if (btnCancel) {
        btnCancel.addEventListener('click', function () {
            stopSchoolCamera();
            if (typeof getHome === 'function') getHome();
            else window.location.href = './home.php';
        });
    }

    if (btnSubmit && regForm) {
        btnSubmit.addEventListener('click', function (e) {
            e.preventDefault();
            if (!validateSchoolStep() || !validateStep2()) return;

            var existing = regForm.querySelector('input[name="submit"]');
            if (!existing) {
                var hiddenSubmit = document.createElement('input');
                hiddenSubmit.type = 'hidden';
                hiddenSubmit.name = 'submit';
                hiddenSubmit.value = '1';
                regForm.appendChild(hiddenSubmit);
            }
            if (typeof regForm.requestSubmit === 'function') {
                regForm.requestSubmit();
            } else {
                regForm.submit();
            }
        });
    }

    if (regForm) {
        regForm.addEventListener('submit', function (e) {
            if (currentStep !== totalSteps) {
                e.preventDefault();
                return;
            }
            if (!validateStep1() || !validateSchoolStep() || !validateStep2()) {
                e.preventDefault();
            }
        });
    }

    setPhotoMode(photoDataEl && photoDataEl.value ? 'captured' : 'idle');
    updateStepUI();
});

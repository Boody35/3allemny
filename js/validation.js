/* validation.js
   Reusable validation functions shared by every page.
   The same regular expressions are used on the server (includes/functions.php). */

var EMAIL_PATTERN = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;
var NAME_PATTERN = /^[A-Za-z][A-Za-z .'-]{1,59}$/;
var SEARCH_PATTERN = /^[A-Za-z0-9 .&'-]{0,50}$/;
var NOTE_MAX_LENGTH = 2000;

// Return true if the text looks like an email address.
function isValidEmail(text) {
    return text.length <= 100 && EMAIL_PATTERN.test(text);
}

// Return true if the password length is between 6 and 72 characters.
function isValidPassword(text) {
    return text.length >= 6 && text.length <= 72;
}

// Return true if the name has 2-60 allowed characters and starts with a letter.
function isValidName(text) {
    return NAME_PATTERN.test(text);
}

// Return true if the search text only uses allowed characters.
function isValidSearch(text) {
    return SEARCH_PATTERN.test(text);
}

// Show an error message under a field. Returns false so callers can
// write: valid = showFieldError(...) && valid;
function showFieldError(errorId, message) {
    var errorElement = document.getElementById(errorId);
    if (errorElement) {
        errorElement.textContent = message;
    }
    return false;
}

// Remove the error message under a field.
function clearFieldError(errorId) {
    var errorElement = document.getElementById(errorId);
    if (errorElement) {
        errorElement.textContent = "";
    }
}

// Add or remove the red border class on an element.
function markInvalid(elementId, isInvalid) {
    var element = document.getElementById(elementId);
    if (!element) {
        return;
    }
    var name = element.className.replace(/\s*\binvalid\b/g, "");
    element.className = isInvalid ? name + " invalid" : name;
}

var PASSWORD_PATTERN = /^(?=.*[A-Za-z])(?=.*[0-9]).{8,72}$/;
var CODE_PATTERN = /^[A-Z]{3,5}$/;
var TITLE_PATTERN = /^[^<>]{3,80}$/;
var SKILLS_PATTERN = /^[A-Za-z0-9 ,.+#\/&'-]{0,200}$/;

// Return true for a new password: 8-72 characters with a letter and a number.
function isStrongPassword(text) {
    return PASSWORD_PATTERN.test(text);
}

// Return true if the text length is between min and max (inclusive).
function isLengthBetween(text, min, max) {
    return text.length >= min && text.length <= max;
}

// Check one field with a test function. Shows or clears its message and
// returns true when the value is valid.
function checkField(fieldId, isValid, message) {
    var errorId = fieldId + "-error";
    if (isValid) {
        clearFieldError(errorId);
        markInvalid(fieldId, false);
        return true;
    }
    markInvalid(fieldId, true);
    return showFieldError(errorId, message);
}

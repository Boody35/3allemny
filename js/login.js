/* login.js
   Sign-in page: show/hide password and client-side validation.
   The server checks the same rules again in index.php. */

// Switch the password field between hidden and visible text.
// Returns true when the password is now visible.
function togglePassword(inputId, buttonId) {
    var password = document.getElementById(inputId);
    var button = document.getElementById(buttonId);
    var willShow = password.type === "password";

    password.type = willShow ? "text" : "password";
    button.textContent = willShow ? "Hide" : "Show";
    return willShow;
}

// Check both fields and show clear messages. Returns true if valid.
function validateLogin(email, password) {
    var valid = true;

    clearFieldError("email-error");
    clearFieldError("password-error");

    if (email === "") {
        valid = showFieldError("email-error", "Please enter your email address.");
    } else if (!isValidEmail(email)) {
        valid = showFieldError("email-error", "Use an email like student@example.com.");
    }

    if (password === "") {
        valid = showFieldError("password-error", "Please enter your password.") && valid;
    } else if (!isValidPassword(password)) {
        valid = showFieldError("password-error", "Password must be 6 to 72 characters.") && valid;
    }

    markInvalid("email-frame", document.getElementById("email-error").textContent !== "");
    markInvalid("password-frame", document.getElementById("password-error").textContent !== "");
    return valid;
}

function handleLoginSubmit(event) {
    var email = document.getElementById("email").value.trim();
    var password = document.getElementById("password").value;

    if (!validateLogin(email, password)) {
        event.preventDefault(); // stay on the page and show the messages
    }
}

function setupLoginPage() {
    document.getElementById("show-password").addEventListener("click", function () {
        togglePassword("password", "show-password");
    });
    document.getElementById("login-form").addEventListener("submit", handleLoginSubmit);
}

document.addEventListener("DOMContentLoaded", setupLoginPage);

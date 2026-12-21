/* register.js
   Join for Free page: client-side validation and password helpers.
   register.php checks the same rules again on the server. */

// Return a short description of how strong a password is.
function describePassword(password) {
    if (password === "") {
        return "At least 8 characters, with a letter and a number.";
    }
    if (!isStrongPassword(password)) {
        return "Too weak: use 8+ characters with a letter and a number.";
    }
    if (password.length >= 12 && /[^A-Za-z0-9]/.test(password)) {
        return "Strong password.";
    }
    return "Good password.";
}

// Validate the whole form. Returns true when everything is valid.
function validateRegister() {
    var name = document.getElementById("full-name").value.trim();
    var email = document.getElementById("reg-email").value.trim();
    var password = document.getElementById("reg-password").value;
    var confirmValue = document.getElementById("confirm-password").value;
    var valid = true;

    valid = checkField("full-name", isValidName(name),
        name === "" ? "Please enter your full name." : "Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).") && valid;
    valid = checkField("reg-email", isValidEmail(email),
        email === "" ? "Please enter your email address." : "Use an email like name@example.com.") && valid;
    valid = checkField("reg-password", isStrongPassword(password),
        "Use 8-72 characters with at least one letter and one number.") && valid;
    valid = checkField("confirm-password", confirmValue === password && confirmValue !== "",
        confirmValue === "" ? "Please type the password again." : "The two passwords do not match.") && valid;
    return valid;
}

function setupRegisterPage() {
    var form = document.getElementById("register-form");
    var password = document.getElementById("reg-password");
    var toggle = document.getElementById("reg-show-password");

    form.addEventListener("submit", function (event) {
        if (!validateRegister()) {
            event.preventDefault();
        }
    });

    password.addEventListener("input", function () {
        document.getElementById("password-strength").textContent = describePassword(password.value);
    });

    toggle.addEventListener("click", function () {
        var show = password.type === "password";
        password.type = show ? "text" : "password";
        toggle.textContent = show ? "Hide" : "Show";
    });
}

document.addEventListener("DOMContentLoaded", setupRegisterPage);

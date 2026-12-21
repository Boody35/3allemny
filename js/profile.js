/* profile.js
   Profile page: client-side validation before the form is sent to profile.php. */

// Return true if the profile form is valid, and show messages if not.
function validateProfile(name) {
    clearFieldError("full-name-error");
    markInvalid("full-name", false);

    if (name === "") {
        markInvalid("full-name", true);
        return showFieldError("full-name-error", "Please enter your full name.");
    }
    if (!isValidName(name)) {
        markInvalid("full-name", true);
        return showFieldError("full-name-error", "Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).");
    }
    return true;
}

// Update the avatar letter while the student types the name.
function getInitial(name) {
    return name === "" ? "?" : name.charAt(0).toUpperCase();
}

function setupProfilePage() {
    var form = document.getElementById("profile-form");
    var nameInput = document.getElementById("full-name");

    form.addEventListener("submit", function (event) {
        if (!validateProfile(nameInput.value.trim())) {
            event.preventDefault();
            nameInput.focus();
        }
    });

    nameInput.addEventListener("input", function () {
        document.getElementById("avatar").textContent = getInitial(nameInput.value.trim());
    });
}

document.addEventListener("DOMContentLoaded", setupProfilePage);

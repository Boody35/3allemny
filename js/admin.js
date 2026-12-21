/* admin.js
   Admin pages: client-side validation of the course, lesson and user forms,
   a live cover preview, and a confirmation before deleting.
   The PHP pages check the same rules again on the server. */

// Validate the course form. Returns true when it is valid.
function validateCourseForm() {
    var code = document.getElementById("code");
    code.value = code.value.trim().toUpperCase();
    var valid = true;

    valid = checkField("code", CODE_PATTERN.test(code.value), "Code must be 3 to 5 capital letters, for example WEB.") && valid;
    valid = checkField("title", TITLE_PATTERN.test(document.getElementById("title").value.trim()), "Title must be 3 to 80 characters (no < or >).") && valid;
    valid = checkField("instructor", isValidName(document.getElementById("instructor").value.trim()), "Instructor name must be 2-60 letters (dots allowed, e.g. Dr. Sara Ali).") && valid;
    valid = checkField("summary", isLengthBetween(document.getElementById("summary").value.trim(), 10, 160), "Summary must be 10 to 160 characters.") && valid;
    valid = checkField("description", isLengthBetween(document.getElementById("description").value.trim(), 20, 2000), "Description must be 20 to 2000 characters.") && valid;
    valid = checkField("skills", SKILLS_PATTERN.test(document.getElementById("skills").value.trim()), "Skills: up to 200 characters, separated by commas.") && valid;
    return valid;
}

// Validate the lesson form. Returns true when it is valid.
function validateLessonForm() {
    var number = document.getElementById("lesson_number").value.trim();
    var valid = true;

    valid = checkField("lesson_number", /^[0-9]{1,2}$/.test(number) && parseInt(number, 10) >= 1, "Lesson number must be between 1 and 99.") && valid;
    valid = checkField("lesson-title", TITLE_PATTERN.test(document.getElementById("lesson-title").value.trim()), "Title must be 3 to 80 characters (no < or >).") && valid;
    valid = checkField("lesson-content", isLengthBetween(document.getElementById("lesson-content").value.trim(), 10, 5000), "Lesson text must be 10 to 5000 characters.") && valid;
    valid = checkField("code_example", isLengthBetween(document.getElementById("code_example").value.trim(), 0, 3000), "Example must be at most 3000 characters.") && valid;
    valid = checkField("practice", isLengthBetween(document.getElementById("practice").value.trim(), 5, 255), "Practice task must be 5 to 255 characters.") && valid;
    return valid;
}

// Validate the user form. A new user needs a password; when editing,
// an empty password keeps the old one. Returns true when it is valid.
function validateUserForm() {
    // getAttribute is used because the hidden input named "action" hides form.action.
    var isNew = document.getElementById("user-form").getAttribute("action").indexOf("id=") === -1;
    var password = document.getElementById("user-password").value;
    var valid = true;

    valid = checkField("user-name", isValidName(document.getElementById("user-name").value.trim()), "Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).") && valid;
    valid = checkField("user-email", isValidEmail(document.getElementById("user-email").value.trim()), "Use an email like name@example.com.") && valid;
    valid = checkField("user-password", (password === "" && !isNew) || isStrongPassword(password), "Use 8-72 characters with at least one letter and one number.") && valid;
    return valid;
}

// Faculty and year only apply to students: hide them when the role is Admin.
function showStudentFields(role) {
    var boxes = document.getElementsByClassName("student-only");
    for (var i = 0; i < boxes.length; i++) {
        boxes[i].className = role === "admin" ? "student-only hidden" : "student-only";
    }
    return role !== "admin";
}

// Ask before a delete form is sent. Returns the user's answer.
function confirmDelete(event) {
    var ok = window.confirm("Delete this item? This cannot be undone.");
    if (!ok) {
        event.preventDefault();
    }
    return ok;
}

// Attach a submit check to a form if it exists on this page.
function attachValidation(formId, check) {
    var form = document.getElementById(formId);
    if (form) {
        form.addEventListener("submit", function (event) {
            if (!check()) {
                event.preventDefault();
            }
        });
    }
}

function setupAdminPage() {
    attachValidation("course-form", validateCourseForm);
    attachValidation("lesson-form", validateLessonForm);
    attachValidation("user-form", validateUserForm);

    var role = document.getElementById("user-role");
    if (role) {
        showStudentFields(role.value);
        role.addEventListener("change", function () {
            showStudentFields(role.value);
        });
    }

    var deleteForms = document.getElementsByClassName("confirm-delete");
    for (var i = 0; i < deleteForms.length; i++) {
        deleteForms[i].addEventListener("submit", confirmDelete);
    }

    var cover = document.getElementById("image");
    if (cover) {
        cover.addEventListener("change", function () {
            document.getElementById("cover-preview").src = "images/courses/" + cover.value;
        });
    }
}

document.addEventListener("DOMContentLoaded", setupAdminPage);

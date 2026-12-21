/* lesson.js
   Lesson page: live character counter and length check for notes. */

// Return how many characters are in the text.
function countCharacters(text) {
    return text.length;
}

// Return true if the note is short enough to save.
function validateNote(text) {
    clearFieldError("note-error");
    if (countCharacters(text) > NOTE_MAX_LENGTH) {
        return showFieldError("note-error", "Notes can be at most " + NOTE_MAX_LENGTH + " characters.");
    }
    return true;
}

function setupLessonPage() {
    var notes = document.getElementById("notes");
    var form = document.getElementById("note-form");
    if (!notes || !form) {
        return; // "lesson not found" page has no notes form
    }

    notes.addEventListener("input", function () {
        document.getElementById("note-count").textContent = countCharacters(notes.value);
        validateNote(notes.value);
    });

    form.addEventListener("submit", function (event) {
        if (!validateNote(notes.value.trim())) {
            event.preventDefault();
        }
    });
}

document.addEventListener("DOMContentLoaded", setupLessonPage);

/* main.js
   Behaviour shared by all signed-in pages: mobile menu and top search check. */

// Mark the page as "JavaScript on" so CSS can hide the phone menu
// until the Menu button is used (without JavaScript the menu stays visible).
document.documentElement.className = "js";

// Open or close the navigation on small screens.
// Returns the new state (true = open).
function toggleMenu(menuId, buttonId) {
    var menu = document.getElementById(menuId);
    var button = document.getElementById(buttonId);
    var isOpen = menu.className.indexOf("open") === -1;

    menu.className = isOpen ? "main-nav open" : "main-nav";
    button.textContent = isOpen ? "Close" : "Menu";
    return isOpen;
}

// Stop a search form if its text is not allowed.
function checkSearchForm(event, inputId) {
    var value = document.getElementById(inputId).value.trim();
    if (!isValidSearch(value)) {
        event.preventDefault();
        alertSearchProblem(inputId);
        return false;
    }
    return true;
}

// Mark the top-bar search field as invalid for a moment.
function alertSearchProblem(inputId) {
    var input = document.getElementById(inputId);
    input.className = "invalid";
    input.title = "Use letters, numbers, spaces and . & ' - only (max 50).";
    input.focus();
}

function setupSharedControls() {
    var menuButton = document.getElementById("menu-button");
    if (menuButton) {
        menuButton.addEventListener("click", function () {
            toggleMenu("main-nav", "menu-button");
        });
    }

    var barForm = document.getElementById("bar-q");
    if (barForm) {
        barForm.form.addEventListener("submit", function (event) {
            checkSearchForm(event, "bar-q");
        });
    }
}

document.addEventListener("DOMContentLoaded", setupSharedControls);

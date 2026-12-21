/* home.js
   Home page: check the hero search text before opening the catalog. */

function handleHomeSearch(event) {
    var text = document.getElementById("home-search").value.trim();

    clearFieldError("home-search-error");
    if (!isValidSearch(text)) {
        event.preventDefault();
        showFieldError("home-search-error", "Use letters, numbers, spaces and . & ' - only (max 50).");
        return false;
    }
    return true;
}

document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("home-search-form").addEventListener("submit", handleHomeSearch);
});

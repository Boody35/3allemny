/* catalog.js
   Course catalog: searching and filtering with AJAX.
   The browser sends the filters to api/courses.php, which answers in JSON.
   The page is never reloaded. */

// Read the four filter values from the form into one object.
function readFilters() {
    return {
        q: document.getElementById("search").value.trim(),
        faculty: document.getElementById("faculty").value,
        type: document.getElementById("type").value,
        year: document.getElementById("year").value
    };
}

// Turn the filter object into a URL query string, e.g. "q=web&type=Core".
function buildQueryString(filters) {
    var parts = [];
    for (var key in filters) {
        if (filters.hasOwnProperty(key)) {
            parts.push(encodeURIComponent(key) + "=" + encodeURIComponent(filters[key]));
        }
    }
    return parts.join("&");
}

// Create a new element with a class name and text (safe: uses textContent).
function makeElement(tag, className, text) {
    var element = document.createElement(tag);
    if (className) {
        element.className = className;
    }
    if (text) {
        element.textContent = text;
    }
    return element;
}

// Build one course card from a course object received in JSON.
// The markup is the same as course_card() in includes/functions.php.
function createCourseCard(course) {
    var link = "course.php?code=" + encodeURIComponent(course.code);
    var card = makeElement("div", "course-card");

    var imageLink = makeElement("a", "card-image");
    imageLink.href = link;
    var image = document.createElement("img");
    image.src = course.image;
    image.alt = "";
    imageLink.appendChild(image);

    var body = makeElement("div", "card-body");
    var provider = makeElement("p", "provider");
    var logo = document.createElement("img");
    logo.src = "images/favicon.png";
    logo.alt = "";
    provider.appendChild(logo);
    provider.appendChild(document.createTextNode(" 3allemny \u00b7 " + course.instructor));
    var title = makeElement("h3");
    var titleLink = makeElement("a", "", course.title);
    titleLink.href = link;
    title.appendChild(titleLink);

    var skills = makeElement("p", "card-skills");
    skills.appendChild(makeElement("strong", "", "Skills you'll gain: "));
    skills.appendChild(document.createTextNode(course.skills));

    body.appendChild(provider);
    body.appendChild(title);
    body.appendChild(skills);
    body.appendChild(makeElement("p", "card-meta",
        course.course_type + " \u00b7 Year " + course.academic_year + " \u00b7 " + course.lesson_count + " lessons"));

    card.appendChild(imageLink);
    card.appendChild(body);
    return card;
}

// Show the list of courses, or an empty state when nothing matches.
function renderCourses(courses) {
    var container = document.getElementById("course-results");
    container.innerHTML = "";

    if (courses.length === 0) {
        var empty = makeElement("div", "panel empty-state");
        empty.appendChild(makeElement("h2", "", "No courses match"));
        empty.appendChild(makeElement("p", "", "Try another combination or clear the filters."));
        container.appendChild(empty);
        return 0;
    }

    for (var i = 0; i < courses.length; i++) {
        container.appendChild(createCourseCard(courses[i]));
    }
    return courses.length;
}

// Update the line above the results.
function showStatus(text, className) {
    var status = document.getElementById("results-count");
    status.textContent = text;
    status.className = "results-count " + className;
}

// Return a readable sentence for the number of results.
function describeCount(count) {
    if (count === 1) {
        return "1 course found";
    }
    return count + " courses found";
}

// Check that the parsed JSON has the shape we expect.
function isValidResponse(data) {
    return data !== null && typeof data === "object" &&
        (data.ok === false || (data.ok === true && data.courses instanceof Array));
}

// Send the AJAX request and handle loading, success and errors.
function loadCourses(filters) {
    var request = new XMLHttpRequest();

    showStatus("Loading courses...", "loading");
    request.open("GET", "api/courses.php?" + buildQueryString(filters), true);

    request.onload = function () {
        var data = null;
        try {
            data = JSON.parse(request.responseText); // parse the JSON text
        } catch (error) {
            data = null;
        }

        if (!isValidResponse(data)) {
            showStatus("The server sent an invalid response. Please try again.", "error");
            return;
        }
        if (data.ok !== true) {
            showStatus(data.error || "Something went wrong.", "error");
            return;
        }
        showStatus(describeCount(renderCourses(data.courses)), "");
    };

    request.onerror = function () {
        showStatus("Could not reach the server. Check your connection and try again.", "error");
    };

    request.send();
}

// Keep the address bar in sync so the search can be shared or reloaded.
function updateAddressBar(filters) {
    if (window.history && window.history.replaceState) {
        window.history.replaceState(null, "", "courses.php?" + buildQueryString(filters));
    }
}

// Validate and run a search with the current form values.
function applyFilters() {
    var filters = readFilters();

    clearFieldError("search-error");
    markInvalid("search", false);
    if (!isValidSearch(filters.q)) {
        markInvalid("search", true);
        showFieldError("search-error", "Use letters, numbers, spaces and . & ' - only (max 50).");
        return false;
    }

    updateAddressBar(filters);
    loadCourses(filters);
    return true;
}

// Reset every filter and show all courses again.
function clearFilters() {
    document.getElementById("search").value = "";
    document.getElementById("faculty").value = "All";
    document.getElementById("type").value = "All";
    document.getElementById("year").value = "All";
    return applyFilters();
}

function setupCatalogPage() {
    var form = document.getElementById("filter-form");

    form.addEventListener("submit", function (event) {
        event.preventDefault(); // AJAX instead of a page reload
        applyFilters();
    });

    document.getElementById("clear-filters").addEventListener("click", clearFilters);

    // Dropdowns apply immediately when changed.
    var selects = ["faculty", "type", "year"];
    for (var i = 0; i < selects.length; i++) {
        document.getElementById(selects[i]).addEventListener("change", applyFilters);
    }

    // The form was pre-filled by PHP from the URL (?q=...&faculty=...).
    applyFilters();
}

document.addEventListener("DOMContentLoaded", setupCatalogPage);

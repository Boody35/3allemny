/* landing.js
   Landing page: the FAQ questions open and close their answers. */

// Open or close one FAQ item. Returns true when it is now open.
function toggleFaqItem(item) {
    var isOpen = item.className.indexOf("open") === -1;
    item.className = isOpen ? "faq-item open" : "faq-item";
    return isOpen;
}

function setupFaq() {
    var buttons = document.getElementsByClassName("faq-question");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].addEventListener("click", function () {
            toggleFaqItem(this.parentNode);
        });
    }
}

document.addEventListener("DOMContentLoaded", setupFaq);

function toggleSidebar(open) {
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    sidebar.classList.toggle("-translate-x-full", !open);
    overlay.classList.toggle("hidden", !open);
}

function setActive(link) {
    document
        .querySelectorAll(".nav-link")
        .forEach((item) => item.classList.remove("active"));
    link.classList.add("active");
    if (window.innerWidth < 1024) toggleSidebar(false);
}

$(document).ready(function () {
    $("#profileDropdownBtn").on("click", function (e) {
        e.stopPropagation();

        $("#profileDropdown").toggleClass("hidden");
        $("#dropdownArrow").toggleClass("rotate-180");
    });

    // Close dropdown when clicking outside
    $(document).on("click", function (e) {
        if (
            !$(e.target).closest("#profileDropdownBtn, #profileDropdown").length
        ) {
            $("#profileDropdown").addClass("hidden");
            $("#dropdownArrow").removeClass("rotate-180");
        }
    });
});

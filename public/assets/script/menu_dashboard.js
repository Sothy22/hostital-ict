document.addEventListener("DOMContentLoaded", () => {
    const menuToggle = document.getElementById("menuToggle");
    const aside = document.querySelector(".aside");
    const icon = menuToggle ? menuToggle.querySelector("i") : null;

    if (!menuToggle || !aside) return;

    menuToggle.addEventListener("click", () => {
        aside.classList.toggle("active");
        document.body.classList.toggle("sidebar-open");

        if (icon) {
            if (aside.classList.contains("active")) {
                icon.classList.replace("fa-bars", "fa-xmark");
            } else {
                icon.classList.replace("fa-xmark", "fa-bars");
            }
        }
    });

    aside.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener("click", () => {
            aside.classList.remove("active");
            document.body.classList.remove("sidebar-open");

            if (icon) {
                icon.classList.replace("fa-xmark", "fa-bars");
            }
        });
    });

    document.addEventListener("click", (e) => {
        if (!aside.contains(e.target) && !menuToggle.contains(e.target)) {
            aside.classList.remove("active");
            document.body.classList.remove("sidebar-open");

            if (icon) {
                icon.classList.replace("fa-xmark", "fa-bars");
            }
        }
    });
});

/// for tailwind sidebar toggle
document.addEventListener("DOMContentLoaded", () => {
    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.getElementById("adminSidebar");

    if (menuToggle && sidebar) {
        menuToggle.addEventListener("click", (e) => {
            e.stopPropagation();
            sidebar.classList.toggle("-translate-x-full");
            sidebar.classList.toggle("translate-x-0");
        });

        // Optional: click outside the sidebar to close it on mobile
        document.addEventListener("click", (e) => {
            if (
                window.innerWidth < 1024 &&
                !sidebar.classList.contains("-translate-x-full") &&
                !sidebar.contains(e.target) &&
                !menuToggle.contains(e.target)
            ) {
                sidebar.classList.add("-translate-x-full");
                sidebar.classList.remove("translate-x-0");
            }
        });
    }
});

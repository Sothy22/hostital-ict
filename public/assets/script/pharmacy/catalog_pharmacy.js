document.addEventListener("DOMContentLoaded", () => {
    const closeAll = () => {
        document
            .querySelectorAll('[id^="add"][id$="Modal"]')
            .forEach((modal) => {
                modal.classList.add("hidden");
                modal.classList.remove("flex");
            });
    };

    document.querySelectorAll("[data-open-catalog-modal]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const target = document.getElementById(
                btn.dataset.openCatalogModal,
            );
            if (!target) return;
            target.classList.remove("hidden");
            target.classList.add("flex");
        });
    });

    document.querySelectorAll("[data-close-catalog-modal]").forEach((btn) => {
        btn.addEventListener("click", closeAll);
    });

    document.querySelectorAll('[id^="add"][id$="Modal"]').forEach((modal) => {
        modal.addEventListener("click", (event) => {
            if (event.target === modal) closeAll();
        });
    });
});

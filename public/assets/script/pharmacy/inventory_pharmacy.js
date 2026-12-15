document.addEventListener("DOMContentLoaded", () => {
    const addModal = document.getElementById("addMedicineModal");
    const restockModal = document.getElementById("restockModal");
    const restockForm = document.getElementById("restockForm");
    const restockTitle = document.getElementById("restockMedTitle");

    const openModal = (modal) => {
        if (!modal) return;
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    };

    const closeAllModals = () => {
        [addModal, restockModal].forEach((modal) => {
            if (!modal) return;
            modal.classList.add("hidden");
            modal.classList.remove("flex");
        });
    };

    document
        .querySelector("[data-open-add-modal]")
        ?.addEventListener("click", () => {
            openModal(addModal);
        });

    document.querySelectorAll("[data-restock-id]").forEach((btn) => {
        btn.addEventListener("click", () => {
            if (restockForm) restockForm.action = btn.dataset.restockUrl || "#";
            if (restockTitle)
                restockTitle.textContent =
                    btn.dataset.restockName || "Medication";
            openModal(restockModal);
        });
    });

    document.querySelectorAll("[data-close-modals]").forEach((btn) => {
        btn.addEventListener("click", closeAllModals);
    });

    [addModal, restockModal].forEach((modal) => {
        modal?.addEventListener("click", (event) => {
            if (event.target === modal) closeAllModals();
        });
    });
});

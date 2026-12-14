document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.getElementById("pharmacySearchInput");
    const queueRows = document.querySelectorAll(
        "#prescriptionQueueBody tr[data-search-row]",
    );

    searchInput?.addEventListener("input", (event) => {
        const query = event.target.value.trim().toLowerCase();
        queueRows.forEach((row) => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? "" : "none";
        });
    });

    document.querySelectorAll("[data-dispense-id]").forEach((button) => {
        button.addEventListener("click", () => {
            const rxId = button.dataset.dispenseId;
            if (typeof window.openDispenseModal === "function") {
                window.openDispenseModal(rxId);
            }
        });
    });
});

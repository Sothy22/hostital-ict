document.addEventListener("DOMContentLoaded", () => {
    // 1. Auto-submit date filter on change
    const dateInput = document.querySelector("[data-rx-date-input]");
    const dateForm = document.getElementById("rxDateFilterForm");
    dateInput?.addEventListener("change", () => {
        dateForm?.submit();
    });

    // 2. Dispense / View Details Modal
    const modal = document.getElementById("rxActionModal");
    const modalTitle = document.getElementById("rxModalTitle");
    const modalMeta = document.getElementById("rxModalMeta");
    const modalForm = document.getElementById("rxModalForm");
    const itemsList = document.getElementById("rxModalItemsList");
    const submitBtn = document.getElementById("rxModalSubmitBtn");

    const closeModal = () => {
        if (!modal) return;
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    };

    document.querySelectorAll("[data-rx-modal-trigger]").forEach((btn) => {
        btn.addEventListener("click", () => {
            if (!modal || !itemsList) return;

            const mode = btn.dataset.mode || "dispense";
            const patient = btn.dataset.patientName || "Patient";
            const doctor = btn.dataset.doctorName || "Doctor";
            const diagnosis = btn.dataset.diagnosis || "";

            if (modalTitle) {
                modalTitle.textContent =
                    mode === "dispense"
                        ? "Dispense Prescription"
                        : "Prescription Details";
            }
            if (modalMeta) {
                modalMeta.textContent = `${patient} • Prescribed by ${doctor} (${diagnosis})`;
            }
            if (modalForm && mode === "dispense") {
                modalForm.action = btn.dataset.dispenseUrl || "#";
            }
            if (submitBtn) {
                submitBtn.style.display =
                    mode === "dispense" ? "inline-flex" : "none";
            }

            let items = [];
            try {
                items = JSON.parse(btn.dataset.items || "[]");
            } catch (err) {
                items = [];
            }

            itemsList.innerHTML = items
                .map((item) => {
                    const stockBadge =
                        item.stock > 0
                            ? `<span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">In Stock: ${item.stock}</span>`
                            : `<span class="text-xs font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded">Out of Stock (0)</span>`;

                    const rightControl =
                        mode === "dispense" && item.status !== "Dispensed"
                            ? `
            <div class="w-28 shrink-0">
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Qty to Deduct</label>
              <input
                type="number"
                name="quantities[${item.id}]"
                min="1"
                value="1"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500"
              />
            </div>
          `
                            : `
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
              Dispensed
            </span>
          `;

                    return `
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 flex items-center justify-between gap-4">
            <div>
              <p class="font-semibold text-sm text-slate-800">${item.name} ${item.dosage ? `(${item.dosage})` : ""}</p>
              <p class="text-xs text-slate-500 mt-0.5">Sig: ${item.frequency || "—"} • Duration: ${item.duration || "—"}</p>
              <div class="mt-1.5">${stockBadge}</div>
            </div>
            ${rightControl}
          </div>
        `;
                })
                .join("");

            modal.classList.remove("hidden");
            modal.classList.add("flex");
        });
    });

    document.querySelectorAll("[data-close-rx-modal]").forEach((btn) => {
        btn.addEventListener("click", closeModal);
    });

    modal?.addEventListener("click", (event) => {
        if (event.target === modal) closeModal();
    });
});

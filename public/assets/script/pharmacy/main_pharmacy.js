document.addEventListener("DOMContentLoaded", () => {
    // 1. Live Search in Queue
    const searchInput = document.getElementById("pharmacySearchInput");
    const queueRows = document.querySelectorAll(
        "#prescriptionQueueBody tr[data-search-row]",
    );

    searchInput?.addEventListener("input", (event) => {
        const query = event.target.value.trim().toLowerCase();
        queueRows.forEach((row) => {
            row.style.display = row.textContent.toLowerCase().includes(query)
                ? ""
                : "none";
        });
    });

    // 2. Dispense Modal Logic
    const modal = document.getElementById("dispenseModal");
    const modalForm = document.getElementById("dispenseModalForm");
    const modalMeta = document.getElementById("dispenseModalMeta");
    const itemsContainer = document.getElementById("dispenseItemsContainer");

    const closeDispenseModal = () => {
        if (!modal) return;
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    };

    document.querySelectorAll("[data-open-dispense]").forEach((btn) => {
        btn.addEventListener("click", () => {
            if (!modal || !modalForm || !itemsContainer) return;

            modalForm.action = btn.dataset.dispenseUrl || "#";
            const patient = btn.dataset.patientName || "Patient";
            const doctor = btn.dataset.doctorName || "Doctor";
            const diagnosis = btn.dataset.diagnosis || "";
            if (modalMeta) {
                modalMeta.textContent = `${patient} • Prescribed by ${doctor} (${diagnosis})`;
            }

            let items = [];
            try {
                items = JSON.parse(btn.dataset.items || "[]");
            } catch (e) {
                items = [];
            }

            itemsContainer.innerHTML = items
                .map((item) => {
                    const stockBadge =
                        item.stock > 0
                            ? `<span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">In Stock: ${item.stock}</span>`
                            : `<span class="text-xs font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded">Out of Stock (0)</span>`;

                    return `
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 flex items-center justify-between gap-4">
            <div>
              <p class="font-semibold text-sm text-slate-800">${item.name} (${item.dosage || ""})</p>
              <p class="text-xs text-slate-500 mt-0.5">Sig: ${item.frequency || "—"} • Duration: ${item.duration || "—"}</p>
              <div class="mt-1.5">${stockBadge}</div>
            </div>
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
          </div>
        `;
                })
                .join("");

            modal.classList.remove("hidden");
            modal.classList.add("flex");
        });
    });

    document.querySelectorAll("[data-close-dispense]").forEach((btn) => {
        btn.addEventListener("click", closeDispenseModal);
    });

    modal?.addEventListener("click", (event) => {
        if (event.target === modal) closeDispenseModal();
    });

    // 3. Weekly Dispensing Trend Chart
    const chartCanvas = document.getElementById("dailyDispensingChart");
    if (chartCanvas && typeof Chart !== "undefined") {
        const labels = JSON.parse(chartCanvas.dataset.labels || "[]");
        const values = JSON.parse(chartCanvas.dataset.values || "[]");

        new Chart(chartCanvas.getContext("2d"), {
            type: "bar",
            data: {
                labels,
                datasets: [
                    {
                        label: "Dispensed Prescriptions",
                        data: values,
                        backgroundColor: "#2563eb",
                        borderRadius: 6,
                        barThickness: 28,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: "#64748b" },
                        grid: { color: "#f1f5f9" },
                    },
                    x: {
                        ticks: { color: "#64748b" },
                        grid: { display: false },
                    },
                },
            },
        });
    }
});

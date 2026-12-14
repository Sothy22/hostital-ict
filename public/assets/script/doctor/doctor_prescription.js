document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.querySelector("[data-rx-search]");
    const statusFilter = document.querySelector("[data-rx-status-filter]");
    const filterForm = document.querySelector("[data-rx-filters]");
    const rows = Array.from(document.querySelectorAll("[data-rx-row]"));

    const filterRows = () => {
        const term = (searchInput?.value || "").trim().toLowerCase();
        const status = statusFilter?.value || "";
        rows.forEach((row) => {
            const matchSearch = !term || row.dataset.search.includes(term);
            const matchStatus = !status || row.dataset.status === status;
            row.hidden = !(matchSearch && matchStatus);
        });
    };

    searchInput?.addEventListener("input", filterRows);
    statusFilter?.addEventListener("change", filterRows);
    filterForm?.addEventListener("reset", () => setTimeout(filterRows, 0));

    const viewModal = document.getElementById("rxViewModal");
    const viewBody = document.getElementById("rxViewBody");
    const createModal = document.getElementById("rxCreateModal");

    const esc = (v) =>
        String(v ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;");

    document.addEventListener("click", (e) => {
        const viewBtn = e.target.closest("[data-view-rx]");
        if (viewBtn) {
            const el = document.getElementById(
                `rx-data-${viewBtn.dataset.viewRx}`,
            );
            if (!el) return;
            const rx = JSON.parse(el.textContent);
            document.getElementById("rxSlipCode").textContent =
                `${rx.id} • ${rx.recordId}`;
            viewBody.innerHTML = `
              <div class="rx-slip-box">
                <div class="rx-slip-top">
                  <div>
                    <strong>Patient:</strong> ${esc(rx.patient)}<br>
                    <small style="color:#6b7280;">${esc(rx.phone)}</small>
                  </div>
                  <div style="text-align:right;">
                    <strong>Prescribed By:</strong> ${esc(rx.doctor)}<br>
                    <span class="rx-badge is-${rx.status.toLowerCase()}">${esc(rx.status)}</span>
                  </div>
                </div>
                <div class="rx-symbol">℞</div>
                <div style="font-size:1.15rem; font-weight:700; color:#111827; margin-bottom:6px;">
                  ${esc(rx.medication)}
                </div>
                <div style="font-size:0.95rem; color:#374151; margin-bottom:10px;">
                  <strong>Sig / Instructions:</strong> ${esc(rx.dosage)} — ${esc(rx.frequency)}
                </div>
                <div style="font-size:0.88rem; color:#4b5563;">
                  <strong>Duration:</strong> ${esc(rx.startDate)} to ${esc(rx.endDate)}
                </div>
              </div>
            `;
            viewModal.hidden = false;
            document.body.style.overflow = "hidden";
        }

        if (e.target.closest("[data-open-new-rx]")) {
            createModal.hidden = false;
            document.body.style.overflow = "hidden";
        }

        if (e.target.closest("[data-close-rx-modals]")) {
            viewModal.hidden = true;
            createModal.hidden = true;
            document.body.style.overflow = "";
        }
    });
});

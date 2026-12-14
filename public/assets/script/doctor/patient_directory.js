document.addEventListener("DOMContentLoaded", () => {
    const directory = document.querySelector("[data-patient-directory]");
    if (!directory) return;

    const form = directory.querySelector("[data-patient-filters]");
    const searchInput = directory.querySelector("[data-patient-search]");
    const genderFilter = directory.querySelector("[data-gender-filter]");
    const ageFilter = directory.querySelector("[data-age-filter]");
    const statusFilter = directory.querySelector("[data-status-filter]");
    const countLabel = directory.querySelector("[data-patient-count]");
    const pagination = directory.querySelector("[data-patient-pagination]");
    const rows = Array.from(directory.querySelectorAll("[data-patient-row]"));
    const emptyRow = directory.querySelector("[data-empty-row]");
    const pageSize = 15;
    let currentPage = 1;

    const matchingRows = () => {
        const searchTerm = searchInput.value.trim().toLocaleLowerCase();
        const selectedGender = genderFilter.value;
        const selectedAgeRange = ageFilter.value;
        const selectedStatus = statusFilter.value;

        return rows.filter((row) => {
            const age = row.dataset.age;

            if (searchTerm && !row.dataset.search.includes(searchTerm))
                return false;
            if (selectedGender && row.dataset.gender !== selectedGender)
                return false;
            if (selectedStatus && row.dataset.status !== selectedStatus)
                return false;
            if (selectedAgeRange) {
                if (!age) return false;
                const [minimum, maximum] = selectedAgeRange
                    .split("-")
                    .map(Number);
                const numericAge = Number(age);
                if (numericAge < minimum || numericAge > maximum) return false;
            }

            return true;
        });
    };

    const createPageButton = (label, page, options = {}) => {
        const button = document.createElement("button");
        button.type = "button";
        button.setAttribute("aria-label", options.ariaLabel || `Page ${page}`);
        button.disabled = Boolean(options.disabled);

        if (options.icon) {
            const icon = document.createElement("i");
            icon.className = options.icon;
            icon.setAttribute("aria-hidden", "true");
            button.append(icon);
        } else {
            button.textContent = label;
        }

        if (page === currentPage && !options.icon) {
            button.setAttribute("aria-current", "page");
        }

        button.addEventListener("click", () => {
            currentPage = page;
            render();
        });

        return button;
    };

    const renderPagination = (pageCount) => {
        pagination.replaceChildren();

        const addButton = (label, page, icon, ariaLabel) => {
            pagination.append(
                createPageButton(label, page, {
                    icon,
                    ariaLabel,
                    disabled: pageCount === 0 || page === currentPage,
                }),
            );
        };

        addButton("First page", 1, "fa-solid fa-angles-left", "First page");
        addButton(
            "Previous page",
            Math.max(1, currentPage - 1),
            "fa-solid fa-angle-left",
            "Previous page",
        );

        const firstPage = Math.max(1, Math.min(currentPage - 2, pageCount - 4));
        const lastPage = Math.min(pageCount, firstPage + 4);
        for (let page = firstPage; page <= lastPage; page += 1) {
            pagination.append(createPageButton(String(page), page));
        }

        addButton(
            "Next page",
            Math.min(pageCount, currentPage + 1),
            "fa-solid fa-angle-right",
            "Next page",
        );
        addButton(
            "Last page",
            pageCount || 1,
            "fa-solid fa-angles-right",
            "Last page",
        );
    };

    const render = () => {
        const filteredRows = matchingRows();
        const pageCount = Math.ceil(filteredRows.length / pageSize);
        currentPage = Math.min(currentPage, Math.max(pageCount, 1));
        const firstIndex = (currentPage - 1) * pageSize;
        const visibleRows = new Set(
            filteredRows.slice(firstIndex, firstIndex + pageSize),
        );

        rows.forEach((row) => {
            row.hidden = !visibleRows.has(row);
        });

        if (emptyRow) {
            emptyRow.hidden = filteredRows.length !== 0;
        }

        const firstShown = filteredRows.length ? firstIndex + 1 : 0;
        const lastShown = Math.min(firstIndex + pageSize, filteredRows.length);
        countLabel.textContent = `Showing ${firstShown}–${lastShown} of ${filteredRows.length} patients`;
        renderPagination(pageCount);
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        currentPage = 1;
        render();
    });

    searchInput.addEventListener("input", () => {
        currentPage = 1;
        render();
    });

    form.addEventListener("reset", () => {
        currentPage = 1;
        window.setTimeout(render, 0);
    });

    render();

    // =========================================================================
    // VIEW PATIENT PROFILE MODAL & HISTORY TIMELINE DRAWER
    // =========================================================================
    const viewModal = document.getElementById("patientViewModal");
    const viewBody = document.getElementById("patientViewBody");
    const historyModal = document.getElementById("patientHistoryModal");
    const historyBody = document.getElementById("patientHistoryBody");

    const esc = (v) =>
        String(v ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;");

    const getPatientData = (patientId) => {
        const tpl = document.getElementById(`patient-data-${patientId}`);
        if (!tpl) return null;
        const raw = (tpl.textContent || tpl.innerHTML || "").trim();
        if (!raw) {
            console.error(`Empty JSON payload for patient ${patientId}`);
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (err) {
            console.error(`Invalid JSON for patient ${patientId}:`, err, raw);
            return null;
        }
    };

    const closePatientModals = () => {
        if (viewModal) viewModal.hidden = true;
        if (historyModal) historyModal.hidden = true;
        document.body.style.overflow = "";
    };

    const openViewModal = (patientId) => {
        const p = getPatientData(patientId);
        if (!p || !viewModal || !viewBody) return;

        document.getElementById("viewPatientCode").textContent =
            `${p.id} • ${p.gender} • ${p.age}`;
        document.getElementById("viewPatientName").textContent = p.fullName;

        const vitalsHtml = p.latestVital
            ? `
            <div class="care-profile-card">
              <h4><i class="fa-solid fa-heart-pulse"></i> Latest Vital Signs (${esc(p.latestVital.recordedAt)})</h4>
              <div class="care-profile-grid-4">
                <div class="care-vital-box"><small>Blood Pressure</small><strong>${esc(p.latestVital.bp)}</strong></div>
                <div class="care-vital-box"><small>Temperature</small><strong>${esc(p.latestVital.temp)}</strong></div>
                <div class="care-vital-box"><small>Heart Rate</small><strong>${esc(p.latestVital.hr)}</strong></div>
                <div class="care-vital-box"><small>Weight</small><strong>${esc(p.latestVital.weight)}</strong></div>
              </div>
            </div>`
            : `<div class="care-profile-card"><small>No vital signs recorded yet.</small></div>`;

        viewBody.innerHTML = `
          <div class="care-profile-card">
            <h4><i class="fa-regular fa-id-card"></i> Personal Information</h4>
            <div class="care-profile-grid-2">
              <div><small>Date of Birth:</small><br><strong>${esc(p.dob)}</strong></div>
              <div><small>Blood Group:</small><br><strong>${esc(p.bloodGroup)}</strong></div>
              <div><small>Phone:</small><br><strong>${esc(p.phone)}</strong></div>
              <div><small>Registered:</small><br><strong>${esc(p.registered)}</strong></div>
              <div style="grid-column: span 2;"><small>Address:</small><br><strong>${esc(p.address)}</strong></div>
            </div>
          </div>

          <div class="care-profile-card">
            <h4><i class="fa-solid fa-phone-volume"></i> Emergency Contact</h4>
            <div class="care-profile-grid-2">
              <div><small>Contact Name:</small><br><strong>${esc(p.emergency.name)}</strong></div>
              <div><small>Relationship:</small><br><strong>${esc(p.emergency.relationship)}</strong></div>
              <div><small>Phone:</small><br><strong>${esc(p.emergency.phone)}</strong></div>
            </div>
          </div>

          <div class="care-profile-card">
            <h4><i class="fa-solid fa-notes-medical"></i> Baseline Medical History (Updated: ${esc(p.baseline.lastUpdated)})</h4>
            <div class="care-profile-grid-2">
              <div><small>Allergies:</small><br><strong>${esc(p.baseline.allergies)}</strong></div>
              <div><small>Chronic Conditions:</small><br><strong>${esc(p.baseline.chronicConditions)}</strong></div>
              <div><small>Past Diseases:</small><br><strong>${esc(p.baseline.pastDiseases)}</strong></div>
              <div><small>Previous Surgeries:</small><br><strong>${esc(p.baseline.previousSurgeries)}</strong></div>
            </div>
          </div>

          ${vitalsHtml}
        `;

        viewModal.hidden = false;
        document.body.style.overflow = "hidden";
    };

    const openHistoryModal = (patientId) => {
        const p = getPatientData(patientId);
        if (!p || !historyModal || !historyBody) return;

        document.getElementById("historyPatientCode").textContent =
            `${p.id} • Clinical & Billing Timeline`;
        document.getElementById("historyPatientName").textContent = p.fullName;

        if (!p.records.length) {
            historyBody.innerHTML = `<p style="color:#6b7280; text-align:center; padding:30px;">No consultation or medical records found for this patient yet.</p>`;
        } else {
            historyBody.innerHTML = p.records
                .map((rec) => {
                    const medsHtml = rec.prescriptions.length
                        ? `<ul style="margin:6px 0 0 18px;">${rec.prescriptions
                              .map(
                                  (m) =>
                                      `<li><strong>${esc(m.name)}</strong> — ${esc(m.dosage)}, ${esc(m.frequency)} <small>(${esc(m.dates)})</small></li>`,
                              )
                              .join("")}</ul>`
                        : `<span style="color:#6b7280;">None</span>`;

                    const labsHtml = rec.labTests.length
                        ? `<ul style="margin:6px 0 0 18px;">${rec.labTests
                              .map(
                                  (l) =>
                                      `<li><strong>${esc(l.name)}</strong> <span class="care-badge-pill">${esc(l.status)}</span> — ${esc(l.result)}</li>`,
                              )
                              .join("")}</ul>`
                        : `<span style="color:#6b7280;">None</span>`;

                    const invHtml = rec.invoice
                        ? `<strong>${esc(rec.invoice.id)}</strong>: $${esc(rec.invoice.total)} <span class="care-badge-pill">${esc(rec.invoice.status)}</span> ${rec.invoice.method ? `(${esc(rec.invoice.method)})` : ""}`
                        : `<span style="color:#6b7280;">No invoice generated</span>`;

                    return `
                  <div class="care-timeline-card">
                    <div class="care-timeline-meta">
                      <strong><i class="fa-regular fa-calendar"></i> ${esc(rec.visitDate)}</strong>
                      <span class="care-badge-pill">${esc(rec.recordId)} • ${esc(rec.doctor)}</span>
                    </div>
                    <div><strong>Diagnosis:</strong> ${esc(rec.diagnosis)}</div>
                    <div style="margin-top:4px;"><strong>Treatment Notes:</strong> ${esc(rec.treatmentNotes)}</div>
                    ${rec.followUpDate ? `<div style="margin-top:4px; color:#2563eb;"><strong>Follow-up:</strong> ${esc(rec.followUpDate)}</div>` : ""}

                    ${
                        rec.vitals
                            ? `
                      <div class="care-timeline-section">
                        <strong>Vitals:</strong> BP ${esc(rec.vitals.bp)} | Temp ${esc(rec.vitals.temp)} | HR ${esc(rec.vitals.hr)} | Weight ${esc(rec.vitals.weight)}
                      </div>`
                            : ""
                    }

                    <div class="care-timeline-section"><strong>Prescriptions:</strong> ${medsHtml}</div>
                    <div class="care-timeline-section"><strong>Lab Tests:</strong> ${labsHtml}</div>
                    <div class="care-timeline-section"><strong>Billing:</strong> ${invHtml}</div>
                  </div>
                `;
                })
                .join("");
        }

        historyModal.hidden = false;
        document.body.style.overflow = "hidden";
    };

    document.addEventListener("click", (event) => {
        const viewBtn = event.target.closest("[data-view-patient]");
        if (viewBtn) return openViewModal(viewBtn.dataset.viewPatient);

        const histBtn = event.target.closest("[data-history-patient]");
        if (histBtn) return openHistoryModal(histBtn.dataset.historyPatient);

        if (event.target.closest("[data-close-patient-modals]")) {
            closePatientModals();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closePatientModals();
        }
    });

    // Auto-open History drawer if redirected from Appointments -> "Medical Record" button
    const params = new URLSearchParams(window.location.search);
    if (params.get("patient_id")) {
        openHistoryModal(params.get("patient_id"));
    }
});
document.addEventListener("DOMContentLoaded", () => {
    const directory = document.querySelector("[data-patient-directory]");
    if (!directory) return;

    const form = directory.querySelector("[data-patient-filters]");
    const searchInput = directory.querySelector("[data-patient-search]");
    const genderFilter = directory.querySelector("[data-gender-filter]");
    const ageFilter = directory.querySelector("[data-age-filter]");
    const statusFilter = directory.querySelector("[data-status-filter]");
    const countLabel = directory.querySelector("[data-patient-count]");
    const pagination = directory.querySelector("[data-patient-pagination]");
    const rows = Array.from(directory.querySelectorAll("[data-patient-row]"));
    const emptyRow = directory.querySelector("[data-empty-row]");
    const pageSize = 15;
    let currentPage = 1;

    const matchingRows = () => {
        const searchTerm = searchInput.value.trim().toLocaleLowerCase();
        const selectedGender = genderFilter.value;
        const selectedAgeRange = ageFilter.value;
        const selectedStatus = statusFilter.value;

        return rows.filter((row) => {
            const age = row.dataset.age;

            if (searchTerm && !row.dataset.search.includes(searchTerm))
                return false;
            if (selectedGender && row.dataset.gender !== selectedGender)
                return false;
            if (selectedStatus && row.dataset.status !== selectedStatus)
                return false;
            if (selectedAgeRange) {
                if (!age) return false;
                const [minimum, maximum] = selectedAgeRange
                    .split("-")
                    .map(Number);
                const numericAge = Number(age);
                if (numericAge < minimum || numericAge > maximum) return false;
            }

            return true;
        });
    };

    const createPageButton = (label, page, options = {}) => {
        const button = document.createElement("button");
        button.type = "button";
        button.setAttribute("aria-label", options.ariaLabel || `Page ${page}`);
        button.disabled = Boolean(options.disabled);

        if (options.icon) {
            const icon = document.createElement("i");
            icon.className = options.icon;
            icon.setAttribute("aria-hidden", "true");
            button.append(icon);
        } else {
            button.textContent = label;
        }

        if (page === currentPage && !options.icon) {
            button.setAttribute("aria-current", "page");
        }

        button.addEventListener("click", () => {
            currentPage = page;
            render();
        });

        return button;
    };

    const renderPagination = (pageCount) => {
        pagination.replaceChildren();

        const addButton = (label, page, icon, ariaLabel) => {
            pagination.append(
                createPageButton(label, page, {
                    icon,
                    ariaLabel,
                    disabled: pageCount === 0 || page === currentPage,
                }),
            );
        };

        addButton("First page", 1, "fa-solid fa-angles-left", "First page");
        addButton(
            "Previous page",
            Math.max(1, currentPage - 1),
            "fa-solid fa-angle-left",
            "Previous page",
        );

        const firstPage = Math.max(1, Math.min(currentPage - 2, pageCount - 4));
        const lastPage = Math.min(pageCount, firstPage + 4);
        for (let page = firstPage; page <= lastPage; page += 1) {
            pagination.append(createPageButton(String(page), page));
        }

        addButton(
            "Next page",
            Math.min(pageCount, currentPage + 1),
            "fa-solid fa-angle-right",
            "Next page",
        );
        addButton(
            "Last page",
            pageCount || 1,
            "fa-solid fa-angles-right",
            "Last page",
        );
    };

    const render = () => {
        const filteredRows = matchingRows();
        const pageCount = Math.ceil(filteredRows.length / pageSize);
        currentPage = Math.min(currentPage, Math.max(pageCount, 1));
        const firstIndex = (currentPage - 1) * pageSize;
        const visibleRows = new Set(
            filteredRows.slice(firstIndex, firstIndex + pageSize),
        );

        rows.forEach((row) => {
            row.hidden = !visibleRows.has(row);
        });

        if (emptyRow) {
            emptyRow.hidden = filteredRows.length !== 0;
        }

        const firstShown = filteredRows.length ? firstIndex + 1 : 0;
        const lastShown = Math.min(firstIndex + pageSize, filteredRows.length);
        countLabel.textContent = `Showing ${firstShown}–${lastShown} of ${filteredRows.length} patients`;
        renderPagination(pageCount);
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        currentPage = 1;
        render();
    });

    searchInput.addEventListener("input", () => {
        currentPage = 1;
        render();
    });

    form.addEventListener("reset", () => {
        currentPage = 1;
        window.setTimeout(render, 0);
    });

    render();

    // =========================================================================
    // VIEW PATIENT PROFILE MODAL & HISTORY TIMELINE DRAWER
    // =========================================================================
    const viewModal = document.getElementById("patientViewModal");
    const viewBody = document.getElementById("patientViewBody");
    const historyModal = document.getElementById("patientHistoryModal");
    const historyBody = document.getElementById("patientHistoryBody");

    const esc = (v) =>
        String(v ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;");

    const getPatientData = (patientId) => {
        const tpl = document.getElementById(`patient-data-${patientId}`);
        if (!tpl) return null;
        const raw = (tpl.textContent || tpl.innerHTML || "").trim();
        if (!raw) {
            console.error(`Empty JSON payload for patient ${patientId}`);
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (err) {
            console.error(`Invalid JSON for patient ${patientId}:`, err, raw);
            return null;
        }
    };

    const closePatientModals = () => {
        if (viewModal) viewModal.hidden = true;
        if (historyModal) historyModal.hidden = true;
        document.body.style.overflow = "";
    };

    const openViewModal = (patientId) => {
        const p = getPatientData(patientId);
        if (!p || !viewModal || !viewBody) return;

        document.getElementById("viewPatientCode").textContent =
            `${p.id} • ${p.gender} • ${p.age}`;
        document.getElementById("viewPatientName").textContent = p.fullName;

        const vitalsHtml = p.latestVital
            ? `
            <div class="care-profile-card">
              <h4><i class="fa-solid fa-heart-pulse"></i> Latest Vital Signs (${esc(p.latestVital.recordedAt)})</h4>
              <div class="care-profile-grid-4">
                <div class="care-vital-box"><small>Blood Pressure</small><strong>${esc(p.latestVital.bp)}</strong></div>
                <div class="care-vital-box"><small>Temperature</small><strong>${esc(p.latestVital.temp)}</strong></div>
                <div class="care-vital-box"><small>Heart Rate</small><strong>${esc(p.latestVital.hr)}</strong></div>
                <div class="care-vital-box"><small>Weight</small><strong>${esc(p.latestVital.weight)}</strong></div>
              </div>
            </div>`
            : `<div class="care-profile-card"><small>No vital signs recorded yet.</small></div>`;

        viewBody.innerHTML = `
          <div class="care-profile-card">
            <h4><i class="fa-regular fa-id-card"></i> Personal Information</h4>
            <div class="care-profile-grid-2">
              <div><small>Date of Birth:</small><br><strong>${esc(p.dob)}</strong></div>
              <div><small>Blood Group:</small><br><strong>${esc(p.bloodGroup)}</strong></div>
              <div><small>Phone:</small><br><strong>${esc(p.phone)}</strong></div>
              <div><small>Registered:</small><br><strong>${esc(p.registered)}</strong></div>
              <div style="grid-column: span 2;"><small>Address:</small><br><strong>${esc(p.address)}</strong></div>
            </div>
          </div>

          <div class="care-profile-card">
            <h4><i class="fa-solid fa-phone-volume"></i> Emergency Contact</h4>
            <div class="care-profile-grid-2">
              <div><small>Contact Name:</small><br><strong>${esc(p.emergency.name)}</strong></div>
              <div><small>Relationship:</small><br><strong>${esc(p.emergency.relationship)}</strong></div>
              <div><small>Phone:</small><br><strong>${esc(p.emergency.phone)}</strong></div>
            </div>
          </div>

          <div class="care-profile-card">
            <h4><i class="fa-solid fa-notes-medical"></i> Baseline Medical History (Updated: ${esc(p.baseline.lastUpdated)})</h4>
            <div class="care-profile-grid-2">
              <div><small>Allergies:</small><br><strong>${esc(p.baseline.allergies)}</strong></div>
              <div><small>Chronic Conditions:</small><br><strong>${esc(p.baseline.chronicConditions)}</strong></div>
              <div><small>Past Diseases:</small><br><strong>${esc(p.baseline.pastDiseases)}</strong></div>
              <div><small>Previous Surgeries:</small><br><strong>${esc(p.baseline.previousSurgeries)}</strong></div>
            </div>
          </div>

          ${vitalsHtml}
        `;

        viewModal.hidden = false;
        document.body.style.overflow = "hidden";
    };

    const openHistoryModal = (patientId) => {
        const p = getPatientData(patientId);
        if (!p || !historyModal || !historyBody) return;

        document.getElementById("historyPatientCode").textContent =
            `${p.id} • Clinical & Billing Timeline`;
        document.getElementById("historyPatientName").textContent = p.fullName;

        if (!p.records.length) {
            historyBody.innerHTML = `<p style="color:#6b7280; text-align:center; padding:30px;">No consultation or medical records found for this patient yet.</p>`;
        } else {
            historyBody.innerHTML = p.records
                .map((rec) => {
                    const medsHtml = rec.prescriptions.length
                        ? `<ul style="margin:6px 0 0 18px;">${rec.prescriptions
                              .map(
                                  (m) =>
                                      `<li><strong>${esc(m.name)}</strong> — ${esc(m.dosage)}, ${esc(m.frequency)} <small>(${esc(m.dates)})</small></li>`,
                              )
                              .join("")}</ul>`
                        : `<span style="color:#6b7280;">None</span>`;

                    const labsHtml = rec.labTests.length
                        ? `<ul style="margin:6px 0 0 18px;">${rec.labTests
                              .map(
                                  (l) =>
                                      `<li><strong>${esc(l.name)}</strong> <span class="care-badge-pill">${esc(l.status)}</span> — ${esc(l.result)}</li>`,
                              )
                              .join("")}</ul>`
                        : `<span style="color:#6b7280;">None</span>`;

                    const invHtml = rec.invoice
                        ? `<strong>${esc(rec.invoice.id)}</strong>: $${esc(rec.invoice.total)} <span class="care-badge-pill">${esc(rec.invoice.status)}</span> ${rec.invoice.method ? `(${esc(rec.invoice.method)})` : ""}`
                        : `<span style="color:#6b7280;">No invoice generated</span>`;

                    return `
                  <div class="care-timeline-card">
                    <div class="care-timeline-meta">
                      <strong><i class="fa-regular fa-calendar"></i> ${esc(rec.visitDate)}</strong>
                      <span class="care-badge-pill">${esc(rec.recordId)} • ${esc(rec.doctor)}</span>
                    </div>
                    <div><strong>Diagnosis:</strong> ${esc(rec.diagnosis)}</div>
                    <div style="margin-top:4px;"><strong>Treatment Notes:</strong> ${esc(rec.treatmentNotes)}</div>
                    ${rec.followUpDate ? `<div style="margin-top:4px; color:#2563eb;"><strong>Follow-up:</strong> ${esc(rec.followUpDate)}</div>` : ""}

                    ${
                        rec.vitals
                            ? `
                      <div class="care-timeline-section">
                        <strong>Vitals:</strong> BP ${esc(rec.vitals.bp)} | Temp ${esc(rec.vitals.temp)} | HR ${esc(rec.vitals.hr)} | Weight ${esc(rec.vitals.weight)}
                      </div>`
                            : ""
                    }

                    <div class="care-timeline-section"><strong>Prescriptions:</strong> ${medsHtml}</div>
                    <div class="care-timeline-section"><strong>Lab Tests:</strong> ${labsHtml}</div>
                    <div class="care-timeline-section"><strong>Billing:</strong> ${invHtml}</div>
                  </div>
                `;
                })
                .join("");
        }

        historyModal.hidden = false;
        document.body.style.overflow = "hidden";
    };

    document.addEventListener("click", (event) => {
        const viewBtn = event.target.closest("[data-view-patient]");
        if (viewBtn) return openViewModal(viewBtn.dataset.viewPatient);

        const histBtn = event.target.closest("[data-history-patient]");
        if (histBtn) return openHistoryModal(histBtn.dataset.historyPatient);

        if (event.target.closest("[data-close-patient-modals]")) {
            closePatientModals();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closePatientModals();
        }
    });

    // Auto-open History drawer if redirected from Appointments -> "Medical Record" button
    const params = new URLSearchParams(window.location.search);
    if (params.get("patient_id")) {
        openHistoryModal(params.get("patient_id"));
    }
});

(() => {
    const root = document.querySelector(".cp-schedule-dashboard");
    if (!root) return;

    function formatTime12(hhmm) {
        if (!hhmm || !/^\d{2}:\d{2}/.test(hhmm)) return "";
        const [hStr, mStr] = hhmm.split(":");
        const h = Number(hStr);
        const period = h >= 12 ? "PM" : "AM";
        const hour12 = h % 12 === 0 ? 12 : h % 12;
        return `${String(hour12).padStart(2, "0")}:${mStr} ${period}`;
    }

    function generate24HourShifts(durationHours = 4, stepMinutes = 15) {
        const result = {
            dayoff: {
                label: "Not Available / Off",
                time: "No working time",
                start_time: null,
                end_time: null,
            },
        };

        const totalMinutesInDay = 24 * 60;
        for (
            let startMin = 0;
            startMin < totalMinutesInDay;
            startMin += stepMinutes
        ) {
            const endMin = (startMin + durationHours * 60) % totalMinutesInDay;

            const sh = String(Math.floor(startMin / 60)).padStart(2, "0");
            const sm = String(startMin % 60).padStart(2, "0");
            const eh = String(Math.floor(endMin / 60)).padStart(2, "0");
            const em = String(endMin % 60).padStart(2, "0");

            const start24 = `${sh}:${sm}`;
            const end24 = `${eh}:${em}`;
            const key = `shift_${sh}${sm}`;

            result[key] = {
                label: formatTime12(start24),
                time: `${formatTime12(start24)} – ${formatTime12(end24)}`,
                start_time: start24,
                end_time: end24,
            };
        }

        return result;
    }

    // វេន 24 ម៉ោង (ចន្លោះ 15 នាទី, រយៈពេល 4 ម៉ោង/វេន)
    const shiftTypes = generate24HourShifts(4, 15);

    const state = {
        period: "custom",
        from: 1,
        to: 30,
        startDate: "",
        days: [],
        selectedShift: "shift_0800",
        view: "month",
        editingDay: null,
        query: "",
        shiftQuery: "",
        dirty: false,
        loading: false,
    };

    const $ = (selector) => root.querySelector(selector);
    const shiftButtonsContainer = $("#shift-buttons");
    const shiftSearchInput = $("#shift-search");
    const calendarGrid = $("#calendar-grid");
    const scheduleRows = $("#schedule-rows");
    const searchInput = $("#schedule-search");
    const monthTitle = $("#calendar-month-title");
    const monthPicker = $("#schedule-month-picker");
    const startDateInput = $("#schedule-start-date");
    const saveStatus = $("#save-status");
    const assignmentFeedback = $("#assignment-feedback");
    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.content || "";

    function formatDayTime(day) {
        if (!day.shift) return "—";
        if (day.shift === "dayoff") return "No working time";
        if (day.start_time && day.end_time) {
            return `${formatTime12(day.start_time)} – ${formatTime12(day.end_time)}`;
        }
        return shiftTypes[day.shift]?.time || "—";
    }

    function getShiftLabel(day) {
        if (!day.shift) return "None";
        if (day.shift === "dayoff") return "Not Available / Off";
        if (shiftTypes[day.shift]) return shiftTypes[day.shift].label;
        return day.start_time ? formatTime12(day.start_time) : day.shift;
    }

    function validDay(value) {
        return Number.isInteger(value) && value >= 1 && value <= 31;
    }

    function daysInMonth(dateValue) {
        const [year, month] = dateValue.split("-").map(Number);
        return new Date(Date.UTC(year, month, 0)).getUTCDate();
    }

    function validCalendarDay(value, dateValue) {
        return validDay(value) && value <= daysInMonth(dateValue);
    }

    function dateForDay(dayNumber) {
        const [year, month] = state.startDate.split("-").map(Number);
        const date = new Date(Date.UTC(year, month - 1, dayNumber));
        return date.toISOString().slice(0, 10);
    }

    function formatMonthTitle(dateValue) {
        const [year, month] = dateValue.split("-").map(Number);
        return new Intl.DateTimeFormat("en-US", {
            month: "long",
            year: "numeric",
            timeZone: "UTC",
        }).format(new Date(Date.UTC(year, month - 1, 1)));
    }

    function displayDate(dateValue) {
        return new Intl.DateTimeFormat("en-US", {
            month: "short",
            day: "numeric",
            year: "numeric",
            timeZone: "UTC",
        }).format(new Date(dateValue + "T00:00:00Z"));
    }

    function ensureFullMonthDays() {
        const total = daysInMonth(state.startDate);
        const existing = new Map(state.days.map((d) => [d.day, d]));
        const full = [];
        for (let d = 1; d <= total; d += 1) {
            full.push(
                existing.has(d)
                    ? existing.get(d)
                    : { day: d, shift: null, start_time: null, end_time: null },
            );
        }
        state.from = 1;
        state.to = total;
        state.period = "custom";
        state.days = full;
    }

    function setStatus(message, kind = "info") {
        saveStatus.textContent = message;
        saveStatus.dataset.kind = kind;
    }

    function setFeedback(message, kind = "info") {
        assignmentFeedback.textContent = message;
        assignmentFeedback.dataset.kind = kind;
    }

    function markUnsaved(message) {
        state.dirty = true;
        setStatus(
            message || "Unsaved changes. Click Save Schedule to store them.",
            "warning",
        );
    }

    function applySchedule(schedule) {
        const fallbackStart =
            startDateInput.value || new Date().toISOString().slice(0, 8) + "01";
        const startDate =
            schedule && /^\d{4}-\d{2}-\d{2}$/.test(schedule.start_date || "")
                ? schedule.start_date.slice(0, 8) + "01"
                : fallbackStart.slice(0, 8) + "01";

        state.startDate = startDate;
        const incomingDays = Array.isArray(schedule?.days) ? schedule.days : [];
        const validDays = [];
        const seen = new Set();

        incomingDays.forEach((item) => {
            const day = Number(item.day);
            const shift = item.shift ?? null;
            if (validCalendarDay(day, startDate) && !seen.has(day)) {
                seen.add(day);
                validDays.push({
                    day,
                    shift,
                    start_time: item.start_time
                        ? String(item.start_time).slice(0, 5)
                        : shift && shiftTypes[shift]
                          ? shiftTypes[shift].start_time
                          : null,
                    end_time: item.end_time
                        ? String(item.end_time).slice(0, 5)
                        : shift && shiftTypes[shift]
                          ? shiftTypes[shift].end_time
                          : null,
                });
            }
        });

        state.days = validDays;
        ensureFullMonthDays();
        state.editingDay = null;
        state.dirty = false;
    }

    function loadInitialState() {
        try {
            const el = $("#schedule-initial-state");
            const data = el ? JSON.parse(el.textContent) : {};
            applySchedule(data);
            const hasSaved = state.days.some((d) => d.shift !== null);
            setStatus(
                hasSaved
                    ? "Schedule loaded from the database."
                    : "No saved shifts for this month yet.",
                "info",
            );
        } catch (err) {
            applySchedule({});
            setStatus("Initialized empty month schedule.", "warning");
        }
    }

    async function saveSchedule() {
        if (state.loading) return;
        const saveButton = $("#save-schedule");
        state.loading = true;
        saveButton.disabled = true;
        setStatus("Saving schedule to the database…", "info");

        try {
            ensureFullMonthDays();
            const response = await fetch(root.dataset.saveUrl, {
                method: "PUT",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({
                    start_date: state.startDate,
                    period: state.period,
                    from: state.from,
                    to: state.to,
                    days: state.days,
                }),
            });

            let result = {};
            try {
                result = await response.json();
            } catch (e) {
                throw new Error("The server returned an unreadable response.");
            }

            if (!response.ok) {
                const validationErrors = result.errors
                    ? Object.values(result.errors).flat().join(" ")
                    : "";
                throw new Error(
                    validationErrors ||
                        result.message ||
                        `Saving failed (HTTP ${response.status}).`,
                );
            }

            applySchedule(result.schedule);
            render();
            setStatus(
                result.message || "Schedule saved successfully.",
                "success",
            );
            setFeedback("All shifts saved to database.", "success");
        } catch (error) {
            setStatus("Could not save: " + error.message, "error");
        } finally {
            state.loading = false;
            saveButton.disabled = false;
        }
    }

    async function loadScheduleForDate(startDate) {
        if (state.loading) return;
        if (
            state.dirty &&
            !window.confirm("Discard unsaved changes and switch month?")
        ) {
            monthPicker.value = state.startDate.slice(0, 7);
            return;
        }

        state.loading = true;
        monthPicker.disabled = true;
        setStatus("Loading schedule…", "info");

        try {
            const url = new URL(root.dataset.loadUrl, window.location.href);
            url.searchParams.set("start_date", startDate);
            const response = await fetch(url, {
                headers: { Accept: "application/json" },
            });
            let result = {};
            try {
                result = await response.json();
            } catch (e) {
                throw new Error("Unreadable server response.");
            }
            if (!response.ok) {
                throw new Error(
                    result.message ||
                        `Loading failed (HTTP ${response.status}).`,
                );
            }

            applySchedule(
                result.schedule || { start_date: startDate, days: [] },
            );
            render();
            setStatus(
                "Schedule loaded for " +
                    formatMonthTitle(state.startDate) +
                    ".",
                "info",
            );
        } catch (error) {
            monthPicker.value = state.startDate.slice(0, 7);
            setStatus("Could not load schedule: " + error.message, "error");
        } finally {
            state.loading = false;
            monthPicker.disabled = false;
        }
    }

    function shiftMonth(delta) {
        const [year, month] = state.startDate.split("-").map(Number);
        const target = new Date(Date.UTC(year, month - 1 + delta, 1));
        loadScheduleForDate(target.toISOString().slice(0, 10));
    }

    function shiftMatchesQuery(key, info) {
        const query = state.shiftQuery.trim().toLowerCase();
        if (!query) return true;

        const label = (info.label || "").toLowerCase();
        const time12 = (info.time || "").toLowerCase();
        const start24 = (info.start_time || "").toLowerCase();
        const end24 = (info.end_time || "").toLowerCase();

        // ស្វែងរកជាចន្លោះម៉ោង ឧ. "08:00-12:00" ឬ "08:00 - 12:00"
        const rangeMatch = query.match(
            /^(\d{1,2}(?::\d{2})?)\s*-\s*(\d{1,2}(?::\d{2})?)$/,
        );
        if (rangeMatch && info.start_time && info.end_time) {
            const qStart = rangeMatch[1].padStart(
                rangeMatch[1].includes(":") ? 5 : 2,
                "0",
            );
            const qEnd = rangeMatch[2].padStart(
                rangeMatch[2].includes(":") ? 5 : 2,
                "0",
            );
            return start24.startsWith(qStart) && end24.startsWith(qEnd);
        }

        return (
            key.toLowerCase().includes(query) ||
            label.includes(query) ||
            time12.includes(query) ||
            start24.includes(query) ||
            end24.includes(query) ||
            `${start24}-${end24}`.includes(query)
        );
    }

    function dayMatches(day) {
        const query = state.query.trim().toLowerCase();
        if (!query) return true;
        const range = query.match(
            /^\s*(?:day\s*)?(\d+)\s*-\s*(?:day\s*)?(\d+)\s*$/i,
        );
        if (range) {
            const low = Number(range[1]);
            const high = Number(range[2]);
            return low <= high && day.day >= low && day.day <= high;
        }
        const exact = query.match(/^\s*(?:day\s*)?(\d+)\s*$/i);
        if (exact) return day.day === Number(exact[1]);
        const shiftLabel = getShiftLabel(day).toLowerCase();
        return `day ${day.day}`.includes(query) || shiftLabel.includes(query);
    }

    function renderShiftButtons() {
        if (!shiftButtonsContainer) return;
        shiftButtonsContainer.replaceChildren();

        const entries = Object.entries(shiftTypes).filter(([key, info]) =>
            shiftMatchesQuery(key, info),
        );

        if (entries.length === 0) {
            const empty = document.createElement("div");
            empty.className = "cp-shift-empty";
            empty.textContent = "No matching shifts found.";
            shiftButtonsContainer.appendChild(empty);
            return;
        }

        entries.forEach(([key, info]) => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = `cp-shift ${key === "dayoff" ? "cp-shift--dayoff" : ""}`;
            btn.dataset.shift = key;
            btn.setAttribute(
                "aria-pressed",
                String(key === state.selectedShift),
            );
            btn.innerHTML = `
                <strong>${info.label}</strong>
                <small>${info.time}</small>
            `;
            shiftButtonsContainer.appendChild(btn);
        });
    }

    function renderCalendar() {
        calendarGrid.replaceChildren();
        const [year, month] = state.startDate.split("-").map(Number);
        const firstDayJs = new Date(Date.UTC(year, month - 1, 1)).getUTCDay();
        const leadingEmpty = (firstDayJs + 6) % 7;

        for (let i = 0; i < leadingEmpty; i += 1) {
            const emptyCell = document.createElement("div");
            emptyCell.className = "cp-cal-cell cp-cal-cell--empty";
            calendarGrid.appendChild(emptyCell);
        }

        state.days.forEach((item) => {
            const matches = dayMatches(item);
            const cell = document.createElement("button");
            cell.type = "button";
            cell.className =
                "cp-cal-cell" +
                (item.shift
                    ? item.shift === "dayoff"
                        ? " cp-cal-cell--dayoff"
                        : " cp-cal-cell--assigned"
                    : " cp-cal-cell--unassigned") +
                (!matches ? " is-dimmed" : "");
            cell.dataset.day = String(item.day);

            const num = document.createElement("span");
            num.className = "cp-cal-cell__num";
            num.textContent = String(item.day);
            cell.appendChild(num);

            if (item.shift) {
                const badge = document.createElement("div");
                badge.className = `cp-cal-shift ${item.shift === "dayoff" ? "cp-cal-shift--dayoff" : "cp-cal-shift--active"}`;
                badge.innerHTML = `<strong>${getShiftLabel(item)}</strong><small>${formatDayTime(item)}</small>`;
                cell.appendChild(badge);
            } else {
                const placeholder = document.createElement("div");
                placeholder.className = "cp-cal-add";
                placeholder.textContent = "+ Set Work Shift";
                cell.appendChild(placeholder);
            }

            calendarGrid.appendChild(cell);
        });
    }

    function renderList() {
        scheduleRows.replaceChildren();
        const filtered = state.days.filter(dayMatches);
        $("#visible-count").textContent =
            `${filtered.length} ${filtered.length === 1 ? "Day" : "Days"}`;

        filtered.forEach((day) => {
            const row = document.createElement("tr");
            const hasShift = Boolean(day.shift);

            const dateTd = document.createElement("td");
            dateTd.innerHTML = `<strong class="cp-row-date">${displayDate(dateForDay(day.day))}</strong>`;
            row.appendChild(dateTd);

            const shiftTd = document.createElement("td");
            if (state.editingDay === day.day) {
                const select = document.createElement("select");
                select.className = "cp-row-editor";
                select.setAttribute(
                    "aria-label",
                    `Edit shift for Day ${day.day}`,
                );
                select.innerHTML =
                    `<option value="">None</option>` +
                    Object.keys(shiftTypes)
                        .map(
                            (k) =>
                                `<option value="${k}">${shiftTypes[k].label} (${shiftTypes[k].time})</option>`,
                        )
                        .join("");
                select.value = day.shift || "";
                shiftTd.appendChild(select);
            } else if (hasShift) {
                const pill = document.createElement("span");
                pill.className = `cp-shift-pill ${day.shift === "dayoff" ? "cp-shift-pill--off" : ""}`;
                pill.textContent = getShiftLabel(day);
                shiftTd.appendChild(pill);
            } else {
                shiftTd.textContent = "None";
            }
            row.appendChild(shiftTd);

            const timeTd = document.createElement("td");
            timeTd.textContent = formatDayTime(day);
            row.appendChild(timeTd);

            const statusTd = document.createElement("td");
            const status = document.createElement("span");
            status.className =
                "cp-status-pill" +
                (day.shift === "dayoff"
                    ? " cp-status-pill--off"
                    : !hasShift
                      ? " cp-status-pill--none"
                      : "");
            status.textContent =
                day.shift === "dayoff"
                    ? "Day Off"
                    : hasShift
                      ? "Working"
                      : "Unassigned";
            statusTd.appendChild(status);
            row.appendChild(statusTd);

            const actionTd = document.createElement("td");
            const actions = document.createElement("div");
            actions.className = "cp-row-actions";
            if (state.editingDay === day.day) {
                actions.innerHTML =
                    `<button type="button" class="cp-button cp-button--primary" data-action="save-edit" data-day="${day.day}">Save</button>` +
                    `<button type="button" class="cp-button cp-button--quiet" data-action="cancel-edit" data-day="${day.day}">Cancel</button>`;
            } else {
                actions.innerHTML =
                    `<button type="button" class="cp-button cp-button--quiet" data-action="edit" data-day="${day.day}">Edit</button>` +
                    (hasShift
                        ? `<button type="button" class="cp-button cp-button--danger" data-action="delete" data-day="${day.day}">Clear</button>`
                        : "");
            }
            actionTd.appendChild(actions);
            row.appendChild(actionTd);

            scheduleRows.appendChild(row);
        });
    }

    function render() {
        if (monthTitle) {
            monthTitle.textContent = formatMonthTitle(state.startDate);
        }
        if (monthPicker) {
            monthPicker.value = state.startDate.slice(0, 7);
        }
        if (startDateInput) {
            startDateInput.value = state.startDate;
        }

        renderShiftButtons();

        const monthPanel = $("#month-view-panel");
        const listPanel = $("#list-view-panel");
        if (monthPanel) monthPanel.hidden = state.view !== "month";
        if (listPanel) listPanel.hidden = state.view !== "list";

        root.querySelectorAll("[data-view]").forEach((tab) => {
            const active = tab.dataset.view === state.view;
            tab.classList.toggle("is-active", active);
            tab.setAttribute("aria-selected", String(active));
        });

        renderCalendar();
        renderList();
    }

    function updateShift(dayNumber, shift) {
        const day = state.days.find((d) => d.day === dayNumber);
        if (!day) return;
        day.shift = shift;
        day.start_time =
            shift && shift !== "dayoff"
                ? shiftTypes[shift]?.start_time || null
                : null;
        day.end_time =
            shift && shift !== "dayoff"
                ? shiftTypes[shift]?.end_time || null
                : null;
        state.editingDay = null;
        render();
        markUnsaved();
    }

    function initialize() {
        loadInitialState();
        render();

        $("#prev-month")?.addEventListener("click", () => shiftMonth(-1));
        $("#next-month")?.addEventListener("click", () => shiftMonth(1));
        $("#today-month")?.addEventListener("click", () => {
            const now = new Date();
            const firstOfCurrent = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-01`;
            loadScheduleForDate(firstOfCurrent);
        });

        monthPicker?.addEventListener("change", () => {
            if (monthPicker.value) {
                loadScheduleForDate(monthPicker.value + "-01");
            }
        });

        root.querySelectorAll("[data-view]").forEach((tab) => {
            tab.addEventListener("click", () => {
                state.view = tab.dataset.view;
                render();
            });
        });

        shiftSearchInput?.addEventListener("input", () => {
            state.shiftQuery = shiftSearchInput.value;
            renderShiftButtons();
        });

        shiftButtonsContainer?.addEventListener("click", (event) => {
            if (state.loading) return;
            const btn = event.target.closest("button[data-shift]");
            if (!btn) return;
            state.selectedShift = btn.dataset.shift;
            shiftButtonsContainer
                .querySelectorAll("button[data-shift]")
                .forEach((item) => {
                    item.setAttribute("aria-pressed", String(item === btn));
                });
            setFeedback(
                `${shiftTypes[state.selectedShift].time} selected. Click any day on the calendar.`,
                "info",
            );
        });

        calendarGrid?.addEventListener("click", (event) => {
            if (state.loading) return;
            const cell = event.target.closest("button[data-day]");
            if (!cell) return;
            const dayNum = Number(cell.dataset.day);
            const day = state.days.find((d) => d.day === dayNum);
            if (!day) return;

            const next =
                day.shift === state.selectedShift ? null : state.selectedShift;
            updateShift(dayNum, next);
            setFeedback(
                next
                    ? `Day ${dayNum} set to ${shiftTypes[next].time}.`
                    : `Day ${dayNum} cleared.`,
                "success",
            );
        });

        scheduleRows?.addEventListener("click", (event) => {
            if (state.loading) return;
            const btn = event.target.closest("button[data-action]");
            if (!btn) return;
            const dayNum = Number(btn.dataset.day);
            const action = btn.dataset.action;

            if (action === "edit") {
                state.editingDay = dayNum;
                renderList();
            } else if (action === "cancel-edit") {
                state.editingDay = null;
                renderList();
            } else if (action === "save-edit") {
                const select = scheduleRows.querySelector(
                    `select[aria-label="Edit shift for Day ${dayNum}"]`,
                );
                const val = select?.value || null;
                updateShift(dayNum, val);
                setFeedback(`Day ${dayNum} updated.`, "success");
            } else if (action === "delete") {
                updateShift(dayNum, null);
                setFeedback(`Day ${dayNum} cleared.`, "success");
            }
        });

        searchInput?.addEventListener("input", () => {
            state.query = searchInput.value;
            renderCalendar();
            renderList();
        });

        $("#save-schedule")?.addEventListener("click", saveSchedule);

        $("#reset-schedule")?.addEventListener("click", () => {
            if (state.loading) return;
            if (!window.confirm("Clear all shifts for this month?")) return;
            state.days.forEach((d) => {
                d.shift = null;
                d.start_time = null;
                d.end_time = null;
            });
            render();
            markUnsaved("Month cleared. Click Save Schedule to persist.");
        });
    }

    initialize();
})();

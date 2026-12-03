(() => {
    const root = document.querySelector(".cp-schedule-dashboard");
    if (!root) return;

    const shiftTypes = {
        morning: { label: "Morning", icon: "☀️", time: "08:00 AM – 12:00 PM" },
        afternoon: {
            label: "Afternoon",
            icon: "🌤️",
            time: "01:00 PM – 05:00 PM",
        },
        evening: { label: "Evening", icon: "🌇", time: "05:00 PM – 10:00 PM" },
        fullday: { label: "Full Day", icon: "▦", time: "07:00 AM – 05:00 PM" },
        night: { label: "Night", icon: "🌙", time: "07:00 PM – 05:00 AM" },
        dayoff: { label: "Day Off", icon: "⊘", time: "No working time" },
    };
    const allowedPeriods = ["7", "30", "custom"];
    const state = {
        period: "7",
        from: 1,
        to: 7,
        days: [],
        selectedShift: "morning",
        showAll: false,
        editingDay: null,
        query: "",
    };
    const $ = (selector) => root.querySelector(selector);
    const dayCards = $("#day-cards");
    const scheduleRows = $("#schedule-rows");
    const searchInput = $("#schedule-search");
    const feedback = $("#schedule-feedback");
    const assignmentFeedback = $("#assignment-feedback");
    const saveStatus = $("#save-status");
    const periodInputs = Array.from(
        root.querySelectorAll('input[name="schedule-period"]'),
    );
    const storageKey = root.dataset.storageKey;

    function setFeedback(element, message, kind) {
        element.textContent = message;
        element.dataset.kind = kind || "info";
    }

    function validDay(value) {
        return Number.isInteger(value) && value >= 1 && value <= 31;
    }

    function loadState() {
        try {
            const saved = window.localStorage.getItem(storageKey);
            if (!saved) return;
            const parsed = JSON.parse(saved);
            if (
                !parsed ||
                parsed.version !== 1 ||
                !allowedPeriods.includes(parsed.period)
            ) {
                throw new Error("Stored schedule has an unsupported format.");
            }
            const from = Number(parsed.from);
            const to = Number(parsed.to);
            if (
                !validDay(from) ||
                !validDay(to) ||
                from > to ||
                !Array.isArray(parsed.days)
            ) {
                throw new Error(
                    "Stored schedule contains an invalid day range.",
                );
            }
            const seen = new Set();
            const days = [];
            parsed.days.forEach((item) => {
                const day = Number(item && item.day);
                const shift = item && item.shift;
                if (
                    !validDay(day) ||
                    seen.has(day) ||
                    !(
                        shift === null ||
                        Object.prototype.hasOwnProperty.call(shiftTypes, shift)
                    )
                )
                    return;
                seen.add(day);
                days.push({ day, shift });
            });
            days.sort((a, b) => a.day - b.day);
            state.period = parsed.period;
            state.from = from;
            state.to = to;
            state.days = days;
            setFeedback(
                feedback,
                "Your saved browser schedule has been loaded.",
                "success",
            );
        } catch (error) {
            setFeedback(
                feedback,
                "Could not load the saved browser schedule: " + error.message,
                "error",
            );
        }
    }

    function persistState(message) {
        try {
            window.localStorage.setItem(
                storageKey,
                JSON.stringify({
                    version: 1,
                    period: state.period,
                    from: state.from,
                    to: state.to,
                    days: state.days,
                }),
            );
            saveStatus.textContent =
                message ||
                "Changes saved in this browser. They are not saved to the hospital database.";
            saveStatus.dataset.kind = "success";
            return true;
        } catch (error) {
            saveStatus.textContent =
                "Could not save in this browser: " + error.message;
            saveStatus.dataset.kind = "error";
            return false;
        }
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
            if (low > high) return false;
            return day.day >= low && day.day <= high;
        }
        const exact = query.match(/^\s*(?:day\s*)?(\d+)\s*$/i);
        if (exact) return day.day === Number(exact[1]);
        return ("day " + day.day).includes(query);
    }

    function renderSummary() {
        const working = state.days.filter(
            (day) => day.shift && day.shift !== "dayoff",
        ).length;
        const dayOff = state.days.filter(
            (day) => day.shift === "dayoff",
        ).length;
        const unassigned = state.days.filter((day) => !day.shift).length;
        $("#working-count").textContent = String(working);
        $("#dayoff-count").textContent = String(dayOff);
        $("#unassigned-count").textContent = String(unassigned);
    }

    function renderDayCards() {
        dayCards.replaceChildren();
        const visibleDays = state.days.filter(dayMatches);
        if (visibleDays.length === 0) {
            const empty = document.createElement("div");
            empty.className = "cp-empty";
            empty.textContent = state.days.length
                ? "No generated days match your search."
                : "Generate days to start assigning shifts.";
            dayCards.appendChild(empty);
            return;
        }

        visibleDays.forEach((day) => {
            const shift = day.shift ? shiftTypes[day.shift] : null;
            const button = document.createElement("button");
            button.type = "button";
            button.className =
                "cp-day-card" +
                (shift ? " cp-day-card--assigned" : "") +
                (day.shift === "dayoff" ? " cp-day-card--off" : "");
            button.dataset.day = String(day.day);
            button.setAttribute(
                "aria-label",
                "Day " +
                    day.day +
                    ": " +
                    (shift ? shift.label + ", " + shift.time : "None"),
            );

            const number = document.createElement("span");
            number.className = "cp-day-card__number";
            number.textContent = "Day " + day.day;
            button.appendChild(number);

            const icon = document.createElement("span");
            icon.className = "cp-day-card__icon";
            icon.textContent = shift ? shift.icon : "—";
            button.appendChild(icon);

            const label = document.createElement("span");
            label.className = "cp-day-card__shift";
            label.textContent = shift ? shift.label : "None";
            button.appendChild(label);

            const time = document.createElement("span");
            time.className = "cp-day-card__time";
            time.textContent = shift ? shift.time : "Not assigned";
            button.appendChild(time);

            if (shift) {
                const check = document.createElement("span");
                check.className = "cp-day-card__check";
                check.setAttribute("aria-hidden", "true");
                check.textContent = "●";
                button.appendChild(check);
            }
            dayCards.appendChild(button);
        });
    }

    function makeCell(text, className) {
        const cell = document.createElement("td");
        if (className) cell.className = className;
        cell.textContent = text;
        return cell;
    }

    function makeButton(text, className, action, dayNumber) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "cp-button " + className;
        button.dataset.action = action;
        button.dataset.day = String(dayNumber);
        button.textContent = text;
        return button;
    }

    function renderList() {
        scheduleRows.replaceChildren();
        const filtered = state.days.filter(dayMatches);
        const visible = state.showAll ? filtered : filtered.slice(0, 5);
        $("#visible-count").textContent =
            filtered.length + (filtered.length === 1 ? " Day" : " Days");
        $("#list-caption").textContent = filtered.length
            ? state.showAll
                ? "Showing all " + filtered.length + " matching days."
                : "Showing the first " +
                  visible.length +
                  " of " +
                  filtered.length +
                  " matching days."
            : state.days.length
              ? "No days match your search."
              : "Generate days to see your schedule.";
        $("#show-all").setAttribute("aria-pressed", String(state.showAll));
        $("#show-first-five").setAttribute(
            "aria-pressed",
            String(!state.showAll),
        );
        $("#show-all").classList.toggle("cp-button--primary", state.showAll);
        $("#show-first-five").classList.toggle(
            "cp-button--primary",
            !state.showAll,
        );

        if (!visible.length) {
            const row = document.createElement("tr");
            const cell = document.createElement("td");
            cell.colSpan = 5;
            cell.className = "cp-empty";
            cell.textContent = state.days.length
                ? "No schedule days match the search."
                : "No schedule days generated yet.";
            row.appendChild(cell);
            scheduleRows.appendChild(row);
            return;
        }

        visible.forEach((day) => {
            const row = document.createElement("tr");
            const shift = day.shift ? shiftTypes[day.shift] : null;
            row.appendChild(makeCell("Day " + day.day));

            const shiftCell = document.createElement("td");
            if (state.editingDay === day.day) {
                const select = document.createElement("select");
                select.className = "cp-row-editor";
                select.setAttribute(
                    "aria-label",
                    "Edit shift for Day " + day.day,
                );
                const noneOption = document.createElement("option");
                noneOption.value = "";
                noneOption.textContent = "None";
                select.appendChild(noneOption);
                Object.keys(shiftTypes).forEach((key) => {
                    const option = document.createElement("option");
                    option.value = key;
                    option.textContent = shiftTypes[key].label;
                    select.appendChild(option);
                });
                select.value = day.shift || "";
                shiftCell.appendChild(select);
            } else if (shift) {
                const pill = document.createElement("span");
                pill.className =
                    "cp-shift-pill" +
                    (day.shift === "dayoff" ? " cp-shift-pill--off" : "");
                pill.textContent = shift.icon + " " + shift.label;
                shiftCell.appendChild(pill);
            } else {
                shiftCell.textContent = "None";
            }
            row.appendChild(shiftCell);

            const timeCell = makeCell(shift ? shift.time : "—");
            row.appendChild(timeCell);

            const statusCell = document.createElement("td");
            const status = document.createElement("span");
            status.className =
                "cp-status-pill" +
                (day.shift === "dayoff"
                    ? " cp-status-pill--off"
                    : !shift
                      ? " cp-status-pill--none"
                      : "");
            status.textContent =
                day.shift === "dayoff"
                    ? "Day Off"
                    : shift
                      ? "Working"
                      : "Unassigned";
            statusCell.appendChild(status);
            row.appendChild(statusCell);

            const actionCell = document.createElement("td");
            const actions = document.createElement("div");
            actions.className = "cp-row-actions";
            if (state.editingDay === day.day) {
                actions.appendChild(
                    makeButton(
                        "Save",
                        "cp-button--primary",
                        "save-edit",
                        day.day,
                    ),
                );
                actions.appendChild(
                    makeButton(
                        "Cancel",
                        "cp-button--quiet",
                        "cancel-edit",
                        day.day,
                    ),
                );
            } else if (shift) {
                actions.appendChild(
                    makeButton("Edit", "cp-button--quiet", "edit", day.day),
                );
            }
            actions.appendChild(
                makeButton("Delete", "cp-button--danger", "delete", day.day),
            );
            actionCell.appendChild(actions);
            row.appendChild(actionCell);
            scheduleRows.appendChild(row);
        });
    }

    function render() {
        renderSummary();
        renderDayCards();
        renderList();
        root.querySelectorAll("[data-shift]").forEach((button) => {
            button.setAttribute(
                "aria-pressed",
                String(button.dataset.shift === state.selectedShift),
            );
        });
        periodInputs.forEach((input) => {
            input.checked = input.value === state.period;
        });
        $("#from-day").value = String(state.from);
        $("#to-day").value = String(state.to);
    }

    function generateDays() {
        const from = Number($("#from-day").value);
        const to = Number($("#to-day").value);
        const period =
            periodInputs.find((input) => input.checked)?.value || state.period;
        const span = to - from + 1;
        const maxSpan = period === "custom" ? 31 : Number(period);
        if (!validDay(from) || !validDay(to) || from > to) {
            setFeedback(
                feedback,
                "Enter a valid range from Day 1 to Day 31, with From Day no greater than To Day.",
                "error",
            );
            return;
        }
        if (span > maxSpan) {
            setFeedback(
                feedback,
                "The selected range contains " +
                    span +
                    " days, which exceeds the " +
                    maxSpan +
                    "-day period.",
                "error",
            );
            return;
        }

        const existing = new Map(state.days.map((day) => [day.day, day.shift]));
        state.period = period;
        state.from = from;
        state.to = to;
        state.days = [];
        for (let day = from; day <= to; day += 1) {
            state.days.push({
                day,
                shift: existing.has(day) ? existing.get(day) : null,
            });
        }
        state.editingDay = null;
        render();
        persistState(
            "Generated days saved in this browser. They are not saved to the hospital database.",
        );
        setFeedback(
            feedback,
            state.days.length +
                " schedule " +
                (state.days.length === 1 ? "day" : "days") +
                " generated successfully.",
            "success",
        );
    }

    function updateShift(dayNumber, shift) {
        const day = state.days.find((item) => item.day === dayNumber);
        if (!day) return;
        day.shift = shift;
        state.editingDay = null;
        render();
        persistState();
    }

    function initialize() {
        loadState();
        render();

        periodInputs.forEach((input) => {
            input.addEventListener("change", () => {
                if (!input.checked) return;
                state.period = input.value;
                const maxSpan =
                    input.value === "custom" ? 31 : Number(input.value);
                state.to = Math.min(31, state.from + maxSpan - 1);
                $("#to-day").value = String(state.to);
            });
        });

        $("#generate-days").addEventListener("click", generateDays);
        root.querySelectorAll("[data-shift]").forEach((button) => {
            button.addEventListener("click", () => {
                state.selectedShift = button.dataset.shift;
                root.querySelectorAll("[data-shift]").forEach((item) =>
                    item.setAttribute("aria-pressed", String(item === button)),
                );
                setFeedback(
                    assignmentFeedback,
                    shiftTypes[state.selectedShift].label +
                        " selected. Click each day you want to assign.",
                    "info",
                );
            });
        });

        dayCards.addEventListener("click", (event) => {
            const button = event.target.closest("button[data-day]");
            if (!button || !dayCards.contains(button)) return;
            const day = state.days.find(
                (item) => item.day === Number(button.dataset.day),
            );
            if (!day) return;
            const chosen = state.selectedShift;
            const next = day.shift === chosen ? null : chosen;
            updateShift(day.day, next);
            setFeedback(
                assignmentFeedback,
                next
                    ? "Day " +
                          day.day +
                          " assigned to " +
                          shiftTypes[next].label +
                          ". Click it again with that shift selected to clear it."
                    : "Day " + day.day + " is now unassigned.",
                "success",
            );
        });

        scheduleRows.addEventListener("click", (event) => {
            const button = event.target.closest("button[data-action]");
            if (!button || !scheduleRows.contains(button)) return;
            const dayNumber = Number(button.dataset.day);
            const day = state.days.find((item) => item.day === dayNumber);
            if (!day) return;

            if (button.dataset.action === "edit") {
                state.editingDay = dayNumber;
                renderList();
            } else if (button.dataset.action === "cancel-edit") {
                state.editingDay = null;
                renderList();
            } else if (button.dataset.action === "save-edit") {
                const select = scheduleRows.querySelector(
                    'select[aria-label="Edit shift for Day ' + dayNumber + '"]',
                );
                const shift = select && select.value ? select.value : null;
                if (
                    shift !== null &&
                    !Object.prototype.hasOwnProperty.call(shiftTypes, shift)
                )
                    return;
                updateShift(dayNumber, shift);
                setFeedback(
                    assignmentFeedback,
                    "Day " + dayNumber + " updated.",
                    "success",
                );
            } else if (button.dataset.action === "delete") {
                updateShift(dayNumber, null);
                setFeedback(
                    assignmentFeedback,
                    "Day " +
                        dayNumber +
                        " assignment deleted. The day remains in the schedule as None.",
                    "success",
                );
            }
        });

        searchInput.addEventListener("input", () => {
            state.query = searchInput.value;
            renderDayCards();
            renderList();
        });
        $("#reset-search").addEventListener("click", () => {
            searchInput.value = "";
            state.query = "";
            renderDayCards();
            renderList();
        });
        $("#show-first-five").addEventListener("click", () => {
            state.showAll = false;
            renderList();
        });
        $("#show-all").addEventListener("click", () => {
            state.showAll = true;
            renderList();
        });
        $("#save-schedule").addEventListener("click", () => {
            if (
                persistState(
                    "Schedule saved in this browser only. It is not saved to the hospital database.",
                )
            ) {
                setFeedback(
                    feedback,
                    "Schedule saved in this browser.",
                    "success",
                );
            }
        });
        $("#reset-schedule").addEventListener("click", () => {
            if (
                !window.confirm(
                    "Reset all assignments and generate 7 unassigned days?",
                )
            )
                return;
            state.period = "7";
            state.from = 1;
            state.to = 7;
            state.days = Array.from({ length: 7 }, (_, index) => ({
                day: index + 1,
                shift: null,
            }));
            state.selectedShift = "morning";
            state.showAll = false;
            state.editingDay = null;
            state.query = "";
            searchInput.value = "";
            render();
            persistState(
                "Schedule reset and saved in this browser. It is not saved to the hospital database.",
            );
            setFeedback(
                feedback,
                "Schedule reset to 7 unassigned days.",
                "success",
            );
            setFeedback(
                assignmentFeedback,
                "Choose a shift, then click a day card to assign it.",
                "info",
            );
        });
    }

    initialize();
})();

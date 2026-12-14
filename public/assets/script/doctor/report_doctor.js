document.addEventListener("DOMContentLoaded", () => {
    const monthSelect = document.querySelector("[data-month-select]");
    const monthForm = document.getElementById("reportMonthForm");

    monthSelect?.addEventListener("change", () => {
        monthForm?.submit();
    });
});

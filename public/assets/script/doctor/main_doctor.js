document.addEventListener("DOMContentLoaded", () => {
    const canvas = document.getElementById("weeklyConsultationChart");
    if (!canvas || typeof Chart === "undefined") return;

    let labels = [];
    let values = [];

    try {
        labels = JSON.parse(canvas.dataset.labels || "[]");
        values = JSON.parse(canvas.dataset.values || "[]");
    } catch (error) {
        console.error("Failed to parse weekly consultation chart data:", error);
        return;
    }

    new Chart(canvas.getContext("2d"), {
        type: "bar",
        data: {
            labels,
            datasets: [
                {
                    label: "Consultations",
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
            plugins: {
                legend: { display: false },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, color: "#6b7280" },
                    grid: { color: "#f3f4f6" },
                },
                x: {
                    ticks: { color: "#6b7280" },
                    grid: { display: false },
                },
            },
        },
    });
});

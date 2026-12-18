
// ==========================================
// MOBILE SIDEBAR
// ==========================================

const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
const sidebarBackdrop = document.getElementById("sidebarBackdrop");

if (menuToggle && sidebar) {

    function openSidebar() {
        sidebar.classList.add("open");

        if (sidebarBackdrop) {
            sidebarBackdrop.classList.add("active");
        }

        document.body.classList.add("sidebar-open");

        menuToggle.setAttribute("aria-expanded", "true");
    }

    function closeSidebar() {
        sidebar.classList.remove("open");

        if (sidebarBackdrop) {
            sidebarBackdrop.classList.remove("active");
        }

        document.body.classList.remove("sidebar-open");

        menuToggle.setAttribute("aria-expanded", "false");
    }

    // Toggle sidebar
    menuToggle.addEventListener("click", () => {

        if (sidebar.classList.contains("open")) {
            closeSidebar();
        } else {
            openSidebar();
        }

    });

    // Close sidebar when backdrop is clicked
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener("click", closeSidebar);
    }

    // Close sidebar after clicking navigation links
    sidebar.querySelectorAll(".nav-link[href]").forEach(link => {

        link.addEventListener("click", () => {
            closeSidebar();
        });

    });

    // Close sidebar using Escape key
    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {
            closeSidebar();
        }

    });

    // Close sidebar when returning to desktop size
    window.addEventListener("resize", () => {

        if (window.innerWidth > 900) {
            closeSidebar();
        }

    });

}


// ==========================================
// RECRUITMENT ANALYTICS CHART
// ==========================================

const chartCanvas = document.getElementById("applicationChart");

if (chartCanvas && typeof Chart !== "undefined") {

    const stats = window.recruitmentStats || {};

    const labels = [
        "Pending",
        "Under Review",
        "Shortlisted",
        "Rejected",
        "Hired"
    ];

    const values = labels.map(status => Number(stats[status] || 0));

    new Chart(chartCanvas, {

        type: "doughnut",

        data: {

            labels: labels,

            datasets: [{

                data: values,

                backgroundColor: [
                    "#e8bd63",
                    "#83b7f2",
                    "#38b879",
                    "#ef6868",
                    "#b99bea"
                ],

                borderColor: "#191f1b",
                borderWidth: 4,
                hoverOffset: 8

            }]

        },

        options: {

            responsive: true,
            maintainAspectRatio: false,
            cutout: "68%",

            plugins: {

                legend: {

                    position: "bottom",

                    labels: {
                        color: "#929c95",
                        padding: 18,
                        usePointStyle: true,
                        pointStyle: "circle",

                        font: {
                            family: "Inter",
                            size: 10
                        }
                    }

                },

                tooltip: {

                    backgroundColor: "#222923",
                    titleColor: "#ffffff",
                    bodyColor: "#ffffff",
                    padding: 12,
                    cornerRadius: 8

                }

            }

        }

    });

}

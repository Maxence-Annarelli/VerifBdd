document.addEventListener("DOMContentLoaded", () => {
    
    const renderCharts = () => {
        /* ── 1. GRAPHIQUE DES ANOMALIES (BARRES) ── */
        const canvasAnomalies = document.getElementById("anomaliesChart");
        if (window.STATS_DATA && canvasAnomalies) {
            
            let existingChart = Chart.getChart(canvasAnomalies);
            if (existingChart) {
                existingChart.destroy();
            }

            const chartAnomalies = new Chart(canvasAnomalies, {
                type: "bar",
                data: {
                    labels: window.STATS_DATA.labels,
                    datasets: [
                        { label: "Critique", data: window.STATS_DATA.n2, backgroundColor: "#ef4444", borderRadius: 4 },
                        { label: "Alerte", data: window.STATS_DATA.n1, backgroundColor: "#f59e0b", borderRadius: 4 }
                    ]
                },
                options: {
                    indexAxis: "y",
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { 
                            stacked: true, 
                            grid: { color: "#e5e7eb" }, 
                            ticks: { 
                                stepSize: 1,
                                font: { family: 'Outfit', size: 12 }
                            } 
                        },
                        y: { 
                            stacked: true, 
                            ticks: { 
                                font: { 
                                    family: 'Outfit', 
                                    size: 13,        
                                    weight: '600'  
                                } 
                            },
                            afterFit: scale => scale.width = Math.max(scale.width, 200) 
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: "#1C2B3A",
                            padding: 10,
                            titleFont: { family: 'Outfit', size: 13, weight: '600' },
                            bodyFont: { family: 'Outfit', size: 12 },  
                            callbacks: {
                                label: ctx => ` ${ctx.dataset.label} : ${ctx.parsed.x} occurrence(s)`
                            }
                        }
                    }
                }
            });

            document.querySelectorAll(".stats-filter-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.querySelectorAll(".stats-filter-btn").forEach(b => b.classList.remove("stats-filter-btn--active"));
                    btn.classList.add("stats-filter-btn--active");
                    chartAnomalies.data.datasets[1].hidden = (btn.dataset.filter !== "all");
                    chartAnomalies.update();
                });
            });
        }

        /* ── 2. GRAPHIQUE DE SANTÉ (JAUGE) ── */
        const canvasHealth = document.getElementById("healthChart");
        if (canvasHealth && typeof window.HEALTH_SCORE !== 'undefined') {
            
            let existingHealthChart = Chart.getChart(canvasHealth);
            if (existingHealthChart) {
                existingHealthChart.destroy();
            }

            new Chart(canvasHealth, {
                type: "doughnut",
                data: {
                    datasets: [{
                        data: [window.HEALTH_SCORE, 100 - window.HEALTH_SCORE],
                        backgroundColor: ["#10B981", "#F1F5F9"],
                        borderWidth: 0,
                        circumference: 180,
                        rotation: 270,
                        cutout: "82%",
                        borderRadius: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: {
                            top: 10,
                            bottom: 0,
                            left: 10,
                            right: 10
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });
        }
    };

    if (document.fonts) {
        document.fonts.load('600 13px Outfit').then(() => {
            renderCharts();
        });
    } else {
        renderCharts();
    }
});
/*
 * Dashboard admin: grafik tren laporan bencana + peta sebaran.
 * Data dari window.DASHBOARD (lihat resources/views/backend/dashboard.blade.php).
 */
(function () {
    "use strict";

    const data = window.DASHBOARD;
    const INK_MUTED = "#64748b";
    const GRID = "#eef2f6";
    const SERIES = "#0284c7"; // satu seri -> satu warna, tanpa legenda (judul kartu yang menamai)

    /* ---------------- Grafik batang: laporan per hari ---------------- */
    const canvas = document.getElementById("chart-tren");
    if (canvas && window.Chart) {
        Chart.defaults.font.family = "Inter, system-ui, sans-serif";
        Chart.defaults.color = INK_MUTED;

        new Chart(canvas, {
            type: "bar",
            data: {
                labels: data.tren.map((d) => d.tanggal),
                datasets: [
                    {
                        label: "Laporan",
                        data: data.tren.map((d) => d.total),
                        backgroundColor: SERIES,
                        hoverBackgroundColor: "#075985",
                        borderRadius: { topLeft: 4, topRight: 4 },
                        borderSkipped: "bottom",
                        maxBarThickness: 18,
                        categoryPercentage: 0.8,
                        barPercentage: 0.9,
                    },
                ],
            },
            options: {
                maintainAspectRatio: false,
                animation: { duration: 400 },
                interaction: { mode: "index", intersect: false }, // hover di kolom mana pun
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: "#0f172a",
                        padding: 10,
                        displayColors: false,
                        callbacks: {
                            title: (items) => `Tanggal ${items[0].label}`,
                            label: (item) => `${item.parsed.y} laporan`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: "#cbd5e1" },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10, font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: GRID },
                        border: { display: false },
                        ticks: { precision: 0, font: { size: 11 } },
                    },
                },
            },
        });
    }

    /* ---------------- Peta sebaran laporan ---------------- */
    const mapEl = document.getElementById("db-map");
    if (mapEl && window.L) {
        const map = L.map(mapEl, { scrollWheelZoom: false }).setView(data.center, 9);
        L.tileLayer("https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}", {
            maxZoom: 20,
            subdomains: ["mt0", "mt1", "mt2", "mt3"],
            attribution: "&copy; Google",
        }).addTo(map);

        const esc = (s) => {
            const d = document.createElement("div");
            d.textContent = s ?? "";
            return d.innerHTML;
        };

        data.peta.forEach((p) => {
            L.circleMarker([p.lat, p.lng], {
                radius: 7,
                weight: 3,
                color: p.status_warna, // cincin = status
                fillColor: p.warna, // isi = jenis bencana
                fillOpacity: 1,
            })
                .addTo(map)
                .bindTooltip(`<b>${esc(p.jenis)}</b> · ${esc(p.lokasi)}<br>${esc(p.waktu)} · ${esc(p.status)}`)
                .on("click", () => (window.location = p.url));
        });

        if (data.peta.length) {
            map.fitBounds(L.latLngBounds(data.peta.map((p) => [p.lat, p.lng])), { padding: [40, 40], maxZoom: 13 });
        }
    }
})();

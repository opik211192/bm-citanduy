// Panel detail kanan: menampilkan halaman cetak (print) data dalam iframe.
// Dibuka lewat tombol "Detail" di popup (data-action="detail").

export function initDetailPanel(config) {
    const panel = document.getElementById("detail-panel");
    const frame = document.getElementById("detail-frame");
    const title = document.getElementById("detail-title");
    const subtitle = document.getElementById("detail-subtitle");
    const openTab = document.getElementById("detail-open-tab");
    const loading = document.getElementById("detail-loading");

    const LABELS = { aset: "Data Infrastruktur", airbaku: "Air Baku", bencana: "Laporan Bencana" };

    function open(type, id, name) {
        const base = config.print[type];
        if (!base) return;
        const url = `${base}/${encodeURIComponent(id)}`;
        title.textContent = name || "Detail";
        subtitle.textContent = LABELS[type] ?? "";
        openTab.href = url;
        loading.hidden = false;
        frame.src = url;
        document.body.classList.add("detail-open");
    }

    function close() {
        document.body.classList.remove("detail-open");
        setTimeout(() => (frame.src = "about:blank"), 250);
    }

    frame.addEventListener("load", () => (loading.hidden = true));
    document.getElementById("detail-close").addEventListener("click", close);
    document.addEventListener("keydown", (e) => e.key === "Escape" && close());

    // tombol "Detail" di dalam popup Leaflet
    document.getElementById("map").addEventListener("click", (e) => {
        const btn = e.target.closest('[data-action="detail"]');
        if (btn) open(btn.dataset.type, btn.dataset.id, btn.dataset.title);
    });
}

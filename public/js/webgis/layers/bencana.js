// Layer Laporan Bencana (hanya yang sudah TERVERIFIKASI admin).
// Data diambil per rentang tanggal, dikelompokkan per jenis bencana.
// Checkbox jenis di panel -> tampil/sembunyi; ubah tanggal -> data dimuat ulang.
import { map } from "../core/map.js";
import { dotMarker } from "../core/markers.js";
import { popupCard, POPUP_OPTIONS, routeAction } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { fetchJSON, toast, withLoading } from "../core/utils.js";

export function initBencanaLayer(config) {
    const cfg = config.bencana;
    const dariEl = document.getElementById("bencana-dari");
    const sampaiEl = document.getElementById("bencana-sampai");

    let groups = {}; // jenis -> L.LayerGroup
    let loading = null; // Promise data rentang tanggal saat ini
    const visible = new Set(); // jenis yang dicentang

    function popup(item) {
        const ket = item.keterangan && item.keterangan.length > 160 ? item.keterangan.slice(0, 160) + "…" : item.keterangan;
        return popupCard({
            image: item.foto,
            color: item.warna,
            title: item.jenis_bencana,
            subtitle: item.lokasi,
            rows: [
                ["Waktu kejadian", item.waktu_kejadian],
                ["Koordinat", `${item.lat.toFixed(6)}, ${item.lng.toFixed(6)}`],
                ["Keterangan", ket],
                ["Pelapor", item.pelapor],
                ["Kode", item.kode],
            ],
            actions: [
                { label: "Detail", icon: "info", action: "detail", type: "bencana", id: item.id },
                routeAction(item.lat, item.lng),
            ],
        });
    }

    async function load() {
        const url = new URL(cfg.url);
        if (dariEl.value) url.searchParams.set("dari", dariEl.value);
        if (sampaiEl.value) url.searchParams.set("sampai", sampaiEl.value);
        const data = await withLoading(fetchJSON(url));

        // bersihkan layer lama
        Object.values(groups).forEach((g) => {
            map.removeLayer(g);
            removeSearchableGroup(g);
        });
        groups = {};

        data.forEach((item) => {
            const group = (groups[item.jenis_bencana] ??= L.layerGroup());
            const m = dotMarker([item.lat, item.lng], item.warna, { radius: 7 });
            m.bindPopup(popup(item), POPUP_OPTIONS);
            m.bindTooltip(`${item.jenis_bencana} · ${item.lokasi}`, { direction: "top", offset: [0, -8], className: "gis-tip" });
            m._search = { name: `${item.jenis_bencana} · ${item.lokasi}`, subtitle: `Bencana ${item.waktu_kejadian}`, color: item.warna, extra: item.kode };
            m.addTo(group);
        });

        updateCounts(data);
        visible.forEach(show);
    }

    function updateCounts(data) {
        const per = {};
        data.forEach((d) => (per[d.jenis_bencana] = (per[d.jenis_bencana] ?? 0) + 1));
        document.querySelectorAll('[data-count-key^="bencana:"]').forEach((el) => {
            el.textContent = per[el.dataset.countKey.slice(8)] ?? 0;
        });
        const total = document.querySelector('[data-count-key="bencana-total"]');
        if (total) total.textContent = data.length;
    }

    function show(jenis) {
        const g = groups[jenis];
        if (!g) return;
        g.addTo(map);
        g.eachLayer((m) => addSearchable(m, m._search));
    }

    function reload() {
        loading = load().catch((err) => {
            console.error(err);
            toast("Gagal memuat laporan bencana", "error");
        });
        return loading;
    }

    registerLayerGroup("bencana", {
        async setVisible(jenis, isVisible) {
            if (!isVisible) {
                visible.delete(jenis);
                if (groups[jenis]) {
                    map.removeLayer(groups[jenis]);
                    removeSearchableGroup(groups[jenis]);
                }
                return;
            }
            visible.add(jenis);
            await (loading ?? reload());
            show(jenis);
        },
    });

    /* ---------- filter tanggal ---------- */
    const presets = document.querySelectorAll("#layer-panel [data-preset]");

    function setPreset(btn) {
        presets.forEach((b) => b.classList.toggle("is-active", b === btn));
        const today = new Date();
        const iso = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        sampaiEl.value = iso(today);
        if (btn.dataset.preset === "all") {
            dariEl.value = "";
        } else {
            const d = new Date(today);
            d.setDate(d.getDate() - Number(btn.dataset.preset));
            dariEl.value = iso(d);
        }
        reload();
    }

    presets.forEach((btn) => btn.addEventListener("click", () => setPreset(btn)));
    [dariEl, sampaiEl].forEach((el) =>
        el.addEventListener("change", () => {
            presets.forEach((b) => b.classList.remove("is-active"));
            reload();
        }),
    );

    // muat jumlah per jenis sejak awal (titik baru tampil setelah dicentang)
    reload();
}

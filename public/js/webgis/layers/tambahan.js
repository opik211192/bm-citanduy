// Layer GeoJSON tambahan (data Mini GIS Citanduy): Administrasi, Hidrologi,
// Pengendali Banjir & Sedimen, Sumber Air, WS Citanduy, dst.
//
// Semua layer di sini bersifat umum: pengaturannya (file, tipe, warna, judul,
// atribut popup) diambil dari config/webgis.php -> 'layer_tambahan'.
// Menambah layer baru cukup di config, tanpa mengubah file ini.
import { map } from "../core/map.js";
import { dotMarker } from "../core/markers.js";
import { popupCard, POPUP_OPTIONS, routeAction } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { fetchJSON, isBlank, withLoading } from "../core/utils.js";

const angka = (v) => (typeof v === "number" ? v.toLocaleString("id-ID", { maximumFractionDigits: 2 }) : v);

function nilaiAtribut(cfg, p, kunci) {
    const v = p[kunci];
    if (isBlank(v)) return null;
    const satuan = cfg.satuan?.[kunci];
    return satuan ? `${angka(v)} ${satuan}` : angka(v);
}

function judulFitur(cfg, p) {
    if (cfg.judul_tetap) return cfg.judul_tetap;
    const j = p[cfg.judul];
    return j ? `${cfg.awalan_judul ?? ""}${j}` : cfg.label;
}

function subFitur(cfg, p) {
    return cfg.sub_tetap ?? (cfg.sub ? p[cfg.sub] : null) ?? cfg.label;
}

function popup(cfg, feature, layer) {
    const p = feature.properties || {};
    const baris = Object.entries(cfg.atribut || {}).map(([k, label]) => [label, nilaiAtribut(cfg, p, k)]);
    const aksi = [];
    if (layer.getLatLng) {
        const ll = layer.getLatLng();
        baris.push(["Koordinat", `${ll.lat.toFixed(6)}, ${ll.lng.toFixed(6)}`]);
        aksi.push(routeAction(ll.lat.toFixed(6), ll.lng.toFixed(6)));
    }
    return popupCard({ color: cfg.warna, title: judulFitur(cfg, p), subtitle: subFitur(cfg, p), rows: baris, actions: aksi });
}

function buat(cfg, data) {
    const interaktif = cfg.interaktif !== false;
    const umum = {
        interactive: interaktif, // false: tanpa popup & klik tembus ke layer di bawahnya
        onEachFeature: (feature, layer) => {
            if (!interaktif) return;
            layer.bindPopup(() => popup(cfg, feature, layer), POPUP_OPTIONS);
            const p = feature.properties || {};
            layer._search = { name: judulFitur(cfg, p), subtitle: cfg.label, color: cfg.warna };
        },
    };

    if (cfg.tipe === "titik") {
        return L.geoJSON(data, {
            ...umum,
            pointToLayer: (_f, latlng) => dotMarker(latlng, cfg.warna, { radius: 5.5 }),
        });
    }

    if (cfg.tipe === "garis") {
        return L.geoJSON(data, {
            ...umum,
            pane: "pane-jaringan",
            style: { color: cfg.warna, weight: cfg.tebal ?? 2.5, opacity: 0.95, lineCap: "round" },
        });
    }

    // area
    return L.geoJSON(data, {
        ...umum,
        pane: "pane-area",
        style: {
            color: cfg.warna,
            weight: cfg.tebal ?? 1.5,
            dashArray: cfg.garis_putus ? "6 4" : null,
            fillColor: cfg.warna,
            fillOpacity: cfg.isi ?? 0.15,
        },
    });
}

export function initTambahanLayer(config) {
    const daftar = config.tambahan || {};
    const cache = {}; // key -> L.GeoJSON

    registerLayerGroup("tambahan", {
        async setVisible(key, visible) {
            const cfg = daftar[key];
            if (!cfg) return;

            if (!visible) {
                if (cache[key]) {
                    map.removeLayer(cache[key]);
                    removeSearchableGroup(cache[key]);
                }
                return;
            }

            const pertama = !cache[key];
            if (pertama) cache[key] = buat(cfg, await withLoading(fetchJSON(cfg.file)));

            cache[key].addTo(map);
            cache[key].eachLayer((l) => l._search?.name && addSearchable(l, l._search));

            // area/garis: saat pertama kali dinyalakan, arahkan peta ke cakupannya
            if (pertama && cfg.tipe !== "titik" && cfg.zoom_ke !== false) {
                const b = cache[key].getBounds();
                if (b.isValid()) map.fitBounds(b, { padding: [40, 40], maxZoom: 13 });
            }
        },
    });
}

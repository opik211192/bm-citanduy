// Inisialisasi peta Leaflet: pane (urutan tumpukan layer), basemap, skala.
import { BASEMAPS } from "./basemaps.js";

export let map = null;
let activeBasemap = null;
let activeBasemapKey = null;

export function createMap(config) {
    map = L.map("map", {
        zoomControl: false,
        attributionControl: true,
        preferCanvas: false,
    }).setView(config.center, config.zoom);

    // Urutan tumpukan: area (bawah) -> DAS -> sungai -> jaringan -> titik (atas)
    const panes = {
        "pane-area": 400,
        "pane-das": 410,
        "pane-sungai": 450,
        "pane-jaringan": 500,
        "pane-titik": 620,
    };
    Object.entries(panes).forEach(([name, z]) => {
        map.createPane(name).style.zIndex = z;
    });

    map.attributionControl.setPrefix(false);
    L.control.scale({ position: "bottomleft", imperial: false, maxWidth: 140 }).addTo(map);

    setBasemap(config.defaultBasemap);

    // ukuran peta berubah saat panel kiri/kanan dibuka-tutup
    new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(map.getContainer());
    return map;
}

export function setBasemap(key) {
    const def = BASEMAPS[key] ?? BASEMAPS["google-satellite"];
    if (activeBasemap) map.removeLayer(activeBasemap);
    activeBasemap = L.tileLayer(def.url, def.options).addTo(map);
    activeBasemapKey = key;
    document.dispatchEvent(new CustomEvent("webgis:basemap", { detail: key }));
}

export function getBasemapKey() {
    return activeBasemapKey;
}

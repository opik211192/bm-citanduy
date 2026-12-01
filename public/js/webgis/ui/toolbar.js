// Toolbar kanan: zoom, kembali ke tampilan awal, lokasi saya, pilih basemap.
import { BASEMAPS, thumbnailUrl } from "../core/basemaps.js";
import { getBasemapKey, map, setBasemap } from "../core/map.js";
import { pulseMarker } from "../core/markers.js";
import { toast } from "../core/utils.js";

export function initToolbar(config) {
    const $ = (id) => document.getElementById(id);

    $("tool-zoom-in").addEventListener("click", () => map.zoomIn());
    $("tool-zoom-out").addEventListener("click", () => map.zoomOut());
    $("tool-home").addEventListener("click", () => map.flyTo(config.center, config.zoom, { duration: 0.8 }));

    initLocate($("tool-locate"));
    initBasemapPicker($("tool-basemap"), $("basemap-picker"), config.center);
}

function initLocate(btn) {
    let marker = null;
    let circle = null;
    let active = false;

    const clear = () => {
        if (marker) map.removeLayer(marker);
        if (circle) map.removeLayer(circle);
        marker = circle = null;
    };

    btn.addEventListener("click", () => {
        if (active) {
            clear();
            active = false;
            btn.classList.remove("is-active");
            return;
        }
        active = true;
        btn.classList.add("is-active");
        map.locate({ setView: true, maxZoom: 16, enableHighAccuracy: true });
    });

    map.on("locationfound", (e) => {
        if (!active) return;
        clear();
        circle = L.circle(e.latlng, {
            radius: e.accuracy,
            color: "#0ea5e9",
            weight: 1,
            fillColor: "#0ea5e9",
            fillOpacity: 0.1,
            interactive: false,
        }).addTo(map);
        marker = pulseMarker(e.latlng, "accent")
            .addTo(map)
            .bindTooltip("Lokasi Anda", { direction: "top", offset: [0, -10], className: "gis-tip" });
    });

    map.on("locationerror", () => {
        active = false;
        btn.classList.remove("is-active");
        toast("Lokasi tidak bisa diakses. Pastikan izin lokasi di browser aktif.", "error");
    });
}

function initBasemapPicker(btn, picker, center) {
    picker.innerHTML = Object.entries(BASEMAPS)
        .map(
            ([key, b]) => `
            <button type="button" class="bm-card" data-basemap="${key}">
                <img src="${thumbnailUrl(key, center)}" alt="" loading="lazy">
                <span>${b.label}</span>
            </button>`,
        )
        .join("");

    const markActive = () =>
        picker.querySelectorAll(".bm-card").forEach((c) => c.classList.toggle("is-active", c.dataset.basemap === getBasemapKey()));
    markActive();
    document.addEventListener("webgis:basemap", markActive);

    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        picker.hidden = !picker.hidden;
        btn.classList.toggle("is-active", !picker.hidden);
    });
    picker.addEventListener("click", (e) => {
        const card = e.target.closest("[data-basemap]");
        if (!card) return;
        setBasemap(card.dataset.basemap);
        picker.hidden = true;
        btn.classList.remove("is-active");
    });
    document.addEventListener("click", (e) => {
        if (!picker.hidden && !picker.contains(e.target)) {
            picker.hidden = true;
            btn.classList.remove("is-active");
        }
    });
}

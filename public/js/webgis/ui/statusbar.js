// Status bar bawah: koordinat kursor (Lat/Lng + UTM), level zoom.
// Klik koordinat untuk menyalinnya.
import { map } from "../core/map.js";
import { toast } from "../core/utils.js";

// UTM zona 49S (WGS84) — zona wilayah Citanduy
const UTM49S = "+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs";

export function initStatusbar() {
    const latlngEl = document.getElementById("sb-latlng");
    const utmEl = document.getElementById("sb-utm");
    const zoomEl = document.getElementById("sb-zoom");
    let last = map.getCenter();

    function show(latlng) {
        last = latlng;
        latlngEl.textContent = `${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
        if (window.proj4) {
            const [x, y] = proj4("EPSG:4326", UTM49S, [latlng.lng, latlng.lat]);
            utmEl.textContent = `49S ${Math.round(x).toLocaleString("id-ID")} E  ${Math.round(y).toLocaleString("id-ID")} N`;
        }
    }

    map.on("mousemove", (e) => show(e.latlng));
    map.on("zoomend", () => (zoomEl.textContent = map.getZoom()));
    zoomEl.textContent = map.getZoom();
    show(last);

    document.getElementById("sb-copy").addEventListener("click", async () => {
        const text = `${last.lat.toFixed(6)}, ${last.lng.toFixed(6)}`;
        try {
            await navigator.clipboard.writeText(text);
            toast(`Koordinat disalin: ${text}`);
        } catch {
            toast(text);
        }
    });

    // klik kanan pada peta -> kunci koordinat titik itu di status bar
    map.on("contextmenu", (e) => {
        show(e.latlng);
        toast("Koordinat dikunci — klik koordinat di status bar untuk menyalin");
    });
}

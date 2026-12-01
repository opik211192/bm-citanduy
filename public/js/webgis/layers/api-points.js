// Pola umum untuk data titik dari API (Infrastruktur, Air Baku):
// tiap "jenis" di-fetch sekali, di-cache, lalu ditampilkan/disembunyikan.
import { map } from "../core/map.js";
import { dotMarker } from "../core/markers.js";
import { POPUP_OPTIONS } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { colorFor, fetchJSON, withLoading } from "../core/utils.js";

/**
 * createApiPointLayer({ name, apiUrl, colors, popup })
 *  - name   : nama group (dipakai data-layer di panel)
 *  - apiUrl : endpoint, dipanggil dengan ?jenis_aset[]=<jenis>
 *  - colors : peta warna per jenis (dari config)
 *  - popup  : (item, color) => html
 */
export function createApiPointLayer({ name, apiUrl, colors, popup }) {
    const cache = {}; // jenis -> L.LayerGroup

    async function build(jenis) {
        const url = new URL(apiUrl);
        url.searchParams.append("jenis_aset[]", jenis);
        const data = await fetchJSON(url);

        const color = colorFor(colors, jenis);
        const group = L.layerGroup();

        data.forEach((item) => {
            const lat = parseFloat(item.lat);
            const lng = parseFloat(item.long);
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const marker = dotMarker([lat, lng], color);
            marker.bindPopup(popup(item, color), POPUP_OPTIONS);
            marker.bindTooltip(item.nama_aset ?? "", { direction: "top", offset: [0, -8], className: "gis-tip" });
            marker.addTo(group);
            marker._search = {
                name: item.nama_aset,
                subtitle: item.jenis_aset,
                color,
                extra: `${item.lat} ${item.long} ${item.das ?? ""}`,
            };
        });
        return group;
    }

    async function setVisible(jenis, visible) {
        if (!visible) {
            if (cache[jenis]) {
                map.removeLayer(cache[jenis]);
                removeSearchableGroup(cache[jenis]);
            }
            return;
        }
        if (!cache[jenis]) cache[jenis] = await withLoading(build(jenis));
        cache[jenis].addTo(map);
        cache[jenis].eachLayer((m) => addSearchable(m, m._search));
    }

    registerLayerGroup(name, { setVisible });
}

// Layer Batas DAS (poligon).
import { map } from "../core/map.js";
import { popupCard, POPUP_OPTIONS } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { fetchJSON, withLoading } from "../core/utils.js";

export function initDasLayer(config) {
    const color = config.colors.das;
    let layer = null;

    async function build() {
        const data = await fetchJSON(config.geojson.batas_das);
        return L.geoJSON(data, {
            pane: "pane-das",
            style: { color, weight: 2, dashArray: "6 4", fillColor: color, fillOpacity: 0.04 },
            onEachFeature: (feature, l) => {
                const p = feature.properties || {};
                // nama dari data baru berbentuk "1. Citanduy" -> buang nomor urut di depan
                const nama = String(p.DAS ?? p.Name ?? p.nama ?? p.NAMA ?? "").replace(/^\d+\.\s*/, "") || "DAS";
                const luas = p.Luas_HA ? `${Number(p.Luas_HA).toLocaleString("id-ID", { maximumFractionDigits: 2 })} ha` : null;
                l.bindPopup(popupCard({ color, title: `DAS ${nama}`, subtitle: "Batas Daerah Aliran Sungai", rows: [["Luas", luas]] }), POPUP_OPTIONS);
                l._search = { name: `DAS ${nama}`, subtitle: "Batas DAS", color };
            },
        });
    }

    registerLayerGroup("das", {
        async setVisible(_value, visible) {
            if (!visible) {
                if (layer) {
                    map.removeLayer(layer);
                    removeSearchableGroup(layer);
                }
                return;
            }
            const first = !layer;
            if (!layer) layer = await withLoading(build());
            layer.addTo(map);
            layer.eachLayer((l) => addSearchable(l, l._search));
            if (first) map.fitBounds(layer.getBounds(), { padding: [40, 40] });
        },
    });
}

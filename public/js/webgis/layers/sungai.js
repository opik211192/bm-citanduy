// Layer Sungai per ORDE (garis). File ~7MB, jadi baru diambil saat pertama
// kali dinyalakan, lalu dipecah menjadi satu layer per orde.
import { map } from "../core/map.js";
import { popupCard, POPUP_OPTIONS } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { colorFor, fetchJSON, withLoading } from "../core/utils.js";

// garis makin tipis untuk orde yang makin kecil
const WEIGHT = { 1: 3.6, 2: 3, 3: 2.4, 4: 2, 5: 1.6, 6: 1.3 };

export function initSungaiLayer(config) {
    const colors = config.colors.sungai;
    const renderer = L.canvas({ padding: 0.5, tolerance: 6 }); // canvas: ringan untuk ribuan garis
    let dataPromise = null;
    const byOrde = {}; // orde -> L.GeoJSON
    let highlighted = null;

    const loadData = () => (dataPromise ??= withLoading(fetchJSON(config.geojson.sungai)));

    function styleFor(orde) {
        return {
            color: colorFor(colors, orde),
            weight: WEIGHT[orde] ?? 1.5,
            opacity: 0.9,
            lineCap: "round",
        };
    }

    async function build(orde) {
        const data = await loadData();
        const features = data.features.filter((f) => String(f.properties?.ORDE) === String(orde));

        return L.geoJSON(
            { type: "FeatureCollection", features },
            {
                pane: "pane-sungai",
                renderer,
                style: () => styleFor(orde),
                onEachFeature: (feature, layer) => {
                    const p = feature.properties || {};
                    const nama = p.NAMOBJ || "Sungai tanpa nama";
                    layer.bindPopup(
                        popupCard({
                            color: colorFor(colors, orde),
                            title: nama,
                            subtitle: `Sungai Orde ${orde}`,
                            rows: [
                                ["DAS", p.DAS ?? p.NAMDAS],
                                ["Panjang", p.Panjang ? `${Number(p.Panjang).toLocaleString("id-ID")} m` : null],
                                ["Keterangan", p.REMARK],
                                ["Sumber", p.layer],
                            ],
                        }),
                        POPUP_OPTIONS,
                    );
                    layer._orde = orde;
                    if (p.NAMOBJ) {
                        layer._search = { name: p.NAMOBJ, subtitle: `Sungai Orde ${orde}`, color: colorFor(colors, orde), extra: p.DAS ?? "" };
                    }
                },
            },
        );
    }

    registerLayerGroup("sungai", {
        async setVisible(orde, visible) {
            if (!visible) {
                if (byOrde[orde]) {
                    map.removeLayer(byOrde[orde]);
                    removeSearchableGroup(byOrde[orde]);
                }
                return;
            }
            byOrde[orde] ??= await build(orde);
            byOrde[orde].addTo(map);
            byOrde[orde].eachLayer((l) => l._search && addSearchable(l, l._search));
        },
    });

    // Sorot sungai yang popup-nya sedang terbuka
    map.on("popupopen", (e) => {
        const layer = e.popup._source;
        if (!layer || layer._orde === undefined) return;
        highlighted = layer;
        layer.setStyle({ color: "#22d3ee", weight: (WEIGHT[layer._orde] ?? 1.5) + 3, opacity: 1 });
        layer.bringToFront();
    });
    map.on("popupclose", () => {
        if (highlighted) highlighted.setStyle(styleFor(highlighted._orde));
        highlighted = null;
    });
}

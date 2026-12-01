// Layer Daerah Irigasi. Setiap DI (mis. Cikunten I) punya 3 sub-layer:
//   area     -> poligon daerah irigasi
//   bangunan -> titik bangunan irigasi
//   jaringan -> garis saluran
// Daftar DI dan file GeoJSON-nya diatur di config/webgis.php.
import { map } from "../core/map.js";
import { dotMarker } from "../core/markers.js";
import { popupCard, POPUP_OPTIONS } from "../core/popup.js";
import { addSearchable, registerLayerGroup, removeSearchableGroup } from "../core/registry.js";
import { fetchJSON, withLoading } from "../core/utils.js";

const num = (v, digits = 2) =>
    v || v === 0 ? Number(v).toLocaleString("id-ID", { maximumFractionDigits: digits }) : null;

/* ---------- popup per jenis sub-layer ---------- */

function areaPopup(p, color, di) {
    return popupCard({
        color,
        title: p.Nm_Inf ?? `Daerah Irigasi ${di.label}`,
        subtitle: "Area Daerah Irigasi",
        rows: [
            ["Jenis", p.Jenis_DI],
            ["Luas Baku", p.L_Baku ? `${num(p.L_Baku)} Ha` : null],
            ["Kewenangan", p.Kewenangan],
            ["Provinsi", p.Provinsi],
            ["Status", p.Status],
            ["Tahun Data", p.Thn_Dat],
        ],
    });
}

function bangunanPopup(p, color) {
    return popupCard({
        color,
        title: p.NAMA ?? "Bangunan Irigasi",
        subtitle: "Bangunan Irigasi",
        rows: [
            ["Nomenklatur", p.NOMENKLATU],
            ["Kode Bangunan", p.K_BANGUNAN],
            ["Urut", p.URUT],
            ["Jenis", p.JENIS],
            ["Kondisi", p.KONDISI],
            ["Fungsi", p.FUNGSI],
            ["Rotasi", p.ROTASI],
            ["Tahun", p.TAHUN],
        ],
    });
}

function jaringanPopup(p, color) {
    return popupCard({
        color,
        title: p.NAMA ?? "Jaringan Irigasi",
        subtitle: "Saluran Irigasi",
        rows: [
            ["Nomenklatur", p.NOMENKLATU],
            ["Kode Saluran", p.K_SALURAN],
            ["Urut", p.URUT],
            ["Debit (Q)", p.Q],
            ["Luas (A)", p.A],
            ["Panjang", p.length ? `${num(p.length)} m` : null],
            ["Kondisi", p.KONDISI],
            ["Fungsi", p.FUNGSI],
            ["Tahun", p.TAHUN],
        ],
    });
}

/* ---------- pembuat layer per jenis ---------- */

const BUILDERS = {
    area: (data, color, di) =>
        L.geoJSON(data, {
            pane: "pane-area",
            style: { color, weight: 1.5, fillColor: color, fillOpacity: 0.18 },
            onEachFeature: (f, l) => {
                const p = f.properties || {};
                l.bindPopup(areaPopup(p, color, di), POPUP_OPTIONS);
                l._search = { name: p.Nm_Inf ?? `DI ${di.label}`, subtitle: `Area Irigasi ${di.label}`, color };
            },
        }),

    bangunan: (data, color, di) =>
        L.geoJSON(data, {
            pointToLayer: (_f, latlng) => dotMarker(latlng, color, { radius: 5 }),
            onEachFeature: (f, l) => {
                const p = f.properties || {};
                l.bindPopup(bangunanPopup(p, color), POPUP_OPTIONS);
                const name = [p.NAMA, p.NOMENKLATU].filter(Boolean).join(" · ");
                l._search = { name, subtitle: `Bangunan ${di.label}`, color, extra: p.K_BANGUNAN ?? "" };
            },
        }),

    jaringan: (data, color, di) =>
        L.geoJSON(data, {
            pane: "pane-jaringan",
            style: { color, weight: 2.5, opacity: 0.95, lineCap: "round" },
            onEachFeature: (f, l) => {
                const p = f.properties || {};
                l.bindPopup(jaringanPopup(p, color), POPUP_OPTIONS);
                const name = [p.NAMA, p.NOMENKLATU].filter(Boolean).join(" · ");
                l._search = { name, subtitle: `Saluran ${di.label}`, color, extra: p.K_SALURAN ?? "" };
            },
        }),
};

export function initIrigasiLayer(config) {
    const cache = {}; // "cikunten-1:area" -> L.GeoJSON

    // value dari panel berbentuk "<key DI>:<jenis>", mis. "cikunten-1:bangunan"
    async function setVisible(value, visible) {
        const [diKey, type] = value.split(":");
        const di = config.irigasi.find((d) => d.key === diKey);
        const def = di?.layers?.[type];
        if (!def) return;

        if (!visible) {
            if (cache[value]) {
                map.removeLayer(cache[value]);
                removeSearchableGroup(cache[value]);
            }
            return;
        }

        const first = !cache[value];
        if (first) {
            const data = await withLoading(fetchJSON(def.file));
            cache[value] = BUILDERS[type](data, def.color, di);
        }
        cache[value].addTo(map);
        cache[value].eachLayer((l) => l._search && addSearchable(l, l._search));

        // zoom ke area saat pertama kali dinyalakan
        if (first && type === "area") map.fitBounds(cache[value].getBounds(), { padding: [40, 40] });
    }

    registerLayerGroup("irigasi", { setVisible });
}

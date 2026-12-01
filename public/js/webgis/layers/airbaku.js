// Layer Air Baku / SIATAB (tabel air_bakus).
import { badge, popupCard, routeAction } from "../core/popup.js";
import { createApiPointLayer } from "./api-points.js";

function popup(item, color) {
    return popupCard({
        color,
        title: item.nama_aset,
        subtitle: item.jenis_aset,
        rows: [
            ["Wilayah Sungai", item.wilayah_sungai],
            ["DAS", item.das],
            ["Lokasi", [item.village, item.district, item.city].filter(Boolean).join(", ")],
            ["Koordinat", `${item.lat}, ${item.long}`],
            ["Tahun", item.tahun_pembangunan],
            ["Status Operasi", badge(item.status_operasi)],
            ["Status Pekerjaan", item.status_pekerjaan],
        ],
        actions: [
            { label: "Detail", icon: "info", action: "detail", type: "airbaku", id: item.id },
            routeAction(item.lat, item.long),
        ],
    });
}

export function initAirBakuLayer(config) {
    createApiPointLayer({
        name: "airbaku",
        apiUrl: config.api.airbaku,
        colors: config.colors.airbaku,
        popup,
    });
}

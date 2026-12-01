// Layer Data Infrastruktur (tabel asets).
import { badge, popupCard, routeAction } from "../core/popup.js";
import { createApiPointLayer } from "./api-points.js";

function popup(item, color) {
    // kondisi infrastruktur diutamakan, kalau kosong pakai kondisi bangunan
    const kondisi =
        item.kondisi_infrastruktur && item.kondisi_infrastruktur.trim() !== ""
            ? item.kondisi_infrastruktur
            : item.kondisi_bangunan;

    return popupCard({
        color,
        title: item.nama_aset,
        subtitle: item.jenis_aset,
        rows: [
            ["Wilayah Sungai", item.wilayah_sungai],
            ["DAS", item.das],
            ["Lokasi", [item.village, item.district, item.city].filter(Boolean).join(", ")],
            ["Koordinat", `${item.lat}, ${item.long}`],
            ["Kondisi", badge(kondisi)],
        ],
        actions: [
            { label: "Detail", icon: "info", action: "detail", type: "aset", id: item.id },
            routeAction(item.lat, item.long),
        ],
    });
}

export function initAsetLayer(config) {
    createApiPointLayer({
        name: "aset",
        apiUrl: config.api.aset,
        colors: config.colors.aset,
        popup,
    });
}

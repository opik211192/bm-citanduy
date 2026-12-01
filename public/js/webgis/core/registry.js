// Registry pusat:
// 1) layer group -> handler yang tahu cara menampilkan/menyembunyikan datanya
// 2) indeks pencarian -> daftar fitur yang sedang tampil di peta

const groups = new Map();
const searchIndex = new Map(); // layer leaflet -> { name, subtitle, color, text }

/** handler: { setVisible(value, visible): Promise|void } */
export function registerLayerGroup(name, handler) {
    groups.set(name, handler);
}

export function setLayerVisible(name, value, visible) {
    const handler = groups.get(name);
    if (!handler) {
        console.warn(`[webgis] layer group "${name}" belum terdaftar`);
        return Promise.resolve();
    }
    return Promise.resolve(handler.setVisible(value, visible));
}

/* ---------------- Pencarian ---------------- */

export function addSearchable(layer, { name, subtitle = "", color = "#64748b", extra = "" }) {
    if (!name) return;
    searchIndex.set(layer, {
        name,
        subtitle,
        color,
        text: `${name} ${subtitle} ${extra}`.toLowerCase(),
    });
}

export function removeSearchable(layer) {
    searchIndex.delete(layer);
}

/** Hapus semua entri pencarian milik sebuah L.LayerGroup / L.GeoJSON. */
export function removeSearchableGroup(group) {
    group.eachLayer((l) => searchIndex.delete(l));
}

export function search(query, limit = 8) {
    const q = query.trim().toLowerCase();
    if (!q) return [];
    const results = [];
    for (const [layer, meta] of searchIndex) {
        if (meta.text.includes(q)) {
            results.push({ layer, ...meta });
            if (results.length >= limit) break;
        }
    }
    return results;
}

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

/**
 * Cari fitur di sekitar koordinat (hanya layer yang sedang tampil).
 * - titik: yang jaraknya <= radius meter, diurutkan dari yang terdekat
 * - poligon/garis: yang wilayahnya mencakup koordinat tsb
 */
export function nearby(latlng, radius = 1000, limit = 6) {
    const point = L.latLng(latlng);
    const results = [];
    for (const [layer, meta] of searchIndex) {
        if (layer.getLatLng) {
            const distance = point.distanceTo(layer.getLatLng());
            if (distance <= radius) results.push({ layer, ...meta, distance });
        } else if (layer.getBounds && layer.getBounds().isValid() && layer.getBounds().contains(point) && containsPoint(layer, point)) {
            results.push({ layer, ...meta, distance: null });
        }
    }
    // titik terdekat dulu, lalu wilayah yang mencakup
    results.sort((a, b) => (a.distance ?? Infinity) - (b.distance ?? Infinity));
    return results.slice(0, limit);
}

// poligon: cek titik di dalam (ray casting); garis: cukup dekat (< 50 m) ke salah satu titiknya
function containsPoint(layer, point) {
    // ratakan [[LatLng,...],...] (bisa bersarang) menjadi [LatLng, ...]
    const flat = (ll) => ll.flatMap((x) => (Array.isArray(x) ? flat(x) : [x]));
    if (layer instanceof L.Polygon) {
        return normalizeRings(layer.getLatLngs()).some((ring) => insideRing(point, ring));
    }
    if (layer instanceof L.Polyline) {
        return flat(layer.getLatLngs()).some((p) => point.distanceTo(p) < 50);
    }
    return true;
}

function normalizeRings(latlngs) {
    // Polygon: [ring] atau [[ring]] (multi) -> daftar ring luar
    if (latlngs[0] instanceof L.LatLng) return [latlngs];
    if (latlngs[0][0] instanceof L.LatLng) return [latlngs[0]];
    return latlngs.map((poly) => poly[0]);
}

function insideRing(p, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const a = ring[i];
        const b = ring[j];
        if (a.lat > p.lat !== b.lat > p.lat && p.lng < ((b.lng - a.lng) * (p.lat - a.lat)) / (b.lat - a.lat) + a.lng) {
            inside = !inside;
        }
    }
    return inside;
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

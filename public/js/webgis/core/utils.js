// Fungsi bantu umum yang dipakai banyak modul.

/** Escape teks sebelum dimasukkan ke HTML (mencegah HTML/JS ikut tereksekusi). */
export function esc(value) {
    if (value === null || value === undefined) return "";
    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

/** true kalau nilai dianggap kosong (null, "", 0, "0", "-"). */
export function isBlank(value) {
    return (
        value === null ||
        value === undefined ||
        value === "" ||
        value === 0 ||
        value === "0" ||
        value === "-"
    );
}

/** Ambil warna dari peta warna config, fallback ke 'default'. */
export function colorFor(colors, key) {
    const k = String(key ?? "").trim().toLowerCase();
    return colors[k] ?? colors.default ?? "#64748b";
}

/** Fetch JSON dengan pesan error yang jelas. */
export async function fetchJSON(url) {
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    if (!res.ok) throw new Error(`Gagal memuat ${url} (${res.status})`);
    return res.json();
}

/**
 * Parse teks koordinat "lat, lng" atau "lat lng".
 * Mengembalikan [lat, lng] atau null kalau bukan koordinat valid.
 */
export function parseLatLng(text) {
    const m = String(text)
        .trim()
        .match(/^(-?\d+(?:\.\d+)?)\s*[, ]\s*(-?\d+(?:\.\d+)?)$/);
    if (!m) return null;
    const lat = parseFloat(m[1]);
    const lng = parseFloat(m[2]);
    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
    return [lat, lng];
}

/* ---------- Indikator loading (garis tipis di bawah topbar) ---------- */
let pending = 0;

export async function withLoading(promise) {
    pending++;
    document.body.classList.add("is-loading");
    try {
        return await promise;
    } finally {
        pending = Math.max(0, pending - 1);
        if (pending === 0) document.body.classList.remove("is-loading");
    }
}

/* ---------- Toast notifikasi singkat ---------- */
export function toast(message, tone = "info") {
    let wrap = document.getElementById("gis-toasts");
    if (!wrap) {
        wrap = document.createElement("div");
        wrap.id = "gis-toasts";
        document.body.appendChild(wrap);
    }
    const el = document.createElement("div");
    el.className = `gis-toast gis-toast--${tone}`;
    el.textContent = message;
    wrap.appendChild(el);
    setTimeout(() => el.classList.add("is-hiding"), 3200);
    setTimeout(() => el.remove(), 3600);
}

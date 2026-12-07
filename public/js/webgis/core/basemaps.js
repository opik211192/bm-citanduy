// Daftar basemap. Tambah/ubah basemap cukup di sini.

const GOOGLE = { maxZoom: 20, subdomains: ["mt0", "mt1", "mt2", "mt3"], attribution: "&copy; Google" };

export const BASEMAPS = {
    "google-satellite": {
        label: "Satelit",
        url: "https://{s}.google.com/vt/lyrs=s&x={x}&y={y}&z={z}",
        options: GOOGLE,
    },
    "google-hybrid": {
        label: "Hybrid",
        url: "https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}",
        options: GOOGLE,
    },
    "google-streets": {
        label: "Jalan",
        url: "https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}",
        options: GOOGLE,
    },
    "google-terrain": {
        label: "Topografi",
        url: "https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}",
        options: GOOGLE,
    },
    "esri-satellite": {
        label: "Esri Imagery",
        url: "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
        options: { maxZoom: 19, attribution: "&copy; Esri" },
    },
    // peta jalan standar OpenStreetMap (basemap bawaan contoh-contoh Leaflet)
    osm: {
        label: "OpenStreetMap",
        url: "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        options: { maxZoom: 19, attribution: "&copy; OpenStreetMap contributors" },
    },
    "carto-light": {
        label: "Terang",
        url: "https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png",
        options: { maxZoom: 20, subdomains: "abcd", attribution: "&copy; OpenStreetMap &copy; CARTO" },
    },
    "carto-dark": {
        label: "Gelap",
        url: "https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png",
        options: { maxZoom: 20, subdomains: "abcd", attribution: "&copy; OpenStreetMap &copy; CARTO" },
    },
};

/** URL satu tile untuk thumbnail di pemilih basemap. */
export function thumbnailUrl(key, [lat, lng], z = 10) {
    const b = BASEMAPS[key];
    const n = 2 ** z;
    const x = Math.floor(((lng + 180) / 360) * n);
    const rad = (lat * Math.PI) / 180;
    const y = Math.floor(((1 - Math.log(Math.tan(rad) + 1 / Math.cos(rad)) / Math.PI) / 2) * n);
    const sub = b.options.subdomains;
    const s = Array.isArray(sub) ? sub[0] : (sub || "a")[0];
    return b.url
        .replace("{s}", s)
        .replace("{x}", x)
        .replace("{y}", y)
        .replace("{z}", z)
        .replace("{r}", "");
}

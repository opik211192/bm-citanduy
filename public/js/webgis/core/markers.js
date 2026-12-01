// Simbol titik: semua data titik digambar sebagai lingkaran berwarna dengan
// cincin putih. Yang membedakan hanya warna.

const DOT_RADIUS = 6;

export function dotMarker(latlng, color, options = {}) {
    const marker = L.circleMarker(latlng, {
        pane: "pane-titik",
        radius: options.radius ?? DOT_RADIUS,
        color: "#ffffff",
        weight: 2,
        fillColor: color,
        fillOpacity: 1,
        className: "gis-dot",
        ...options,
    });

    // efek membesar saat kursor di atas titik
    const base = marker.options.radius;
    marker.on("mouseover", () => marker.setRadius(base + 2));
    marker.on("mouseout", () => marker.setRadius(base));
    return marker;
}

/** Penanda khusus (lokasi saya / hasil koordinat): titik dengan halo berdenyut. */
export function pulseMarker(latlng, tone = "accent") {
    return L.marker(latlng, {
        pane: "pane-titik",
        icon: L.divIcon({
            className: "",
            html: `<span class="gis-pulse gis-pulse--${tone}"></span>`,
            iconSize: [18, 18],
            iconAnchor: [9, 9],
            popupAnchor: [0, -10],
        }),
    });
}

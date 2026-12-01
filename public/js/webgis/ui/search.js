// Kotak pencarian di topbar.
// - Ketik "lat, lng" -> lompat ke koordinat
// - Ketik nama -> cari di layer yang sedang aktif
import { map } from "../core/map.js";
import { pulseMarker } from "../core/markers.js";
import { search } from "../core/registry.js";
import { esc, parseLatLng } from "../core/utils.js";

export function initSearch() {
    const input = document.getElementById("search-input");
    const box = document.getElementById("search-results");
    const clearBtn = document.getElementById("search-clear");
    let items = [];
    let activeIndex = -1;
    let coordMarker = null;

    function close() {
        box.hidden = true;
        activeIndex = -1;
    }

    function render() {
        const q = input.value.trim();
        clearBtn.hidden = !q;
        if (!q) return close();

        const coord = parseLatLng(q);
        if (coord) {
            items = [{ kind: "coord", coord }];
            box.innerHTML = `
                <button type="button" class="sr-item" data-index="0">
                    <span class="sr-dot sr-dot--accent"></span>
                    <span class="sr-text"><b>Pergi ke koordinat</b><small>${coord[0].toFixed(6)}, ${coord[1].toFixed(6)}</small></span>
                </button>`;
        } else {
            items = search(q, 8).map((r) => ({ kind: "feature", ...r }));
            box.innerHTML = items.length
                ? items
                      .map(
                          (r, i) => `
                <button type="button" class="sr-item" data-index="${i}">
                    <span class="sr-dot" style="background:${esc(r.color)}"></span>
                    <span class="sr-text"><b>${esc(r.name)}</b><small>${esc(r.subtitle)}</small></span>
                </button>`,
                      )
                      .join("")
                : `<div class="sr-empty">Tidak ditemukan di layer yang aktif.<br><small>Nyalakan layer di panel kiri, atau ketik koordinat: <code>-7.35, 108.53</code></small></div>`;
        }
        activeIndex = -1;
        box.hidden = false;
    }

    function choose(index) {
        const item = items[index];
        if (!item) return;

        if (item.kind === "coord") {
            const [lat, lng] = item.coord;
            if (coordMarker) map.removeLayer(coordMarker);
            coordMarker = pulseMarker([lat, lng], "danger")
                .addTo(map)
                .bindPopup(
                    `<div class="gp"><div class="gp-head"><span class="gp-dot" style="background:#ef4444"></span><div><div class="gp-title">Koordinat</div><div class="gp-sub">${lat.toFixed(6)}, ${lng.toFixed(6)}</div></div></div></div>`,
                    { className: "gis-popup" },
                );
            map.flyTo([lat, lng], 16, { duration: 0.8 });
            map.once("moveend", () => coordMarker?.openPopup());
        } else {
            const layer = item.layer;
            if (layer.getLatLng) {
                map.flyTo(layer.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.8 });
                map.once("moveend", () => layer.openPopup());
            } else {
                map.flyToBounds(layer.getBounds(), { maxZoom: 15, padding: [60, 60], duration: 0.8 });
                map.once("moveend", () => layer.openPopup(layer.getBounds().getCenter()));
            }
            input.value = item.name;
        }
        close();
        input.blur();
    }

    function highlight(delta) {
        const buttons = box.querySelectorAll(".sr-item");
        if (!buttons.length) return;
        activeIndex = (activeIndex + delta + buttons.length) % buttons.length;
        buttons.forEach((b, i) => b.classList.toggle("is-active", i === activeIndex));
    }

    input.addEventListener("input", render);
    input.addEventListener("focus", () => input.value.trim() && render());
    input.addEventListener("keydown", (e) => {
        if (e.key === "ArrowDown") (e.preventDefault(), highlight(1));
        else if (e.key === "ArrowUp") (e.preventDefault(), highlight(-1));
        else if (e.key === "Enter") (e.preventDefault(), choose(activeIndex >= 0 ? activeIndex : 0));
        else if (e.key === "Escape") (close(), input.blur());
    });
    box.addEventListener("mousedown", (e) => {
        const btn = e.target.closest(".sr-item");
        if (btn) (e.preventDefault(), choose(Number(btn.dataset.index)));
    });
    input.addEventListener("blur", () => setTimeout(close, 120));

    clearBtn.addEventListener("click", () => {
        input.value = "";
        clearBtn.hidden = true;
        close();
        if (coordMarker) {
            map.removeLayer(coordMarker);
            coordMarker = null;
        }
        input.focus();
    });

    // shortcut "/" untuk fokus ke pencarian
    document.addEventListener("keydown", (e) => {
        if (e.key === "/" && !e.target.closest("input, textarea")) {
            e.preventDefault();
            input.focus();
        }
    });
}

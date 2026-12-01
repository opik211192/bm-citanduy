// Template popup seragam untuk semua layer.
import { esc, isBlank } from "./utils.js";

/** Penanda nilai yang sudah berupa HTML aman (tidak di-escape lagi). */
export const html = (value) => ({ __html: value });

/**
 * popupCard({ color, title, subtitle, rows, actions })
 * - rows: [[label, value], ...]  baris yang nilainya kosong otomatis disembunyikan
 * - actions: [{ label, icon, href }] atau [{ label, icon, action, type, id }]
 * - image  : URL foto (opsional) ditampilkan di atas
 */
export function popupCard({ color, title, subtitle, rows = [], actions = [], image = null }) {
    const body = rows
        .filter(([, v]) => !isBlank(v?.__html ?? v))
        .map(
            ([label, v]) =>
                `<div class="gp-row"><dt>${esc(label)}</dt><dd>${
                    v?.__html !== undefined ? v.__html : esc(v)
                }</dd></div>`,
        )
        .join("");

    const buttons = actions
        .map((a) => {
            const inner = `<svg class="ic"><use href="#i-${a.icon}"/></svg>${esc(a.label)}`;
            if (a.href) {
                return `<a class="gp-btn" href="${esc(a.href)}" target="_blank" rel="noopener">${inner}</a>`;
            }
            return `<button type="button" class="gp-btn gp-btn--primary" data-action="${esc(a.action)}" data-type="${esc(a.type)}" data-id="${esc(a.id)}" data-title="${esc(title)}">${inner}</button>`;
        })
        .join("");

    return `
        <div class="gp">
            ${image ? `<img class="gp-img" src="${esc(image)}" alt="" loading="lazy">` : ""}
            <div class="gp-head">
                <span class="gp-dot" style="background:${esc(color)}"></span>
                <div>
                    <div class="gp-title">${esc(title || "-")}</div>
                    ${subtitle ? `<div class="gp-sub">${esc(subtitle)}</div>` : ""}
                </div>
            </div>
            ${body ? `<dl class="gp-body">${body}</dl>` : ""}
            ${buttons ? `<div class="gp-actions">${buttons}</div>` : ""}
        </div>`;
}

/** Badge status berwarna (kondisi / status operasi). */
export function badge(text) {
    if (isBlank(text)) return "";
    const t = String(text).trim().toLowerCase();
    let tone = "neutral";
    if (t.startsWith("baik") || t === "beroperasi") tone = "ok";
    else if (t.includes("ringan") || t.includes("pembangunan")) tone = "warn";
    else if (t.includes("berat") || t.startsWith("tidak")) tone = "bad";
    else if (t === "hilang") tone = "dark";
    return html(`<span class="gp-badge gp-badge--${tone}">${esc(text)}</span>`);
}

export const routeAction = (lat, lng) => ({
    label: "Rute",
    icon: "navigation",
    href: `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`,
});

export const POPUP_OPTIONS = { maxWidth: 320, minWidth: 280, className: "gis-popup" };

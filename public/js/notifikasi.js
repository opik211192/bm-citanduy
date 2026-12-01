/*
 * Lonceng notifikasi di aplikasi (tanpa library).
 * Mengambil data dari /notifikasi saat halaman dibuka lalu tiap 60 detik.
 * Markup: resources/views/partials/notif-bell.blade.php
 */
(function () {
    "use strict";

    const INTERVAL = 60000;

    function esc(s) {
        const d = document.createElement("div");
        d.textContent = s ?? "";
        return d.innerHTML;
    }

    function init(root) {
        const btn = root.querySelector(".nb-btn");
        const panel = root.querySelector(".nb-panel");
        const list = root.querySelector(".nb-list");
        const count = root.querySelector(".nb-count");
        let lastUnread = null;

        async function load() {
            try {
                const res = await fetch(root.dataset.url, { headers: { Accept: "application/json" } });
                if (!res.ok) return;
                const data = await res.json();
                render(data);
            } catch (e) {
                /* jaringan putus: abaikan, coba lagi nanti */
            }
        }

        function render(data) {
            const n = data.belum_dibaca;
            count.hidden = n === 0;
            count.textContent = n > 99 ? "99+" : n;
            if (lastUnread !== null && n > lastUnread) {
                root.classList.remove("is-ringing");
                void root.offsetWidth; // restart animasi
                root.classList.add("is-ringing");
            }
            lastUnread = n;

            list.innerHTML = data.data.length
                ? data.data
                      .map(
                          (x) => `
                <a class="nb-item ${x.dibaca ? "" : "is-unread"}" href="${esc(x.url)}">
                    <span class="nb-dot" style="background:${esc(x.warna)}"></span>
                    <span class="nb-text">
                        <b>${esc(x.judul)}</b>
                        <span>${esc(x.pesan)}</span>
                        <small>${esc(x.waktu)}</small>
                    </span>
                </a>`,
                      )
                      .join("")
                : `<div class="nb-empty">Belum ada notifikasi.</div>`;
        }

        btn.addEventListener("click", (e) => {
            e.stopPropagation();
            panel.hidden = !panel.hidden;
            btn.setAttribute("aria-expanded", String(!panel.hidden));
            if (!panel.hidden) load();
        });

        document.addEventListener("click", (e) => {
            if (!panel.hidden && !root.contains(e.target)) {
                panel.hidden = true;
                btn.setAttribute("aria-expanded", "false");
            }
        });

        root.querySelector(".nb-read-all").addEventListener("click", async () => {
            await fetch(root.dataset.readAll, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": root.dataset.csrf, Accept: "application/json" },
            });
            load();
        });

        load();
        setInterval(() => document.visibilityState === "visible" && load(), INTERVAL);
    }

    function boot() {
        document.querySelectorAll("[data-notif]").forEach(init);
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
    else boot();
})();

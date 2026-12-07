/*
 * Notifikasi di aplikasi — otomatis, tanpa perlu refresh halaman.
 *
 * - Lonceng (resources/views/partials/notif-bell.blade.php): daftar & jumlah belum dibaca
 * - Pop-up di pojok kanan bawah saat ada notifikasi BARU
 * - Judul tab diberi awalan "(n)" bila ada yang belum dibaca
 * - Angka live di halaman: elemen [data-live-count="<kunci>"] (mis. badge sidebar,
 *   kartu dashboard) diperbarui dari respons /notifikasi -> hitungan.<kunci>
 *
 * Data diambil saat halaman dibuka, lalu tiap 15 detik selama tab terlihat,
 * dan langsung ketika tab dibuka kembali.
 */
(function () {
    "use strict";

    const INTERVAL = 15000;
    const judulAsli = document.title;

    function esc(s) {
        const d = document.createElement("div");
        d.textContent = s ?? "";
        return d.innerHTML;
    }

    /* ---------------- pop-up ---------------- */
    function wadahToast() {
        let w = document.getElementById("nb-toasts");
        if (!w) {
            w = document.createElement("div");
            w.id = "nb-toasts";
            w.setAttribute("aria-live", "polite");
            document.body.appendChild(w);
        }
        return w;
    }

    function tampilkanToast(x) {
        const el = document.createElement("div");
        el.className = "nb-toast";
        el.innerHTML = `
            <span class="nb-dot" style="background:${esc(x.warna)}"></span>
            <div class="nb-toast-text">
                <b>${esc(x.judul)}</b>
                <span>${esc(x.pesan)}</span>
                <a href="${esc(x.url)}">Buka</a>
            </div>
            <button type="button" class="nb-toast-close" aria-label="Tutup">&times;</button>`;
        el.querySelector(".nb-toast-close").addEventListener("click", () => tutup());
        wadahToast().appendChild(el);

        let timer = setTimeout(tutup, 12000);
        el.addEventListener("mouseenter", () => clearTimeout(timer));
        el.addEventListener("mouseleave", () => (timer = setTimeout(tutup, 5000)));

        function tutup() {
            el.classList.add("is-hiding");
            setTimeout(() => el.remove(), 250);
        }
    }

    /* ---------------- angka live di halaman ---------------- */
    function perbaruiHitungan(hitungan) {
        Object.entries(hitungan || {}).forEach(([kunci, nilai]) => {
            if (nilai === null || nilai === undefined) return;

            document.querySelectorAll(`[data-live-count="${kunci}"]`).forEach((el) => {
                const lama = parseInt(el.textContent, 10) || 0;
                el.textContent = nilai;
                if (el.classList.contains("badge")) el.hidden = nilai === 0;
                if (nilai > lama) {
                    el.classList.remove("is-bump");
                    void el.offsetWidth; // ulangi animasi
                    el.classList.add("is-bump");
                }
            });

            // penanda tambahan (titik merah di sidebar mode ikon, sorotan kartu dashboard)
            document.querySelectorAll(`[data-live-alert="${kunci}"]`).forEach((el) => {
                el.classList.toggle(el.dataset.liveAlertClass || "has-alert", nilai > 0);
            });
        });
    }

    /* ---------------- lonceng ---------------- */
    function init(root) {
        const btn = root.querySelector(".nb-btn");
        const panel = root.querySelector(".nb-panel");
        const list = root.querySelector(".nb-list");
        const count = root.querySelector(".nb-count");
        let dikenal = null; // id notifikasi yang sudah pernah dilihat (null = belum pernah memuat)
        let lastUnread = null;
        let sedangMemuat = false;

        async function load() {
            if (sedangMemuat) return;
            sedangMemuat = true;
            try {
                const res = await fetch(root.dataset.url, { headers: { Accept: "application/json" }, cache: "no-store" });
                if (res.status === 401 || res.status === 419) return; // sesi habis: diam saja
                if (!res.ok) return;
                render(await res.json());
            } catch (e) {
                /* jaringan putus: coba lagi di putaran berikutnya */
            } finally {
                sedangMemuat = false;
            }
        }

        function render(data) {
            // notifikasi baru sejak pemuatan sebelumnya -> pop-up (bukan saat halaman pertama dibuka)
            if (dikenal) {
                data.data
                    .filter((x) => !x.dibaca && !dikenal.has(x.id))
                    .slice(0, 3)
                    .reverse()
                    .forEach(tampilkanToast);
            }
            dikenal = new Set(data.data.map((x) => x.id));

            const n = data.belum_dibaca;
            count.hidden = n === 0;
            count.textContent = n > 99 ? "99+" : n;
            document.title = n > 0 ? `(${n > 99 ? "99+" : n}) ${judulAsli}` : judulAsli;
            if (lastUnread !== null && n > lastUnread) {
                root.classList.remove("is-ringing");
                void root.offsetWidth;
                root.classList.add("is-ringing");
            }
            lastUnread = n;

            perbaruiHitungan(data.hitungan);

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
        // kembali ke tab ini -> langsung periksa, tidak menunggu 15 detik
        document.addEventListener("visibilitychange", () => document.visibilityState === "visible" && load());
    }

    function boot() {
        // satu halaman cukup satu lonceng yang memuat data
        const root = document.querySelector("[data-notif]");
        if (root) init(root);
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
    else boot();
})();

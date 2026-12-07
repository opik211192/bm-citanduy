/*
 * Halaman Lapor Bencana (petugas lapangan, dibuka dari HP)
 *
 *  1. Lokasi  : GPS (watchPosition, ambil yang paling akurat). Penanda bisa digeser
 *               atau peta diketuk -> sumber lokasi "manual".
 *  2. Foto    : kamera langsung (getUserMedia). Kalau tidak tersedia (mis. belum HTTPS)
 *               pakai input file capture="environment" (membuka kamera HP).
 *               Foto diberi cap geotag: koordinat, akurasi, waktu.
 *  3. Detail  : jenis bencana, waktu, lokasi, keterangan -> kirim (multipart).
 *
 * Catatan: browser hanya mengizinkan GPS & kamera langsung di HTTPS (atau localhost).
 */
(function () {
    "use strict";

    const cfg = window.LAPOR;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const state = {
        lat: null,
        lng: null,
        akurasi: null,
        sumber: "gps",
        fotoBlob: null,
        waktuFoto: null,
        stream: null,
        watchId: null,
    };

    const secure = window.isSecureContext;
    if (!secure) $("insecure-note").hidden = false;

    /* =====================================================
     * Tab
     * ===================================================== */
    document.querySelectorAll(".lp-tabs button").forEach((btn) =>
        btn.addEventListener("click", () => showTab(btn.dataset.tab)),
    );

    function showTab(name) {
        document.querySelectorAll(".lp-tabs button").forEach((b) => b.classList.toggle("is-active", b.dataset.tab === name));
        $("tab-baru").hidden = name !== "baru";
        $("tab-saya").hidden = name !== "saya";
        if (name === "baru") setTimeout(() => map.invalidateSize(), 50);
    }

    /* =====================================================
     * 1. Lokasi
     * ===================================================== */
    const map = L.map("lapor-map", { zoomControl: false, attributionControl: false }).setView(cfg.center, 10);
    L.tileLayer("https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}", {
        maxZoom: 20,
        subdomains: ["mt0", "mt1", "mt2", "mt3"],
    }).addTo(map);
    L.control.zoom({ position: "bottomright" }).addTo(map);

    const pinIcon = L.divIcon({
        className: "",
        html: '<span class="lp-pin"></span>',
        iconSize: [22, 22],
        iconAnchor: [11, 11],
    });
    let marker = null;
    let circle = null;

    function setLokasi(lat, lng, akurasi, sumber) {
        state.lat = lat;
        state.lng = lng;
        state.akurasi = akurasi;
        state.sumber = sumber;

        if (!marker) {
            marker = L.marker([lat, lng], { icon: pinIcon, draggable: true }).addTo(map);
            marker.on("dragend", () => {
                const p = marker.getLatLng();
                stopGps();
                setLokasi(p.lat, p.lng, null, "manual");
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        if (circle) map.removeLayer(circle);
        circle = akurasi
            ? L.circle([lat, lng], { radius: akurasi, color: "#0ea5e9", weight: 1, fillOpacity: 0.12, interactive: false }).addTo(map)
            : null;

        $("lokasi-coord").textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
        const status = $("lokasi-status");
        if (sumber === "manual") {
            status.textContent = "Lokasi dipilih manual di peta";
            status.className = "lp-status is-ok";
        } else {
            const baik = akurasi <= 30;
            status.textContent = `GPS ${baik ? "akurat" : "kurang akurat"} · ±${Math.round(akurasi)} m`;
            status.className = `lp-status ${baik ? "is-ok" : "is-warn"}`;
        }

        $("step-lokasi").classList.add("is-done");
        unlock("step-foto");
        if (!state.fotoBlob) $("foto-status").textContent = "Ambil foto kondisi di lokasi.";
        validate();
    }

    function startGps() {
        if (!("geolocation" in navigator) || !secure) {
            $("lokasi-status").textContent = "GPS tidak tersedia. Ketuk peta untuk memilih lokasi.";
            $("lokasi-status").className = "lp-status is-warn";
            return;
        }
        stopGps();
        $("lokasi-status").textContent = "Mencari lokasi GPS…";
        $("lokasi-status").className = "lp-status is-wait";

        let best = null;
        let first = true;
        state.watchId = navigator.geolocation.watchPosition(
            (pos) => {
                const { latitude, longitude, accuracy } = pos.coords;
                if (best && accuracy >= best) return; // simpan yang paling akurat
                best = accuracy;
                setLokasi(latitude, longitude, accuracy, "gps");
                map.setView([latitude, longitude], first ? 17 : map.getZoom());
                first = false;
                if (accuracy <= 10) stopGps();
            },
            (err) => {
                const pesan = err.code === 1
                    ? "Izin lokasi ditolak. Aktifkan izin lokasi, atau ketuk peta."
                    : "Gagal mendapat lokasi GPS. Ketuk peta untuk memilih lokasi.";
                $("lokasi-status").textContent = pesan;
                $("lokasi-status").className = "lp-status is-warn";
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: 30000 },
        );
        // berhenti otomatis setelah 45 detik supaya hemat baterai
        setTimeout(stopGps, 45000);
    }

    function stopGps() {
        if (state.watchId !== null) navigator.geolocation.clearWatch(state.watchId);
        state.watchId = null;
    }

    map.on("click", (e) => {
        stopGps();
        setLokasi(e.latlng.lat, e.latlng.lng, null, "manual");
    });
    $("btn-gps").addEventListener("click", startGps);
    startGps();

    /* =====================================================
     * 2. Foto
     * ===================================================== */
    const video = $("camera-video");
    const preview = $("photo-preview");
    const canvas = $("photo-canvas");
    const canLiveCamera = secure && navigator.mediaDevices && navigator.mediaDevices.getUserMedia;

    if (!canLiveCamera) $("btn-camera-on").hidden = true;

    async function startCamera() {
        try {
            state.stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: "environment" }, width: { ideal: 1920 }, height: { ideal: 1440 } },
                audio: false,
            });
            video.srcObject = state.stream;
            await video.play();
            $("camera-empty").hidden = true;
            preview.hidden = true;
            video.hidden = false;
            $("btn-camera-on").hidden = true;
            $("btn-retake").hidden = true;
            $("btn-shutter").hidden = false;
            $("foto-status").textContent = "Arahkan kamera ke lokasi kejadian, lalu tekan tombol.";
        } catch (err) {
            console.error(err);
            $("foto-status").textContent = "Kamera tidak bisa dibuka. Gunakan tombol \"Kamera HP\".";
            $("btn-camera-on").hidden = true;
        }
    }

    function stopCamera() {
        if (state.stream) state.stream.getTracks().forEach((t) => t.stop());
        state.stream = null;
        video.srcObject = null;
    }

    /** Gambar sumber (video/gambar) ke canvas + cap geotag, lalu jadikan JPEG. */
    function renderPhoto(source, srcW, srcH) {
        const MAX = 1600;
        const scale = Math.min(1, MAX / Math.max(srcW, srcH));
        const w = Math.round(srcW * scale);
        const h = Math.round(srcH * scale);
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext("2d");
        ctx.drawImage(source, 0, 0, w, h);

        // cap geotag di bagian bawah
        const now = new Date();
        state.waktuFoto = now;
        const pad = Math.round(w * 0.025);
        const fs = Math.max(14, Math.round(w * 0.026));
        const lines = [
            `${state.lat.toFixed(6)}, ${state.lng.toFixed(6)}` + (state.akurasi ? `  (±${Math.round(state.akurasi)} m)` : "  (manual)"),
            now.toLocaleString("id-ID", { dateStyle: "medium", timeStyle: "short" }),
            `${cfg.appName} · Lapor Bencana`,
        ];
        const boxH = pad * 2 + fs * 1.35 * lines.length;
        const grad = ctx.createLinearGradient(0, h - boxH - pad * 2, 0, h);
        grad.addColorStop(0, "rgba(0,0,0,0)");
        grad.addColorStop(1, "rgba(0,0,0,0.75)");
        ctx.fillStyle = grad;
        ctx.fillRect(0, h - boxH - pad * 2, w, boxH + pad * 2);
        ctx.fillStyle = "#fff";
        ctx.textBaseline = "top";
        lines.forEach((t, i) => {
            ctx.font = `${i === 0 ? 600 : 400} ${i === 2 ? fs * 0.85 : fs}px Inter, sans-serif`;
            ctx.fillText(t, pad, h - boxH + i * fs * 1.35);
        });

        canvas.toBlob(
            (blob) => {
                state.fotoBlob = blob;
                preview.src = URL.createObjectURL(blob);
                preview.hidden = false;
                video.hidden = true;
                $("camera-empty").hidden = true;
                $("btn-shutter").hidden = true;
                $("btn-camera-on").hidden = true;
                $("btn-retake").hidden = false;
                $("foto-status").textContent = `Foto siap · ${(blob.size / 1024).toFixed(0)} KB`;
                $("foto-status").className = "lp-status is-ok";
                $("step-foto").classList.add("is-done");
                unlock("step-detail");
                validate();
            },
            "image/jpeg",
            0.85,
        );
    }

    $("btn-camera-on").addEventListener("click", startCamera);

    $("btn-shutter").addEventListener("click", () => {
        if (!video.videoWidth) return;
        renderPhoto(video, video.videoWidth, video.videoHeight);
        stopCamera();
    });

    $("btn-retake").addEventListener("click", () => {
        state.fotoBlob = null;
        $("step-foto").classList.remove("is-done");
        $("foto-status").className = "lp-status";
        validate();
        if (canLiveCamera) startCamera();
        else $("file-input").click();
    });

    $("file-input").addEventListener("change", (e) => {
        const file = e.target.files[0];
        if (!file) return;
        stopCamera();
        const img = new Image();
        img.onload = () => {
            renderPhoto(img, img.naturalWidth, img.naturalHeight);
            URL.revokeObjectURL(img.src);
        };
        img.src = URL.createObjectURL(file);
        e.target.value = "";
    });

    /* =====================================================
     * 3. Detail & kirim
     * ===================================================== */
    const form = $("form-lapor");

    function setDefaultWaktu() {
        const d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        $("waktu-kejadian").value = d.toISOString().slice(0, 16);
        $("waktu-kejadian").max = d.toISOString().slice(0, 16);
    }
    setDefaultWaktu();

    function unlock(id) {
        $(id).classList.remove("is-locked");
    }

    function validate() {
        const fd = new FormData(form);
        const missing = [];
        if (state.lat === null) missing.push("lokasi");
        if (!state.fotoBlob) missing.push("foto");
        if (!fd.get("jenis_bencana")) missing.push("jenis bencana");
        if (!String(fd.get("lokasi") || "").trim()) missing.push("alamat lokasi");
        $("btn-submit").disabled = missing.length > 0;
        $("submit-hint").textContent = missing.length ? `Belum lengkap: ${missing.join(", ")}.` : "Siap dikirim.";
    }
    form.addEventListener("input", validate);
    form.addEventListener("change", validate);

    /* ---------- layar "Mengirim laporan…" ---------- */
    const sending = $("sending");

    function showSending(persen, teks) {
        sending.hidden = false;
        $("sending-bar").style.width = `${persen}%`;
        $("sending-persen").textContent = `${Math.round(persen)}%`;
        if (teks) $("sending-text").textContent = teks;
    }

    // dipanggil bila user mencoba menutup/meninggalkan halaman saat masih mengirim
    function cegahTutup(e) {
        e.preventDefault();
        e.returnValue = "";
    }

    /** Kirim FormData dengan XMLHttpRequest (fetch belum bisa memberi progres unggah). */
    function kirim(fd) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open("POST", cfg.storeUrl);
            xhr.setRequestHeader("X-CSRF-TOKEN", csrf);
            xhr.setRequestHeader("Accept", "application/json");
            xhr.timeout = 120000;

            xhr.upload.onprogress = (ev) => {
                if (ev.lengthComputable) {
                    // 0–90% = unggah; sisanya menunggu server menyimpan
                    showSending((ev.loaded / ev.total) * 90, "Mengunggah foto & data laporan…");
                }
            };
            xhr.upload.onload = () => showSending(92, "Menyimpan laporan…");

            xhr.onload = () => {
                let data = {};
                try { data = JSON.parse(xhr.responseText); } catch (_) { /* bukan JSON */ }
                if (xhr.status >= 200 && xhr.status < 300) return resolve(data);
                if (xhr.status === 419) return reject(new Error("Sesi login habis. Muat ulang halaman lalu coba lagi."));
                const pesan = data.errors ? Object.values(data.errors).flat() : [data.message || "Gagal mengirim laporan."];
                reject(new Error(pesan.join("\n")));
            };
            xhr.onerror = () => reject(new Error("Koneksi terputus. Periksa sinyal/internet lalu coba lagi."));
            xhr.ontimeout = () => reject(new Error("Pengiriman terlalu lama. Periksa sinyal lalu coba lagi."));
            xhr.send(fd);
        });
    }

    form.addEventListener("submit", async (e) => {
        e.preventDefault();
        validate();
        if ($("btn-submit").disabled || !sending.hidden) return;

        const fd = new FormData(form);
        fd.append("lat", state.lat);
        fd.append("lng", state.lng);
        if (state.akurasi) fd.append("akurasi", state.akurasi.toFixed(1));
        fd.append("sumber_lokasi", state.sumber);
        fd.append("foto", state.fotoBlob, "foto.jpg");
        if (state.waktuFoto) fd.append("waktu_foto", toLocalSql(state.waktuFoto));
        fd.set("waktu_kejadian", String(fd.get("waktu_kejadian")).replace("T", " "));

        const btn = $("btn-submit");
        btn.disabled = true;
        btn.classList.add("is-loading");
        $("form-error").hidden = true;
        showSending(2, "Menyiapkan laporan…");
        window.addEventListener("beforeunload", cegahTutup);

        try {
            const data = await kirim(fd);
            showSending(100, "Terkirim!");
            await new Promise((r) => setTimeout(r, 350));
            sending.hidden = true;
            onSuccess(data);
        } catch (err) {
            sending.hidden = true;
            $("form-error").textContent = err.message;
            $("form-error").hidden = false;
            $("form-error").scrollIntoView({ behavior: "smooth", block: "center" });
            btn.disabled = false;
        } finally {
            btn.classList.remove("is-loading");
            window.removeEventListener("beforeunload", cegahTutup);
        }
    });

    function toLocalSql(d) {
        const p = (n) => String(n).padStart(2, "0");
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    }

    function escapeHtml(s) {
        const div = document.createElement("div");
        div.textContent = s ?? "";
        return div.innerHTML;
    }

    function onSuccess(data) {
        const l = data.laporan;
        $("success-text").textContent = `${l.kode} · ${l.jenis_bencana} di ${l.lokasi}. ${data.message}`;
        $("success").hidden = false;

        // tambahkan ke daftar "Laporan saya"
        $("empty-saya")?.remove();
        const li = document.createElement("li");
        li.className = "lp-item is-new";
        li.innerHTML = `
            <span class="lp-dot" style="background:${escapeHtml(l.warna)}"></span>
            <div class="lp-item-body">
                <strong>${escapeHtml(l.jenis_bencana)} · ${escapeHtml(l.lokasi)}</strong>
                <small>${escapeHtml(l.kode)} · ${escapeHtml(l.waktu_kejadian)}</small>
            </div>
            <span class="lp-badge" style="--c:${escapeHtml(l.status_warna)}">${escapeHtml(l.status_label)}</span>`;
        $("list-saya").prepend(li);
        $("jumlah-saya").textContent = $("list-saya").querySelectorAll(".lp-item").length;
    }

    function resetForm() {
        form.reset();
        setDefaultWaktu();
        state.fotoBlob = null;
        preview.hidden = true;
        $("camera-empty").hidden = false;
        $("btn-retake").hidden = true;
        $("btn-shutter").hidden = true;
        $("btn-camera-on").hidden = !canLiveCamera;
        $("foto-status").className = "lp-status";
        $("foto-status").textContent = "Ambil foto kondisi di lokasi.";
        ["step-foto", "step-detail"].forEach((id) => $(id).classList.remove("is-done"));
        $("step-detail").classList.add("is-locked");
        $("success").hidden = true;
        validate();
        window.scrollTo({ top: 0, behavior: "smooth" });
        startGps();
    }

    $("btn-new").addEventListener("click", resetForm);
    $("btn-see-mine").addEventListener("click", () => {
        resetForm();
        showTab("saya");
    });

    window.addEventListener("pagehide", () => {
        stopCamera();
        stopGps();
    });
})();

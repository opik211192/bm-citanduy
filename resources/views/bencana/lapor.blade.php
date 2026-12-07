<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b1324">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lapor Bencana — {{ config('webgis.app_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/citanduy.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/notifikasi.css') }}?v={{ filemtime(public_path('css/notifikasi.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/lapor.css') }}?v={{ filemtime(public_path('css/lapor.css')) }}">
</head>

<body>
    @include('webgis.partials.icons')

    {{-- ================= Header ================= --}}
    <header class="lp-top">
        <a href="{{ route('home') }}" class="lp-back" title="Kembali ke peta">
            <svg class="ic" style="transform:rotate(180deg)"><use href="#i-arrow-right" /></svg>
        </a>
        <span class="lp-logo"><img src="{{ asset('img/citanduy.png') }}" alt="Logo BBWS Citanduy"></span>
        <div class="lp-title">
            <strong>Lapor Bencana</strong>
            <small>{{ config('webgis.app_name') }}</small>
        </div>
        @include('partials.notif-bell', ['tema' => 'gelap'])
    </header>

    <nav class="lp-tabs">
        <button type="button" class="is-active" data-tab="baru">Laporan Baru</button>
        <button type="button" data-tab="saya">Laporan Saya <span id="jumlah-saya">{{ $laporanSaya->count() }}</span></button>
    </nav>

    {{-- ================= TAB: Laporan baru ================= --}}
    <main class="lp-main" id="tab-baru">
        <div class="lp-insecure" id="insecure-note" hidden>
            <svg class="ic"><use href="#i-alert" /></svg>
            <div>
                <b>Koneksi belum HTTPS.</b> Browser membatasi GPS &amp; kamera langsung.
                Pilih titik lokasi dengan mengetuk peta, dan ambil foto lewat tombol kamera HP.
            </div>
        </div>

        <form id="form-lapor" novalidate>
            {{-- ---------- 1. Lokasi ---------- --}}
            <section class="lp-card" id="step-lokasi">
                <div class="lp-step">
                    <span class="lp-step-no">1</span>
                    <div>
                        <h2>Lokasi kejadian</h2>
                        <p id="lokasi-status" class="lp-status is-wait">Mencari lokasi GPS…</p>
                    </div>
                </div>
                <div class="lp-map" id="lapor-map"></div>
                <div class="lp-map-meta">
                    <span id="lokasi-coord">–</span>
                    <button type="button" class="lp-chip-btn" id="btn-gps">
                        <svg class="ic"><use href="#i-locate" /></svg> Perbarui GPS
                    </button>
                </div>
                <p class="lp-hint">Geser penanda atau ketuk peta bila titik kurang tepat.</p>
            </section>

            {{-- ---------- 2. Foto ---------- --}}
            <section class="lp-card is-locked" id="step-foto">
                <div class="lp-step">
                    <span class="lp-step-no">2</span>
                    <div>
                        <h2>Foto kejadian</h2>
                        <p class="lp-status" id="foto-status">Tunggu lokasi didapat dulu.</p>
                    </div>
                </div>

                <div class="lp-camera" id="camera-box">
                    <video id="camera-video" playsinline muted></video>
                    <img id="photo-preview" alt="Pratinjau foto" hidden>
                    <div class="lp-camera-empty" id="camera-empty">
                        <svg class="ic"><use href="#i-camera" /></svg>
                        <span>Kamera belum aktif</span>
                    </div>
                </div>

                <div class="lp-camera-actions">
                    <button type="button" class="lp-btn lp-btn--ghost" id="btn-camera-on">
                        <svg class="ic"><use href="#i-camera" /></svg> Nyalakan kamera
                    </button>
                    <button type="button" class="lp-shutter" id="btn-shutter" hidden aria-label="Ambil foto"></button>
                    <button type="button" class="lp-btn lp-btn--ghost" id="btn-retake" hidden>
                        <svg class="ic"><use href="#i-refresh" /></svg> Foto ulang
                    </button>
                    <label class="lp-btn lp-btn--ghost" id="btn-file">
                        <svg class="ic"><use href="#i-camera" /></svg> Kamera HP
                        <input type="file" accept="image/*" capture="environment" id="file-input" hidden>
                    </label>
                </div>
                <canvas id="photo-canvas" hidden></canvas>
            </section>

            {{-- ---------- 3. Detail ---------- --}}
            <section class="lp-card is-locked" id="step-detail">
                <div class="lp-step">
                    <span class="lp-step-no">3</span>
                    <div>
                        <h2>Detail kejadian</h2>
                        <p class="lp-status">Lengkapi informasi bencana.</p>
                    </div>
                </div>

                <div class="lp-field">
                    <span class="lp-label">Jenis bencana <i>*</i></span>
                    <div class="lp-chips">
                        @foreach ($jenisBencana as $jenis => $warna)
                            <label class="lp-chip">
                                <input type="radio" name="jenis_bencana" value="{{ $jenis }}" required>
                                <span><i style="background: {{ $warna }}"></i>{{ $jenis }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="lp-field">
                    <span class="lp-label">Waktu kejadian <i>*</i></span>
                    <input type="datetime-local" name="waktu_kejadian" id="waktu-kejadian" required>
                </label>

                <label class="lp-field">
                    <span class="lp-label">Lokasi / alamat <i>*</i></span>
                    <input type="text" name="lokasi" maxlength="255" required
                        placeholder="Contoh: Dusun Sukamaju, Desa Cibeureum, Kec. Banjar">
                </label>

                <label class="lp-field">
                    <span class="lp-label">Keterangan</span>
                    <textarea name="keterangan" rows="4" maxlength="3000"
                        placeholder="Kondisi di lapangan, dampak, korban, akses jalan, kebutuhan mendesak…"></textarea>
                </label>

                <div class="lp-error" id="form-error" hidden></div>
            </section>

            <div class="lp-submit-bar">
                <button type="submit" class="lp-submit" id="btn-submit" disabled>
                    <span>Kirim Laporan</span>
                    <svg class="ic"><use href="#i-arrow-right" /></svg>
                </button>
                <small id="submit-hint">Lengkapi lokasi, foto, dan detail kejadian.</small>
            </div>
        </form>
    </main>

    {{-- ================= TAB: Laporan saya ================= --}}
    <main class="lp-main" id="tab-saya" hidden>
        <ul class="lp-list" id="list-saya">
            @forelse ($laporanSaya as $l)
                <li class="lp-item">
                    <span class="lp-dot" style="background: {{ $l->warna }}"></span>
                    <div class="lp-item-body">
                        <strong>{{ $l->jenis_bencana }} · {{ $l->lokasi }}</strong>
                        <small>{{ $l->kode }} · {{ $l->waktu_kejadian->format('d/m/Y H:i') }}</small>
                        @if ($l->catatan_verifikasi)
                            <small class="lp-note">Catatan admin: {{ $l->catatan_verifikasi }}</small>
                        @endif
                    </div>
                    <span class="lp-badge" style="--c: {{ $l->status_warna }}">{{ $l->status_label }}</span>
                </li>
            @empty
                <li class="lp-empty" id="empty-saya">Belum ada laporan.</li>
            @endforelse
        </ul>
    </main>

    {{-- ================= Berhasil ================= --}}
    {{-- ================= Sedang mengirim ================= --}}
    <div class="lp-sending" id="sending" hidden role="status" aria-live="polite">
        <div class="lp-sending-card">
            <div class="lp-sending-anim" aria-hidden="true"><span></span><span></span><span></span></div>
            <h2>Mengirim laporan</h2>
            <p id="sending-text">Menyiapkan laporan…</p>
            <div class="lp-progress"><span id="sending-bar"></span></div>
            <div class="lp-sending-meta">
                <span id="sending-persen">0%</span>
                <span>Jangan tutup halaman ini</span>
            </div>
        </div>
    </div>

    <div class="lp-success" id="success" hidden>
        <div class="lp-success-card">
            <span class="lp-success-icon"><svg class="ic"><use href="#i-check" /></svg></span>
            <h2>Laporan terkirim</h2>
            <p id="success-text">Laporan sedang menunggu verifikasi admin.</p>
            <button type="button" class="lp-submit" id="btn-new">Buat laporan baru</button>
            <button type="button" class="lp-btn lp-btn--ghost" id="btn-see-mine">Lihat laporan saya</button>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window.LAPOR = {
            storeUrl: @json(route('bencana.lapor.store')),
            center: @json(config('webgis.center')),
            appName: @json(config('webgis.app_name')),
        };
    </script>
    <script src="{{ asset('js/notifikasi.js') }}?v={{ filemtime(public_path('js/notifikasi.js')) }}"></script>
    <script src="{{ asset('js/bencana/lapor.js') }}?v={{ filemtime(public_path('js/bencana/lapor.js')) }}"></script>
</body>

</html>

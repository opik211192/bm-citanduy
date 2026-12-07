@extends('layouts.app')
@section('title', 'Laporan ' . $laporan->kode)

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link rel="stylesheet" href="{{ asset('css/bencana-admin.css') }}?v={{ filemtime(public_path('css/bencana-admin.css')) }}">
@endpush

@section('content')
<div class="container-fluid ba">
    <div class="ba-head">
        <div>
            <a href="{{ route('bencana.admin.index') }}" class="ba-back"><i class="fas fa-arrow-left mr-1"></i> Semua laporan</a>
            <h3>
                <i class="ba-dot" style="background: {{ $laporan->warna }}"></i>
                {{ $laporan->jenis_bencana }} — {{ $laporan->lokasi }}
            </h3>
            <small>{{ $laporan->kode }} · dilaporkan {{ $laporan->created_at->format('d/m/Y H:i') }} ({{ $laporan->created_at->diffForHumans() }})</small>
        </div>
        <span class="ba-badge ba-badge--lg" style="--c: {{ $laporan->status_warna }}">{{ $laporan->status_label }}</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        {{-- Kiri: foto + data --}}
        <div class="col-lg-6 mb-3">
            <div class="card ba-card">
                <a href="{{ $laporan->foto_url }}" target="_blank" title="Buka foto ukuran penuh">
                    <img src="{{ $laporan->foto_url }}" alt="Foto kejadian" class="ba-photo">
                </a>
                <div class="card-body">
                    <dl class="ba-dl">
                        <dt>Jenis bencana</dt><dd>{{ $laporan->jenis_bencana }}</dd>
                        <dt>Waktu kejadian</dt><dd>{{ $laporan->waktu_kejadian->format('d/m/Y H:i') }} WIB</dd>
                        <dt>Lokasi</dt><dd>{{ $laporan->lokasi }}</dd>
                        <dt>Koordinat</dt>
                        <dd>
                            {{ number_format($laporan->lat, 6) }}, {{ number_format($laporan->lng, 6) }}
                            <small class="text-muted">
                                ({{ $laporan->sumber_lokasi === 'gps' ? 'GPS' . ($laporan->akurasi ? ' ±' . round($laporan->akurasi) . ' m' : '') : 'dipilih manual' }})
                            </small>
                        </dd>
                        <dt>Keterangan</dt><dd class="ba-pre">{{ $laporan->keterangan ?: '-' }}</dd>
                        <dt>Pelapor</dt>
                        <dd>
                            {{ $laporan->pelapor->name ?? '-' }}
                            @if ($laporan->pelapor?->unit)
                                <br><small class="text-muted">{{ $laporan->pelapor->unit->nama }}</small>
                            @endif
                        </dd>
                        @if ($laporan->waktu_foto)
                            <dt>Waktu foto</dt><dd>{{ $laporan->waktu_foto->format('d/m/Y H:i') }}</dd>
                        @endif
                        @if ($laporan->diverifikasi_pada)
                            <dt>{{ $laporan->status === 'ditolak' ? 'Ditolak' : 'Diverifikasi' }} oleh</dt>
                            <dd>{{ $laporan->verifikator->name ?? '-' }} · {{ $laporan->diverifikasi_pada->format('d/m/Y H:i') }}</dd>
                        @endif
                        @if ($laporan->catatan_verifikasi)
                            <dt>Catatan</dt><dd class="ba-pre">{{ $laporan->catatan_verifikasi }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        {{-- Kanan: peta + verifikasi --}}
        <div class="col-lg-6 mb-3">
            <div class="card ba-card mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <b>Lokasi di peta</b>
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $laporan->lat }},{{ $laporan->lng }}" target="_blank" rel="noopener" class="btn btn-xs btn-light">
                        <i class="fas fa-location-arrow mr-1"></i> Rute
                    </a>
                </div>
                <div id="ba-map" class="ba-map ba-map--lg"></div>
                @if ($sekitar->isNotEmpty())
                    <div class="ba-legend"><span><i style="border-color:#94a3b8"></i>{{ $sekitar->count() }} laporan {{ $laporan->jenis_bencana }} lain di sekitar (±5 km)</span></div>
                @endif
            </div>

            @can('verify laporan bencana')
                <div class="card ba-card ba-verif-card">
                    <div class="card-header py-2"><b>Verifikasi</b></div>
                    <div class="card-body">
                        @if ($laporan->status !== 'menunggu')
                            <p class="text-muted small mb-2">Laporan ini sudah {{ strtolower($laporan->status_label) }}. Anda masih bisa mengubah keputusannya.</p>
                        @endif
                        <form method="POST" action="{{ route('bencana.admin.verifikasi', $laporan) }}" id="form-verif" novalidate>
                            @csrf
                            {{-- diisi JS: tombol yang ditekan dinonaktifkan saat memuat, jadi nilainya dikirim lewat sini --}}
                            <input type="hidden" name="keputusan" id="input-keputusan">
                            <div class="form-group">
                                <label class="small font-weight-bold">Catatan <span class="text-muted font-weight-normal">(wajib bila ditolak)</span></label>
                                <textarea name="catatan" id="catatan-verif" rows="3" class="form-control" placeholder="Catatan untuk pelapor…">{{ old('catatan', $laporan->catatan_verifikasi) }}</textarea>
                                <div class="invalid-feedback" id="catatan-error">Isi alasan penolakan dulu.</div>
                            </div>
                            <div class="ba-verif-btns">
                                <button type="submit" data-keputusan="terima" data-loading="Memverifikasi…" class="btn btn-success" @disabled($laporan->status === 'terverifikasi')>
                                    <i class="fas fa-check mr-1"></i> Verifikasi &amp; tampilkan di peta
                                </button>
                                <button type="submit" data-keputusan="tolak" data-loading="Menolak…" class="btn btn-outline-danger" @disabled($laporan->status === 'ditolak')>
                                    <i class="fas fa-times mr-1"></i> Tolak
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- lapisan memuat saat keputusan sedang disimpan --}}
                    <div class="ba-verif-loading" id="verif-loading" hidden role="status" aria-live="polite">
                        <span class="ba-spinner" aria-hidden="true"></span>
                        <b id="verif-loading-judul">Menyimpan keputusan…</b>
                        <small>Notifikasi ke pelapor &amp; grup WhatsApp dikirim otomatis.</small>
                    </div>
                </div>
            @endcan

            @can('delete laporan bencana')
                <form method="POST" action="{{ route('bencana.admin.destroy', $laporan) }}" class="mt-3 text-right" id="form-hapus"
                    data-confirm="Hapus laporan {{ $laporan->kode }} beserta fotonya? Tindakan ini tidak bisa dibatalkan.">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-link btn-sm text-danger" data-loading="Menghapus…"><i class="fas fa-trash-alt mr-1"></i> Hapus laporan</button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    /* Animasi memuat saat Verifikasi / Tolak / Hapus ditekan */
    (function () {
        function tombolMemuat(btn) {
            btn.dataset.html = btn.innerHTML;
            btn.innerHTML = `<span class="ba-spinner ba-spinner--sm" aria-hidden="true"></span> ${btn.dataset.loading}`;
            btn.classList.add('is-loading');
        }

        const form = document.getElementById('form-verif');
        if (form) {
            const catatan = document.getElementById('catatan-verif');
            catatan.addEventListener('input', () => catatan.classList.remove('is-invalid'));

            form.addEventListener('submit', function (e) {
                const btn = e.submitter;
                if (!btn || form.dataset.sending) return e.preventDefault();

                // tolak wajib ada catatan: cek di sini supaya tidak perlu bolak-balik ke server
                if (btn.dataset.keputusan === 'tolak' && !catatan.value.trim()) {
                    e.preventDefault();
                    catatan.classList.add('is-invalid');
                    catatan.focus();
                    return;
                }

                catatan.classList.remove('is-invalid');
                document.getElementById('input-keputusan').value = btn.dataset.keputusan;
                form.dataset.sending = '1';
                tombolMemuat(btn);
                form.querySelectorAll('button[type=submit]').forEach((b) => (b.disabled = true));
                document.getElementById('verif-loading-judul').textContent =
                    btn.dataset.keputusan === 'terima' ? 'Memverifikasi laporan…' : 'Menolak laporan…';
                document.getElementById('verif-loading').hidden = false;
            });
        }

        const hapus = document.getElementById('form-hapus');
        if (hapus) {
            hapus.addEventListener('submit', function (e) {
                if (!confirm(hapus.dataset.confirm)) return e.preventDefault();
                const btn = hapus.querySelector('button');
                tombolMemuat(btn);
                setTimeout(() => (btn.disabled = true), 0); // nonaktif setelah form terkirim
            });
        }
    })();
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    (function () {
        const lap = @json($petaData['laporan']);
        const sekitar = @json($petaData['sekitar']);

        const map = L.map('ba-map').setView([lap.lat, lap.lng], 16);
        L.tileLayer('https://{s}.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
            maxZoom: 20, subdomains: ['mt0', 'mt1', 'mt2', 'mt3'], attribution: '&copy; Google'
        }).addTo(map);

        const esc = (s) => { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; };

        sekitar.forEach((s) => L.circleMarker([s.lat, s.lng], {
            radius: 6, weight: 2, color: '#fff', fillColor: s.warna, fillOpacity: .7
        }).addTo(map).bindTooltip(`${esc(s.kode)}<br><b>${esc(s.jenis)}</b> · ${esc(s.lokasi)}`).on('click', () => location = s.url));

        if (lap.akurasi) L.circle([lap.lat, lap.lng], { radius: lap.akurasi, color: '#0ea5e9', weight: 1, fillOpacity: .1 }).addTo(map);
        L.circleMarker([lap.lat, lap.lng], { radius: 10, weight: 3, color: '#fff', fillColor: lap.warna, fillOpacity: 1 }).addTo(map);
    })();
</script>
@endpush

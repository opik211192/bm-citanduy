@extends('layouts.app')
@section('title', 'Laporan Bencana')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link rel="stylesheet" href="{{ asset('css/bencana-admin.css') }}?v={{ filemtime(public_path('css/bencana-admin.css')) }}">
@endpush

@section('content')
@php
    $statusCfg = config('bencana.status');
    $total = $jumlahStatus->sum();
    $q = fn (array $extra) => route('bencana.admin.index', array_filter(array_merge(request()->except('page'), $extra), fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="container-fluid ba">
    <div class="ba-head">
        <div>
            <h3>Laporan Bencana</h3>
            <small>Verifikasi laporan dari lapangan. Hanya laporan <b>terverifikasi</b> yang tampil di peta Home.</small>
        </div>
        @can('create laporan bencana')
            <a href="{{ route('bencana.lapor') }}" class="btn btn-danger btn-sm"><i class="fas fa-camera mr-1"></i> Lapor Bencana</a>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    {{-- Tab status --}}
    <div class="ba-tabs">
        <a href="{{ $q(['status' => null]) }}" class="{{ empty($filter['status']) ? 'is-active' : '' }}">
            Semua <span>{{ $total }}</span>
        </a>
        @foreach ($statusCfg as $key => $s)
            <a href="{{ $q(['status' => $key]) }}" class="{{ ($filter['status'] ?? null) === $key ? 'is-active' : '' }}">
                <i style="background: {{ $s['warna'] }}"></i>{{ $s['label'] }} <span>{{ $jumlahStatus[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form class="ba-filter" method="GET">
        <input type="hidden" name="status" value="{{ $filter['status'] ?? '' }}">
        <div>
            <label>Dari tanggal</label>
            <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div>
            <label>Sampai</label>
            <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div>
            <label>Jenis</label>
            <select name="jenis" class="form-control form-control-sm">
                <option value="">Semua jenis</option>
                @foreach (config('bencana.jenis') as $jenis => $warna)
                    <option value="{{ $jenis }}" @selected(($filter['jenis'] ?? '') === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>
        </div>
        <div class="ba-filter-q">
            <label>Cari</label>
            <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Kode, lokasi, keterangan…" class="form-control form-control-sm">
        </div>
        <div class="ba-filter-btn">
            <button class="btn btn-sm btn-dark"><i class="fas fa-filter mr-1"></i> Terapkan</button>
            <a href="{{ route('bencana.admin.index') }}" class="btn btn-sm btn-light">Reset</a>
        </div>
    </form>

    <div class="row">
        {{-- Peta ringkasan --}}
        <div class="col-lg-5 mb-3">
            <div class="card ba-card h-100">
                <div class="card-header py-2"><b>Peta</b> <small class="text-muted">— laporan di halaman ini</small></div>
                <div id="ba-map" class="ba-map"></div>
                <div class="ba-legend">
                    @foreach ($statusCfg as $s)
                        <span><i style="border-color: {{ $s['warna'] }}"></i>{{ $s['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Tabel --}}
        <div class="col-lg-7 mb-3">
            <div class="card ba-card">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 ba-table">
                        <thead>
                            <tr>
                                <th style="width:64px">Foto</th>
                                <th>Kejadian</th>
                                <th>Pelapor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporan as $l)
                                <tr data-href="{{ route('bencana.admin.show', $l) }}" data-id="{{ $l->id }}">
                                    <td><img src="{{ $l->foto_url }}" alt="" class="ba-thumb" loading="lazy"></td>
                                    <td>
                                        <div class="ba-jenis"><i style="background: {{ $l->warna }}"></i>{{ $l->jenis_bencana }}</div>
                                        <div class="ba-lokasi">{{ $l->lokasi }}</div>
                                        <small class="text-muted">{{ $l->kode }} · {{ $l->waktu_kejadian->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td>
                                        {{ $l->pelapor->name ?? '-' }}<br>
                                        <small class="text-muted">{{ $l->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td><span class="ba-badge" style="--c: {{ $l->status_warna }}">{{ $l->status_label }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-5">Tidak ada laporan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($laporan->hasPages())
                    <div class="card-footer py-2">{{ $laporan->links('pagination::bootstrap-4') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    (function () {
        const data = @json($petaData);

        const map = L.map('ba-map').setView(@json(config('webgis.center')), 9);
        L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
            maxZoom: 20, subdomains: ['mt0', 'mt1', 'mt2', 'mt3'], attribution: '&copy; Google'
        }).addTo(map);

        const esc = (s) => { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; };
        const markers = {};
        data.forEach((d) => {
            // isi = warna jenis bencana, cincin = warna status
            markers[d.id] = L.circleMarker([d.lat, d.lng], {
                radius: 7, weight: 3, color: d.status_warna, fillColor: d.warna, fillOpacity: 1
            }).addTo(map).bindTooltip(`<b>${esc(d.jenis)}</b><br>${esc(d.lokasi)}`)
              .on('click', () => window.location = d.url);
        });
        if (data.length) map.fitBounds(L.latLngBounds(data.map((d) => [d.lat, d.lng])), { padding: [30, 30], maxZoom: 14 });

        // klik baris -> buka detail, arahkan kursor -> sorot titik
        document.querySelectorAll('.ba-table tr[data-href]').forEach((tr) => {
            tr.addEventListener('click', () => window.location = tr.dataset.href);
            tr.addEventListener('mouseenter', () => markers[tr.dataset.id]?.setRadius(11).bringToFront());
            tr.addEventListener('mouseleave', () => markers[tr.dataset.id]?.setRadius(7));
        });
    })();
</script>
@endpush

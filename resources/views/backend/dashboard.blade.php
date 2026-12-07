@extends('layouts.app')
@section('title', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
@endpush

@section('content')
@php
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
@endphp

<div class="container-fluid db">

    {{-- ================= Header ================= --}}
    <div class="db-head">
        <div>
            <h3>Dashboard</h3>
            <p>{{ $salam }}, <b>{{ auth()->user()->name }}</b> · {{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        <div class="db-head-actions">
            <a href="{{ route('home') }}" class="btn btn-sm btn-light border"><i class="fas fa-map mr-1"></i> Buka Peta</a>
            @can('view laporan bencana')
                <a href="{{ route('bencana.admin.index', ['status' => 'menunggu']) }}" class="btn btn-sm btn-dark">
                    <i class="fas fa-clipboard-check mr-1"></i> Verifikasi Laporan
                </a>
            @endcan
        </div>
    </div>

    {{-- ================= Angka utama ================= --}}
    <div class="db-kpis">
        @if ($bencana)
            <a href="{{ route('bencana.admin.index', ['status' => 'menunggu']) }}" class="db-kpi {{ $bencana['status']['menunggu']['total'] ? 'is-alert' : '' }}"
                data-live-alert="bencana-menunggu" data-live-alert-class="is-alert">
                <span class="db-kpi-icon"><i class="fas fa-bell"></i></span>
                <span class="db-kpi-label">Menunggu verifikasi</span>
                <span class="db-kpi-value" data-live-count="bencana-menunggu">{{ $fmt($bencana['status']['menunggu']['total']) }}</span>
                <span class="db-kpi-sub">laporan bencana perlu dicek</span>
            </a>
            <a href="{{ route('bencana.admin.index') }}" class="db-kpi">
                <span class="db-kpi-icon"><i class="fas fa-house-flood-water"></i></span>
                <span class="db-kpi-label">Laporan bencana</span>
                <span class="db-kpi-value">{{ $fmt($bencana['total']) }}</span>
                <span class="db-kpi-sub">{{ $fmt($bencana['bulan_ini']) }} kejadian bulan ini</span>
            </a>
        @endif
        <a href="{{ auth()->user()->can('view infrastruktur') ? route('aset.index') : '#' }}" class="db-kpi">
            <span class="db-kpi-icon"><i class="fas fa-building"></i></span>
            <span class="db-kpi-label">Infrastruktur</span>
            <span class="db-kpi-value">{{ $fmt($ringkasan['infrastruktur']) }}</span>
            <span class="db-kpi-sub">aset tercatat</span>
        </a>
        <a href="{{ auth()->user()->can('view airbaku') ? route('airbaku.index') : '#' }}" class="db-kpi">
            <span class="db-kpi-icon"><i class="fas fa-tint"></i></span>
            <span class="db-kpi-label">Air baku (SIATAB)</span>
            <span class="db-kpi-value">{{ $fmt($ringkasan['air_baku']) }}</span>
            <span class="db-kpi-sub">titik air baku</span>
        </a>
        @if (!is_null($ringkasan['benchmark']))
            <a href="{{ auth()->user()->can('view benchmark') ? route('bm.index') : '#' }}" class="db-kpi">
                <span class="db-kpi-icon"><i class="fas fa-map-marked-alt"></i></span>
                <span class="db-kpi-label">Benchmark</span>
                <span class="db-kpi-value">{{ $fmt($ringkasan['benchmark']) }}</span>
                <span class="db-kpi-sub">titik BM</span>
            </a>
        @else
            <div class="db-kpi">
                <span class="db-kpi-icon"><i class="fas fa-users"></i></span>
                <span class="db-kpi-label">Pengguna</span>
                <span class="db-kpi-value">{{ $fmt($ringkasan['user']) }}</span>
                <span class="db-kpi-sub">akun terdaftar</span>
            </div>
        @endif
    </div>

    {{-- ================= Laporan Bencana ================= --}}
    @if ($bencana)
        <h5 class="db-section">Laporan Bencana</h5>

        <div class="row">
            {{-- Tren --}}
            <div class="col-xl-8 mb-3">
                <div class="db-card h-100">
                    <div class="db-card-head">
                        <div>
                            <h6>Laporan per hari</h6>
                            <small>{{ $bencana['hari_tren'] }} hari terakhir, berdasarkan waktu kejadian</small>
                        </div>
                        <span class="db-card-figure">{{ $fmt($bencana['tren']->sum('total')) }} <small>laporan</small></span>
                    </div>
                    <div class="db-chart">
                        <canvas id="chart-tren" aria-label="Grafik jumlah laporan bencana per hari" role="img"></canvas>
                    </div>
                </div>
            </div>

            {{-- Status --}}
            <div class="col-xl-4 mb-3">
                <div class="db-card h-100">
                    <div class="db-card-head">
                        <div>
                            <h6>Status verifikasi</h6>
                            <small>Semua laporan</small>
                        </div>
                    </div>
                    @php $maxStatus = max(1, $bencana['status']->max('total')); @endphp
                    <ul class="db-bars">
                        @foreach ($bencana['status'] as $key => $s)
                            <li>
                                <a href="{{ route('bencana.admin.index', ['status' => $key]) }}">
                                    <span class="db-bar-label"><i class="db-dot" style="background: {{ $s['warna'] }}"></i>{{ $s['label'] }}</span>
                                    <span class="db-bar-value">{{ $fmt($s['total']) }}</span>
                                    <span class="db-bar-track"><span style="width: {{ $s['total'] / $maxStatus * 100 }}%; background: {{ $s['warna'] }}"></span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <div class="db-subhead">Menunggu paling lama</div>
                    @forelse ($bencana['menunggu'] as $l)
                        <a href="{{ route('bencana.admin.show', $l) }}" class="db-queue">
                            <i class="db-dot" style="background: {{ $l->warna }}"></i>
                            <span class="db-queue-text">
                                <b>{{ $l->jenis_bencana }} · {{ $l->lokasi }}</b>
                                <small>{{ $l->pelapor->name ?? '-' }} · {{ $l->created_at->diffForHumans() }}</small>
                            </span>
                            <i class="fas fa-chevron-right db-queue-go"></i>
                        </a>
                    @empty
                        <div class="db-empty db-empty--sm"><i class="fas fa-check-circle"></i> Tidak ada laporan yang menunggu.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Peta --}}
            <div class="col-xl-8 mb-3">
                <div class="db-card db-card--flush h-100">
                    <div class="db-card-head">
                        <div>
                            <h6>Sebaran laporan</h6>
                            <small>90 hari terakhir · isi = jenis bencana, cincin = status</small>
                        </div>
                        <div class="db-legend">
                            @foreach (config('bencana.status') as $s)
                                <span><i class="db-ring" style="border-color: {{ $s['warna'] }}"></i>{{ $s['label'] }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div id="db-map" class="db-map">
                        @if ($bencana['peta']->isEmpty())
                            <div class="db-map-empty">Belum ada laporan dalam 90 hari terakhir.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Per jenis --}}
            <div class="col-xl-4 mb-3">
                <div class="db-card h-100">
                    <div class="db-card-head">
                        <div>
                            <h6>Per jenis bencana</h6>
                            <small>Semua laporan</small>
                        </div>
                    </div>
                    @if ($bencana['per_jenis']->isEmpty())
                        <div class="db-empty"><i class="fas fa-inbox"></i> Belum ada laporan bencana.</div>
                    @else
                        @include('backend.partials.bar-list', ['items' => $bencana['per_jenis']])
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ================= Data Aset ================= --}}
    @if ($aset || $airBaku)
        <h5 class="db-section">Data Aset</h5>
        <div class="row">
            @if ($aset)
                <div class="col-xl-6 mb-3">
                    <div class="db-card h-100">
                        <div class="db-card-head">
                            <div>
                                <h6>Infrastruktur per jenis</h6>
                                <small>{{ $fmt($ringkasan['infrastruktur']) }} aset</small>
                            </div>
                            <a href="{{ route('aset.index') }}" class="db-link">Lihat data <i class="fas fa-arrow-right"></i></a>
                        </div>
                        @include('backend.partials.bar-list', ['items' => $aset['per_jenis']])

                        <div class="db-subhead">Kondisi</div>
                        @include('backend.partials.segment-bar', ['items' => $aset['kondisi']])
                    </div>
                </div>
            @endif

            @if ($airBaku)
                <div class="col-xl-6 mb-3">
                    <div class="db-card h-100">
                        <div class="db-card-head">
                            <div>
                                <h6>Air baku per jenis</h6>
                                <small>{{ $fmt($ringkasan['air_baku']) }} titik</small>
                            </div>
                            <a href="{{ route('airbaku.index') }}" class="db-link">Lihat data <i class="fas fa-arrow-right"></i></a>
                        </div>
                        @include('backend.partials.bar-list', ['items' => $airBaku['per_jenis']])

                        <div class="db-subhead">Status operasi</div>
                        @include('backend.partials.segment-bar', ['items' => $airBaku['operasi']])
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if ($bencana)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    window.DASHBOARD = {
        tren: @json($bencana['tren']),
        peta: @json($bencana['peta']),
        center: @json(config('webgis.center')),
    };
</script>
<script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
@endif
@endpush

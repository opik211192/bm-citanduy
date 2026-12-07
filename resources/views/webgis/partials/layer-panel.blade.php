@php
    $colors = config('webgis');
    $grupTambahan = collect(config('webgis.layer_tambahan', []));
    // simbol legenda untuk layer tambahan: titik -> bulatan, garis -> garis, area -> kotak (putus-putus bila garis_putus)
    $simbol = fn (array $l) => match ($l['tipe']) {
        'titik' => 'dot',
        'garis' => 'line',
        default => !empty($l['garis_putus']) ? 'dash' : 'area',
    };
    $colorOf = fn (array $map, $key) => $map[strtolower(trim((string) $key))] ?? $map['default'];
@endphp

<div class="panel-backdrop" id="panel-backdrop"></div>

<aside class="gis-panel" id="layer-panel" aria-label="Daftar layer">
    <div class="lp-header">
        <div class="lp-title">
            <svg class="ic"><use href="#i-layers" /></svg>
            <span>Layer</span>
            <span class="lp-active" id="active-layer-count"></span>
        </div>
        <div class="lp-header-actions">
            <button type="button" class="lp-text-btn" id="clear-layers" hidden>Matikan semua</button>
            <button type="button" class="tb-icon-btn tb-icon-btn--light lp-close" id="close-layer-panel" title="Tutup panel">
                <svg class="ic"><use href="#i-x" /></svg>
            </button>
        </div>
    </div>

    <div class="lp-body">

        {{-- ================= BENCANA (laporan terverifikasi) ================= --}}
        <section class="lp-group lp-group--bencana" data-group="bencana">
            <div class="lp-group-head" data-collapse>
                <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                <input type="checkbox" class="lp-check" data-group-toggle="bencana" title="Pilih semua">
                <span class="lp-group-title">Laporan Bencana</span>
                <span class="lp-count" data-count-key="bencana-total">–</span>
            </div>
            <div class="lp-group-body">
                <div class="lp-daterange" id="bencana-filter">
                    <svg class="ic"><use href="#i-calendar" /></svg>
                    <input type="date" id="bencana-dari" value="{{ $bencanaDari }}" max="{{ $bencanaSampai }}" aria-label="Dari tanggal">
                    <span>–</span>
                    <input type="date" id="bencana-sampai" value="{{ $bencanaSampai }}" max="{{ $bencanaSampai }}" aria-label="Sampai tanggal">
                </div>
                <div class="lp-presets">
                    <button type="button" data-preset="7">7 hari</button>
                    <button type="button" data-preset="30" class="is-active">30 hari</button>
                    <button type="button" data-preset="365">1 tahun</button>
                    <button type="button" data-preset="all">Semua</button>
                </div>
                @foreach (config('bencana.jenis') as $jenis => $warna)
                    @include('webgis.partials.layer-item', [
                        'layer' => 'bencana', 'value' => $jenis, 'label' => $jenis,
                        'color' => $warna, 'swatch' => 'dot', 'countKey' => 'bencana:' . $jenis,
                    ])
                @endforeach
            </div>
        </section>

        {{-- ================= DAS CITANDUY ================= --}}
        <section class="lp-group" data-group="das-citanduy">
            <div class="lp-group-head" data-collapse>
                <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                <span class="lp-group-title">DAS Citanduy</span>
            </div>
            <div class="lp-group-body">
                @include('webgis.partials.layer-item', [
                    'layer' => 'das', 'value' => 'batas', 'label' => 'Batas DAS',
                    'color' => $colors['das_color'], 'swatch' => 'dash',
                ])
                @foreach ($grupTambahan->where('sisip_ke', 'das-citanduy') as $grup)
                    @foreach ($grup['layers'] as $l)
                        @include('webgis.partials.layer-item', [
                            'layer' => 'tambahan', 'value' => $l['key'], 'label' => $l['label'],
                            'color' => $l['warna_legenda'] ?? $l['warna'], 'swatch' => $simbol($l),
                        ])
                    @endforeach
                @endforeach

                <div class="lp-sub is-collapsed" data-group="sungai">
                    <div class="lp-sub-head" data-collapse>
                        <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                        <input type="checkbox" class="lp-check" data-group-toggle="sungai" title="Semua orde">
                        <span class="lp-swatch lp-swatch--line" style="--c: {{ $colors['sungai_colors'][2] }}"></span>
                        <span class="lp-label">Sungai</span>
                        <span class="lp-count">{{ count($ordes) }} orde</span>
                    </div>
                    <div class="lp-sub-body">
                        @foreach ($ordes as $orde)
                            @include('webgis.partials.layer-item', [
                                'layer' => 'sungai', 'value' => $orde, 'label' => 'Orde ' . $orde,
                                'color' => $colors['sungai_colors'][$orde] ?? $colors['sungai_colors']['default'],
                                'swatch' => 'line',
                            ])
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= DATA INFRASTRUKTUR ================= --}}
        <section class="lp-group" data-group="aset">
            <div class="lp-group-head" data-collapse>
                <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                <input type="checkbox" class="lp-check" data-group-toggle="aset" title="Pilih semua">
                <span class="lp-group-title">Data Infrastruktur</span>
                <span class="lp-count">{{ number_format($asetCounts->sum(), 0, ',', '.') }}</span>
            </div>
            <div class="lp-group-body">
                @foreach ($jenisPekerjaanAset as $jenis)
                    @include('webgis.partials.layer-item', [
                        'layer' => 'aset', 'value' => $jenis, 'label' => ucwords(strtolower($jenis)),
                        'color' => $colorOf($colors['aset_colors'], $jenis), 'swatch' => 'dot',
                        'count' => $asetCounts[$jenis] ?? 0,
                    ])
                @endforeach
            </div>
        </section>

        {{-- ================= AIR BAKU ================= --}}
        <section class="lp-group" data-group="airbaku">
            <div class="lp-group-head" data-collapse>
                <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                <input type="checkbox" class="lp-check" data-group-toggle="airbaku" title="Pilih semua">
                <span class="lp-group-title">Air Baku <small>SIATAB</small></span>
                <span class="lp-count">{{ number_format($airBakuCounts->sum(), 0, ',', '.') }}</span>
            </div>
            <div class="lp-group-body">
                @foreach ($jenisAirBaku as $jenis)
                    @include('webgis.partials.layer-item', [
                        'layer' => 'airbaku', 'value' => $jenis, 'label' => $jenis,
                        'color' => $colorOf($colors['airbaku_colors'], $jenis), 'swatch' => 'dot',
                        'count' => $airBakuCounts[$jenis] ?? 0,
                    ])
                @endforeach
            </div>
        </section>

        {{-- ================= DAERAH IRIGASI ================= --}}
        <section class="lp-group" data-group="irigasi">
            <div class="lp-group-head" data-collapse>
                <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                <input type="checkbox" class="lp-check" data-group-toggle="irigasi" title="Pilih semua">
                <span class="lp-group-title">Daerah Irigasi</span>
            </div>
            <div class="lp-group-body">
                @foreach ($colors['irigasi'] as $di)
                    <div class="lp-sub is-collapsed" data-group="irigasi-{{ $di['key'] }}">
                        <div class="lp-sub-head" data-collapse>
                            <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                            <input type="checkbox" class="lp-check" data-group-toggle="irigasi-{{ $di['key'] }}" title="Semua">
                            <span class="lp-swatch lp-swatch--area" style="--c: {{ $di['layers']['area']['color'] ?? '#94a3b8' }}"></span>
                            <span class="lp-label">DI {{ $di['label'] }}</span>
                        </div>
                        <div class="lp-sub-body">
                            @foreach (['area' => ['Area', 'area'], 'bangunan' => ['Bangunan', 'dot'], 'jaringan' => ['Jaringan Saluran', 'line']] as $type => [$label, $swatch])
                                @isset($di['layers'][$type])
                                    @include('webgis.partials.layer-item', [
                                        'layer' => 'irigasi', 'value' => $di['key'] . ':' . $type, 'label' => $label,
                                        'color' => $di['layers'][$type]['color'], 'swatch' => $swatch,
                                    ])
                                @endisset
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ================= LAYER TAMBAHAN (config/webgis.php -> layer_tambahan) ================= --}}
        @foreach ($grupTambahan->whereNull('sisip_ke') as $grup)
            <section class="lp-group is-collapsed" data-group="tambahan-{{ $grup['key'] }}">
                <div class="lp-group-head" data-collapse>
                    <svg class="ic lp-chevron"><use href="#i-chevron" /></svg>
                    <input type="checkbox" class="lp-check" data-group-toggle="tambahan-{{ $grup['key'] }}" title="Pilih semua">
                    <span class="lp-group-title">{{ $grup['label'] }}</span>
                    <span class="lp-count">{{ count($grup['layers']) }}</span>
                </div>
                <div class="lp-group-body">
                    @foreach ($grup['layers'] as $l)
                        @include('webgis.partials.layer-item', [
                            'layer' => 'tambahan', 'value' => $l['key'], 'label' => $l['label'],
                            'color' => $l['warna_legenda'] ?? $l['warna'], 'swatch' => $simbol($l),
                        ])
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="lp-footer">
        Klik titik/garis di peta untuk melihat informasi.
    </div>
</aside>

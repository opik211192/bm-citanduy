<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $laporan->kode }} — {{ config('webgis.app_name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 "Inter", system-ui, sans-serif; color: #0f172a; background: #fff; }
        .photo { display: block; width: 100%; max-height: 380px; object-fit: contain; background: #0b1324; }
        .wrap { padding: 18px 20px 28px; }
        .head { display: flex; gap: 12px; align-items: flex-start; }
        .dot { width: 14px; height: 14px; margin-top: 5px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 0 0 2px #fff, 0 0 0 3px rgba(15,23,42,.15); }
        h1 { margin: 0; font-size: 19px; line-height: 1.3; }
        .sub { color: #64748b; font-size: 13px; margin-top: 2px; }
        .badge { display: inline-block; margin-top: 10px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff); }
        dl { display: grid; grid-template-columns: 130px 1fr; gap: 10px 14px; margin: 20px 0 0; padding-top: 16px; border-top: 1px solid #e2e8f0; }
        dt { color: #64748b; }
        dd { margin: 0; font-weight: 500; white-space: pre-line; word-break: break-word; }
        .actions { display: flex; gap: 8px; margin-top: 22px; }
        .btn { flex: 1; display: inline-flex; justify-content: center; align-items: center; height: 38px; border-radius: 8px; border: 1px solid #e2e8f0; color: #334155; text-decoration: none; font-weight: 600; font-size: 13px; }
        .btn:hover { background: #f1f5f9; }
        .btn--dark { background: #0f172a; border-color: #0f172a; color: #fff; }
        .btn--dark:hover { background: #1e293b; }
    </style>
</head>

<body>
    <a href="{{ $laporan->foto_url }}" target="_blank" title="Buka foto ukuran penuh">
        <img src="{{ $laporan->foto_url }}" alt="Foto kejadian" class="photo">
    </a>
    <div class="wrap">
        <div class="head">
            <span class="dot" style="background: {{ $laporan->warna }}"></span>
            <div>
                <h1>{{ $laporan->jenis_bencana }} — {{ $laporan->lokasi }}</h1>
                <div class="sub">{{ $laporan->kode }}</div>
                <span class="badge" style="--c: {{ $laporan->status_warna }}">{{ $laporan->status_label }}</span>
            </div>
        </div>

        <dl>
            <dt>Waktu kejadian</dt><dd>{{ $laporan->waktu_kejadian->format('d/m/Y H:i') }} WIB</dd>
            <dt>Lokasi</dt><dd>{{ $laporan->lokasi }}</dd>
            <dt>Koordinat</dt><dd>{{ number_format($laporan->lat, 6) }}, {{ number_format($laporan->lng, 6) }}</dd>
            <dt>Keterangan</dt><dd>{{ $laporan->keterangan ?: '-' }}</dd>
            <dt>Pelapor</dt><dd>{{ $laporan->pelapor->name ?? '-' }}</dd>
            @if ($laporan->diverifikasi_pada)
                <dt>Diverifikasi</dt><dd>{{ $laporan->verifikator->name ?? '-' }} · {{ $laporan->diverifikasi_pada->format('d/m/Y H:i') }}</dd>
            @endif
        </dl>

        <div class="actions">
            <a class="btn" href="https://www.google.com/maps/dir/?api=1&destination={{ $laporan->lat }},{{ $laporan->lng }}" target="_blank" rel="noopener">Petunjuk rute</a>
            @can('view laporan bencana')
                <a class="btn btn--dark" href="{{ route('bencana.admin.show', $laporan) }}" target="_top">Buka di admin</a>
            @endcan
        </div>
    </div>
</body>

</html>

<?php

namespace App\Http\Controllers;

use App\Models\AirBaku;
use App\Models\Aset;
use App\Models\Bm;
use App\Models\LaporanBencana;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard admin: ringkasan aset & laporan bencana.
 * Tiap bagian hanya dihitung bila user punya hak akses melihat modul tsb.
 */
class DashboardController extends Controller
{
    /** Jumlah hari untuk grafik tren laporan bencana. */
    private const HARI_TREN = 30;

    public function index()
    {
        $user = auth()->user();

        return view('backend.dashboard', [
            'ringkasan' => $this->ringkasan(),
            'bencana'   => $user->can('view laporan bencana') ? $this->bencana() : null,
            'aset'      => $user->can('view infrastruktur') ? $this->aset() : null,
            'airBaku'   => $user->can('view airbaku') ? $this->airBaku() : null,
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function ringkasan(): array
    {
        return [
            'infrastruktur' => Aset::count(),
            'air_baku'      => AirBaku::count(),
            'benchmark'     => Schema::hasTable('bms') ? Bm::count() : null, // tabel bms belum tentu ada
            'user'          => User::count(),
        ];
    }

    private function bencana(): array
    {
        $statusCfg = config('bencana.status');
        $perStatus = LaporanBencana::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');

        // tren harian 30 hari terakhir (semua status, berdasarkan waktu kejadian)
        $mulai = now()->subDays(self::HARI_TREN - 1)->startOfDay();
        $harian = LaporanBencana::where('waktu_kejadian', '>=', $mulai)
            ->selectRaw('DATE(waktu_kejadian) tgl, count(*) total')
            ->groupBy('tgl')->pluck('total', 'tgl');
        $tren = collect(CarbonPeriod::create($mulai, now()->startOfDay()))->map(fn ($d) => [
            'tanggal' => $d->format('d/m'),
            'total'   => (int) ($harian[$d->toDateString()] ?? 0),
        ])->values();

        // per jenis (semua status), urut terbanyak
        $jenisWarna = config('bencana.jenis');
        $perJenis = LaporanBencana::selectRaw('jenis_bencana, count(*) total')
            ->groupBy('jenis_bencana')->orderByDesc('total')->get()
            ->map(fn ($r) => ['label' => $r->jenis_bencana, 'total' => $r->total, 'warna' => $jenisWarna[$r->jenis_bencana] ?? '#64748b']);

        $menunggu = LaporanBencana::with('pelapor:id,name')->where('status', LaporanBencana::MENUNGGU)
            ->oldest('created_at')->limit(5)->get();

        // titik peta: 90 hari terakhir, semua status (admin perlu lihat yang menunggu juga)
        $peta = LaporanBencana::where('waktu_kejadian', '>=', now()->subDays(90))
            ->latest('waktu_kejadian')->limit(500)->get()
            ->map(fn (LaporanBencana $l) => [
                'lat' => $l->lat, 'lng' => $l->lng, 'warna' => $l->warna, 'status_warna' => $l->status_warna,
                'jenis' => $l->jenis_bencana, 'lokasi' => $l->lokasi, 'status' => $l->status_label,
                'waktu' => $l->waktu_kejadian->format('d/m/Y'), 'url' => route('bencana.admin.show', $l),
            ])->values();

        return [
            'total'      => $perStatus->sum(),
            'status'     => collect($statusCfg)->map(fn ($s, $key) => $s + ['total' => (int) ($perStatus[$key] ?? 0)]),
            'bulan_ini'  => LaporanBencana::where('waktu_kejadian', '>=', now()->startOfMonth())->count(),
            'tren'       => $tren,
            'hari_tren'  => self::HARI_TREN,
            'per_jenis'  => $perJenis,
            'menunggu'   => $menunggu,
            'peta'       => $peta,
        ];
    }

    private function aset(): array
    {
        $warna = config('webgis.aset_colors');
        $perJenis = Aset::selectRaw('jenis_aset, count(*) total')->groupBy('jenis_aset')->orderByDesc('total')->get()
            ->map(fn ($r) => [
                'label' => ucwords(strtolower($r->jenis_aset)),
                'total' => $r->total,
                'warna' => $warna[strtolower($r->jenis_aset)] ?? $warna['default'],
            ]);

        // kondisi: pakai kondisi infrastruktur, kalau kosong pakai kondisi bangunan (sama dgn popup peta)
        $kondisi = Aset::selectRaw("COALESCE(NULLIF(TRIM(kondisi_infrastruktur), ''), NULLIF(TRIM(kondisi_bangunan), ''), 'Belum diisi') k, count(*) n")
            ->groupBy('k')->pluck('n', 'k');

        $urutan = [
            'Baik / Beroperasi'          => ['label' => 'Baik',         'warna' => '#16a34a'],
            'Rusak Ringan'               => ['label' => 'Rusak ringan', 'warna' => '#d97706'],
            'Rusak Berat'                => ['label' => 'Rusak berat',  'warna' => '#dc2626'],
            'Hilang / Tidak Beroperasi'  => ['label' => 'Hilang / tidak beroperasi', 'warna' => '#334155'],
            'Hilang'                     => ['label' => 'Hilang',       'warna' => '#334155'],
            'Belum diisi'                => ['label' => 'Belum diisi',  'warna' => '#cbd5e1'],
        ];

        return [
            'per_jenis' => $perJenis,
            'kondisi'   => $this->komposisi($kondisi, $urutan),
        ];
    }

    private function airBaku(): array
    {
        $warna = config('webgis.airbaku_colors');

        return [
            'per_jenis' => AirBaku::selectRaw('jenis_aset, count(*) total')->groupBy('jenis_aset')->orderByDesc('total')->get()
                ->map(fn ($r) => [
                    'label' => $r->jenis_aset,
                    'total' => $r->total,
                    'warna' => $warna[strtolower($r->jenis_aset)] ?? $warna['default'],
                ]),
            'operasi' => $this->komposisi(
                AirBaku::selectRaw("COALESCE(NULLIF(TRIM(status_operasi), ''), 'Belum diisi') k, count(*) n")->groupBy('k')->pluck('n', 'k'),
                [
                    'Beroperasi'       => ['label' => 'Beroperasi',       'warna' => '#16a34a'],
                    'Tidak Beroperasi' => ['label' => 'Tidak beroperasi', 'warna' => '#dc2626'],
                    'Belum diisi'      => ['label' => 'Belum diisi',      'warna' => '#cbd5e1'],
                ]
            ),
        ];
    }

    /** Gabungkan hitungan per nilai dengan label & warna, buang yang nol. */
    private function komposisi($hitungan, array $urutan)
    {
        return collect($urutan)
            ->map(fn ($v, $k) => $v + ['total' => (int) ($hitungan[$k] ?? 0)])
            ->filter(fn ($v) => $v['total'] > 0)
            ->values();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AirBaku;
use App\Models\Aset;
use App\Models\Benchmark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        // === ASET ===
        $jenisPekerjaanAset = Aset::select('jenis_aset')
            ->distinct()
            ->orderBy('jenis_aset')
            ->pluck('jenis_aset');

        $asetCounts = Aset::select('jenis_aset', \DB::raw('count(*) as total'))
            ->groupBy('jenis_aset')
            ->pluck('total', 'jenis_aset');

        // === BENCHMARK ===
        $jenisPekerjaanListBenchmark = Benchmark::select('jenis_pekerjaan')
            ->distinct()
            ->orderBy('jenis_pekerjaan')
            ->pluck('jenis_pekerjaan');

        $benchmarkCounts = Benchmark::select('jenis_pekerjaan', \DB::raw('count(*) as total'))
            ->groupBy('jenis_pekerjaan')
            ->pluck('total', 'jenis_pekerjaan');

        // === AIR BAKU ===
        $jenisAirBaku = AirBaku::select('jenis_aset')
            ->distinct()
            ->orderBy('jenis_aset')
            ->pluck('jenis_aset');

        $airBakuCounts = AirBaku::select('jenis_aset', \DB::raw('count(*) as total'))
            ->groupBy('jenis_aset')
            ->pluck('total', 'jenis_aset');

        // Daftar ORDE sungai (file ~7MB, jadi hasilnya di-cache selama file tidak berubah)
        $pathGeoJson = public_path(config('webgis.geojson.sungai'));
        $ordes = Cache::rememberForever('webgis.sungai_ordes.' . filemtime($pathGeoJson), function () use ($pathGeoJson) {
            // cukup cari pola "ORDE": <angka> — jauh lebih cepat daripada json_decode seluruh file
            preg_match_all('/"ORDE"\s*:\s*"?(\d+)/', file_get_contents($pathGeoJson), $m);

            return collect($m[1])->map(fn ($o) => (int) $o)->unique()->sort()->values()->all();
        });

        $webgis = $this->webgisConfig();

        // versi aset JS = waktu ubah file terbaru, supaya browser tidak memakai cache lama
        $webgisVersion = collect(glob(public_path('js/webgis/*/*.js')) ?: [])
            ->push(public_path('js/webgis/main.js'))
            ->map(fn ($f) => filemtime($f))
            ->max();

        // filter tanggal default layer Bencana
        $bencanaSampai = now()->toDateString();
        $bencanaDari = now()->subDays(config('bencana.default_hari'))->toDateString();

        return view('home', compact(
            'bencanaDari',
            'bencanaSampai',
            'webgis',
            'webgisVersion',
            'jenisPekerjaanListBenchmark',
            'jenisPekerjaanAset',
            'jenisAirBaku',
            'asetCounts',
            'benchmarkCounts',
            'airBakuCounts',
            'ordes'
        ));
    }

    /**
     * Konfigurasi peta yang dikirim ke JavaScript (window.WEBGIS).
     * Sumber nilai: config/webgis.php
     */
    private function webgisConfig(): array
    {
        $cfg = config('webgis');

        return [
            'center' => $cfg['center'],
            'zoom' => $cfg['zoom'],
            'defaultBasemap' => $cfg['default_basemap'],
            'api' => [
                'aset' => url('/api/data/aset'),
                'airbaku' => url('/api/data/airbaku'),
            ],
            'print' => [
                'aset' => url('/aset/print'),
                'airbaku' => url('/airbaku/print'),
                'bencana' => url('/bencana'),
            ],
            'bencana' => [
                'url' => route('bencana.peta'),
                'warna' => config('bencana.jenis'),
            ],
            'geojson' => collect($cfg['geojson'])->map(fn ($path) => asset($path))->all(),
            'colors' => [
                'aset' => $cfg['aset_colors'],
                'airbaku' => $cfg['airbaku_colors'],
                'sungai' => $cfg['sungai_colors'],
                'das' => $cfg['das_color'],
            ],
            // layer GeoJSON tambahan: daftar datar kunci => pengaturan (file jadi URL penuh)
            'tambahan' => collect($cfg['layer_tambahan'] ?? [])
                ->flatMap(fn ($grup) => $grup['layers'])
                ->mapWithKeys(fn ($l) => [$l['key'] => array_merge($l, ['file' => asset($l['file'])])])
                ->all(),
            'irigasi' => collect($cfg['irigasi'])->map(fn ($di) => [
                'key' => $di['key'],
                'label' => $di['label'],
                'layers' => collect($di['layers'])->map(fn ($l) => [
                    'file' => asset($l['file']),
                    'color' => $l['color'],
                ])->all(),
            ])->all(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\LaporanBencana;
use App\Notifications\LaporanBencanaDiverifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BencanaController extends Controller
{
    /* =========================================================
     |  ADMIN: daftar, detail, verifikasi, hapus
     * ========================================================= */

    public function index(Request $request)
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(config('bencana.status')))],
            'jenis'  => ['nullable', Rule::in(array_keys(config('bencana.jenis')))],
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date',
            'q'      => 'nullable|string|max:100',
        ]);

        $query = LaporanBencana::with('pelapor:id,name')
            ->antaraTanggal($filter['dari'] ?? null, $filter['sampai'] ?? null)
            ->when($filter['jenis'] ?? null, fn ($q, $j) => $q->where('jenis_bencana', $j))
            ->when($filter['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('lokasi', 'like', "%{$s}%")
                ->orWhere('kode', 'like', "%{$s}%")
                ->orWhere('keterangan', 'like', "%{$s}%")));

        // jumlah per status (mengikuti filter lain, bukan filter status)
        $jumlahStatus = (clone $query)->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $laporan = $query
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("FIELD(status, 'menunggu', 'terverifikasi', 'ditolak')")
            ->latest('waktu_kejadian')
            ->paginate(20)
            ->withQueryString();

        // titik untuk peta ringkasan (isi = warna jenis, cincin = warna status)
        $petaData = $laporan->getCollection()->map(fn (LaporanBencana $l) => [
            'id'           => $l->id,
            'lat'          => $l->lat,
            'lng'          => $l->lng,
            'warna'        => $l->warna,
            'status_warna' => $l->status_warna,
            'jenis'        => $l->jenis_bencana,
            'lokasi'       => $l->lokasi,
            'url'          => route('bencana.admin.show', $l),
        ])->values();

        return view('backend.bencana.index', compact('laporan', 'filter', 'jumlahStatus', 'petaData'));
    }

    public function show(LaporanBencana $laporan)
    {
        $laporan->load('pelapor.unit', 'verifikator');

        // tandai notifikasi terkait laporan ini sebagai dibaca
        auth()->user()->unreadNotifications()
            ->where('data->laporan_id', $laporan->id)->get()->markAsRead();

        // laporan lain di sekitar (radius ~5 km) untuk konteks di peta
        // hanya laporan dengan jenis bencana yang sama (mis. Banjir -> Banjir lain di sekitar)
        $sekitar = LaporanBencana::where('id', '!=', $laporan->id)
            ->where('jenis_bencana', $laporan->jenis_bencana)
            ->whereBetween('lat', [$laporan->lat - 0.045, $laporan->lat + 0.045])
            ->whereBetween('lng', [$laporan->lng - 0.045, $laporan->lng + 0.045])
            ->latest('waktu_kejadian')->limit(30)
            ->get(['id', 'kode', 'jenis_bencana', 'lokasi', 'lat', 'lng', 'status', 'waktu_kejadian']);

        $petaData = [
            'laporan' => ['lat' => $laporan->lat, 'lng' => $laporan->lng, 'akurasi' => $laporan->akurasi, 'warna' => $laporan->warna],
            'sekitar' => $sekitar->map(fn (LaporanBencana $s) => [
                'lat'    => $s->lat,
                'lng'    => $s->lng,
                'warna'  => $s->warna,
                'jenis'  => $s->jenis_bencana,
                'lokasi' => $s->lokasi,
                'kode'   => $s->kode,
                'url'    => route('bencana.admin.show', $s->id),
            ])->values(),
        ];

        return view('backend.bencana.show', compact('laporan', 'sekitar', 'petaData'));
    }

    public function verifikasi(Request $request, LaporanBencana $laporan)
    {
        $data = $request->validate([
            'keputusan' => 'required|in:terima,tolak',
            'catatan'   => 'nullable|required_if:keputusan,tolak|string|max:1000',
        ], [
            'catatan.required_if' => 'Isi alasan penolakan.',
        ]);

        $laporan->update([
            'status'             => $data['keputusan'] === 'terima' ? LaporanBencana::TERVERIFIKASI : LaporanBencana::DITOLAK,
            'catatan_verifikasi' => $data['catatan'] ?? null,
            'diverifikasi_oleh'  => auth()->id(),
            'diverifikasi_pada'  => now(),
        ]);

        // notifikasi (aplikasi + WhatsApp pelapor + WhatsApp grup) dikirim setelah respons,
        // supaya halaman admin tidak menunggu server WhatsApp
        $notif = new LaporanBencanaDiverifikasi($laporan->load('verifikator', 'pelapor'));
        dispatch(function () use ($laporan, $notif) {
            $laporan->pelapor?->notify($notif);
            Notification::route('whatsapp', 'grup')->notify($notif);
        })->afterResponse();

        return redirect()->route('bencana.admin.show', $laporan)->with('success',
            $laporan->status === LaporanBencana::TERVERIFIKASI
                ? 'Laporan diverifikasi dan sekarang tampil di peta Home.'
                : 'Laporan ditolak.');
    }

    public function destroy(LaporanBencana $laporan)
    {
        Storage::disk(config('bencana.disk'))->delete($laporan->foto);
        $laporan->delete();

        return redirect()->route('bencana.admin.index')->with('success', "Laporan {$laporan->kode} dihapus.");
    }

    /* =========================================================
     |  BERSAMA: foto, detail (panel peta), data peta Home
     * ========================================================= */

    /** Foto laporan — hanya untuk yang berhak melihat laporannya. */
    public function foto(LaporanBencana $laporan)
    {
        abort_unless($laporan->bolehDilihatOleh(auth()->user()), 403);

        $disk = Storage::disk(config('bencana.disk'));
        abort_unless($disk->exists($laporan->foto), 404);

        return $disk->response($laporan->foto, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    /** Halaman detail ringkas (dibuka di panel detail peta Home). */
    public function detail(LaporanBencana $laporan)
    {
        abort_unless($laporan->bolehDilihatOleh(auth()->user()), 403);
        $laporan->load('pelapor', 'verifikator');

        return view('bencana.detail', compact('laporan'));
    }

    /** Data titik untuk peta Home: HANYA laporan terverifikasi. */
    public function peta(Request $request)
    {
        $filter = $request->validate([
            'dari'    => 'nullable|date',
            'sampai'  => 'nullable|date',
            'jenis'   => 'nullable|array',
            'jenis.*' => 'string',
        ]);

        return LaporanBencana::terverifikasi()
            ->with('pelapor:id,name')
            ->antaraTanggal($filter['dari'] ?? null, $filter['sampai'] ?? null)
            ->when($filter['jenis'] ?? null, fn ($q, $j) => $q->whereIn('jenis_bencana', $j))
            ->latest('waktu_kejadian')
            ->limit(2000)
            ->get()
            ->map(fn (LaporanBencana $l) => [
                'id'             => $l->id,
                'kode'           => $l->kode,
                'jenis_bencana'  => $l->jenis_bencana,
                'lokasi'         => $l->lokasi,
                'keterangan'     => $l->keterangan,
                'waktu_kejadian' => $l->waktu_kejadian->format('d/m/Y H:i'),
                'lat'            => $l->lat,
                'lng'            => $l->lng,
                'pelapor'        => $l->pelapor?->name,
                'foto'           => $l->foto_url,
                'warna'          => $l->warna,
            ]);
    }
}

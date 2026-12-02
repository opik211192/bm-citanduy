<?php

namespace App\Http\Controllers;

use App\Models\LaporanBencana;
use App\Models\User;
use App\Notifications\LaporanBencanaBaru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Halaman pelaporan bencana untuk petugas lapangan (dibuka dari HP).
 * Alur: ambil lokasi (GPS) -> foto kamera -> isi form -> kirim.
 */
class LaporBencanaController extends Controller
{
    public function create()
    {
        $laporanSaya = LaporanBencana::where('user_id', auth()->id())
            ->latest()->limit(15)->get();

        return view('bencana.lapor', [
            'jenisBencana' => config('bencana.jenis'),
            'laporanSaya'  => $laporanSaya,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_bencana'  => ['required', Rule::in(array_keys(config('bencana.jenis')))],
            'waktu_kejadian' => 'required|date|before_or_equal:' . now()->addMinutes(10)->toDateTimeString(),
            'lokasi'         => 'required|string|max:255',
            'keterangan'     => 'nullable|string|max:3000',
            'lat'            => 'required|numeric|between:-90,90',
            'lng'            => 'required|numeric|between:-180,180',
            'akurasi'        => 'nullable|numeric|min:0|max:100000',
            'sumber_lokasi'  => 'required|in:gps,manual',
            'foto'           => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
            'waktu_foto'     => 'nullable|date',
        ], [
            'foto.required' => 'Foto kejadian wajib diambil.',
            'lat.required'  => 'Lokasi belum didapat. Aktifkan GPS atau pilih titik di peta.',
        ]);

        $disk = config('bencana.disk');
        $folder = config('bencana.folder') . '/' . now()->format('Y/m');
        $ext = $request->file('foto')->extension() ?: 'jpg';
        $path = $request->file('foto')->storeAs($folder, Str::uuid() . '.' . $ext, $disk);

        $laporan = DB::transaction(function () use ($data, $path) {
            return LaporanBencana::create(array_merge(collect($data)->except('foto')->all(), [
                'kode'    => LaporanBencana::buatKode(),
                'foto'    => $path,
                'user_id' => auth()->id(),
                'status'  => LaporanBencana::MENUNGGU,
            ]));
        });

        // notifikasi di aplikasi ke semua yang boleh memverifikasi
        $penerima = User::permission('verify laporan bencana')->get()
            ->merge(User::role(User::SUPERADMIN)->get())
            ->unique('id')
            ->reject(fn ($u) => $u->id === auth()->id());
        $notif = new LaporanBencanaBaru($laporan->load('pelapor'));
        Notification::send($penerima, $notif);

        // WhatsApp ke grup dikirim setelah respons terkirim, supaya HP petugas tidak menunggu
        dispatch(fn () => Notification::route('whatsapp', 'grup')->notify($notif))->afterResponse();

        return response()->json([
            'message' => 'Laporan terkirim dan menunggu verifikasi admin.',
            'laporan' => [
                'kode'           => $laporan->kode,
                'jenis_bencana'  => $laporan->jenis_bencana,
                'lokasi'         => $laporan->lokasi,
                'waktu_kejadian' => $laporan->waktu_kejadian->format('d/m/Y H:i'),
                'status_label'   => $laporan->status_label,
                'status_warna'   => $laporan->status_warna,
                'warna'          => $laporan->warna,
            ],
        ]);
    }
}

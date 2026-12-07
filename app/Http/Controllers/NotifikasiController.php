<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Notifikasi di aplikasi (lonceng). */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'belum_dibaca' => $user->unreadNotifications()->count(),
            // angka "live" di halaman (badge sidebar, kartu dashboard)
            'hitungan' => [
                'bencana-menunggu' => $user->can('view laporan bencana')
                    ? \App\Models\LaporanBencana::where('status', \App\Models\LaporanBencana::MENUNGGU)->count()
                    : null,
            ],
            'data' => $user->notifications()->latest()->limit(15)->get()->map(fn ($n) => [
                'id'     => $n->id,
                'judul'  => $n->data['judul'] ?? 'Notifikasi',
                'pesan'  => $n->data['pesan'] ?? '',
                'warna'  => $n->data['warna'] ?? '#64748b',
                'url'    => route('notifikasi.buka', $n->id),
                'dibaca' => $n->read_at !== null,
                'waktu'  => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    /** Tandai dibaca lalu buka halaman tujuannya. */
    public function buka(Request $request, string $id)
    {
        $notif = $request->user()->notifications()->findOrFail($id);
        $notif->markAsRead();

        return redirect($notif->data['url'] ?? route('home'));
    }

    public function bacaSemua(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}

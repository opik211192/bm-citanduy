<?php

namespace App\Notifications;

use App\Models\LaporanBencana;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke pelapor saat laporannya diverifikasi atau ditolak admin.
 * Channel saat ini: database (notifikasi di aplikasi). Lihat catatan WhatsApp di LaporanBencanaBaru.
 */
class LaporanBencanaDiverifikasi extends Notification
{
    use Queueable;

    public function __construct(public LaporanBencana $laporan)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $l = $this->laporan;
        $diterima = $l->status === LaporanBencana::TERVERIFIKASI;

        return [
            'jenis'   => $diterima ? 'bencana_terverifikasi' : 'bencana_ditolak',
            'judul'   => $diterima ? 'Laporan Anda terverifikasi' : 'Laporan Anda ditolak',
            'pesan'   => "{$l->kode} · {$l->jenis_bencana} di {$l->lokasi}"
                . ($l->catatan_verifikasi ? " — Catatan: {$l->catatan_verifikasi}" : ''),
            'url'     => route('bencana.lapor'),
            'warna'   => $diterima ? '#16a34a' : '#dc2626',
            'laporan_id' => $l->id,
        ];
    }
}

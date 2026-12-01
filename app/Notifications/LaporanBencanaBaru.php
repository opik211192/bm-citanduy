<?php

namespace App\Notifications;

use App\Models\LaporanBencana;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke admin/verifikator saat ada laporan bencana baru.
 *
 * Saat ini hanya notifikasi di aplikasi (channel "database").
 * Nanti untuk WhatsApp: buat channel baru (mis. App\Notifications\Channels\WhatsAppChannel),
 * tambahkan ke via(), lalu isi toWhatsApp() memakai pesan dari pesan().
 */
class LaporanBencanaBaru extends Notification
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
        return [
            'jenis'   => 'bencana_baru',
            'judul'   => "Laporan {$this->laporan->jenis_bencana} baru",
            'pesan'   => $this->pesan(),
            'url'     => route('bencana.admin.show', $this->laporan),
            'warna'   => $this->laporan->warna,
            'laporan_id' => $this->laporan->id,
        ];
    }

    /** Teks singkat (dipakai juga nanti untuk WhatsApp). */
    public function pesan(): string
    {
        $l = $this->laporan;

        return "{$l->kode} · {$l->lokasi} · dilaporkan {$l->pelapor->name}. Menunggu verifikasi.";
    }
}

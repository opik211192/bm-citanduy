<?php

namespace App\Notifications;

use App\Models\LaporanBencana;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Laporan bencana baru masuk.
 * - ke user verifikator  : notifikasi di aplikasi (lonceng)
 * - ke grup WhatsApp     : Notification::route('whatsapp', 'grup')->notify(...)
 */
class LaporanBencanaBaru extends Notification
{
    use Queueable;

    public function __construct(public LaporanBencana $laporan)
    {
    }

    public function via($notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? [WhatsAppChannel::class] : ['database'];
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

    /** Pesan WhatsApp ke grup. */
    public function toWhatsApp($notifiable): array
    {
        $l = $this->laporan;
        $lokasiGps = $l->sumber_lokasi === 'gps'
            ? 'GPS' . ($l->akurasi ? ' ±' . round($l->akurasi) . ' m' : '')
            : 'dipilih manual';

        $baris = [
            '🚨 *LAPORAN BENCANA BARU*',
            '',
            "*{$l->jenis_bencana}* — {$l->lokasi}",
            "🕒 {$l->waktu_kejadian->format('d/m/Y H:i')} WIB",
            '📍 ' . number_format($l->lat, 6) . ', ' . number_format($l->lng, 6) . " ({$lokasiGps})",
            '👤 Pelapor: ' . ($l->pelapor->name ?? '-'),
        ];
        if ($l->keterangan) {
            $baris[] = '📝 ' . Str::limit($l->keterangan, 300);
        }
        $baris[] = '';
        $baris[] = "Peta: https://www.google.com/maps?q={$l->lat},{$l->lng}";
        $baris[] = 'Verifikasi: ' . route('bencana.admin.show', $l);
        $baris[] = '';
        $baris[] = "_{$l->kode} · menunggu verifikasi admin_";

        return ['grup' => true, 'pesan' => implode("\n", $baris)];
    }

    /** Teks singkat untuk lonceng notifikasi. */
    public function pesan(): string
    {
        $l = $this->laporan;

        return "{$l->kode} · {$l->lokasi} · dilaporkan {$l->pelapor->name}. Menunggu verifikasi.";
    }
}

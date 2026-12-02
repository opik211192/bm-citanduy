<?php

namespace App\Notifications;

use App\Models\LaporanBencana;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

/**
 * Laporan bencana diverifikasi / ditolak admin.
 * - ke pelapor : notifikasi di aplikasi + WhatsApp ke No. HP-nya (kalau diisi)
 * - ke grup    : Notification::route('whatsapp', 'grup')->notify(...)
 */
class LaporanBencanaDiverifikasi extends Notification
{
    use Queueable;

    public function __construct(public LaporanBencana $laporan)
    {
    }

    public function via($notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return [WhatsAppChannel::class];
        }

        return $notifiable->no_hp ? ['database', WhatsAppChannel::class] : ['database'];
    }

    private function diterima(): bool
    {
        return $this->laporan->status === LaporanBencana::TERVERIFIKASI;
    }

    public function toArray($notifiable): array
    {
        $l = $this->laporan;

        return [
            'jenis'   => $this->diterima() ? 'bencana_terverifikasi' : 'bencana_ditolak',
            'judul'   => $this->diterima() ? 'Laporan Anda terverifikasi' : 'Laporan Anda ditolak',
            'pesan'   => "{$l->kode} · {$l->jenis_bencana} di {$l->lokasi}"
                . ($l->catatan_verifikasi ? " — Catatan: {$l->catatan_verifikasi}" : ''),
            'url'     => route('bencana.lapor'),
            'warna'   => $this->diterima() ? '#16a34a' : '#dc2626',
            'laporan_id' => $l->id,
        ];
    }

    public function toWhatsApp($notifiable): array
    {
        $l = $this->laporan;
        $catatan = $l->catatan_verifikasi ? "\n💬 Catatan admin: {$l->catatan_verifikasi}" : '';
        $oleh = $l->verifikator->name ?? 'admin';

        // ke grup: ringkasan keputusan
        if ($notifiable instanceof AnonymousNotifiable) {
            $judul = $this->diterima() ? '✅ *LAPORAN TERVERIFIKASI*' : '❌ *LAPORAN DITOLAK*';
            $info = $this->diterima() ? 'Sekarang tampil di peta SIGI Citanduy.' : 'Tidak ditampilkan di peta.';

            return ['grup' => true, 'pesan' => "{$judul}\n\n*{$l->jenis_bencana}* — {$l->lokasi}\n"
                . "Diputuskan oleh {$oleh}. {$info}{$catatan}\n\n_{$l->kode}_"];
        }

        // ke pelapor
        $hasil = $this->diterima()
            ? "✅ Laporan Anda *terverifikasi* dan sudah tampil di peta SIGI Citanduy."
            : "❌ Laporan Anda *ditolak*.";

        return ['nomor' => $notifiable->no_hp, 'pesan' => "Halo {$notifiable->name},\n\n{$hasil}\n\n"
            . "*{$l->jenis_bencana}* — {$l->lokasi}\n🕒 {$l->waktu_kejadian->format('d/m/Y H:i')} WIB{$catatan}\n\n"
            . "Riwayat laporan: " . route('bencana.lapor') . "\n_{$l->kode}_"];
    }
}

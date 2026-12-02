<?php

namespace App\Notifications\Channels;

use App\Services\WatzapService;
use Illuminate\Notifications\Notification;

/**
 * Channel notifikasi WhatsApp (WatZap).
 *
 * Notification yang memakai channel ini harus punya method:
 *   toWhatsApp($notifiable): ?array  ->  ['pesan' => '...', 'nomor' => '08..']  atau  ['pesan' => '...', 'grup' => true]
 * Kembalikan null untuk melewati (mis. user tidak punya No. HP).
 */
class WhatsAppChannel
{
    public function __construct(private WatzapService $watzap)
    {
    }

    public function send($notifiable, Notification $notification): void
    {
        $data = $notification->toWhatsApp($notifiable);
        if (!$data || empty($data['pesan'])) return;

        if (!empty($data['grup'])) {
            $this->watzap->kirimKeGrup($data['pesan'], is_string($data['grup']) ? $data['grup'] : null);
        } elseif (!empty($data['nomor'])) {
            $this->watzap->kirimKeNomor($data['nomor'], $data['pesan']);
        }
    }
}

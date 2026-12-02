<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim pesan WhatsApp lewat WatZap (channel "WA Unofficial").
 * Dokumentasi: https://api-docs.watzap.id  (POST /send_message, /send_message_group)
 *
 * Semua method mengembalikan true/false dan TIDAK melempar exception,
 * supaya kegagalan WhatsApp tidak menggagalkan proses utama (mis. simpan laporan).
 */
class WatzapService
{
    public function aktif(): bool
    {
        return (bool) config('services.watzap.enabled')
            && filled(config('services.watzap.api_key'))
            && filled(config('services.watzap.number_key'));
    }

    /** Kirim ke nomor pribadi. Nomor bebas format (0812.., +62..), dirapikan ke 62xxx. */
    public function kirimKeNomor(?string $nomor, string $pesan): bool
    {
        $nomor = User::normalisasiNoHp($nomor);
        if (!$nomor) return false;

        return $this->post('/send_message', ['phone_no' => $nomor, 'message' => $pesan], "nomor {$nomor}");
    }

    /** Kirim ke grup WhatsApp (group_id berakhiran @g.us). Default: grup di WATZAP_GROUP_ID. */
    public function kirimKeGrup(string $pesan, ?string $groupId = null): bool
    {
        $groupId = $groupId ?: config('services.watzap.group_id');
        if (!$groupId) return false;

        return $this->post('/send_message_group', ['group_id' => $groupId, 'message' => $pesan, 'wait_until_send' => '1'], "grup {$groupId}");
    }

    private function post(string $endpoint, array $data, string $tujuan): bool
    {
        if (!$this->aktif()) return false;

        try {
            $res = Http::timeout((int) config('services.watzap.timeout', 15))
                ->acceptJson()
                ->post(rtrim(config('services.watzap.base_url'), '/') . $endpoint, $data + [
                    'api_key'    => config('services.watzap.api_key'),
                    'number_key' => config('services.watzap.number_key'),
                ]);

            $ok = $res->successful() && (string) $res->json('status') === '200';
            if (!$ok) {
                Log::warning("WatZap gagal kirim ke {$tujuan}", ['http' => $res->status(), 'respon' => $res->json() ?? $res->body()]);
            }

            return $ok;
        } catch (Throwable $e) {
            Log::warning("WatZap error kirim ke {$tujuan}: " . $e->getMessage());

            return false;
        }
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Format phone number to clean international format (e.g. 628xxxx).
     */
    public function formatNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (! str_starts_with($phone, '62') && ! empty($phone)) {
            $phone = '62'.$phone;
        }

        return $phone;
    }

    /**
     * Send WhatsApp message.
     */
    public function sendMessage(string $to, string $message): bool
    {
        $target = $this->formatNumber($to);
        if (empty($target)) {
            Log::warning('WhatsAppService: Gagal mengirim, nomor tujuan kosong.');

            return false;
        }

        $token = config('services.watbiz.token');
        $sender = config('services.watbiz.sender');

        // Jika token kosong, lakukan fallback ke logging
        if (empty($token)) {
            Log::info("WhatsApp Service (SIMULATION/FALLBACK) ke {$target}:\n-------------------\n{$message}\n-------------------");

            return true;
        }

        $payload = [
            'number' => $target,
            'message' => $message,
            'sender' => $sender, // Menambahkan pengirim agar WatBiz tahu device mana yang dipakai
            'device_id' => 0
        ];

        try {
            $response = Http::withHeaders([
                'Api-key' => $token,
                'Accept' => 'application/json',
            ])->timeout(15)->post('https://app.watbiz.com/api/v2/send-message', $payload);

            if ($response->successful()) {
                Log::info("WhatsApp Service (WatBiz): Berhasil mengirim ke {$target}. Response: ".$response->body());

                return true;
            }

            Log::error("WhatsApp Service (WatBiz): Gagal mengirim ke {$target}. Response Code: {$response->status()}, Body: ".$response->body());

            return false;
        } catch (\Exception $e) {
            Log::error("WhatsApp Service (WatBiz): Exception saat mengirim ke {$target}. Error: ".$e->getMessage());

            return false;
        }
    }
}

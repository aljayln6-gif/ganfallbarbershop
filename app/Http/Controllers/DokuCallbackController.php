<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppNotification;
use App\Models\Booking;
use App\Models\User;
use Doku\Boku\Notification\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DokuCallbackController extends Controller
{
    /**
     * Handle incoming webhook notification from DOKU.
     */
    public function handle(Request $request): JsonResponse
    {
        // Capture the raw payload and headers
        // Capture the raw payload and headers safely via Laravel Request
        $rawPayload = $request->getContent();
        $headers = $request->headers->all();
        $secretKey = config('services.doku.secret_key', '');

        // Verify the webhook signature
        $isValid = Notification::verifySignature(
            $rawPayload,
            $headers,
            $secretKey
        );

        if (! $isValid) {
            Log::warning('DOKU Webhook signature verification failed.', [
                'headers' => $headers,
                'body' => $rawPayload,
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 403);
        }

        // Decode JSON payload
        $data = json_decode($rawPayload, true);

        if (! $data) {
            return response()->json(['status' => 'error', 'message' => 'Invalid JSON payload'], 400);
        }

        // Extract invoice number
        $invoiceNumber = $data['order']['invoice_number']
            ?? $data['order']['invoiceNumber']
            ?? $data['invoice_number']
            ?? null;

        $status = $data['transaction']['status']
            ?? $data['transaction']['state']
            ?? $data['status']
            ?? '';

        if (! $invoiceNumber) {
            return response()->json(['status' => 'error', 'message' => 'Invoice number not found in payload'], 400);
        }

        // Extract booking ID (Format: GANFALL-{id}-{timestamp})
        $exploded = explode('-', $invoiceNumber);
        $bookingId = $exploded[1] ?? null;

        if (! $bookingId) {
            return response()->json(['status' => 'error', 'message' => 'Invalid invoice number format'], 400);
        }

        $booking = Booking::with(['barber', 'services'])->find($bookingId);

        if (! $booking) {
            Log::warning('DOKU callback booking data not found.', ['booking_id' => $bookingId]);

            return response()->json(['status' => 'error', 'message' => 'Booking not found'], 404);
        }

        if (strtoupper((string) $status) === 'SUCCESS') {
            if ($booking->payment_status !== 'paid') {
                $channelId = $data['channel']['id']
                    ?? $data['payment']['payment_method']
                    ?? $data['payment_channel']
                    ?? 'doku';

                $mappedMethod = match (strtoupper($channelId)) {
                    'QRIS' => 'QRIS (Online)',
                    'ALFAMART', 'ONLINE_TO_OFFLINE_ALFA' => 'Alfamart',
                    'INDOMARET', 'ONLINE_TO_OFFLINE_INDOMARET' => 'Indomaret',
                    default => ucwords(strtolower(str_replace('_', ' ', $channelId))),
                };

                $booking->update([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                    'payment_method' => $mappedMethod,
                ]);

                $user = User::find($booking->user_id);
                $rawPhone = $user?->phone ?? $user?->phone_number ?? null;

                if ($user && $rawPhone) {
                    $barberName = $booking->barber?->name ?? 'Sembarang Barber';
                    $servicesText = $booking->services->pluck('name')->implode(', ');

                    $pesanWA = "*GANFALL BARBERSHOP*\n\n".
                               "Halo " . $user->name . ", pembayaran reservasi via web Anda telah berhasil.\n\n".
                               "*Detail Reservasi:*\n".
                               "No Reservasi: GNFL" . date('md', strtotime($booking->booking_date)) . " - " . $booking->id . "\n".
                               "Pelanggan: " . $user->name . "\n".
                               "Layanan: " . $servicesText . "\n".
                               "Barberman: " . $barberName . "\n".
                               "Tanggal: " . date('d F Y', strtotime($booking->booking_date)) . "\n".
                               "Jam: " . date('H:i', strtotime($booking->start_time)) . " WIB\n".
                               "Total Biaya: Rp " . number_format($booking->total_price, 0, ',', '.') . "\n\n".
                               "Metode Pembayaran: Online Payment (LUNAS).";

                    SendWhatsAppNotification::dispatch($rawPhone, $pesanWA);
                }

                // Kirim Notifikasi ke Admin via Filament
                try {
                    $admins = \App\Models\User::where('role', 'admin')->get();
                    if ($admins->isNotEmpty()) {
                        $timeFormatted = $booking->start_time ? date('H:i', strtotime($booking->start_time)) : '';
                        $dateFormatted = $booking->booking_date ? date('d M Y', strtotime($booking->booking_date)) : '';
                        $customerName = $user ? $user->name : 'Pelanggan';
                        \Filament\Notifications\Notification::make()
                            ->title('Pembayaran DOKU Berhasil')
                            ->body("Pelanggan **{$customerName}** telah membayar lunas untuk jadwal tanggal {$dateFormatted} pukul {$timeFormatted}.")
                            ->icon('heroicon-o-check-circle')
                            ->iconColor('success')
                            ->color('success')
                            ->sendToDatabase($admins);
                    }
                } catch (\Exception $e) {
                    Log::error('Filament notification failed (DOKU): ' . $e->getMessage());
                }
            }
        } elseif (strtoupper((string) $status) === 'FAILED') {
            $booking->update([
                'payment_status' => 'unpaid',
                'status' => 'canceled',
            ]);
        }

        // Return HTTP 200 response with {"status": "success"} to acknowledge receipt
        return response()->json(['status' => 'success']);
    }
}

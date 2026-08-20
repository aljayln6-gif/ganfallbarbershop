<?php

namespace App\Http\Controllers;

use Doku\Boku\Setup\Setup;
use Doku\Jokul\Checkout\Checkout;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Handle payment checkout and redirect to DOKU.
     */
    public function checkout(Request $request)
    {
        $invoice = $request->input('invoice');
        $amount = (int) $request->input('amount');
        $name = $request->input('name');
        $email = $request->input('email');

        if (empty($invoice) || empty($amount) || empty($name) || empty($email)) {
            return redirect()->route('booking.history')->with('error', 'Parameter pembayaran tidak lengkap.');
        }

        // Initialize DOKU configuration Setup
        $setup = new Setup;
        $setup->setClientId(config('services.doku.client_id', ''));
        $setup->setSecretKey(config('services.doku.secret_key', ''));
        $setup->setEnvironment(config('services.doku.env', 'SANDBOX'));

        // Map payload to DOKU Request Body structure
        $payload = [
            'order' => [
                'invoice_number' => $invoice,
                'amount' => $amount,
                'callback_url' => route('booking.history'),
            ],
            'payment' => [
                'payment_due_date' => 60,
            ],
            'customer' => [
                'name' => $name,
                'email' => $email,
            ],
        ];

        try {
            // Call DOKU library to generate payment session
            $response = Checkout::generate($payload);

            // Extract payment -> url from the response
            $paymentUrl = $response->payment->url ?? null;

            if (! $paymentUrl) {
                throw new Exception('Payment URL not found in DOKU response.');
            }

            // Update Booking snap_token and Send WA Notification (Pending Payment)
            $exploded = explode('-', $invoice);
            $bookingId = $exploded[1] ?? null;
            
            if ($bookingId) {
                $booking = \App\Models\Booking::with(['barber', 'services', 'user'])->find($bookingId);
                
                if ($booking) {
                    // Update snap_token with the real DOKU payment URL so user can resume payment later
                    $booking->update(['snap_token' => $paymentUrl]);

                    $user = $booking->user;
                    $customerPhone = $user?->phone_number ?? $user?->phone ?? null;

                    if ($user && $customerPhone) {
                        $timeFormatted = $booking->start_time ? date('H:i', strtotime($booking->start_time)) : '';
                        $dateFormatted = $booking->booking_date ? date('d F Y', strtotime($booking->booking_date)) : '';
                        $barberName = $booking->barber?->name ?? '-';
                        $servicesText = $booking->services->pluck('name')->implode(', ');
                        
                        $invoiceNo = "GNFL0298 - " . $booking->id;
                        
                        $message = "*GANFALL BARBERSHOP*\n\n";
                        $message .= "Halo {$user->name}, pemesanan jadwal Anda telah kami terima.\n\n";
                        $message .= "*Detail Reservasi (Menunggu Pembayaran):*\n";
                        $message .= "No Reservasi: {$invoiceNo}\n";
                        $message .= "Layanan: {$servicesText}\n";
                        $message .= "Barberman: {$barberName}\n";
                        $message .= "Tanggal: *{$dateFormatted}*\n";
                        $message .= "Jam: *{$timeFormatted}* WIB\n";
                        $message .= "Total Biaya: Rp " . number_format($booking->total_price, 0, ',', '.') . "\n\n";
                        $message .= "Silakan selesaikan pembayaran online Anda melalui link berikut:\n";
                        $message .= $paymentUrl . "\n\n";
                        $message .= "Abaikan pesan ini jika Anda sudah melakukan pembayaran.";

                        try {
                            \App\Jobs\SendWhatsAppNotification::dispatch($customerPhone, $message);
                        } catch (\Exception $e) {
                            Log::error('Failed to dispatch WA job for DOKU pending: ' . $e->getMessage());
                        }
                    }
                }
            }

            // Redirect the user to that DOKU checkout URL
            return redirect()->away($paymentUrl);
        } catch (Exception $e) {
            Log::error('DOKU Checkout URL generation failed: '.$e->getMessage());

            return redirect()->route('booking.history')->with('error', 'Gagal memproses pembayaran online. Silakan coba beberapa saat lagi.');
        }
    }
}

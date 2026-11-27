<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

class MidtransGateway
{
    public const TERMINAL_FAILURES = ['expire', 'cancel', 'deny', 'failure', 'failed'];

    public function ready(): bool
    {
        return config('midtrans.is_production') === false
            && str_starts_with((string) config('midtrans.server_key'), 'SB-')
            && filled(config('midtrans.signature_secret_key'));
    }

    private function client(): PendingRequest
    {
        abort_unless($this->ready(), 503, 'Konfigurasi Midtrans Sandbox belum siap.');

        return Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(20);
    }

    public function checkout(int $booking, int $memberId, TravelQueries $travel): stdClass
    {
        abort_unless($this->ready(), 503, 'Konfigurasi Midtrans Sandbox belum siap.');

        $payment = DB::transaction(function () use ($booking, $memberId, $travel): stdClass {
            $order = DB::table('pesan')->where('id_pesan', $booking)
                ->where('id_member', $memberId)->lockForUpdate()->first();
            abort_if(! $order, 404);
            $schedule = DB::table('jadwal')->where('id_jadwal', $order->id_jadwal)->first();
            if (! $schedule || ! $travel->isUpcoming($schedule)
                || ! in_array($order->status, ['Belum Bayar', 'Ditolak'], true)) {
                throw ValidationException::withMessages(['payment' => 'Pesanan ini tidak dapat dibayar melalui Midtrans.']);
            }

            $existing = DB::table('midtrans_payments')->where('id_pesan', $booking)->latest('id')->first();
            if ($existing && ! in_array($existing->status, self::TERMINAL_FAILURES, true)) {
                return $existing;
            }
            abort_if((int) $schedule->harga <= 0, 422, 'Harga jadwal tidak valid.');

            $id = DB::table('midtrans_payments')->insertGetId([
                'id_pesan' => $booking,
                'order_id' => 'NT-SB-'.$booking.'-'.Str::lower(Str::random(16)),
                'amount' => (int) $schedule->harga,
                'status' => 'creating',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $payment = DB::table('midtrans_payments')->find($id);

            try {
                $paymentPath = route('payment', ['pesanan' => $booking], absolute: false);
                $finishUrl = config('app.env') === 'production'
                    ? rtrim(config('app.url'), '/').$paymentPath
                    : route('payment', ['pesanan' => $booking]);
                $response = $this->client()->post('https://app.sandbox.midtrans.com/snap/v1/transactions', [
                    'transaction_details' => ['order_id' => $payment->order_id, 'gross_amount' => $payment->amount],
                    'callbacks' => ['finish' => $finishUrl],
                ]);
                $token = $response->json('token');
                $url = $response->json('redirect_url');
                $valid = $response->successful() && is_string($token) && filled($token) && is_string($url)
                    && parse_url($url, PHP_URL_SCHEME) === 'https'
                    && parse_url($url, PHP_URL_HOST) === 'app.sandbox.midtrans.com';
                DB::table('midtrans_payments')->where('id', $id)->update([
                    'snap_token' => $valid ? $token : null,
                    'redirect_url' => $valid ? $url : null,
                    'status' => $valid ? 'pending' : ($response->clientError() ? 'failed' : 'unknown'),
                    'updated_at' => now(),
                ]);
                if (! $valid) {
                    Log::warning('Midtrans Sandbox menolak checkout.', ['payment_id' => $id, 'http_status' => $response->status()]);
                }
            } catch (ConnectionException) {
                DB::table('midtrans_payments')->where('id', $id)->update(['status' => 'unknown', 'updated_at' => now()]);
                Log::warning('Koneksi checkout Midtrans Sandbox belum terkonfirmasi.', ['payment_id' => $id]);
            }

            return DB::table('midtrans_payments')->find($id);
        });

        if (! $payment->snap_token || ! $payment->redirect_url) {
            throw ValidationException::withMessages(['payment' => $payment->status === 'unknown'
                ? 'Hasil checkout belum terkonfirmasi. Jangan membuat pembayaran lain; cek status atau hubungi loket dengan nomor pesanan Anda.'
                : 'Checkout Sandbox belum dapat dibuat. Periksa kredensial dan izin Snap Checkout di Midtrans.']);
        }

        return $payment;
    }

    public function validSignature(array $payload): bool
    {
        $secret = (string) config('midtrans.signature_secret_key');
        if ($secret === '') {
            return false;
        }
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! isset($payload[$key]) || ! is_string($payload[$key])) {
                return false;
            }
        }

        return hash_equals(hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$secret), $payload['signature_key']);
    }

    public function sync(string $orderId): stdClass
    {
        $payment = DB::table('midtrans_payments')->where('order_id', $orderId)->first();
        abort_if(! $payment, 404);
        try {
            $response = $this->client()->get('https://api.sandbox.midtrans.com/v2/'.rawurlencode($orderId).'/status');
        } catch (ConnectionException) {
            abort(503, 'Midtrans belum dapat dihubungi. Coba cek status kembali.');
        }
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') {
            return $payment;
        }
        abort_unless($response->successful(), 502, 'Status pembayaran belum dapat diperiksa di Midtrans.');
        $data = $response->json();
        $amount = (string) ($data['gross_amount'] ?? '');
        abort_unless(is_array($data) && ($data['order_id'] ?? null) === $orderId
            && preg_match('/^\d+(?:\.0{1,2})?$/D', $amount) && (int) $amount === (int) $payment->amount,
            409, 'Data pembayaran Midtrans tidak sesuai dengan pesanan.');
        $status = $data['transaction_status'] ?? '';
        abort_unless(in_array($status, ['pending', 'capture', 'settlement', 'expire', 'cancel', 'deny', 'failure', 'refund', 'partial_refund', 'authorize'], true),
            502, 'Status Midtrans tidak dikenali.');
        $paid = (string) ($data['status_code'] ?? '') === '200'
            && (! isset($data['fraud_status']) || $data['fraud_status'] === 'accept')
            && ($status === 'settlement' || ($status === 'capture' && ($data['fraud_status'] ?? '') === 'accept'));

        return DB::transaction(function () use ($payment, $data, $status, $paid): stdClass {
            $order = DB::table('pesan')->where('id_pesan', $payment->id_pesan)->lockForUpdate()->first();
            abort_if(! $order, 404);
            $current = DB::table('midtrans_payments')->where('id', $payment->id)->lockForUpdate()->first();
            if ($current->status === 'refund' && $status !== 'refund') {
                return $current;
            }
            if (in_array($current->status, ['settlement', 'capture'], true) && ! $paid
                && ! in_array($status, ['refund', 'partial_refund'], true)) {
                return $current;
            }
            DB::table('midtrans_payments')->where('id', $payment->id)->update([
                'status' => in_array($status, ['capture', 'settlement'], true) && ! $paid ? 'challenge' : $status,
                'transaction_id' => $data['transaction_id'] ?? null,
                'payment_type' => $data['payment_type'] ?? null,
                'updated_at' => now(),
            ]);
            if ($status === 'refund') {
                DB::table('pesan')->where('id_pesan', $payment->id_pesan)->update(['status' => 'Dibatalkan']);
            }
            if ($paid && $order->status !== 'Dibatalkan') {
                DB::table('pesan')->where('id_pesan', $payment->id_pesan)->update(['status' => 'Lunas']);
            }

            return DB::table('midtrans_payments')->find($payment->id);
        });
    }
}

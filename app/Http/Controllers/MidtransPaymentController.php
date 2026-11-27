<?php

namespace App\Http\Controllers;

use App\Services\MidtransGateway;
use App\Services\TravelQueries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MidtransPaymentController extends Controller
{
    public function store(Request $request, int $booking, MidtransGateway $gateway, TravelQueries $travel): RedirectResponse
    {
        $payment = $gateway->checkout($booking, (int) $request->user('member')->getAuthIdentifier(), $travel);

        return redirect()->away($payment->redirect_url);
    }

    public function update(Request $request, int $booking, MidtransGateway $gateway): RedirectResponse
    {
        $order = DB::table('pesan')->where('id_pesan', $booking)
            ->where('id_member', $request->user('member')->getAuthIdentifier())->first();
        abort_if(! $order, 404);
        $payment = DB::table('midtrans_payments')->where('id_pesan', $booking)->latest('id')->first();
        abort_if(! $payment, 404);
        try {
            $gateway->sync($payment->order_id);
        } catch (HttpException $exception) {
            if (! in_array($exception->getStatusCode(), [502, 503], true)) {
                throw $exception;
            }

            return redirect()->route('payment', ['pesanan' => $booking])->withErrors([
                'payment' => 'Status Midtrans belum dapat diperiksa. Silakan coba kembali beberapa saat lagi.',
            ]);
        }

        return redirect()->route('payment', ['pesanan' => $booking])
            ->with('status', 'Status pembayaran sudah diperiksa langsung ke Midtrans.');
    }

    public function notification(Request $request, MidtransGateway $gateway): JsonResponse
    {
        abort_unless($gateway->validSignature($request->all()), 403, 'Signature Midtrans tidak valid.');
        $gateway->sync($request->input('order_id'));

        return response()->json(['success' => true]);
    }
}

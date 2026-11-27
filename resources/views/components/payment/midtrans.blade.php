@props(['booking', 'canConfirm', 'payment' => null])
@php
    $isPaid = $booking->status === 'Lunas';
    $paymentStatus = match ($payment?->status) {
        'settlement', 'capture' => 'Pembayaran diterima',
        'expire' => 'Pembayaran kedaluwarsa',
        'cancel' => 'Pembayaran dibatalkan',
        'deny', 'failure', 'failed' => 'Pembayaran tidak berhasil',
        'challenge', 'authorize' => 'Pembayaran sedang ditinjau',
        'refund' => 'Dana dikembalikan',
        'partial_refund' => 'Sebagian dana dikembalikan',
        'unknown' => 'Status belum terkonfirmasi',
        default => 'Menunggu pembayaran',
    };
@endphp
<section class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
    @if ($isPaid)
        <div class="flex items-start gap-4">
            <span class="material-symbols-outlined flex size-12 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700" aria-hidden="true">check_circle</span>
            <div>
                <h2 class="text-headline-sm font-bold">Pembayaran berhasil</h2>
                <p class="mt-2 text-body-sm text-on-surface-variant">Pembayaran Anda telah diterima. Tiket perjalanan sudah tersedia dan siap digunakan.</p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-emerald-50 p-4">
            <div>
                <p class="text-body-sm text-on-surface-variant">Total pembayaran</p>
                <p class="mt-1 text-title-md font-bold">Rp {{ number_format($payment?->amount ?? $booking->harga, 0, ',', '.') }}</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-label-md font-semibold text-emerald-700">Lunas</span>
        </div>
    @else
        <h2 class="text-headline-sm font-bold">Pembayaran pesanan</h2>
        <p class="mt-2 text-body-sm text-on-surface-variant">Pilih metode pembayaran yang tersedia untuk menyelesaikan pesanan Anda.</p>
    @endif
    @if ($payment)
        <dl class="mt-5 grid gap-4 text-body-sm sm:grid-cols-2">
            <div><dt class="font-semibold">Nomor transaksi</dt><dd class="break-all">{{ $payment->order_id }}</dd></div>
            <div><dt class="font-semibold">Status pembayaran</dt><dd>{{ $isPaid ? 'Lunas' : $paymentStatus }}</dd></div>
            @unless ($isPaid)
                <div><dt class="font-semibold">Total pembayaran</dt><dd>Rp {{ number_format($payment->amount, 0, ',', '.') }}</dd></div>
            @endunless
        </dl>
    @endif
    <div class="mt-5 flex flex-wrap gap-3">
        @if ($isPaid)
            <a href="{{ route('ticket', $booking->id_pesan) }}" class="action-button">Lihat E-Ticket</a>
        @elseif ($canConfirm)
            <form method="POST" action="{{ route('midtrans.checkout', $booking->id_pesan, absolute: false) }}">
                @csrf
                <button class="action-button" type="submit">{{ $payment && $payment->redirect_url && ! in_array($payment->status, \App\Services\MidtransGateway::TERMINAL_FAILURES, true) ? 'Lanjutkan pembayaran' : 'Bayar sekarang' }}</button>
            </form>
        @endif
        @if ($payment && ! $isPaid && $booking->status !== 'Dibatalkan')
            <form method="POST" action="{{ route('midtrans.status', $booking->id_pesan, absolute: false) }}">
                @csrf
                <button class="action-button" type="submit">Cek status pembayaran</button>
            </form>
        @endif
    </div>
    @if (! $isPaid && $booking->status !== 'Dibatalkan')
        <p class="mt-4 text-body-sm text-on-surface-variant">Sudah membayar? Periksa status pembayaran untuk melihat pembaruan tiket Anda.</p>
    @endif
</section>

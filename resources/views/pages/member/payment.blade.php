<x-layouts.app title="Pembayaran Pesanan" portal="member" page="payment">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-8">
        <div>
            <h1 class="text-headline-md font-bold">{{ $booking?->status === 'Lunas' ? 'Pembayaran Berhasil' : 'Pembayaran Pesanan' }}</h1>
            <p class="mt-2 text-on-surface-variant">{{ $booking?->status === 'Lunas' ? 'Terima kasih. Simpan tiket Anda untuk ditunjukkan saat keberangkatan.' : 'Selesaikan pembayaran dan pantau status pesanan Anda di sini.' }}</p>
        </div>
        <x-feedback />
        @if ($booking)
            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)]">
                <x-payment.reservation :$booking :$receipts />
                <div class="grid gap-6">
                    @if ($booking->status === 'Lunas' || ($gatewayReady && ($canConfirm || $gatewayPayment)))
                        <x-payment.midtrans :$booking :$canConfirm :payment="$gatewayPayment" />
                    @endif
                    @if ($canConfirm && (! $gatewayPayment || in_array($gatewayPayment->status, \App\Services\MidtransGateway::TERMINAL_FAILURES, true)))
                        <x-payment.confirmation-form :$booking />
                    @endif
                </div>
            </div>
        @else
            <p class="rounded-xl bg-white p-6 text-on-surface-variant">Belum ada pesanan. <a href="{{ route('booking') }}" class="font-semibold text-secondary hover:underline">Cari jadwal perjalanan</a>.</p>
        @endif
        <x-payment.ticket-history :$bookings />
        <x-payment.support />
    </div>
</x-layouts.app>

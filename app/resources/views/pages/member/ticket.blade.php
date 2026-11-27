<x-layouts.app title="E-Ticket" portal="member" page="ticket">
    @php
        $departureDate = $ticket->tgl_berangkat
            ? \Carbon\CarbonImmutable::parse($ticket->tgl_berangkat)->locale('id')->translatedFormat('l, d F Y')
            : 'Jadwal tidak tersedia';
        $departureTime = $ticket->jam_berangkat ? substr($ticket->jam_berangkat, 0, 5) : '--:--';
        $bookingCode = 'NT-' . str_pad((string) $ticket->id_pesan, 6, '0', STR_PAD_LEFT);
    @endphp

    <style>
        [data-page="ticket"] .ticket-paper {
            border: 1px solid #d3e4fe;
            border-radius: 20px;
            box-shadow: 0 18px 50px rgba(19, 27, 46, .12);
        }
        [data-page="ticket"] .ticket-header {
            background: linear-gradient(135deg, #0b1c30 0%, #006591 100%);
        }
        [data-page="ticket"] .ticket-route {
            background: linear-gradient(135deg, #eff4ff 0%, #f8fbff 100%);
            border: 1px solid #d3e4fe;
        }
        [data-page="ticket"] .ticket-label {
            color: #45464d;
            font-size: 10px;
            line-height: 14px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        [data-page="ticket"] .ticket-route-line {
            position: relative;
        }
        [data-page="ticket"] .ticket-route-line::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            border-top: 2px dashed #39b8fd;
        }
        [data-page="ticket"] .ticket-route-line span {
            position: relative;
            z-index: 1;
        }
        [data-page="ticket"] .ticket-perforation {
            position: relative;
            border-top: 2px dashed #c6c6cd;
        }
        [data-page="ticket"] .ticket-perforation::before,
        [data-page="ticket"] .ticket-perforation::after {
            content: "";
            position: absolute;
            top: -11px;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: #f8f9ff;
        }
        [data-page="ticket"] .ticket-perforation::before { left: -51px; }
        [data-page="ticket"] .ticket-perforation::after { right: -51px; }
        [data-page="ticket"] .ticket-barcode {
            width: 132px;
            height: 54px;
            border: 1px solid #d3e4fe;
            border-radius: 6px;
            background: repeating-linear-gradient(90deg,
                #131b2e 0, #131b2e 2px,
                transparent 2px, transparent 5px,
                #131b2e 5px, #131b2e 7px,
                transparent 7px, transparent 10px);
        }
        @media (max-width: 639px) {
            [data-page="ticket"] .ticket-perforation::before { left: -32px; }
            [data-page="ticket"] .ticket-perforation::after { right: -32px; }
        }
        @media print {
            [data-page="ticket"] #main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            [data-page="ticket"] #main-content > div {
                padding: 0 !important;
            }
            [data-page="ticket"] .ticket-paper {
                width: 80mm;
                max-width: none;
                box-shadow: none;
                border-radius: 0;
                border: 0;
                overflow: visible;
                color: #111;
                font-size: 10px;
            }
            [data-page="ticket"] .ticket-header {
                display: flex !important;
                padding: 3mm !important;
                background: #fff !important;
                border-bottom: 1px dashed #555;
            }
            [data-page="ticket"] .ticket-header,
            [data-page="ticket"] .ticket-header p {
                color: #111 !important;
            }
            [data-page="ticket"] .ticket-header img {
                width: 10mm;
                height: 10mm;
            }
            [data-page="ticket"] .ticket-header .text-lg {
                font-size: 12px;
                line-height: 1.2;
            }
            [data-page="ticket"] .ticket-header .text-base {
                font-size: 10px;
            }
            [data-page="ticket"] .ticket-header .text-\[10px\] {
                font-size: 8px;
            }
            [data-page="ticket"] .ticket-paper > div {
                padding: 3mm !important;
            }
            [data-page="ticket"] .ticket-status {
                margin-bottom: 3mm;
                align-items: flex-start;
            }
            [data-page="ticket"] .ticket-status h1 {
                font-size: 14px;
                line-height: 1.3;
            }
            [data-page="ticket"] .ticket-status > span {
                padding: 1mm 2mm;
                font-size: 9px;
            }
            [data-page="ticket"] .ticket-route {
                padding: 3mm;
                background: #fff;
                border: 1px solid #999;
            }
            [data-page="ticket"] .ticket-route > div {
                grid-template-columns: 1fr;
                gap: 2mm;
            }
            [data-page="ticket"] .ticket-route-line {
                display: none;
            }
            [data-page="ticket"] .ticket-route p:not(.ticket-label) {
                font-size: 12px;
                line-height: 1.3;
            }
            [data-page="ticket"] .ticket-detail {
                padding: 2mm;
            }
            [data-page="ticket"] .ticket-detail dd {
                margin-top: 1mm;
                font-size: 10px;
            }
            [data-page="ticket"] .ticket-paper > div > dl {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            [data-page="ticket"] .ticket-perforation {
                margin-top: 3mm;
                margin-bottom: 3mm;
            }
            [data-page="ticket"] .ticket-perforation::before,
            [data-page="ticket"] .ticket-perforation::after {
                display: none;
            }
            [data-page="ticket"] .ticket-paper .grid.items-center.gap-5 {
                grid-template-columns: 1fr;
                gap: 3mm;
            }
            [data-page="ticket"] .ticket-paper dl {
                gap: 2mm;
            }
            [data-page="ticket"] .ticket-barcode {
                width: 35mm;
                height: 12mm;
            }
            [data-page="ticket"] .ticket-paper .mt-6 {
                margin-top: 3mm;
            }
            [data-page="ticket"] .ticket-paper .rounded-xl {
                padding: 2mm;
                background: #fff;
                border: 1px solid #ccc;
            }
            [data-page="ticket"] .ticket-paper .text-on-surface-variant {
                color: #333;
            }
        }
    </style>

    <div class="px-4 py-8 sm:px-6">
        <article data-ticket-paper class="ticket-paper mx-auto max-w-3xl overflow-hidden bg-white print:max-w-none">
            <header class="ticket-header flex items-center justify-between gap-4 px-5 py-5 sm:px-8">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-nusantara-travel.svg') }}" alt="Logo Nusantara Travel" class="h-14 w-14 rounded-xl bg-white object-contain shadow-sm">
                    <div>
                        <p class="text-lg font-extrabold tracking-tight text-white">Nusantara Travel</p>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-sky-100">Executive Shuttle</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-sky-200">Kode Pesanan</p>
                    <p class="mt-1 text-base font-bold text-white">{{ $bookingCode }}</p>
                </div>
            </header>

            <div class="relative px-5 py-6 sm:px-8 sm:py-8">
                <div class="ticket-status mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-on-surface-variant">E-Ticket Penumpang</p>
                        <h1 class="mt-1 text-headline-md font-extrabold text-on-surface sm:text-headline-lg">Tiket perjalanan Anda</h1>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-sm font-bold text-emerald-800">
                        <span class="material-symbols-outlined text-[18px]">verified</span>
                        Pembayaran Lunas
                    </span>
                </div>

                <section class="ticket-route rounded-2xl px-5 py-5 sm:px-7 sm:py-6" aria-label="Rute perjalanan">
                    <div class="grid items-center gap-4 sm:grid-cols-[1fr_auto_1fr]">
                        <div>
                            <p class="ticket-label">Dari</p>
                            <p class="mt-1 text-xl font-extrabold text-on-surface sm:text-2xl">{{ $ticket->asal ?? 'Asal tidak tersedia' }}</p>
                        </div>
                        <div class="ticket-route-line flex items-center justify-center">
                            <span class="material-symbols-outlined rounded-full bg-secondary p-2 text-[22px] text-white">arrow_forward</span>
                        </div>
                        <div class="sm:text-right">
                            <p class="ticket-label">Tujuan</p>
                            <p class="mt-1 text-xl font-extrabold text-on-surface sm:text-2xl">{{ $ticket->tujuan ?? 'Tujuan tidak tersedia' }}</p>
                        </div>
                    </div>
                </section>

                <dl class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-surface-variant bg-surface-variant sm:grid-cols-4">
                    <div class="ticket-detail bg-white p-4 sm:p-5">
                        <dt class="ticket-label">Tanggal</dt>
                        <dd class="mt-2 font-bold leading-snug">{{ $departureDate }}</dd>
                    </div>
                    <div class="ticket-detail bg-white p-4 sm:p-5">
                        <dt class="ticket-label">Keberangkatan</dt>
                        <dd class="mt-2 text-xl font-extrabold text-secondary">{{ $departureTime }} <span class="text-xs text-on-surface-variant">WIB</span></dd>
                    </div>
                    <div class="ticket-detail bg-white p-4 sm:p-5">
                        <dt class="ticket-label">Kursi</dt>
                        <dd class="mt-2 text-xl font-extrabold">{{ $ticket->nomor_kursi ?: '-' }}</dd>
                    </div>
                    <div class="ticket-detail bg-white p-4 sm:p-5">
                        <dt class="ticket-label">Armada</dt>
                        <dd class="mt-2 font-bold">{{ $ticket->jenis_mobil ?? 'Belum tersedia' }}</dd>
                    </div>
                </dl>

                <div class="ticket-perforation my-7"></div>

                <div class="grid items-center gap-5 sm:grid-cols-[1fr_150px]">
                    <dl class="grid grid-cols-2 gap-4">
                        <div>
                            <dt class="ticket-label">Nama Penumpang</dt>
                            <dd class="mt-1 font-bold">{{ $member->nama }}</dd>
                        </div>
                        <div>
                            <dt class="ticket-label">Nomor Polisi</dt>
                            <dd class="mt-1 font-bold">{{ $ticket->nomor_polisi ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="ticket-label">No. Pesanan</dt>
                            <dd class="mt-1 font-mono text-sm font-bold">#{{ $ticket->id_pesan }}</dd>
                        </div>
                        <div>
                            <dt class="ticket-label">Nominal Tiket</dt>
                            <dd class="mt-1 font-bold text-secondary">
                                {{ isset($ticket->harga) ? 'Rp ' . number_format($ticket->harga, 0, ',', '.') : '-' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="text-center">
                        <div class="ticket-barcode mx-auto" aria-label="Kode referensi {{ $bookingCode }}"></div>
                        <p class="mt-2 text-[10px] font-bold tracking-[0.16em] text-on-surface-variant">{{ $bookingCode }}</p>
                    </div>
                </div>

                <p class="mt-6 flex items-start gap-2 rounded-xl bg-surface-container-low px-4 py-3 text-xs leading-relaxed text-on-surface-variant">
                    <span class="material-symbols-outlined mt-[-2px] text-[18px] text-secondary">info</span>
                    Tunjukkan tiket ini kepada petugas saat check-in. Harap hadir 30 menit sebelum keberangkatan.
                </p>
            </div>
        </article>

        <div class="mx-auto mt-5 flex max-w-3xl justify-center print:hidden">
            <button class="action-button flex items-center gap-2 px-5" type="button" data-print>
                <span class="material-symbols-outlined text-[20px]">print</span>
                Cetak Struk 80 mm
            </button>
        </div>
    </div>
</x-layouts.app>

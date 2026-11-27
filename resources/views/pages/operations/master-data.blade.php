<x-layouts.app :title="'Kelola '.$metadata['title']" portal="operator" page="master-data">
    <div class="mx-auto grid max-w-7xl gap-6">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-label-md font-semibold uppercase tracking-wider text-secondary">Data Perjalanan</p>
                <h1 class="mt-2 text-headline-md font-bold">Kelola {{ $metadata['title'] }}</h1>
                <p class="mt-2 text-on-surface-variant">Kelola data {{ mb_strtolower($metadata['title']) }} yang digunakan untuk menyusun jadwal perjalanan.</p>
            </div>
            <a href="{{ route('operations.dashboard') }}" class="rounded-lg bg-white px-4 py-3 font-semibold text-secondary shadow-sm hover:bg-surface-container-low">Kembali ke Dashboard</a>
        </header>
        <x-feedback />
        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,0.8fr)_minmax(0,1.6fr)]">
            <x-operations.master-form :$metadata :$type :$editing />
            <section class="min-w-0 rounded-2xl bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-headline-sm font-bold">Daftar {{ $metadata['title'] }}</h2>
                    <span class="rounded-full bg-surface-container-low px-3 py-1 text-label-md font-semibold text-secondary">{{ $records->total() }} data{{ $search !== '' ? ' ditemukan' : '' }}</span>
                </div>
                <form method="GET" action="{{ route('operations.master.index', $type) }}" class="mt-5 flex flex-wrap items-end gap-3">
                    <div class="grid min-w-0 flex-1 gap-1.5">
                        <label for="cari" class="text-title-sm font-semibold">Cari {{ $metadata['title'] }}</label>
                        <input id="cari" name="cari" type="search" value="{{ $search }}" maxlength="100" placeholder="Masukkan kata kunci" class="w-full rounded-lg bg-surface-container-low px-3.5 py-3 text-body-md">
                    </div>
                    <button class="action-button" type="submit">Cari</button>
                    @if ($search !== '')
                        <a class="px-2 py-3 font-semibold text-secondary hover:underline" href="{{ route('operations.master.index', $type) }}">Reset</a>
                    @endif
                </form>
                <div class="mt-5 overflow-x-auto" role="region" aria-label="Daftar {{ $metadata['title'] }}" tabindex="0">
                    <table class="w-full text-left text-body-sm">
                        <thead class="bg-surface-container-low text-on-surface-variant">
                            <tr>
                                @foreach ($metadata['fields'] as $settings)
                                    <th scope="col" class="px-3 py-3">{{ $settings['label'] }}</th>
                                @endforeach
                                <th scope="col" class="px-3 py-3">Penggunaan</th>
                                <th scope="col" class="px-3 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/35">
                            @forelse ($records as $record)
                                <tr>
                                    @foreach ($metadata['fields'] as $field => $settings)
                                        <td class="px-3 py-4">{{ $record->{$field} }}</td>
                                    @endforeach
                                    <td class="px-3 py-4 whitespace-nowrap">{{ $record->schedule_count }} jadwal</td>
                                    <td class="px-3 py-4">
                                        <div class="flex items-center gap-4">
                                            <a class="font-semibold text-secondary hover:underline" href="{{ route('operations.master.edit', ['type' => $type, 'record' => $record->{$metadata['key']}]) }}" aria-label="Edit {{ $record->{array_key_first($metadata['fields'])} }}">Edit</a>
                                            @if ($record->schedule_count > 0)
                                                <span class="text-body-sm text-on-surface-variant" title="Data masih digunakan oleh jadwal">Digunakan</span>
                                            @else
                                                <form method="POST" action="{{ route('operations.master.destroy', ['type' => $type, 'record' => $record->{$metadata['key']}]) }}" data-confirm="Hapus data {{ mb_strtolower($metadata['title']) }} ini?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-semibold text-error hover:underline" aria-label="Hapus {{ $record->{array_key_first($metadata['fields'])} }}">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($metadata['fields']) + 2 }}" class="px-3 py-8 text-center text-on-surface-variant">{{ $search !== '' ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Belum ada data. Tambahkan melalui formulir yang tersedia.' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-5 text-body-sm text-on-surface-variant">Data yang sudah digunakan oleh jadwal dapat diedit, tetapi tidak dapat dihapus.</p>
                <div class="mt-4">{{ $records->links() }}</div>
            </section>
        </div>
    </div>
</x-layouts.app>

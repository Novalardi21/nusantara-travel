@props(['metadata', 'type', 'editing' => null])
<section class="rounded-2xl bg-white p-6 shadow-sm">
    <h2 class="text-headline-sm font-bold">{{ $editing ? 'Edit' : 'Tambah' }} {{ $metadata['title'] }}</h2>
    <p class="mt-2 text-body-sm text-on-surface-variant">{{ $editing ? 'Perbarui informasi, lalu simpan perubahan Anda.' : 'Lengkapi informasi untuk menambahkan data perjalanan baru.' }}</p>
    <form method="POST" action="{{ $editing ? route('operations.master.update', ['type' => $type, 'record' => $editing->{$metadata['key']}]) : route('operations.master.store', $type) }}" class="mt-6 grid gap-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        @foreach ($metadata['fields'] as $field => $settings)
            <x-auth.field :name="$field" :label="$settings['label']" :maxlength="$settings['max']" :value="$editing?->{$field}" />
        @endforeach
        <div class="mt-2 flex flex-wrap items-center gap-4">
            <button type="submit" class="action-button">{{ $editing ? 'Simpan Perubahan' : 'Tambah '.$metadata['title'] }}</button>
            @if ($editing)
                <a href="{{ route('operations.master.index', $type) }}" class="font-semibold text-secondary hover:underline">Batal</a>
            @endif
        </div>
    </form>
</section>

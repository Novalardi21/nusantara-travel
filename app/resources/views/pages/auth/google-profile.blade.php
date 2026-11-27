<x-layouts.auth title="Lengkapi Profil Member" page="google-profile">
    <div class="mx-auto w-full max-w-2xl">
        <section class="rounded-2xl border border-outline-variant/40 bg-white p-6 shadow-sm sm:p-9">
            <x-feedback />
            <h1 class="text-headline-lg font-bold">Lengkapi Profil Member</h1>
            <p class="mt-2 text-on-surface-variant">
                Akun Google <strong>{{ $googleProfile['email'] }}</strong> terverifikasi. Lengkapi data untuk membuat akun member.
            </p>

            <form method="POST" action="{{ route('google.profile.store') }}" class="mt-7 grid gap-5 sm:grid-cols-2">
                @csrf
                <x-auth.field name="nama" label="Nama Lengkap" :value="$googleProfile['nama']" maxlength="100" autocomplete="name" />
                <x-auth.field name="username" label="Username" maxlength="20" autocomplete="username" />
                <label class="grid gap-1.5 text-title-sm font-semibold" for="jen_kelamin">Jenis Kelamin
                    <select id="jen_kelamin" name="jen_kelamin" class="w-full rounded-lg bg-surface-container-low px-3 py-3" required>
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" @selected(old('jen_kelamin') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jen_kelamin') === 'P')>Perempuan</option>
                    </select>
                    @error('jen_kelamin') <span class="text-body-sm text-error">{{ $message }}</span> @enderror
                </label>
                <x-auth.field name="telepon" label="Nomor Telepon" type="tel" maxlength="20" autocomplete="tel" />
                <div class="sm:col-span-2">
                    <x-auth.field name="alamat" label="Alamat Domisili / Kota" maxlength="100" autocomplete="street-address" />
                </div>
                <button type="submit" class="action-button sm:col-span-2">Buat Akun Member</button>
            </form>
        </section>
    </div>
</x-layouts.auth>

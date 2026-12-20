<x-layouts.app title="Profil" :breadcrumbs="['Profil' => null]">
    <x-page-header title="Profil dan kata sandi" :description="'Masuk sebagai '.$user->username.' ('.$user->roleLabel().'). Username tidak dapat diubah karena dipakai sebagai jejak audit transaksi.'" />

    <div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-2">
        <x-panel title="Informasi akun">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-field label="Nama lengkap" name="name" required>
                    <input id="name" name="name" type="text" maxlength="100" value="{{ old('name', $user->name) }}" required autocomplete="name" class="form-control @error('name') is-invalid @enderror">
                </x-field>
                <x-field label="Email" name="email" hint="Dipakai untuk tautan atur ulang kata sandi.">
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $user->email) }}" autocomplete="email" class="form-control @error('email') is-invalid @enderror">
                </x-field>
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </div>
            </form>
        </x-panel>

        <x-panel title="Ganti kata sandi" subtitle="Minimal 8 karakter, berisi huruf dan angka.">
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="form-label">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">
                    @error('current_password', 'updatePassword') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="form-label">Kata sandi baru</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="form-control @error('password', 'updatePassword') is-invalid @enderror">
                    @error('password', 'updatePassword') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary"><x-icon name="key" class="h-4 w-4" /> Ganti kata sandi</button>
                </div>
            </form>
        </x-panel>
    </div>
</x-layouts.app>

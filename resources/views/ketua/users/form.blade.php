@php
    $isEdit = $user->exists;
    $title = $isEdit ? 'Ubah pengguna' : 'Tambah pengguna';
@endphp

<x-layouts.app :title="$title" :breadcrumbs="['Administrasi' => null, 'Pengguna' => route('ketua.users.index'), $title => null]">
    <x-page-header :title="$title" :back="route('ketua.users.index')"
                   :description="$isEdit ? 'Username '.$user->username.' tidak dapat diubah karena dipakai sebagai jejak audit transaksi.' : 'Akun baru bisa langsung masuk dengan username dan kata sandi awal ini. Minta pengguna mengganti kata sandi setelah masuk pertama kali.'" />

    <form method="POST" action="{{ $isEdit ? route('ketua.users.update', $user->username) : route('ketua.users.store') }}" class="max-w-3xl space-y-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <x-panel title="Akun">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Nama lengkap" name="name" required class="sm:col-span-2">
                    <input id="name" name="name" type="text" maxlength="100" required value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror">
                </x-field>
                <x-field label="Username" name="username" :required="! $isEdit" :hint="$isEdit ? null : 'Huruf, angka, tanda hubung, atau garis bawah.'">
                    <input id="username" name="username" type="text" maxlength="50" value="{{ old('username', $user->username) }}" @disabled($isEdit) @unless($isEdit) required @endunless autocomplete="off" class="form-control font-mono @error('username') is-invalid @enderror">
                </x-field>
                <x-field label="Email" name="email" hint="Opsional, untuk atur ulang kata sandi lewat email.">
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $user->email) }}" autocomplete="off" class="form-control @error('email') is-invalid @enderror">
                </x-field>
            </div>
        </x-panel>

        <x-panel title="Peran" subtitle="Menentukan menu dan tindakan yang dapat diakses.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ([
                    'Admin' => ['Pengurus', 'Mencatat anggota, simpanan, pengajuan pinjaman, angsuran, jurnal manual, dan pengaturan bunga/denda.'],
                    'Ketua' => ['Ketua Koperasi', 'Menyetujui pinjaman, memantau semua data dan laporan, mengelola pengguna dan identitas koperasi.'],
                ] as $value => [$label, $desc])
                    <label class="flex cursor-pointer gap-3 rounded-md border border-slate-300 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="peran" value="{{ $value }}" @checked(old('peran', $user->peran) === $value) class="mt-0.5 h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span><span class="block text-sm font-medium text-slate-900">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $desc }}</span></span>
                    </label>
                @endforeach
            </div>
            @error('peran') <p class="form-error">{{ $message }}</p> @enderror
        </x-panel>

        <x-panel :title="$isEdit ? 'Atur ulang kata sandi' : 'Kata sandi awal'" :subtitle="$isEdit ? 'Kosongkan bila tidak ingin mengganti kata sandi pengguna ini.' : 'Minimal 8 karakter, berisi huruf dan angka.'">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Kata sandi" name="password" :required="! $isEdit">
                    <input id="password" name="password" type="password" autocomplete="new-password" @unless($isEdit) required @endunless class="form-control @error('password') is-invalid @enderror">
                </x-field>
                <x-field label="Ulangi kata sandi" name="password_confirmation" :required="! $isEdit">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @unless($isEdit) required @endunless class="form-control">
                </x-field>
            </div>
        </x-panel>

        <div class="flex justify-end gap-2">
            <a href="{{ route('ketua.users.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan perubahan' : 'Buat akun' }}</button>
        </div>
    </form>
</x-layouts.app>

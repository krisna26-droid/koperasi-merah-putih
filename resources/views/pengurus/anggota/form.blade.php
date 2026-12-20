@php
    $isEdit = $anggota->exists;
    $title = $isEdit ? 'Ubah data anggota' : 'Daftarkan anggota';
@endphp

<x-layouts.app :title="$title" :breadcrumbs="['Operasional' => null, 'Anggota' => route('pengurus.anggota.index'), $title => null]">
    <x-page-header :title="$title" :back="route('pengurus.anggota.index')"
                   :description="$isEdit ? $anggota->nama.' · '.$anggota->id_anggota.'. ID anggota tidak dapat diubah karena dipakai pada transaksi.' : 'Lengkapi identitas sesuai KTP. Kolom bertanda * wajib diisi.'" />

    <form method="POST" action="{{ $isEdit ? route('pengurus.anggota.update', $anggota->id_anggota) : route('pengurus.anggota.store') }}" class="max-w-4xl space-y-6" x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <x-panel title="Identitas">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="ID anggota" name="id_anggota" :required="! $isEdit" :hint="$isEdit ? null : 'Nomor berikutnya diisi otomatis; boleh diganti.'">
                    <input id="id_anggota" name="id_anggota" type="text" maxlength="20" value="{{ $isEdit ? $anggota->id_anggota : old('id_anggota', $suggestedId) }}"
                           @disabled($isEdit) @unless($isEdit) required @endunless class="form-control font-mono uppercase @error('id_anggota') is-invalid @enderror">
                </x-field>
                <x-field label="Status keanggotaan" name="status" required>
                    <select id="status" name="status" class="form-control @error('status') is-invalid @enderror">
                        @foreach (\App\Models\Anggota::STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $anggota->status) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Nama lengkap" name="nama" required class="sm:col-span-2">
                    <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $anggota->nama) }}" required autocomplete="off" class="form-control @error('nama') is-invalid @enderror">
                </x-field>
                <x-field label="NIK" name="nik" hint="16 digit sesuai KTP. Boleh dikosongkan.">
                    <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" value="{{ old('nik', $anggota->nik) }}" class="form-control font-mono @error('nik') is-invalid @enderror">
                </x-field>
                <fieldset>
                    <legend class="form-label">Jenis kelamin <span class="text-rose-600">*</span></legend>
                    <div class="flex gap-4 pt-1.5">
                        @foreach (\App\Models\Anggota::GENDERS as $gender)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="jenis_kelamin" value="{{ $gender }}" @checked(old('jenis_kelamin', $anggota->jenis_kelamin) === $gender) class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $gender }}
                            </label>
                        @endforeach
                    </div>
                    @error('jenis_kelamin') <p class="form-error">{{ $message }}</p> @enderror
                </fieldset>
                <x-field label="Pekerjaan" name="pekerjaan">
                    <input id="pekerjaan" name="pekerjaan" type="text" maxlength="100" value="{{ old('pekerjaan', $anggota->pekerjaan) }}" class="form-control @error('pekerjaan') is-invalid @enderror">
                </x-field>
            </div>
        </x-panel>

        <x-panel title="Kontak dan alamat">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Nomor telepon / WhatsApp" name="no_telepon" required>
                    <input id="no_telepon" name="no_telepon" type="tel" inputmode="tel" maxlength="16" value="{{ old('no_telepon', $anggota->no_telepon) }}" required class="form-control @error('no_telepon') is-invalid @enderror" placeholder="08xxxxxxxxxx">
                </x-field>
                <x-field label="Email" name="email">
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $anggota->email) }}" class="form-control @error('email') is-invalid @enderror">
                </x-field>
                <x-field label="Alamat lengkap" name="alamat" required class="sm:col-span-2">
                    <textarea id="alamat" name="alamat" rows="3" maxlength="500" required class="form-control @error('alamat') is-invalid @enderror" placeholder="Banjar, desa, kecamatan">{{ old('alamat', $anggota->alamat) }}</textarea>
                </x-field>
            </div>
        </x-panel>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('pengurus.anggota.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" :disabled="loading">
                <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan perubahan' : 'Daftarkan anggota' }}
            </button>
        </div>
    </form>

    @if ($isEdit)
        <section class="mt-10 max-w-4xl rounded-lg border border-rose-200 bg-white px-4 py-4 sm:px-5">
            <h2 class="text-sm font-semibold text-slate-900">Hapus data anggota</h2>
            @if ($canDelete ?? false)
                <p class="mt-1 text-sm text-slate-600">Gunakan hanya untuk data yang terlanjur salah didaftarkan atau ganda. Anggota ini belum memiliki transaksi sehingga aman dihapus.</p>
                <form method="POST" action="{{ route('pengurus.anggota.destroy', $anggota->id_anggota) }}" class="mt-3"
                      onsubmit="return confirm('Hapus data anggota {{ addslashes($anggota->nama) }} ({{ $anggota->id_anggota }})? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline"><x-icon name="trash" class="h-4 w-4" /> Hapus anggota</button>
                </form>
            @else
                <p class="mt-1 text-sm text-slate-600">Anggota ini sudah memiliki transaksi sehingga datanya tidak dapat dihapus. Bila tidak aktif lagi, ubah status keanggotaan menjadi <span class="font-medium">Cuti</span>.</p>
            @endif
        </section>
    @endif
</x-layouts.app>

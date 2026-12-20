<x-layouts.app title="Identitas koperasi" :breadcrumbs="['Administrasi' => null, 'Identitas koperasi' => null]">
    <x-page-header title="Identitas koperasi" description="Nama, alamat, dan logo dipakai di sidebar, halaman masuk, kop laporan, PDF, dan nota cetak." />

    <form method="POST" action="{{ route('ketua.settings.identity.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6"
          x-data="{ preview: null, remove: false }">
        @csrf
        @method('PUT')

        <x-panel title="Identitas">
            <div class="space-y-5">
                <x-field label="Nama koperasi" name="name" required>
                    <input id="name" name="name" type="text" maxlength="150" required value="{{ old('name', $settings->name) }}" class="form-control @error('name') is-invalid @enderror">
                </x-field>
                <x-field label="Alamat" name="address" required hint="Tampil pada kop laporan dan nota.">
                    <textarea id="address" name="address" rows="3" maxlength="1000" required class="form-control @error('address') is-invalid @enderror">{{ old('address', $settings->address) }}</textarea>
                </x-field>
            </div>
        </x-panel>

        <x-panel title="Logo" subtitle="JPG, PNG, atau WEBP, maksimal 3 MB. Gunakan latar transparan atau putih.">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-md border border-dashed border-slate-300 bg-slate-50">
                    <template x-if="preview"><img :src="preview" alt="Pratinjau logo" class="h-full w-full object-contain p-2"></template>
                    <template x-if="!preview">
                        @if ($settings->logo_path)
                            <img src="{{ route('cooperative.logo') }}?v={{ $settings->updated_at?->timestamp }}" alt="Logo saat ini" class="h-full w-full object-contain p-2" :class="remove && 'opacity-30'">
                        @else
                            <x-icon name="image" class="h-8 w-8 text-slate-300" />
                        @endif
                    </template>
                </div>
                <div class="flex-1 space-y-3">
                    <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
                           @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null; if (f) remove = false"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-50">
                    @error('logo') <p class="form-error">{{ $message }}</p> @enderror
                    @if ($settings->logo_path)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="remove_logo" value="1" x-model="remove" class="form-checkbox-input">
                            Hapus logo saat ini
                        </label>
                    @endif
                </div>
            </div>
        </x-panel>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan identitas</button>
        </div>
    </form>
</x-layouts.app>

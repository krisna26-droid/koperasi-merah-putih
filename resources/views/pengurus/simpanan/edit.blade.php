@php use App\Support\Format; @endphp

<x-layouts.app :title="'Koreksi '.$simpanan->id_simpanan" :breadcrumbs="['Operasional' => null, 'Simpanan' => route('pengurus.simpanan.index'), 'Koreksi setoran' => null]">
    <x-page-header :title="'Koreksi setoran '.$simpanan->id_simpanan" :back="route('pengurus.simpanan.index')"
                   :description="'Dicatat '.Format::date($simpanan->created_at, 'd F Y H:i').' untuk '.($simpanan->anggota->nama ?? $simpanan->id_anggota).'. Nomor setoran dan tanggal tetap.'" />

    <div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <form method="POST" action="{{ route('pengurus.simpanan.update', $simpanan->id_simpanan) }}" class="space-y-6"
              x-data="{ nominal: @js((float) old('nominal', $simpanan->nominal)), jenis: @js(old('jenis_simpanan', $simpanan->jenis_simpanan)) }">
            @csrf
            @method('PUT')

            <x-panel title="Data yang benar">
                <div class="space-y-4">
                    <x-field label="Anggota" name="id_anggota" required>
                        <x-member-select :options="$anggotaList" :selected="old('id_anggota', $simpanan->id_anggota)" />
                    </x-field>

                    <fieldset>
                        <legend class="form-label">Jenis simpanan <span class="text-rose-600">*</span></legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (\App\Services\SavingsService::ACCOUNTS as $jenis => $akun)
                                <label class="cursor-pointer">
                                    <input type="radio" name="jenis_simpanan" value="{{ $jenis }}" x-model="jenis" class="peer sr-only">
                                    <span class="flex flex-col items-center rounded-md border border-slate-300 px-2 py-2 text-sm text-slate-700 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        <span class="font-medium">{{ $jenis }}</span>
                                        <span class="font-mono text-2xs text-slate-500">Akun {{ $akun }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <x-field label="Nominal" name="nominal" required>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">Rp</span>
                            <input id="nominal" name="nominal" type="number" inputmode="numeric" min="1000" step="500" x-model="nominal" required class="form-control pl-9 num @error('nominal') is-invalid @enderror">
                        </div>
                    </x-field>

                    <x-field label="Alasan koreksi" name="alasan" required hint="Tercatat di jurnal pembalik dan log aktivitas.">
                        <textarea id="alasan" name="alasan" rows="2" minlength="5" maxlength="200" required class="form-control @error('alasan') is-invalid @enderror" placeholder="Contoh: nominal salah ketik, seharusnya Rp 150.000">{{ old('alasan') }}</textarea>
                    </x-field>
                </div>
                <x-slot:footer>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('pengurus.simpanan.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan koreksi</button>
                    </div>
                </x-slot:footer>
            </x-panel>
        </form>

        <aside class="space-y-4">
            <x-panel title="Data saat ini">
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-xs text-slate-500">Anggota</dt><dd>{{ $simpanan->anggota->nama ?? '-' }} <span class="col-id">{{ $simpanan->id_anggota }}</span></dd></div>
                    <div><dt class="text-xs text-slate-500">Jenis</dt><dd><x-status-badge :status="$simpanan->jenis_simpanan" /></dd></div>
                    <div><dt class="text-xs text-slate-500">Nominal</dt><dd class="num font-medium">{{ Format::rupiah($simpanan->nominal) }}</dd></div>
                </dl>
            </x-panel>
            <div class="rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
                <p class="font-medium">Yang terjadi saat disimpan</p>
                <p class="mt-1 text-brand-800">Jurnal setoran lama dibalik dengan tanggal hari ini, lalu jurnal baru diposting dengan data yang benar. Saldo kas dan simpanan otomatis menyesuaikan.</p>
            </div>
        </aside>
    </div>
</x-layouts.app>

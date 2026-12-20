<x-layouts.app title="Pengaturan sistem" :breadcrumbs="['Sistem' => null, 'Pengaturan sistem' => null]">
    <x-page-header title="Pengaturan sistem" description="Parameter perhitungan pinjaman. Perubahan hanya berlaku untuk pengajuan dan pembayaran berikutnya; transaksi yang sudah tercatat tidak berubah." />

    <form method="POST" action="{{ route('pengurus.settings.system.update') }}" class="max-w-3xl space-y-6"
          x-data="{ mode: @js(old('late_penalty_mode', $settings->late_penalty_mode)), value: @js((float) old('late_penalty_value', $settings->late_penalty_value)) }">
        @csrf
        @method('PUT')

        <x-panel title="Bunga pinjaman" subtitle="Nilai awal pada formulir pengajuan. Pengurus masih bisa menyesuaikan per pengajuan.">
            <x-field label="Bunga default" name="default_loan_interest_rate" required class="max-w-xs">
                <div class="relative">
                    <input id="default_loan_interest_rate" name="default_loan_interest_rate" type="number" min="0" max="100" step="0.01" required
                           value="{{ old('default_loan_interest_rate', $settings->default_loan_interest_rate) }}" class="form-control pr-24 num @error('default_loan_interest_rate') is-invalid @enderror">
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">% per bulan</span>
                </div>
            </x-field>
        </x-panel>

        <x-panel title="Denda keterlambatan" subtitle="Dikenakan sekali untuk setiap angsuran yang dibayar setelah tanggal jatuh tempo.">
            <div class="space-y-5">
                <fieldset>
                    <legend class="form-label">Cara menghitung</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer gap-3 rounded-md border p-3 transition" :class="mode === 'nominal' ? 'border-brand-600 bg-brand-50' : 'border-slate-300'">
                            <input type="radio" name="late_penalty_mode" value="nominal" x-model="mode" class="mt-0.5 h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span><span class="block text-sm font-medium text-slate-900">Nominal tetap</span><span class="block text-xs text-slate-500">Rupiah yang sama untuk setiap angsuran terlambat.</span></span>
                        </label>
                        <label class="flex cursor-pointer gap-3 rounded-md border p-3 transition" :class="mode === 'persentase' ? 'border-brand-600 bg-brand-50' : 'border-slate-300'">
                            <input type="radio" name="late_penalty_mode" value="persentase" x-model="mode" class="mt-0.5 h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span><span class="block text-sm font-medium text-slate-900">Persentase</span><span class="block text-xs text-slate-500">Persen dari pokok + bunga angsuran yang terlambat.</span></span>
                        </label>
                    </div>
                    @error('late_penalty_mode') <p class="form-error">{{ $message }}</p> @enderror
                </fieldset>

                <x-field label="Nilai denda" name="late_penalty_value" required class="max-w-xs">
                    <div class="relative">
                        <span x-show="mode === 'nominal'" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">Rp</span>
                        <input id="late_penalty_value" name="late_penalty_value" type="number" min="0" step="0.01" :max="mode === 'persentase' ? 100 : 9999999999999" required
                               x-model.number="value" class="form-control num @error('late_penalty_value') is-invalid @enderror" :class="mode === 'nominal' ? 'pl-9' : 'pr-10'">
                        <span x-show="mode === 'persentase'" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">%</span>
                    </div>
                </x-field>

                <p class="rounded-md bg-slate-50 px-3 py-2.5 text-sm text-slate-600">
                    Contoh: angsuran Rp 1.000.000 yang terlambat dikenai denda
                    <span class="font-semibold text-slate-900 num" x-text="rupiah(mode === 'persentase' ? 1000000 * (value || 0) / 100 : (value || 0))"></span>.
                </p>
            </div>
        </x-panel>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan pengaturan</button>
        </div>
    </form>
</x-layouts.app>

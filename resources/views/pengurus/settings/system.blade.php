<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setting Sistem · {{ $cooperativeSettings->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50/60 antialiased">
    <div class="flex min-h-screen">
        @include('layouts.sidebar-pengurus')
        <div class="flex min-w-0 flex-1 flex-col">
            <x-page-header title="Setting Sistem" section="Pengaturan" />
            <main class="w-full max-w-4xl space-y-6 p-6 lg:p-8">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-800">Setting Sistem</h1>
                    <p class="mt-1 text-xs text-slate-500">Atur bunga pinjaman baru dan sanksi keterlambatan angsuran.</p>
                </div>

                @if(session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('pengurus.settings.system.update') }}" class="space-y-6 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    @csrf
                    @method('PUT')

                    <section class="space-y-4">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-800">Bunga pinjaman</h2>
                            <p class="mt-1 text-xs text-slate-500">Menjadi nilai awal untuk pengajuan baru. Tarif pada transaksi pinjaman bisa disesuaikan dan tidak berubah setelah diajukan.</p>
                        </div>
                        <div>
                            <label for="default_loan_interest_rate" class="mb-1.5 block text-xs font-bold text-slate-700">Bunga default (% per bulan)</label>
                            <input id="default_loan_interest_rate" name="default_loan_interest_rate" type="number" min="0" max="100" step="0.01" value="{{ old('default_loan_interest_rate', $settings->default_loan_interest_rate) }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">
                            @error('default_loan_interest_rate')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-slate-100 pt-5">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-800">Denda keterlambatan</h2>
                            <p class="mt-1 text-xs text-slate-500">Denda dikenakan sekali untuk setiap angsuran yang dibayar setelah tanggal jatuh tempo. Persentase dihitung dari nilai pokok dan bunga angsuran yang tertunggak.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="late_penalty_mode" class="mb-1.5 block text-xs font-bold text-slate-700">Cara menghitung denda</label>
                                <select id="late_penalty_mode" name="late_penalty_mode" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">
                                    <option value="nominal" {{ old('late_penalty_mode', $settings->late_penalty_mode) === 'nominal' ? 'selected' : '' }}>Nominal tetap (Rp)</option>
                                    <option value="persentase" {{ old('late_penalty_mode', $settings->late_penalty_mode) === 'persentase' ? 'selected' : '' }}>Persentase (%)</option>
                                </select>
                                @error('late_penalty_mode')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label id="late_penalty_value_label" for="late_penalty_value" class="mb-1.5 block text-xs font-bold text-slate-700">Denda per angsuran (Rp)</label>
                                <input id="late_penalty_value" name="late_penalty_value" type="number" min="0" max="9999999999999.99" step="0.01" value="{{ old('late_penalty_value', $settings->late_penalty_value) }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">
                                @error('late_penalty_value')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <div class="flex justify-end border-t border-slate-100 pt-5">
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">Simpan pengaturan</button>
                    </div>
                </form>
            </main>
        </div>
    </div>
    <script>
        const penaltyMode = document.getElementById('late_penalty_mode');
        const penaltyValue = document.getElementById('late_penalty_value');
        const penaltyLabel = document.getElementById('late_penalty_value_label');

        function updatePenaltyInput() {
            const percentage = penaltyMode.value === 'persentase';
            penaltyLabel.textContent = percentage ? 'Denda per angsuran (%)' : 'Denda per angsuran (Rp)';
            penaltyValue.max = percentage ? '100' : '9999999999999.99';
        }

        penaltyMode.addEventListener('change', updatePenaltyInput);
        updatePenaltyInput();
    </script>
</body>
</html>

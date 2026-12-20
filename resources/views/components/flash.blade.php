@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent'], true) ? session('status') : null,
    ]);
    $styles = [
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'check-circle', 'text-emerald-600'],
        'error' => ['border-rose-200 bg-rose-50 text-rose-800', 'x-circle', 'text-rose-600'],
        'info' => ['border-brand-200 bg-brand-50 text-brand-800', 'info', 'text-brand-600'],
    ];
@endphp

@if ($messages !== [] || $errors->any())
    <div class="mb-6 space-y-3 no-print">
        @foreach ($messages as $type => $message)
            <div x-data="{ show: true }" x-show="show" role="{{ $type === 'error' ? 'alert' : 'status' }}"
                 class="flex items-start gap-3 rounded-md border px-4 py-3 text-sm {{ $styles[$type][0] }}">
                <x-icon :name="$styles[$type][1]" class="mt-0.5 h-4 w-4 shrink-0 {{ $styles[$type][2] }}" />
                <div class="flex-1">
                    <p>{{ $message }}</p>
                    @if ($type === 'success' && session('receipt'))
                        <a href="{{ session('receipt') }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 font-medium underline underline-offset-2">
                            <x-icon name="printer" class="h-3.5 w-3.5" /> Cetak nota transaksi
                        </a>
                    @endif
                </div>
                <button type="button" @click="show = false" class="-m-1 rounded p-1 opacity-60 hover:opacity-100">
                    <span class="sr-only">Tutup</span>
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>
        @endforeach

        @if ($errors->any() && ! session('error'))
            <div role="alert" class="flex items-start gap-3 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <div>
                    <p class="font-medium">Data belum bisa disimpan. Periksa isian berikut:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach (array_slice($errors->all(), 0, 5) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endif

<x-layouts.guest title="Konfirmasi kata sandi">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Konfirmasi kata sandi</h1>
    <p class="mt-1 text-sm text-slate-500">Halaman ini berisi tindakan sensitif. Masukkan kata sandi Anda untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Kata sandi" name="password">
            <input id="password" name="password" type="password" required autofocus autocomplete="current-password" class="form-control @error('password') is-invalid @enderror">
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Lanjutkan</button>
    </form>
</x-layouts.guest>

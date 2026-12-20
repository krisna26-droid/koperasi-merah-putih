<x-layouts.guest title="Kata sandi baru">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Buat kata sandi baru</h1>
    <p class="mt-1 text-sm text-slate-500">Kata sandi minimal 8 karakter dan berisi huruf serta angka.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-field label="Email" name="email">
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="username" class="form-control @error('email') is-invalid @enderror">
        </x-field>
        <x-field label="Kata sandi baru" name="password">
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
        </x-field>
        <x-field label="Ulangi kata sandi baru" name="password_confirmation">
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
        </x-field>

        <button type="submit" class="btn btn-primary w-full py-2.5">Simpan kata sandi</button>
    </form>
</x-layouts.guest>

<x-layouts.guest title="Lupa kata sandi">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Atur ulang kata sandi</h1>
    <p class="mt-1 text-sm text-slate-500">Masukkan email akun Anda. Kami kirimkan tautan untuk membuat kata sandi baru. Bila akun Anda tidak memiliki email, minta Ketua koperasi mengatur ulang kata sandi dari menu Pengguna.</p>

    @if (session('status'))
        <div class="mt-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Email" name="email">
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="form-control @error('email') is-invalid @enderror">
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Kirim tautan atur ulang</button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="link inline-flex items-center gap-1"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke halaman masuk</a></p>
</x-layouts.guest>

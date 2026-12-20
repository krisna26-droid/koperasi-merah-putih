<x-layouts.guest title="Penyiapan awal">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Penyiapan akun Ketua</h1>
    <p class="mt-1 text-sm text-slate-500">Sistem belum memiliki pengguna. Akun pertama otomatis berperan sebagai Ketua koperasi, dan akun pengurus berikutnya dibuat dari menu Pengguna.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf

        <x-field label="Nama lengkap" name="name" required>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="form-control @error('name') is-invalid @enderror">
        </x-field>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-field label="Username" name="username" required hint="Huruf, angka, - atau _">
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autocomplete="username" class="form-control @error('username') is-invalid @enderror">
            </x-field>
            <x-field label="Email" name="email" required>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="form-control @error('email') is-invalid @enderror">
            </x-field>
        </div>

        <x-field label="Kata sandi" name="password" required hint="Minimal 8 karakter, berisi huruf dan angka.">
            <input id="password" name="password" type="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
        </x-field>

        <x-field label="Ulangi kata sandi" name="password_confirmation" required>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
        </x-field>

        <button type="submit" class="btn btn-primary w-full py-2.5">Buat akun Ketua</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
</x-layouts.guest>

<x-layouts.guest title="Masuk">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
    <p class="mt-1 text-sm text-slate-500">Gunakan username atau email yang didaftarkan oleh Ketua koperasi.</p>

    @if (session('status'))
        <div class="mt-6 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" x-data="{ reveal: false, loading: false }" @submit="loading = true">
        @csrf

        <x-field label="Username atau email" name="username">
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                   class="form-control @error('username') is-invalid @enderror" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
        </x-field>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-slate-700">Kata sandi</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">Lupa kata sandi?</a>
                @endif
            </div>
            <div class="relative">
                <input id="password" name="password" :type="reveal ? 'text' : 'password'" type="password" required autocomplete="current-password"
                       class="form-control pr-10 @error('password') is-invalid @enderror">
                <button type="button" @click="reveal = !reveal" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600" :aria-label="reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <x-icon name="eye" class="h-4 w-4" />
                </button>
            </div>
            @error('password') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="form-checkbox-input" @checked(old('remember'))>
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="loading">
            <span x-show="!loading">Masuk</span>
            <span x-show="loading" x-cloak>Memproses…</span>
        </button>
    </form>

    @if (\App\Http\Controllers\Auth\RegisteredUserController::registrationOpen())
        <p class="mt-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Belum ada akun di sistem ini. <a href="{{ route('register') }}" class="font-semibold underline">Siapkan akun Ketua pertama</a>.
        </p>
    @endif
</x-layouts.guest>

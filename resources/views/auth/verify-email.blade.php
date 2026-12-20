<x-layouts.guest title="Verifikasi email">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Verifikasi email</h1>
    <p class="mt-1 text-sm text-slate-500">Klik tautan verifikasi yang kami kirim ke email Anda. Belum menerima email? Kirim ulang tautannya.</p>

    @if (session('status') === 'verification-link-sent')
        <div class="mt-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">Tautan verifikasi baru sudah dikirim.</div>
    @endif

    <div class="mt-8 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim ulang tautan</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Keluar</button>
        </form>
    </div>
</x-layouts.guest>

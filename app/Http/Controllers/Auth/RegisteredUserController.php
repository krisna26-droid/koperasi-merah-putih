<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Registrasi mandiri hanya dibuka untuk penyiapan awal (belum ada pengguna
 * sama sekali) dan akun pertama selalu menjadi Ketua. Setelah itu akun baru
 * dibuat oleh Ketua melalui menu Pengguna agar peran tidak bisa dipilih
 * sendiri oleh orang luar.
 */
class RegisteredUserController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! self::registrationOpen()) {
            return redirect()->route('login')->with('status', 'Pendaftaran akun dilakukan oleh Ketua koperasi melalui menu Pengguna.');
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! self::registrationOpen()) {
            abort(403, 'Pendaftaran mandiri sudah ditutup. Minta Ketua koperasi membuatkan akun.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($validated) {
            // Cek ulang di dalam transaksi agar dua request bersamaan tidak sama-sama lolos.
            abort_unless(User::query()->lockForUpdate()->count() === 0, 403, 'Pendaftaran mandiri sudah ditutup.');

            return User::create([
                ...$validated,
                'peran' => 'Ketua',
                'is_active' => true,
            ]);
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('ketua.dashboard');
    }

    public static function registrationOpen(): bool
    {
        return ! User::query()->exists();
    }
}

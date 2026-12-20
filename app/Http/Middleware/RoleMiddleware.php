<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Membatasi akses route berdasarkan peran pengguna. Akun yang dinonaktifkan
     * oleh Ketua langsung dikeluarkan dari sesi.
     *
     * Contoh: role:Admin, role:Ketua, atau role:Admin,Ketua.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        // null (kolom belum dimigrasi) dianggap aktif; hanya false yang diblokir.
        if ($user->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => __('auth.inactive'),
            ]);
        }

        if (! in_array($user->peran, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}

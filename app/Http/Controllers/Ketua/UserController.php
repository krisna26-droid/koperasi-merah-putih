<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pengelolaan akun pengguna aplikasi oleh Ketua. Akun tidak dihapus agar
 * jejak "dicatat oleh" pada transaksi tetap utuh; akun yang tidak dipakai
 * cukup dinonaktifkan.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'peran' => ['nullable', Rule::in(array_keys(User::ROLES))],
        ]);

        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->filled('peran'), fn ($q) => $q->where('peran', $request->input('peran')))
            ->orderByDesc('is_active')
            ->orderBy('peran')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('ketua.users.index', [
            'users' => $users,
            'totalAktif' => User::query()->where('is_active', true)->count(),
            'totalNonaktif' => User::query()->where('is_active', false)->count(),
        ]);
    }

    public function create(): View
    {
        return view('ketua.users.form', ['user' => new User(['peran' => 'Admin', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:100', 'unique:users,email'],
            'peran' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        User::create([...$data, 'is_active' => true]);

        return redirect()->route('ketua.users.index')->with('success', "Akun {$data['username']} berhasil dibuat.");
    }

    public function edit(string $username): View
    {
        return view('ketua.users.form', ['user' => User::query()->findOrFail($username)]);
    }

    public function update(Request $request, string $username): RedirectResponse
    {
        $user = User::query()->findOrFail($username);
        $isSelf = $request->user()->is($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->username, 'username')],
            'peran' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        if ($user->isKetua() && $data['peran'] !== 'Ketua') {
            if ($isSelf) {
                return back()->withInput()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
            }
            if ($this->activeKetuaCount() <= 1) {
                return back()->withInput()->with('error', 'Harus ada sekurang-kurangnya satu Ketua aktif.');
            }
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data)->save();

        return redirect()->route('ketua.users.index')->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    public function toggle(Request $request, string $username): RedirectResponse
    {
        $user = User::query()->findOrFail($username);

        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->is_active && $user->isKetua() && $this->activeKetuaCount() <= 1) {
            return back()->with('error', 'Harus ada sekurang-kurangnya satu Ketua aktif.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? "Akun {$user->username} diaktifkan kembali."
            : "Akun {$user->username} dinonaktifkan dan tidak dapat masuk lagi.");
    }

    private function activeKetuaCount(): int
    {
        return User::query()->where('peran', 'Ketua')->where('is_active', true)->count();
    }
}

<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AkuntansiController;
use App\Http\Controllers\CooperativeLogoController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\Ketua\AnggotaController as KetuaAnggotaController;
use App\Http\Controllers\Ketua\AngsuranController as KetuaAngsuranController;
use App\Http\Controllers\Ketua\ApprovalController as KetuaApprovalController;
use App\Http\Controllers\Ketua\CooperativeSettingController;
use App\Http\Controllers\Ketua\DashboardController as KetuaDashboardController;
use App\Http\Controllers\Ketua\PinjamanController as KetuaPinjamanController;
use App\Http\Controllers\Ketua\SimpananController as KetuaSimpananController;
use App\Http\Controllers\Ketua\UserController as KetuaUserController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Pengurus\AnggotaController;
use App\Http\Controllers\Pengurus\AngsuranController;
use App\Http\Controllers\Pengurus\CoaController;
use App\Http\Controllers\Pengurus\DashboardController as PengurusDashboardController;
use App\Http\Controllers\Pengurus\JurnalController;
use App\Http\Controllers\Pengurus\PinjamanController;
use App\Http\Controllers\Pengurus\SimpananController;
use App\Http\Controllers\Pengurus\SystemSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RekeningKoranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| Dua peran: "Admin" (Pengurus, operasional dan input data) dan "Ketua"
| (monitoring, persetujuan pinjaman, pengaturan identitas dan pengguna).
*/

Route::redirect('/', '/login');
Route::get('/cooperative-logo', CooperativeLogoController::class)->name('cooperative.logo');

// Arahkan ke dashboard sesuai peran.
Route::get('/dashboard', function () {
    return redirect()->route(auth()->user()->routePrefix().'.dashboard');
})->middleware('auth')->name('dashboard');

/*
|--------------------------------------------------------------------------
| Pengurus (Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Admin'])->prefix('pengurus')->name('pengurus.')->group(function () {
    Route::get('/dashboard', [PengurusDashboardController::class, 'index'])->name('dashboard');

    // Operasional
    Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
    Route::get('/anggota/baru', [AnggotaController::class, 'create'])->name('anggota.create');
    Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
    Route::get('/anggota/{id}/ubah', [AnggotaController::class, 'edit'])->name('anggota.edit');
    Route::put('/anggota/{id}', [AnggotaController::class, 'update'])->name('anggota.update');
    Route::delete('/anggota/{id}', [AnggotaController::class, 'destroy'])->name('anggota.destroy');

    // Koreksi transaksi: ubah = jurnal lama dibalik + jurnal baru; hapus = dibatalkan (soft delete) dengan alasan.
    Route::get('/simpanan', [SimpananController::class, 'index'])->name('simpanan.index');
    Route::post('/simpanan', [SimpananController::class, 'store'])->name('simpanan.store');
    Route::get('/simpanan/{id}/ubah', [SimpananController::class, 'edit'])->name('simpanan.edit');
    Route::put('/simpanan/{id}', [SimpananController::class, 'update'])->name('simpanan.update');
    Route::delete('/simpanan/{id}', [SimpananController::class, 'destroy'])->name('simpanan.destroy');

    Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
    Route::post('/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store');
    Route::get('/pinjaman/{id}/ubah', [PinjamanController::class, 'edit'])->name('pinjaman.edit');
    Route::put('/pinjaman/{id}', [PinjamanController::class, 'update'])->name('pinjaman.update');
    Route::delete('/pinjaman/{id}', [PinjamanController::class, 'destroy'])->name('pinjaman.destroy');

    Route::get('/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
    Route::post('/angsuran', [AngsuranController::class, 'store'])->name('angsuran.store');
    Route::delete('/angsuran/{id}', [AngsuranController::class, 'destroy'])->name('angsuran.destroy');

    Route::get('/simpanan/{id}/nota', [ReceiptController::class, 'simpanan'])->name('simpanan.receipt');
    Route::get('/pinjaman/{id}/nota', [ReceiptController::class, 'pinjaman'])->name('pinjaman.receipt');
    Route::get('/angsuran/{id}/nota', [ReceiptController::class, 'angsuran'])->name('angsuran.receipt');

    // Akuntansi
    Route::get('/jurnal', [AkuntansiController::class, 'jurnal'])->name('jurnal.index');
    Route::get('/jurnal/baru', [JurnalController::class, 'create'])->name('jurnal.create');
    Route::post('/jurnal', [JurnalController::class, 'store'])->name('jurnal.store');
    Route::get('/jurnal/{id}/detail', [AkuntansiController::class, 'jurnalDetail'])->name('jurnal.detail');
    Route::get('/jurnal/{id}/ubah', [JurnalController::class, 'edit'])->name('jurnal.edit');
    Route::put('/jurnal/{id}', [JurnalController::class, 'update'])->name('jurnal.update');
    Route::post('/jurnal/{id}/reversal', [JurnalController::class, 'reversal'])->name('jurnal.reversal');
    Route::get('/buku-besar', [AkuntansiController::class, 'bukuBesar'])->name('buku-besar.index');
    Route::get('/rekening-koran', RekeningKoranController::class)->name('rekening-koran.index');
    // Neraca saldo & laba rugi (SHU) di luar lingkup proposal: hanya aktif bila diaktifkan di config/koperasi.php.
    if (config('koperasi.fitur.neraca_saldo')) {
        Route::get('/neraca-saldo', [AkuntansiController::class, 'neracaSaldo'])->name('neraca-saldo.index');
    }
    if (config('koperasi.fitur.laba_rugi')) {
        Route::get('/laba-rugi', [AkuntansiController::class, 'labaRugi'])->name('laba-rugi.index');
    }

    Route::get('/master-akun', [CoaController::class, 'index'])->name('coa.index');
    Route::post('/master-akun', [CoaController::class, 'store'])->name('coa.store');
    Route::put('/master-akun/{kodeAkun}', [CoaController::class, 'update'])->name('coa.update');
    Route::delete('/master-akun/{kodeAkun}', [CoaController::class, 'destroy'])->name('coa.destroy');

    // Laporan & ekspor
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/anggota', [LaporanController::class, 'anggota'])->name('anggota');
        Route::get('/simpanan', [LaporanController::class, 'simpanan'])->name('simpanan');
        Route::get('/pinjaman', [LaporanController::class, 'pinjaman'])->name('pinjaman');
        Route::get('/angsuran', [LaporanController::class, 'angsuran'])->name('angsuran');
    });
    Route::get('/export/{report}/{format}', ExportController::class)->middleware('throttle:30,1')->name('export');
    Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('/pengaturan-sistem', [SystemSettingController::class, 'edit'])->name('settings.system.edit');
    Route::put('/pengaturan-sistem', [SystemSettingController::class, 'update'])->name('settings.system.update');
});

/*
|--------------------------------------------------------------------------
| Ketua Koperasi
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Ketua'])->prefix('ketua')->name('ketua.')->group(function () {
    Route::get('/dashboard', [KetuaDashboardController::class, 'index'])->name('dashboard');

    // Persetujuan pinjaman
    Route::get('/approval', [KetuaApprovalController::class, 'index'])->name('approval.index');
    Route::post('/approval/{id}/approve', [KetuaApprovalController::class, 'approve'])->name('approval.approve');
    Route::post('/approval/{id}/reject', [KetuaApprovalController::class, 'reject'])->name('approval.reject');

    // Monitoring
    Route::get('/anggota', [KetuaAnggotaController::class, 'index'])->name('anggota.index');
    Route::get('/anggota/{id}', [KetuaAnggotaController::class, 'show'])->name('anggota.show');
    Route::get('/simpanan', [KetuaSimpananController::class, 'index'])->name('simpanan.index');
    Route::get('/pinjaman', [KetuaPinjamanController::class, 'index'])->name('pinjaman.index');
    Route::get('/pinjaman/{id}', [KetuaPinjamanController::class, 'show'])->name('pinjaman.show');
    Route::post('/pinjaman/{id}/approve', [KetuaPinjamanController::class, 'approve'])->name('pinjaman.approve');
    Route::post('/pinjaman/{id}/reject', [KetuaPinjamanController::class, 'reject'])->name('pinjaman.reject');
    Route::post('/pinjaman/{id}/batalkan', [KetuaPinjamanController::class, 'cancelDisbursement'])->name('pinjaman.cancel');
    Route::get('/angsuran', [KetuaAngsuranController::class, 'index'])->name('angsuran.index');

    Route::get('/simpanan/{id}/nota', [ReceiptController::class, 'simpanan'])->name('simpanan.receipt');
    Route::get('/pinjaman/{id}/nota', [ReceiptController::class, 'pinjaman'])->name('pinjaman.receipt');
    Route::get('/angsuran/{id}/nota', [ReceiptController::class, 'angsuran'])->name('angsuran.receipt');

    // Akuntansi & laporan (baca saja)
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/anggota', [LaporanController::class, 'anggota'])->name('anggota');
        Route::get('/simpanan', [LaporanController::class, 'simpanan'])->name('simpanan');
        Route::get('/pinjaman', [LaporanController::class, 'pinjaman'])->name('pinjaman');
        Route::get('/angsuran', [LaporanController::class, 'angsuran'])->name('angsuran');
        Route::get('/jurnal-umum', [AkuntansiController::class, 'jurnal'])->name('jurnal');
        Route::get('/jurnal-umum/{id}/detail', [AkuntansiController::class, 'jurnalDetail'])->name('jurnal.detail');
        Route::get('/buku-besar', [AkuntansiController::class, 'bukuBesar'])->name('buku-besar');
    });
    Route::get('/rekening-koran', RekeningKoranController::class)->name('rekening-koran');
    if (config('koperasi.fitur.neraca_saldo')) {
        Route::get('/neraca-saldo', [AkuntansiController::class, 'neracaSaldo'])->name('neraca-saldo');
    }
    if (config('koperasi.fitur.laba_rugi')) {
        Route::get('/laba-rugi', [AkuntansiController::class, 'labaRugi'])->name('laba-rugi');
    }
    Route::get('/export/{report}/{format}', ExportController::class)->middleware('throttle:30,1')->name('export');
    Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Administrasi
    Route::get('/pengaturan-identitas', [CooperativeSettingController::class, 'edit'])->name('settings.identity.edit');
    Route::put('/pengaturan-identitas', [CooperativeSettingController::class, 'update'])->name('settings.identity.update');
    Route::get('/pengguna', [KetuaUserController::class, 'index'])->name('users.index');
    Route::get('/pengguna/baru', [KetuaUserController::class, 'create'])->name('users.create');
    Route::post('/pengguna', [KetuaUserController::class, 'store'])->name('users.store');
    Route::get('/pengguna/{username}/ubah', [KetuaUserController::class, 'edit'])->name('users.edit');
    Route::put('/pengguna/{username}', [KetuaUserController::class, 'update'])->name('users.update');
    Route::patch('/pengguna/{username}/status', [KetuaUserController::class, 'toggle'])->name('users.toggle');
});

/*
|--------------------------------------------------------------------------
| Profil (semua peran)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Admin,Ketua'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

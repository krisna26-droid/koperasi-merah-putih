<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan setiap halaman dan ekspor dapat dibuka oleh peran yang berhak
 * dengan data demo lengkap (tanpa error 500 atau view yang hilang).
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_pengurus_page_renders(): void
    {
        $admin = User::query()->findOrFail('pengurus');
        $anggota = Anggota::query()->firstOrFail();
        $jurnal = JurnalUmum::query()->firstOrFail();

        $pages = [
            route('pengurus.dashboard'),
            route('pengurus.anggota.index'),
            route('pengurus.anggota.index', ['search' => 'Demo', 'status' => 'Aktif']),
            route('pengurus.anggota.create'),
            route('pengurus.anggota.edit', $anggota->id_anggota),
            route('pengurus.simpanan.index', ['jenis' => 'Wajib']),
            route('pengurus.pinjaman.index', ['status' => 'Berjalan']),
            route('pengurus.angsuran.index'),
            route('pengurus.jurnal.index', ['kode_akun' => '101', 'tipe' => 'Simpanan', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']),
            route('pengurus.jurnal.create'),
            route('pengurus.jurnal.detail', $jurnal->id_jurnal),
            route('pengurus.buku-besar.index', ['kode_akun' => '103', 'month' => 10, 'year' => 2026]),
            route('pengurus.rekening-koran.index'),
            route('pengurus.rekening-koran.index', ['id_anggota' => $anggota->id_anggota]),
            route('pengurus.neraca-saldo.index'),
            route('pengurus.laba-rugi.index'),
            route('pengurus.coa.index'),
            route('pengurus.laporan.index'),
            route('pengurus.laporan.anggota'),
            route('pengurus.laporan.simpanan', ['start_date' => '2026-01-01', 'end_date' => '2026-12-31']),
            route('pengurus.laporan.pinjaman', ['status' => 'Lunas']),
            route('pengurus.laporan.angsuran'),
            route('pengurus.activity-logs.index'),
            route('pengurus.settings.system.edit'),
            route('profile.edit'),
            route('pengurus.simpanan.receipt', Simpanan::query()->value('id_simpanan')),
            route('pengurus.pinjaman.receipt', Pinjaman::query()->value('id_pinjam')),
            route('pengurus.angsuran.receipt', Angsuran::query()->value('id_angsuran')),
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_every_ketua_page_renders_including_previously_missing_reports(): void
    {
        $ketua = User::query()->findOrFail('ketua');
        $pinjaman = Pinjaman::query()->where('status', 'Berjalan')->firstOrFail();

        $pages = [
            route('ketua.dashboard'),
            route('ketua.approval.index'),
            route('ketua.anggota.index', ['status' => 'Cuti']),
            route('ketua.anggota.show', Anggota::query()->value('id_anggota')),
            route('ketua.simpanan.index', ['jenis' => 'Pokok']),
            route('ketua.pinjaman.index', ['status' => 'Pengajuan']),
            route('ketua.pinjaman.show', $pinjaman->id_pinjam),
            route('ketua.pinjaman.show', Pinjaman::query()->where('status', 'Pengajuan')->value('id_pinjam')),
            route('ketua.angsuran.index'),
            route('ketua.laporan.index'),
            route('ketua.laporan.anggota'),
            route('ketua.laporan.simpanan'),
            route('ketua.laporan.pinjaman'),
            route('ketua.laporan.angsuran'),
            route('ketua.laporan.jurnal', ['search' => 'Setoran']),
            route('ketua.laporan.buku-besar'),
            route('ketua.rekening-koran', ['id_anggota' => $pinjaman->id_anggota]),
            route('ketua.neraca-saldo'),
            route('ketua.laba-rugi'),
            route('ketua.activity-logs.index'),
            route('ketua.settings.identity.edit'),
            route('ketua.users.index'),
            route('ketua.users.create'),
            route('ketua.users.edit', 'pengurus'),
            route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($ketua)->get($url)->assertOk();
        }
    }

    public function test_exports_are_downloadable_in_every_format(): void
    {
        $admin = User::query()->findOrFail('pengurus');

        foreach (['anggota', 'simpanan', 'pinjaman', 'angsuran', 'jurnal', 'buku-besar', 'neraca-saldo', 'laba-rugi'] as $report) {
            foreach (['csv', 'xlsx', 'pdf'] as $format) {
                $response = $this->actingAs($admin)->get(route('pengurus.export', ['report' => $report, 'format' => $format, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']));
                $response->assertOk();
            }
        }

        $this->actingAs($admin)->get(route('pengurus.export', ['report' => 'tidak-ada', 'format' => 'csv']))->assertNotFound();
        $this->actingAs($admin)->get(route('pengurus.export', ['report' => 'jurnal', 'format' => 'exe']))->assertNotFound();
    }

    public function test_seeded_ledger_is_balanced(): void
    {
        $trial = app(AccountingService::class)->getTrialBalance();
        $this->assertTrue($trial['is_balanced']);
    }

    public function test_invalid_filters_do_not_cause_server_errors(): void
    {
        $admin = User::query()->findOrFail('pengurus');

        $this->actingAs($admin)->get(route('pengurus.laporan.simpanan', ['start_date' => 'bukan-tanggal']))->assertRedirect();
        $this->actingAs($admin)->get(route('pengurus.buku-besar.index', ['month' => 13]))->assertRedirect();
        $this->actingAs($admin)->get(route('pengurus.buku-besar.index', ['kode_akun' => '999']))->assertNotFound();
        $this->actingAs($admin)->get(route('pengurus.anggota.edit', 'TIDAK-ADA'))->assertNotFound();
    }
}

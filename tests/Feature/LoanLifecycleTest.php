<?php

namespace Tests\Feature;

use App\Models\Angsuran;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Services\AccountingService;
use App\Services\LoanService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesKoperasiData;
use Tests\TestCase;

class LoanLifecycleTest extends TestCase
{
    use CreatesKoperasiData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedKoperasi();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function approvedLoan(float $jumlah, int $tenor, float $rate = 1.5): Pinjaman
    {
        $this->actingAs($this->adminUser);
        $pinjaman = app(LoanService::class)->createApplication($this->anggota->id_anggota, $jumlah, $tenor, $rate);
        $this->actingAs($this->ketuaUser);

        return app(LoanService::class)->processApproval($pinjaman->id_pinjam, 'Approve');
    }

    public function test_last_installment_settles_rounding_remainder_and_marks_loan_paid(): void
    {
        $pinjaman = $this->approvedLoan(1_000_000, 3);
        $this->assertEquals(333_333.33, (float) $pinjaman->pokok_per_bulan);

        $this->actingAs($this->adminUser);
        $service = app(LoanService::class);
        $service->processInstallmentPayment($pinjaman->id_pinjam);
        $service->processInstallmentPayment($pinjaman->id_pinjam);
        $last = $service->processInstallmentPayment($pinjaman->id_pinjam);

        $this->assertEquals(333_333.34, (float) $last->bayar_pokok);
        $this->assertSame('Lunas', $pinjaman->fresh()->status);
        $this->assertEquals(0.0, (float) $pinjaman->fresh()->sisa_tagihan);
        $this->assertEquals(1_000_000.0, (float) Angsuran::query()->sum('bayar_pokok'));

        $this->expectException(Exception::class);
        $service->processInstallmentPayment($pinjaman->id_pinjam);
    }

    public function test_member_cannot_have_two_pending_applications(): void
    {
        $this->actingAs($this->adminUser);
        app(LoanService::class)->createApplication($this->anggota->id_anggota, 1_000_000, 10);

        $this->expectExceptionMessage('masih memiliki pengajuan yang menunggu keputusan');
        app(LoanService::class)->createApplication($this->anggota->id_anggota, 2_000_000, 10);
    }

    public function test_approval_is_blocked_when_member_already_has_running_loan(): void
    {
        $this->actingAs($this->adminUser);
        // Simulasikan data lama: dua pengajuan untuk anggota yang sama.
        $first = app(LoanService::class)->createApplication($this->anggota->id_anggota, 1_000_000, 10);
        $second = Pinjaman::create([
            ...$first->only(['id_anggota', 'jumlah_pinjam', 'tenor', 'bunga_rate', 'pokok_per_bulan', 'bunga_per_bulan', 'sisa_tagihan']),
            'id_pinjam' => 'PNJ-LAMA-0001',
            'status' => 'Pengajuan',
            'created_by' => $this->adminUser->username,
        ]);

        $this->actingAs($this->ketuaUser);
        app(LoanService::class)->processApproval($first->id_pinjam, 'Approve');

        try {
            app(LoanService::class)->processApproval($second->id_pinjam, 'Approve');
            $this->fail('Persetujuan kedua seharusnya ditolak.');
        } catch (Exception $e) {
            $this->assertStringContainsString("pinjaman yang berstatus 'Berjalan'", $e->getMessage());
        }

        $this->assertSame('Pengajuan', $second->fresh()->status);
    }

    public function test_decision_cannot_be_made_twice(): void
    {
        $pinjaman = $this->approvedLoan(1_000_000, 10);

        $this->expectExceptionMessage("sudah tidak berstatus 'Pengajuan'");
        app(LoanService::class)->processApproval($pinjaman->id_pinjam, 'Reject');
    }

    public function test_late_installment_charges_configured_penalty_and_posts_to_account_403(): void
    {
        $this->actingAs($this->adminUser)
            ->put(route('pengurus.settings.system.update'), ['default_loan_interest_rate' => 1.5, 'late_penalty_mode' => 'nominal', 'late_penalty_value' => 25_000])
            ->assertSessionHasNoErrors();

        $pinjaman = $this->approvedLoan(1_200_000, 12);

        Carbon::setTestNow(now()->addMonths(1)->addDays(5));
        $this->actingAs($this->adminUser);
        $angsuran = app(LoanService::class)->processInstallmentPayment($pinjaman->id_pinjam);

        $this->assertGreaterThan(0, $angsuran->hari_terlambat);
        $this->assertEquals(25_000.0, (float) $angsuran->bayar_denda);
        $this->assertEquals(100_000 + 18_000 + 25_000, (float) $angsuran->total_bayar);

        $jurnal = JurnalUmum::query()->where('id_referensi', $angsuran->id_angsuran)->with('details')->first();
        $this->assertTrue($jurnal->details->contains(fn ($d) => $d->kode_akun === '403' && (float) $d->nominal === 25_000.0));

        $trial = app(AccountingService::class)->getTrialBalance(now()->toDateString());
        $this->assertTrue($trial['is_balanced']);
    }

    public function test_pengurus_form_without_rate_uses_default_from_settings(): void
    {
        $this->actingAs($this->adminUser)
            ->put(route('pengurus.settings.system.update'), ['default_loan_interest_rate' => 2.25, 'late_penalty_mode' => 'persentase', 'late_penalty_value' => 2])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cooperative_settings', ['id' => 1, 'late_penalty_mode' => 'persentase']);

        $this->actingAs($this->adminUser)
            ->post(route('pengurus.pinjaman.store'), ['id_anggota' => 'A-001', 'jumlah_pinjam' => 1_000_000, 'tenor' => 5])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pengurus.pinjaman.index'));

        $this->assertEquals(2.25, (float) Pinjaman::query()->first()->bunga_rate);
    }

    public function test_cuti_member_cannot_apply_or_deposit(): void
    {
        $cuti = $this->makeAnggota('A-002', 'Anggota Cuti', 'Cuti');

        $this->actingAs($this->adminUser)
            ->post(route('pengurus.pinjaman.store'), ['id_anggota' => $cuti->id_anggota, 'jumlah_pinjam' => 500_000, 'tenor' => 5])
            ->assertSessionHas('error');

        $this->actingAs($this->adminUser)
            ->post(route('pengurus.simpanan.store'), ['id_anggota' => $cuti->id_anggota, 'jenis_simpanan' => 'Wajib', 'nominal' => 50_000])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('tb_pinjaman', 0);
        $this->assertDatabaseCount('tb_simpanan', 0);
    }
}

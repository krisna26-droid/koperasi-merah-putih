<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Angsuran;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Services\AccountingService;
use App\Services\LoanService;
use App\Services\SavingsService;
use App\Services\TransactionCorrectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesKoperasiData;
use Tests\TestCase;

class TransactionCorrectionTest extends TestCase
{
    use CreatesKoperasiData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedKoperasi();
    }

    private function balance(string $kodeAkun): float
    {
        $row = collect(app(AccountingService::class)->getTrialBalance()['rows'])->firstWhere('kode_akun', $kodeAkun);

        return $row['debit'] - $row['kredit'];
    }

    private function runningLoan(float $jumlah = 1_200_000, int $tenor = 12): Pinjaman
    {
        $this->actingAs($this->adminUser);
        $pinjaman = app(LoanService::class)->createApplication('A-001', $jumlah, $tenor, 1.5);
        $this->actingAs($this->ketuaUser);
        app(LoanService::class)->processApproval($pinjaman->id_pinjam, 'Approve');
        $this->actingAs($this->adminUser);

        return $pinjaman->fresh();
    }

    public function test_savings_typo_is_corrected_with_reversal_and_new_journal(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 1_500_000);
        $kedua = $this->makeAnggota('A-002', 'Ketut Benar');

        $this->get(route('pengurus.simpanan.edit', $simpanan->id_simpanan))->assertOk();

        $this->put(route('pengurus.simpanan.update', $simpanan->id_simpanan), [
            'id_anggota' => $kedua->id_anggota,
            'jenis_simpanan' => 'Sukarela',
            'nominal' => 150_000,
            'alasan' => 'Nominal salah ketik, kelebihan satu nol',
        ])->assertSessionHasNoErrors()->assertRedirect(route('pengurus.simpanan.index'));

        $simpanan->refresh();
        $this->assertSame('A-002', $simpanan->id_anggota);
        $this->assertSame('Sukarela', $simpanan->jenis_simpanan);
        $this->assertEquals(150_000.0, (float) $simpanan->nominal);

        $this->assertEquals(150_000.0, $this->balance('101'));
        $this->assertEquals(0.0, $this->balance('302'));
        $this->assertEquals(-150_000.0, $this->balance('303'));
        $this->assertTrue(app(AccountingService::class)->getTrialBalance()['is_balanced']);
        $this->assertSame(1, JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->count());
        $this->assertStringContainsString('Nominal salah ketik', JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->value('keterangan'));
    }

    public function test_correction_requires_reason_and_actual_change(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 100_000);

        $this->put(route('pengurus.simpanan.update', $simpanan->id_simpanan), [
            'id_anggota' => 'A-001', 'jenis_simpanan' => 'Wajib', 'nominal' => 200_000, 'alasan' => '',
        ])->assertSessionHasErrors('alasan');

        $this->put(route('pengurus.simpanan.update', $simpanan->id_simpanan), [
            'id_anggota' => 'A-001', 'jenis_simpanan' => 'Wajib', 'nominal' => 100_000, 'alasan' => 'Tidak ada yang berubah',
        ])->assertSessionHas('error');

        $this->assertSame(0, JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->count());
    }

    public function test_voided_savings_disappears_from_totals_but_stays_auditable(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Pokok', 250_000);

        $this->delete(route('pengurus.simpanan.destroy', $simpanan->id_simpanan), ['alasan' => 'Tercatat ganda'])
            ->assertSessionHas('success');

        $this->assertSoftDeleted('tb_simpanan', ['id_simpanan' => $simpanan->id_simpanan, 'deleted_by' => 'admin_test', 'delete_reason' => 'Tercatat ganda']);
        $this->assertEquals(0.0, (float) Simpanan::query()->sum('nominal'));
        $this->assertEquals(0.0, $this->balance('101'));
        $this->assertTrue(ActivityLog::query()->where('action', 'voided')->where('subject_id', $simpanan->id_simpanan)->exists());

        $this->get(route('pengurus.simpanan.index', ['tampil' => 'dibatalkan']))->assertOk()->assertSee($simpanan->id_simpanan)->assertSee('Tercatat ganda');
        $this->get(route('pengurus.simpanan.receipt', $simpanan->id_simpanan))->assertOk()->assertSee('Dibatalkan');

        // Nomor yang dibatalkan tidak dipakai ulang.
        $baru = app(SavingsService::class)->processDeposit('A-001', 'Pokok', 250_000);
        $this->assertNotSame($simpanan->id_simpanan, $baru->id_simpanan);
    }

    public function test_pending_loan_application_can_be_edited_and_cancelled(): void
    {
        $this->actingAs($this->adminUser);
        $pinjaman = app(LoanService::class)->createApplication('A-001', 5_000_000, 10, 1.5);

        $this->get(route('pengurus.pinjaman.edit', $pinjaman->id_pinjam))->assertOk();
        $this->put(route('pengurus.pinjaman.update', $pinjaman->id_pinjam), [
            'id_anggota' => 'A-001', 'jumlah_pinjam' => 500_000, 'tenor' => 5, 'bunga_rate' => 1,
        ])->assertSessionHasNoErrors();

        $pinjaman->refresh();
        $this->assertEquals(100_000.0, (float) $pinjaman->pokok_per_bulan);
        $this->assertEquals(5_000.0, (float) $pinjaman->bunga_per_bulan);
        $this->assertEquals(500_000.0, (float) $pinjaman->sisa_tagihan);

        $this->delete(route('pengurus.pinjaman.destroy', $pinjaman->id_pinjam), ['alasan' => 'Anggota membatalkan'])->assertSessionHas('success');
        $this->assertSoftDeleted('tb_pinjaman', ['id_pinjam' => $pinjaman->id_pinjam]);

        // Setelah dibatalkan, anggota boleh mengajukan lagi.
        app(LoanService::class)->createApplication('A-001', 700_000, 7);
        $this->assertSame(1, Pinjaman::query()->count());
    }

    public function test_decided_loan_cannot_be_edited_by_pengurus(): void
    {
        $pinjaman = $this->runningLoan();

        $this->get(route('pengurus.pinjaman.edit', $pinjaman->id_pinjam))->assertRedirect(route('pengurus.pinjaman.index'));
        $this->put(route('pengurus.pinjaman.update', $pinjaman->id_pinjam), [
            'id_anggota' => 'A-001', 'jumlah_pinjam' => 100_000, 'tenor' => 1, 'bunga_rate' => 1,
        ])->assertSessionHas('error');
        $this->delete(route('pengurus.pinjaman.destroy', $pinjaman->id_pinjam), ['alasan' => 'Coba batal'])->assertSessionHas('error');

        $this->assertEquals(1_200_000.0, (float) $pinjaman->fresh()->jumlah_pinjam);
    }

    public function test_ketua_cancels_wrong_disbursement_only_before_any_installment(): void
    {
        $pinjaman = $this->runningLoan();
        $this->assertEquals(-1_200_000.0, $this->balance('101'));

        $this->actingAs($this->adminUser)->post(route('ketua.pinjaman.cancel', $pinjaman->id_pinjam), ['alasan' => 'Salah nominal'])->assertForbidden();

        $this->actingAs($this->ketuaUser)
            ->post(route('ketua.pinjaman.cancel', $pinjaman->id_pinjam), ['alasan' => 'Nominal pencairan salah'])
            ->assertSessionHas('success');

        $this->assertSoftDeleted('tb_pinjaman', ['id_pinjam' => $pinjaman->id_pinjam]);
        $this->assertEquals(0.0, $this->balance('101'));
        $this->assertEquals(0.0, $this->balance('103'));

        $lain = $this->runningLoan(600_000, 6);
        app(LoanService::class)->processInstallmentPayment($lain->id_pinjam);
        $this->actingAs($this->ketuaUser)
            ->post(route('ketua.pinjaman.cancel', $lain->id_pinjam), ['alasan' => 'Coba batalkan'])
            ->assertSessionHas('error');
        $this->assertNull($lain->fresh()->deleted_at);
    }

    public function test_only_latest_installment_can_be_voided_and_it_restores_the_loan(): void
    {
        $pinjaman = $this->runningLoan(300_000, 3);
        $service = app(LoanService::class);
        $pertama = $service->processInstallmentPayment($pinjaman->id_pinjam);
        $service->processInstallmentPayment($pinjaman->id_pinjam);
        $ketiga = $service->processInstallmentPayment($pinjaman->id_pinjam);
        $this->assertSame('Lunas', $pinjaman->fresh()->status);

        $this->delete(route('pengurus.angsuran.destroy', $pertama->id_angsuran), ['alasan' => 'Salah pinjaman'])->assertSessionHas('error');

        $this->delete(route('pengurus.angsuran.destroy', $ketiga->id_angsuran), ['alasan' => 'Tercatat ganda'])->assertSessionHas('success');

        $pinjaman->refresh();
        $this->assertSame('Berjalan', $pinjaman->status);
        $this->assertEquals(100_000.0, (float) $pinjaman->sisa_tagihan);
        $this->assertSoftDeleted('tb_angsuran', ['id_angsuran' => $ketiga->id_angsuran]);
        $this->assertTrue(app(AccountingService::class)->getTrialBalance()['is_balanced']);
        // Kas: pencairan -300.000 + dua angsuran sah 2 x 104.500 (pokok 100.000 + bunga 4.500).
        $this->assertEquals(-300_000.0 + 2 * 104_500, $this->balance('101'));
        $this->assertEquals(100_000.0, $this->balance('103'));

        // Pembayaran ulang memakai nomor angsuran yang sama tanpa bentrok.
        $ulang = $service->processInstallmentPayment($pinjaman->id_pinjam);
        $this->assertSame(3, $ulang->angsuran_ke);
        $this->assertSame('Lunas', $pinjaman->fresh()->status);
        $this->assertSame(3, Angsuran::query()->where('id_pinjam', $pinjaman->id_pinjam)->count());
        $this->assertSame(4, Angsuran::withTrashed()->where('id_pinjam', $pinjaman->id_pinjam)->count());
    }

    public function test_manual_journal_can_be_corrected(): void
    {
        $this->actingAs($this->adminUser);
        $jurnal = app(AccountingService::class)->createJournalEntry(now()->toDateString(), 'KW-1', 'Manual', 'Bayar listrik', [
            ['kode_akun' => '501', 'posisi' => 'Debit', 'nominal' => 500_000],
            ['kode_akun' => '101', 'posisi' => 'Kredit', 'nominal' => 500_000],
        ]);

        $this->get(route('pengurus.jurnal.edit', $jurnal->id_jurnal))->assertOk()->assertSee('Koreksi jurnal');

        $this->put(route('pengurus.jurnal.update', $jurnal->id_jurnal), [
            'tanggal' => now()->toDateString(),
            'id_referensi' => 'KW-1',
            'keterangan' => 'Bayar listrik',
            'alasan' => 'Nominal seharusnya 50 ribu',
            'details' => [
                ['kode_akun' => '501', 'debit' => '50000', 'kredit' => ''],
                ['kode_akun' => '101', 'debit' => '', 'kredit' => '50000'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('pengurus.jurnal.index'));

        $this->assertTrue($jurnal->fresh()->is_reversal);
        $this->assertEquals(-50_000.0, $this->balance('101'));
        $this->assertEquals(50_000.0, $this->balance('501'));

        // Jurnal yang sudah dibalik tidak bisa diubah lagi.
        $this->get(route('pengurus.jurnal.edit', $jurnal->id_jurnal))->assertRedirect(route('pengurus.jurnal.index'));
    }

    public function test_member_without_transactions_can_be_deleted_but_not_one_with_history(): void
    {
        $this->actingAs($this->adminUser);
        $salah = $this->makeAnggota('A-009', 'Data Ganda');
        $this->get(route('pengurus.anggota.edit', 'A-009'))->assertSee('Hapus anggota');
        $this->delete(route('pengurus.anggota.destroy', $salah->id_anggota))->assertRedirect(route('pengurus.anggota.index'));
        $this->assertDatabaseMissing('tb_anggota', ['id_anggota' => 'A-009']);

        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 10_000);
        app(TransactionCorrectionService::class)->voidSavings($simpanan->id_simpanan, 'Uji pembatalan');

        $this->delete(route('pengurus.anggota.destroy', 'A-001'))->assertSessionHas('error');
        $this->assertDatabaseHas('tb_anggota', ['id_anggota' => 'A-001']);
    }

    public function test_ketua_cannot_edit_operational_transactions(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 100_000);

        $this->actingAs($this->ketuaUser)->get(route('pengurus.simpanan.edit', $simpanan->id_simpanan))->assertForbidden();
        $this->actingAs($this->ketuaUser)->delete(route('pengurus.simpanan.destroy', $simpanan->id_simpanan), ['alasan' => 'Coba hapus'])->assertForbidden();
        $this->assertNull($simpanan->fresh()->deleted_at);
    }

    public function test_ketua_dashboard_lists_recent_corrections(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 100_000);
        $this->delete(route('pengurus.simpanan.destroy', $simpanan->id_simpanan), ['alasan' => 'Setoran fiktif terdeteksi']);

        $this->actingAs($this->ketuaUser)->get(route('ketua.dashboard'))->assertOk()->assertSee('Setoran fiktif terdeteksi');
    }
}

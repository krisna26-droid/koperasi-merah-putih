<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Services\AccountingService;
use App\Services\SavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesKoperasiData;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use CreatesKoperasiData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedKoperasi();
    }

    public function test_pengurus_can_post_balanced_manual_journal(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('pengurus.jurnal.store'), [
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Pembayaran listrik kantor',
                'id_referensi' => 'KW-001',
                'details' => [
                    ['kode_akun' => '501', 'debit' => '150000', 'kredit' => ''],
                    ['kode_akun' => '101', 'debit' => '', 'kredit' => '150000'],
                    ['kode_akun' => '', 'debit' => '', 'kredit' => ''],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pengurus.jurnal.index'));

        $jurnal = JurnalUmum::query()->with('details')->firstOrFail();
        $this->assertSame('Manual', $jurnal->tipe_transaksi);
        $this->assertCount(2, $jurnal->details);

        $shu = app(AccountingService::class)->getIncomeStatement(now()->startOfYear()->toDateString(), now()->toDateString());
        $this->assertEquals(150_000.0, $shu['total_beban']);
    }

    public function test_unbalanced_or_ambiguous_manual_journal_is_rejected(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('pengurus.jurnal.store'), [
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Jurnal tidak seimbang',
                'details' => [
                    ['kode_akun' => '501', 'debit' => '150000', 'kredit' => '10'],
                    ['kode_akun' => '101', 'debit' => '', 'kredit' => '100000'],
                ],
            ])
            ->assertSessionHasErrors(['details', 'details.0.debit']);

        $this->assertDatabaseCount('tb_jurnal_umum', 0);
    }

    public function test_ketua_cannot_post_manual_journal(): void
    {
        $this->actingAs($this->ketuaUser)
            ->post(route('pengurus.jurnal.store'), ['tanggal' => now()->toDateString(), 'keterangan' => 'x', 'details' => []])
            ->assertForbidden();
    }

    public function test_reversal_requires_reason_and_cannot_be_repeated_or_chained(): void
    {
        $this->actingAs($this->adminUser);
        $asal = app(AccountingService::class)->createJournalEntry(now()->toDateString(), null, 'Manual', 'Bayar ATK', [
            ['kode_akun' => '501', 'posisi' => 'Debit', 'nominal' => 80_000],
            ['kode_akun' => '101', 'posisi' => 'Kredit', 'nominal' => 80_000],
        ]);

        $this->post(route('pengurus.jurnal.reversal', $asal->id_jurnal), ['alasan' => ''])->assertSessionHasErrors('alasan');

        $this->post(route('pengurus.jurnal.reversal', $asal->id_jurnal), ['alasan' => 'Salah input nominal'])
            ->assertSessionHas('success');

        $pembalik = JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->firstOrFail();
        $this->assertTrue($asal->fresh()->is_reversal);
        $this->assertSame($asal->id_jurnal, $pembalik->reversed_ref);

        $this->post(route('pengurus.jurnal.reversal', $asal->id_jurnal), ['alasan' => 'Dibalik lagi'])->assertSessionHas('error');
        $this->post(route('pengurus.jurnal.reversal', $pembalik->id_jurnal), ['alasan' => 'Balik pembalik'])->assertSessionHas('error');

        $trial = app(AccountingService::class)->getTrialBalance();
        $this->assertTrue($trial['is_balanced']);
        $kas = collect($trial['rows'])->firstWhere('kode_akun', '101');
        $this->assertEquals(0.0, $kas['debit'] + $kas['kredit']);
    }

    public function test_automatic_journal_must_be_corrected_through_its_transaction(): void
    {
        $this->actingAs($this->adminUser);
        $simpanan = app(SavingsService::class)->processDeposit('A-001', 'Wajib', 100_000);
        $jurnal = JurnalUmum::query()->where('id_referensi', $simpanan->id_simpanan)->firstOrFail();

        $this->post(route('pengurus.jurnal.reversal', $jurnal->id_jurnal), ['alasan' => 'Salah nominal'])
            ->assertSessionHas('error');

        $this->assertFalse($jurnal->fresh()->is_reversal);
    }

    public function test_journal_numbers_stay_unique_for_many_entries_on_the_same_day(): void
    {
        $this->actingAs($this->adminUser);
        foreach (range(1, 12) as $i) {
            app(SavingsService::class)->processDeposit('A-001', 'Sukarela', 10_000 * $i);
        }

        $this->assertSame(12, JurnalUmum::query()->distinct()->count('id_jurnal'));
        $this->assertTrue(JurnalUmum::query()->pluck('id_jurnal')->contains('JRN-'.now()->format('Ymd').'-0012'));
    }

    public function test_system_account_cannot_be_deleted_and_used_account_keeps_its_normal_balance(): void
    {
        $this->actingAs($this->adminUser);
        app(SavingsService::class)->processDeposit('A-001', 'Pokok', 100_000);

        $this->delete(route('pengurus.coa.destroy', '403'))->assertSessionHas('error');
        $this->assertDatabaseHas('tb_coa', ['kode_akun' => '403']);

        $this->put(route('pengurus.coa.update', '101'), ['nama_akun' => 'Kas Tunai', 'saldo_normal' => 'Kredit'])->assertSessionHas('error');
        $this->assertDatabaseHas('tb_coa', ['kode_akun' => '101', 'saldo_normal' => 'Debit']);

        $this->post(route('pengurus.coa.store'), ['kode_akun' => '502', 'nama_akun' => 'Beban ATK', 'saldo_normal' => 'Debit'])->assertSessionHas('success');
        $this->delete(route('pengurus.coa.destroy', '502'))->assertSessionHas('success');
    }

    public function test_ledger_running_balance_matches_trial_balance(): void
    {
        $this->actingAs($this->adminUser);
        app(SavingsService::class)->processDeposit('A-001', 'Pokok', 250_000);
        app(SavingsService::class)->processDeposit('A-001', 'Wajib', 50_000);

        $ledger = app(AccountingService::class)->getLedger(
            Coa::query()->findOrFail('101'),
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString()
        );

        $this->assertEquals(300_000.0, $ledger['saldo_akhir']);
        $this->assertCount(2, $ledger['entries']);
    }
}

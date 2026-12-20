<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Neraca saldo dan laba rugi (SHU) di luar lingkup proposal: secara bawaan
 * tidak tampil di menu, dashboard, pusat laporan, URL, maupun ekspor.
 */
class OptionalReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_trial_balance_and_income_statement_are_hidden_by_default(): void
    {
        foreach (['pengurus' => ['/pengurus/dashboard', '/pengurus/laporan', '/pengurus/jurnal'], 'ketua' => ['/ketua/dashboard', '/ketua/laporan']] as $username => $pages) {
            $user = User::query()->findOrFail($username);

            foreach ($pages as $page) {
                $this->actingAs($user)->get($page)->assertOk()
                    ->assertDontSee('Neraca Saldo')
                    ->assertDontSee('Neraca saldo')
                    ->assertDontSee('Laba Rugi')
                    ->assertDontSee('Laba rugi')
                    ->assertDontSee('SHU');
            }
        }

        $admin = User::query()->findOrFail('pengurus');
        $ketua = User::query()->findOrFail('ketua');

        $this->actingAs($admin)->get('/pengurus/neraca-saldo')->assertNotFound();
        $this->actingAs($admin)->get('/pengurus/laba-rugi')->assertNotFound();
        $this->actingAs($ketua)->get('/ketua/neraca-saldo')->assertNotFound();
        $this->actingAs($ketua)->get('/ketua/laba-rugi')->assertNotFound();

        $this->actingAs($admin)->get(route('pengurus.export', ['report' => 'neraca-saldo', 'format' => 'pdf']))->assertNotFound();
        $this->actingAs($ketua)->get(route('ketua.export', ['report' => 'laba-rugi', 'format' => 'xlsx']))->assertNotFound();

        $this->get('/login')->assertDontSee('SHU');
    }

    public function test_other_accounting_pages_still_work(): void
    {
        $ketua = User::query()->findOrFail('ketua');

        $this->actingAs($ketua)->get(route('ketua.laporan.jurnal'))->assertOk();
        $this->actingAs($ketua)->get(route('ketua.laporan.buku-besar'))->assertOk();
        $this->actingAs($ketua)->get(route('ketua.dashboard'))->assertOk()->assertSee('Angsuran diterima bulan ini');
    }
}

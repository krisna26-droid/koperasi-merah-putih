<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bila diaktifkan lewat .env, kedua laporan kembali tersedia tanpa perubahan kode.
 */
class OptionalReportsEnabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('FITUR_NERACA_SALDO=true');
        putenv('FITUR_LABA_RUGI=true');

        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv('FITUR_NERACA_SALDO');
        putenv('FITUR_LABA_RUGI');
    }

    public function test_reports_return_when_feature_flags_are_enabled(): void
    {
        $admin = User::query()->findOrFail('pengurus');
        $ketua = User::query()->findOrFail('ketua');

        $this->actingAs($admin)->get(route('pengurus.neraca-saldo.index'))->assertOk();
        $this->actingAs($admin)->get(route('pengurus.laba-rugi.index'))->assertOk();
        $this->actingAs($ketua)->get(route('ketua.dashboard'))->assertOk()->assertSee('SHU tahun berjalan');
        $this->actingAs($ketua)->get(route('ketua.laporan.index'))->assertOk()->assertSee('Neraca saldo');
        $this->actingAs($ketua)->get(route('ketua.export', ['report' => 'laba-rugi', 'format' => 'csv']))->assertOk();
    }
}

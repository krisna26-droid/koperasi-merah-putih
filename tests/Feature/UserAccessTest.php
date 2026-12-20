<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesKoperasiData;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use CreatesKoperasiData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedKoperasi();
    }

    public function test_inactive_user_cannot_log_in_and_gets_clear_message(): void
    {
        $this->adminUser->update(['is_active' => false]);

        $this->post('/login', ['username' => 'admin_test', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['username' => __('auth.inactive')]);

        $this->assertGuest();
    }

    public function test_wrong_password_for_inactive_user_does_not_reveal_status(): void
    {
        $this->adminUser->update(['is_active' => false]);

        $this->post('/login', ['username' => 'admin_test', 'password' => 'salah'])
            ->assertSessionHasErrors(['username' => __('auth.failed')]);
    }

    public function test_user_deactivated_mid_session_is_logged_out(): void
    {
        $this->actingAs($this->adminUser)->get(route('pengurus.dashboard'))->assertOk();

        $this->adminUser->update(['is_active' => false]);

        $this->actingAs($this->adminUser->fresh())->get(route('pengurus.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_ketua_can_create_pengurus_account_which_can_log_in(): void
    {
        $this->actingAs($this->ketuaUser)
            ->post(route('ketua.users.store'), [
                'name' => 'Kasir Baru',
                'username' => 'kasir',
                'email' => 'kasir@example.test',
                'peran' => 'Admin',
                'password' => 'kasir12345',
                'password_confirmation' => 'kasir12345',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ketua.users.index'));

        auth()->logout();
        $this->post('/login', ['username' => 'kasir', 'password' => 'kasir12345'])->assertRedirect(route('pengurus.dashboard', absolute: false));
    }

    public function test_ketua_can_reset_password_and_change_role(): void
    {
        $this->actingAs($this->ketuaUser)
            ->put(route('ketua.users.update', 'admin_test'), [
                'name' => 'Admin Diubah',
                'email' => 'admin_test@example.test',
                'peran' => 'Ketua',
                'password' => 'sandiBaru99',
                'password_confirmation' => 'sandiBaru99',
            ])
            ->assertSessionHasNoErrors();

        $user = User::query()->find('admin_test');
        $this->assertSame('Ketua', $user->peran);
        $this->assertTrue(Hash::check('sandiBaru99', $user->password));
    }

    public function test_ketua_cannot_lock_themself_out(): void
    {
        $this->actingAs($this->ketuaUser)->patch(route('ketua.users.toggle', 'ketua_test'))->assertSessionHas('error');
        $this->assertTrue($this->ketuaUser->fresh()->is_active);

        $this->actingAs($this->ketuaUser)
            ->put(route('ketua.users.update', 'ketua_test'), ['name' => 'Ketua', 'peran' => 'Admin'])
            ->assertSessionHas('error');
        $this->assertSame('Ketua', $this->ketuaUser->fresh()->peran);
    }

    public function test_last_active_ketua_cannot_be_deactivated_by_another_ketua(): void
    {
        $other = User::create(['username' => 'ketua_dua', 'name' => 'Ketua Dua', 'password' => 'rahasia123', 'peran' => 'Ketua']);
        $this->ketuaUser->update(['is_active' => false]);

        $this->actingAs($other)->patch(route('ketua.users.toggle', 'ketua_test'))->assertSessionHas('success');
        $this->assertTrue($this->ketuaUser->fresh()->is_active);

        $this->ketuaUser->update(['is_active' => false]);
        $third = User::create(['username' => 'ketua_tiga', 'name' => 'Ketua Tiga', 'password' => 'rahasia123', 'peran' => 'Ketua', 'is_active' => false]);
        // ketua_dua sekarang satu-satunya Ketua aktif; ketua_tiga (nonaktif) tidak bisa menonaktifkannya karena tidak bisa masuk.
        $this->actingAs($third)->patch(route('ketua.users.toggle', 'ketua_dua'))->assertRedirect(route('login'));
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_pengurus_cannot_reach_ketua_administration(): void
    {
        $this->actingAs($this->adminUser)->get(route('ketua.users.index'))->assertForbidden();
        $this->actingAs($this->adminUser)->post(route('ketua.pinjaman.approve', 'PNJ-X'))->assertForbidden();
        $this->actingAs($this->adminUser)->put(route('ketua.settings.identity.update'), ['name' => 'X', 'address' => 'Y'])->assertForbidden();
    }

    public function test_ketua_cannot_write_operational_data(): void
    {
        $this->actingAs($this->ketuaUser)
            ->post(route('pengurus.simpanan.store'), ['id_anggota' => 'A-001', 'jenis_simpanan' => 'Wajib', 'nominal' => 50_000])
            ->assertForbidden();
        $this->assertDatabaseCount('tb_simpanan', 0);
    }
}

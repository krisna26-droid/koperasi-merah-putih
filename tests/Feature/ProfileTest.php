<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
    }

    public function test_self_service_account_deletion_is_not_available(): void
    {
        $user = User::factory()->create();

        // Username dipakai sebagai jejak audit transaksi (FK RESTRICT), jadi akun
        // tidak dihapus sendiri; Ketua menonaktifkannya dari menu Pengguna.
        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertStatus(405);

        $this->assertNotNull($user->fresh());
    }

    public function test_ketua_can_open_profile_and_change_password(): void
    {
        $ketua = User::factory()->create(['peran' => 'Ketua']);

        $this->actingAs($ketua)->get('/profile')->assertOk();

        $this->actingAs($ketua)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'sandiBaru123',
                'password_confirmation' => 'sandiBaru123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('sandiBaru123', $ketua->refresh()->password));
    }
}

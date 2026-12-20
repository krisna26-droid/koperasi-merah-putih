<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_is_available_only_before_any_user_exists(): void
    {
        $this->get('/register')->assertOk();

        User::factory()->create();

        $this->get('/register')->assertRedirect(route('login'));
    }

    public function test_first_user_is_always_ketua_even_if_another_role_is_submitted(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ketua Pertama',
            'username' => 'ketua1',
            'email' => 'ketua1@example.test',
            'peran' => 'Admin',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('ketua.dashboard', absolute: false));
        $this->assertSame('Ketua', User::query()->find('ketua1')->peran);
    }

    public function test_public_registration_is_rejected_once_users_exist(): void
    {
        User::factory()->create();

        $this->post('/register', [
            'name' => 'Penyusup',
            'username' => 'penyusup',
            'email' => 'penyusup@example.test',
            'peran' => 'Ketua',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertForbidden();

        $this->assertNull(User::query()->find('penyusup'));
        $this->assertGuest();
    }
}

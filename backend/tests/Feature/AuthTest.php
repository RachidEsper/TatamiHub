<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/clases')->assertRedirect('/login');
        $this->get('/usuarios')->assertRedirect('/login');
    }

    public function test_login_page_is_shown(): void
    {
        $this->get('/login')->assertOk()->assertSee('Ingresá a tu cuenta');
    }

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'alumno@example.com']);

        $this->post('/login', ['email' => 'ALUMNO@example.com ', 'password' => 'password'])
            ->assertRedirect('/clases');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'alumno@example.com']);

        $this->from('/login')
            ->post('/login', ['email' => 'alumno@example.com', 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logged_in_user_visiting_login_goes_to_classes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect('/clases');
    }

    public function test_user_can_log_out_and_returns_to_landing(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cubre los hallazgos de la auditoría de seguridad (S1–S4) y accesibilidad (A1–A11). */
class SecurityAndAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    // --- Seguridad -------------------------------------------------------

    public function test_responses_include_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
    }

    public function test_error_pages_also_include_security_headers(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_reply_link_encodes_the_email_address(): void
    {
        $message = ContactMessage::create([
            'name' => 'Prueba',
            'email' => 'x?cc=otro@example.com',
            'reason' => 'otro',
            'message' => 'Mensaje de prueba suficientemente largo.',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get("/mensajes/{$message->id}")
            ->assertSee('mailto:x%3Fcc%3Dotro%40example.com?subject=', false);
    }

    public function test_password_must_include_letters_and_numbers(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['solamenteletras', '1234567890'] as $password) {
            $this->actingAs($admin)->post('/usuarios', [
                'name' => 'Nuevo',
                'email' => "nuevo{$password}@example.com",
                'role' => 'alumno',
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertSessionHasErrors(['password' => 'La contraseña debe incluir al menos una letra y un número.']);
        }

        $this->assertDatabaseCount('users', 1);
    }

    // --- Accesibilidad ---------------------------------------------------

    public function test_pages_have_a_skip_link_to_main_content(): void
    {
        $this->get('/')->assertSee('href="#main"', false)->assertSee('id="main"', false);
        $this->get('/login')->assertSee('Saltar al contenido')->assertSee('id="main"', false);
    }

    public function test_active_menu_item_has_aria_current(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/clases')
            ->assertSee('aria-current="page"', false);
    }

    public function test_unread_counter_has_text_for_screen_readers(): void
    {
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'reason' => 'otro', 'message' => 'Mensaje de prueba largo.']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/clases')
            ->assertSee('<span class="nav-count" aria-hidden="true">1</span>', false)
            ->assertSee('(1 sin leer)');
    }

    public function test_validation_errors_are_linked_to_their_fields(): void
    {
        $this->from('/login')->post('/login', ['email' => '', 'password' => '']);

        $this->get('/login')
            ->assertSee('aria-invalid="true" aria-describedby="email-error"', false)
            ->assertSee('id="email-error"', false);
    }

    public function test_contact_form_errors_are_linked_to_their_fields(): void
    {
        $this->post('/contacto', []);

        $this->get('/')
            ->assertSee('aria-describedby="contact-reason-error"', false)
            ->assertSee('id="contact-reason-error"', false);
    }

    public function test_row_buttons_include_context_for_screen_readers(): void
    {
        ClassSession::factory()->create(['discipline' => 'Muay Thai']);

        $this->actingAs(User::factory()->create())
            ->get('/clases')
            ->assertSee('Reservar<span class="sr-only"> Muay Thai,', false)
            ->assertSee('role="status" aria-live="polite"', false)
            ->assertSee('role="region" aria-label="Clases disponibles" tabindex="0"', false);
    }

    public function test_flash_messages_can_receive_focus(): void
    {
        $class = ClassSession::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from('/clases')
            ->followingRedirects()
            ->post("/clases/{$class->id}/reservas")
            ->assertSee('role="status" tabindex="-1" data-flash', false);
    }

    public function test_non_cancellable_booking_explains_why_in_text(): void
    {
        $user = User::factory()->create();
        $class = ClassSession::factory()->startingIn(60)->create();
        $class->bookings()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get('/mis-reservas')
            ->assertSee('No cancelable')
            ->assertSee('solo se puede cancelar hasta 2 horas antes del inicio', false)
            ->assertDontSee('title="Solo se puede cancelar', false);
    }

    public function test_decorative_images_are_hidden_from_screen_readers(): void
    {
        $this->get('/')
            ->assertSee('<span class="badge green" aria-hidden="true">●</span>', false)
            ->assertDontSee('alt="Ilustración de Boxeo"', false);
    }

    public function test_error_pages_are_in_spanish(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Página no encontrada')->assertSee('lang="es"', false);

        $this->actingAs(User::factory()->create())
            ->get('/usuarios')
            ->assertForbidden()
            ->assertSee('Acceso no permitido');
    }
}

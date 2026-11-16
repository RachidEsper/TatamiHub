<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_shows_the_contact_form(): void
    {
        $this->get('/')->assertOk()->assertSee('Dejanos tu mensaje')->assertSee('Enviar mensaje');
    }

    public function test_landing_form_has_reason_and_phone_fields(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('name="reason"', false)
            ->assertSee('Clase de prueba');
    }

    public function test_valid_message_is_saved(): void
    {
        $this->post('/contacto', [
            'name' => ' Sofía Ramírez ',
            'email' => 'Sofia.Ramirez@Example.com',
            'phone' => ' +54 11 5555-0142 ',
            'reason' => 'clase_prueba',
            'message' => 'Quisiera saber si hay clases de BJJ para principiantes.',
        ])->assertRedirect('/#contacto')->assertSessionHas('contact_status');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Sofía Ramírez',
            'email' => 'sofia.ramirez@example.com',
            'phone' => '+54 11 5555-0142',
            'reason' => 'clase_prueba',
        ]);

        $this->followingRedirects()->get('/')->assertSee('Recibimos tu mensaje', false);
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/contacto', [
            'name' => 'Julián Pérez',
            'email' => 'julian@example.com',
            'phone' => '',
            'reason' => 'horarios',
            'message' => '¿Hay clases de Boxeo los sábados?',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contact_messages', ['email' => 'julian@example.com', 'phone' => null]);
    }

    public function test_invalid_message_is_rejected(): void
    {
        $this->post('/contacto', [
            'name' => '',
            'email' => 'no-es-un-correo',
            'phone' => 'llamame',
            'reason' => 'inventado',
            'message' => 'corto',
        ])->assertRedirect('/#contacto')
            ->assertSessionHasErrorsIn('contact', ['name', 'email', 'phone', 'reason', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_reason_is_required(): void
    {
        $this->post('/contacto', [
            'name' => 'Julián Pérez',
            'email' => 'julian@example.com',
            'message' => '¿Hay clases de Boxeo los sábados?',
        ])->assertSessionHasErrorsIn('contact', ['reason']);

        $this->assertDatabaseCount('contact_messages', 0);
    }
}

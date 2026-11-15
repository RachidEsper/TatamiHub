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

    public function test_valid_message_is_saved(): void
    {
        $this->post('/contacto', [
            'name' => ' Sofía Ramírez ',
            'email' => 'Sofia.Ramirez@Example.com',
            'message' => 'Quisiera saber si hay clases de BJJ para principiantes.',
        ])->assertRedirect('/#contacto')->assertSessionHas('contact_status');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Sofía Ramírez',
            'email' => 'sofia.ramirez@example.com',
        ]);

        $this->followingRedirects()->get('/')->assertSee('Recibimos tu mensaje', false);
    }

    public function test_invalid_message_is_rejected(): void
    {
        $this->post('/contacto', [
            'name' => '',
            'email' => 'no-es-un-correo',
            'message' => 'corto',
        ])->assertRedirect('/#contacto')->assertSessionHasErrorsIn('contact', ['name', 'email', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }
}

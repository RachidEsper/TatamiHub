<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function message(array $attributes = []): ContactMessage
    {
        return ContactMessage::create([
            'name' => 'Sofía Ramírez',
            'email' => 'sofia@example.com',
            'phone' => '+54 11 5555-0142',
            'reason' => 'precios',
            'message' => 'Quisiera saber si hay clases para principiantes.',
            ...$attributes,
        ]);
    }

    public function test_students_cannot_see_messages(): void
    {
        $message = $this->message();
        $student = User::factory()->create();

        $this->actingAs($student)->get('/mensajes')->assertForbidden();
        $this->actingAs($student)->get("/mensajes/{$message->id}")->assertForbidden();
        $this->actingAs($student)->delete("/mensajes/{$message->id}")->assertForbidden();
        $this->actingAs($student)->get('/clases')->assertDontSee('Mensajes');

        $this->assertModelExists($message);
    }

    public function test_message_sent_from_landing_appears_in_admin_inbox(): void
    {
        $this->post('/contacto', [
            'name' => 'Julián Pérez',
            'email' => 'julian@example.com',
            'reason' => 'clase_prueba',
            'message' => 'Hola, ¿tienen clases de Muay Thai los sábados?',
        ]);

        $this->actingAs($this->admin)->get('/mensajes')
            ->assertOk()
            ->assertSee('Julián Pérez')
            ->assertSee('Clase de prueba')
            ->assertSee('Nuevo');
    }

    public function test_menu_shows_unread_count_for_admin(): void
    {
        $this->message();
        $this->message(['name' => 'Otra persona']);

        $this->actingAs($this->admin)->get('/clases')
            ->assertOk()
            ->assertSee('2 sin leer');
    }

    public function test_opening_a_message_marks_it_as_read(): void
    {
        $message = $this->message();

        $this->actingAs($this->admin)->get("/mensajes/{$message->id}")
            ->assertOk()
            ->assertSee('Quisiera saber si hay clases para principiantes.')
            ->assertSee('+54 11 5555-0142')
            ->assertSee('Precios')
            ->assertDontSee('sin leer');

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_admin_can_delete_a_message(): void
    {
        $message = $this->message();

        $this->actingAs($this->admin)->delete("/mensajes/{$message->id}")
            ->assertRedirect('/mensajes')
            ->assertSessionHas('status');

        $this->assertModelMissing($message);
    }
}

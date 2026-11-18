<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_the_public_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Tu próximo nivel')
            ->assertSee('Próximas clases')
            ->assertSee('Ingresar');
    }

    public function test_landing_shows_upcoming_classes_only(): void
    {
        ClassSession::factory()->create(['discipline' => 'Clase Futura', 'capacity' => 4]);
        ClassSession::factory()->create([
            'discipline' => 'Clase Pasada',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Clase Futura')
            ->assertSee('4 cupos')
            ->assertDontSee('Clase Pasada');
    }

    public function test_discipline_cards_use_existing_photos(): void
    {
        $response = $this->get('/')->assertOk();

        foreach (['bjj.jpg', 'boxeo.jpg', 'muaythai.jpg', 'mma.webp'] as $photo) {
            $response->assertSee("img/{$photo}", false);
            $this->assertFileExists(public_path("img/{$photo}"));
        }
    }

    public function test_logged_in_users_see_a_link_to_their_classes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Ir a mis clases');
    }
}

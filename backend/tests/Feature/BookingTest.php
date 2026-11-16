<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();
    }

    public function test_classes_page_lists_upcoming_classes_with_available_spots(): void
    {
        ClassSession::factory()->create(['discipline' => 'Muay Thai', 'capacity' => 5]);
        ClassSession::factory()->create([
            'discipline' => 'Clase Terminada',
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHours(2),
        ]);

        $this->actingAs($this->student)->get('/clases')
            ->assertOk()
            ->assertSee('Muay Thai')
            ->assertSee('5 de 5')
            ->assertDontSee('Clase Terminada');
    }

    public function test_student_can_book_a_class(): void
    {
        $class = ClassSession::factory()->create(['capacity' => 2]);

        $this->actingAs($this->student)->post("/clases/{$class->id}/reservas")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('bookings', ['user_id' => $this->student->id, 'class_session_id' => $class->id]);
        $this->assertSame(1, $class->availableSpots());
    }

    public function test_duplicate_booking_is_rejected(): void
    {
        $class = ClassSession::factory()->create();
        $class->bookings()->create(['user_id' => $this->student->id]);

        $this->actingAs($this->student)->post("/clases/{$class->id}/reservas")
            ->assertSessionHas('error', 'Ya tenés una reserva para esta clase.');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_full_class_cannot_be_booked(): void
    {
        $class = ClassSession::factory()->create(['capacity' => 1]);
        $class->bookings()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($this->student)->post("/clases/{$class->id}/reservas")
            ->assertSessionHas('error', 'La clase no tiene cupos disponibles.');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_started_class_cannot_be_booked(): void
    {
        $class = ClassSession::factory()->startingIn(-10)->create();

        $this->actingAs($this->student)->post("/clases/{$class->id}/reservas")
            ->assertSessionHas('error');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_database_rejects_duplicate_bookings(): void
    {
        $class = ClassSession::factory()->create();
        $class->bookings()->create(['user_id' => $this->student->id]);

        $this->expectException(UniqueConstraintViolationException::class);
        Booking::create(['user_id' => $this->student->id, 'class_session_id' => $class->id]);
    }

    public function test_my_bookings_page_lists_own_bookings_only(): void
    {
        $mine = ClassSession::factory()->create(['discipline' => 'Boxeo']);
        $other = ClassSession::factory()->create(['discipline' => 'Kickboxing Ajeno']);
        $mine->bookings()->create(['user_id' => $this->student->id]);
        $other->bookings()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($this->student)->get('/mis-reservas')
            ->assertOk()
            ->assertSee('Boxeo')
            ->assertDontSee('Kickboxing Ajeno');
    }

    public function test_student_can_cancel_a_booking_and_free_the_spot(): void
    {
        $class = ClassSession::factory()->create(['capacity' => 1]);
        $booking = $class->bookings()->create(['user_id' => $this->student->id]);

        $this->actingAs($this->student)->delete("/reservas/{$booking->id}")
            ->assertSessionHas('status');

        $this->assertModelMissing($booking);
        $this->assertSame(1, $class->availableSpots());
    }

    public function test_booking_cannot_be_cancelled_less_than_two_hours_before(): void
    {
        $class = ClassSession::factory()->startingIn(90)->create();
        $booking = $class->bookings()->create(['user_id' => $this->student->id]);

        $this->actingAs($this->student)->delete("/reservas/{$booking->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($booking);
    }

    public function test_student_cannot_cancel_someone_elses_booking(): void
    {
        $class = ClassSession::factory()->create();
        $booking = $class->bookings()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($this->student)->delete("/reservas/{$booking->id}")->assertForbidden();

        $this->assertModelExists($booking);
    }
}

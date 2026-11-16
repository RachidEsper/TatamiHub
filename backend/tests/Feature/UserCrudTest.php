<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_students_cannot_access_user_management(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/usuarios')->assertForbidden();
        $this->actingAs($student)->get('/usuarios/create')->assertForbidden();
        $this->actingAs($student)->post('/usuarios', [])->assertForbidden();
        $this->actingAs($student)->delete("/usuarios/{$this->admin->id}")->assertForbidden();

        $this->assertModelExists($this->admin);
    }

    public function test_admin_can_list_and_view_users(): void
    {
        $student = User::factory()->create(['name' => 'Lucía Fernández']);

        $this->actingAs($this->admin)->get('/usuarios')->assertOk()->assertSee('Lucía Fernández');
        $this->actingAs($this->admin)->get("/usuarios/{$student->id}")->assertOk()->assertSee($student->email);
        $this->actingAs($this->admin)->get('/usuarios/create')->assertOk();
        $this->actingAs($this->admin)->get("/usuarios/{$student->id}/edit")->assertOk();
    }

    public function test_admin_can_create_a_user(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Mateo Torres',
            'email' => 'Mateo.Torres@Example.com',
            'role' => 'alumno',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ]);

        $user = User::where('email', 'mateo.torres@example.com')->firstOrFail();
        $response->assertRedirect("/usuarios/{$user->id}");
        $this->assertSame('alumno', $user->role);
        $this->assertTrue(Hash::check('secreta123', $user->password));
    }

    public function test_create_validates_input(): void
    {
        $existing = User::factory()->create();

        $this->actingAs($this->admin)->post('/usuarios', [
            'name' => '',
            'email' => $existing->email,
            'role' => 'superusuario',
            'password' => 'corta',
            'password_confirmation' => 'distinta',
        ])->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_update_a_user_keeping_the_password(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->actingAs($this->admin)->put("/usuarios/{$user->id}", [
            'name' => 'Nombre Editado',
            'email' => $user->email, // el mismo correo no cuenta como duplicado
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect("/usuarios/{$user->id}")->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Nombre Editado', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertSame($oldHash, $user->password);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $this->actingAs($this->admin)->put("/usuarios/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'alumno',
        ])->assertSessionHas('error');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_admin_can_delete_a_user_and_their_bookings(): void
    {
        $user = User::factory()->create();
        $class = ClassSession::factory()->create();
        $class->bookings()->create(['user_id' => $user->id]);

        $this->actingAs($this->admin)->delete("/usuarios/{$user->id}")->assertRedirect('/usuarios');

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)->delete("/usuarios/{$this->admin->id}")->assertSessionHas('error');

        $this->assertModelExists($this->admin);
    }
}

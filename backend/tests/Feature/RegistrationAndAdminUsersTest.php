<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RegistrationAndAdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_always_creates_a_community_account(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'community@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'role' => 'administrator',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', [
            'email' => 'community@example.test',
            'role' => 'community',
            'is_active' => 0,
        ]);
    }

    public function test_administrator_can_assign_a_role_to_an_existing_user(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/admin/users/' . $member->id, [
            'role' => 'technician',
        ])->assertOk()->assertJsonPath('user.role', 'technician');
    }

    public function test_last_active_administrator_cannot_be_suspended(): void
    {
        $admin = User::create([
            'name' => 'Only Admin',
            'email' => 'only-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/admin/users/' . $admin->id, [
            'is_active' => false,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'administrator',
            'is_active' => 1,
        ]);
    }
}

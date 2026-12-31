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
    public function test_login_returns_a_bearer_token_and_logout_revokes_it(): void
    {
        $user = User::create([
            'name' => 'Verified Member',
            'email' => 'verified@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'identity' => 'verified@example.test',
            'password' => 'StrongPass123',
        ]);

        $login->assertOk()->assertJsonPath('user.role', 'community');
        $token = $login->json('token');
        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);
    }

    public function test_unverified_user_cannot_sign_in(): void
    {
        User::create([
            'name' => 'Pending Member',
            'email' => 'pending@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'identity' => 'pending@example.test',
            'password' => 'StrongPass123',
        ])->assertUnprocessable();
    }

    public function test_administrator_overview_returns_database_counts(): void
    {
        $admin = User::create([
            'name' => 'Overview Admin',
            'email' => 'overview-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/overview')
            ->assertOk()
            ->assertJsonPath('metrics.users', 1)
            ->assertJsonPath('metrics.active_users', 1)
            ->assertJsonPath('metrics.water_points', 0)
            ->assertJsonPath('metrics.open_reports', 0)
            ->assertJsonPath('recent_reports', []);
    }

}

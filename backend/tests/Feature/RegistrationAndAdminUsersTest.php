<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\SparePart;
use App\Models\Organization;
use App\Models\WaterPoint;
use App\Models\BreakdownReport;
use App\Models\PartsRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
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

    public function test_supplier_can_manage_own_spare_parts_inventory(): void
    {
        $supplier = User::create([
            'name' => 'Supplier One',
            'email' => 'supplier-one@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        Sanctum::actingAs($supplier);

        $this->postJson('/api/v1/spare-parts', [
            'sku' => 'PUMP-SEAL-01',
            'name' => 'Pump seal kit',
            'category' => 'pump',
            'unit' => 'kit',
            'stock_quantity' => 12,
            'reorder_level' => 3,
            'unit_price' => 450,
            'currency' => 'ETB',
        ])->assertCreated()->assertJsonPath('spare_part.sku', 'PUMP-SEAL-01');

        $this->getJson('/api/v1/spare-parts')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Pump seal kit');
    }

    public function test_supplier_inventory_is_not_visible_to_another_supplier(): void
    {
        $owner = User::create([
            'name' => 'Owner Supplier',
            'email' => 'owner-supplier@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $other = User::create([
            'name' => 'Other Supplier',
            'email' => 'other-supplier@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        SparePart::create([
            'supplier_id' => $owner->id,
            'sku' => 'OWNER-001',
            'name' => 'Owner part',
            'category' => 'pump',
            'unit' => 'piece',
            'stock_quantity' => 2,
            'reorder_level' => 1,
            'unit_price' => 100,
            'currency' => 'ETB',
            'is_active' => true,
        ]);
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/spare-parts')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_technician_can_request_parts_and_supplier_can_quote(): void
    {
        $technician = User::create([
            'name' => 'Field Technician',
            'email' => 'field-tech@example.test',
            'password' => 'StrongPass123',
            'role' => 'technician',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $supplier = User::create([
            'name' => 'Parts Supplier',
            'email' => 'parts-supplier@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($technician);
        $created = $this->postJson('/api/v1/parts-requests', [
            'part_name' => 'Pump seal kit',
            'quantity' => 2,
            'notes' => 'Required for assigned repair.',
        ])->assertCreated()->assertJsonPath('parts_request.status', 'pending');

        $requestId = $created->json('parts_request.id');
        Sanctum::actingAs($supplier);
        $this->patchJson('/api/v1/parts-requests/' . $requestId, [
            'status' => 'quoted',
            'quoted_price' => 850,
            'supplier_notes' => 'Available in stock.',
        ])->assertOk()->assertJsonPath('parts_request.status', 'quoted');

        Sanctum::actingAs($technician);
        $this->patchJson('/api/v1/parts-requests/' . $requestId, [
            'status' => 'approved',
        ])->assertOk()->assertJsonPath('parts_request.status', 'approved');
    }

    public function test_administrator_can_register_and_suspend_an_organization(): void
    {
        $admin = User::create([
            'name' => 'Organization Admin',
            'email' => 'org-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        Sanctum::actingAs($admin);
        $created = $this->postJson('/api/v1/admin/organizations', [
            'name' => 'Gursum Woreda Water Office',
            'type' => 'woreda_office',
            'region' => 'Oromia',
            'woreda' => 'Gursum',
        ])->assertCreated()->assertJsonPath('organization.is_active', true);

        $id = $created->json('organization.id');
        $this->patchJson('/api/v1/admin/organizations/' . $id, [
            'is_active' => false,
        ])->assertOk()->assertJsonPath('organization.is_active', false);
    }

    public function test_technician_can_update_own_availability(): void
    {
        $technician = User::create([
            'name' => 'Available Technician',
            'email' => 'available-tech@example.test',
            'password' => 'StrongPass123',
            'role' => 'technician',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        Sanctum::actingAs($technician);
        $this->getJson('/api/v1/technician/availability')
            ->assertOk()
            ->assertJsonPath('is_available', true);
        $this->putJson('/api/v1/technician/availability', [
            'is_available' => false,
        ])->assertOk()->assertJsonPath('is_available', false);
    }


    public function test_administrator_reports_endpoint_returns_analytics_and_export_rows(): void
    {
        $admin = User::create([
            'name' => 'Reports Admin',
            'email' => 'reports-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/reports?from=2026-01-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('summary.total_reports', 0)
            ->assertJsonPath('summary.open_reports', 0)
            ->assertJsonPath('summary.resolved_reports', 0)
            ->assertJsonPath('recent_reports', []);
    }

    public function test_non_administrator_cannot_access_administrator_reports(): void
    {
        $community = User::create([
            'name' => 'Community Member',
            'email' => 'reports-community@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($community);

        $this->getJson('/api/v1/admin/reports')->assertForbidden();
    }


    public function test_supervisor_is_scoped_to_assigned_woreda_and_technicians_can_be_assigned_to_offices(): void
    {
        $admin = User::create([
            'name' => 'Scope Admin',
            'email' => 'scope-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $supervisor = User::create([
            'name' => 'Gursum Supervisor',
            'email' => 'gursum-supervisor@example.test',
            'password' => 'StrongPass123',
            'role' => 'supervisor',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $technician = User::create([
            'name' => 'Gursum Technician',
            'email' => 'gursum-technician@example.test',
            'password' => 'StrongPass123',
            'role' => 'technician',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $otherTechnician = User::create([
            'name' => 'Unassigned Technician',
            'email' => 'unassigned-technician@example.test',
            'password' => 'StrongPass123',
            'role' => 'technician',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $organization = Organization::create([
            'name' => 'Gursum Woreda Water Office',
            'type' => 'woreda_office',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Gursum',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/admin/users/' . $technician->id, [
            'organization_id' => $organization->id,
        ])->assertOk()->assertJsonPath('user.organization_id', $organization->id);
        $this->patchJson('/api/v1/admin/users/' . $supervisor->id, [
            'organization_id' => $organization->id,
        ])->assertOk()->assertJsonPath('user.organization_id', $organization->id);
        $community = User::create([
            'name' => 'Community Account',
            'email' => 'scope-community@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->patchJson('/api/v1/admin/users/' . $community->id, [
            'organization_id' => $organization->id,
        ])->assertUnprocessable();

        $inside = WaterPoint::create([
            'public_id' => 'AFW-GURSUM1',
            'name' => 'Gursum water point',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Gursum',
            'scheme_type' => 'hand_pump',
            'created_by' => $admin->id,
        ]);
        $outside = WaterPoint::create([
            'public_id' => 'AFW-KERSA001',
            'name' => 'Kersa water point',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Kersa',
            'scheme_type' => 'hand_pump',
            'created_by' => $admin->id,
        ]);
        $insideReport = BreakdownReport::create([
            'report_code' => 'AFR-GURSUM01',
            'water_point_id' => $inside->id,
            'reported_by' => $admin->id,
            'issue_type' => 'pump_failure',
            'description' => 'Pump is not working at the community water point.',
            'priority' => 'high',
            'status' => 'submitted',
        ]);
        $outsideReport = BreakdownReport::create([
            'report_code' => 'AFR-KERSA001',
            'water_point_id' => $outside->id,
            'reported_by' => $admin->id,
            'issue_type' => 'pump_failure',
            'description' => 'Pump is not working at the community water point.',
            'priority' => 'high',
            'status' => 'submitted',
        ]);

        $supervisor->refresh();
        Sanctum::actingAs($supervisor);
        $this->patchJson('/api/v1/breakdown-reports/' . $insideReport->id, [
            'assigned_to' => $otherTechnician->id,
            'status' => 'assigned',
        ])->assertForbidden();
        $this->patchJson('/api/v1/breakdown-reports/' . $insideReport->id, [
            'assigned_to' => $technician->id,
            'status' => 'assigned',
        ])->assertOk();
        $this->getJson('/api/v1/team/directory?role=technician')
            ->assertOk()
            ->assertJsonCount(1, 'users.data');
        $this->getJson('/api/v1/water-points')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.woreda', 'Gursum');
        $this->getJson('/api/v1/breakdown-reports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.water_point.woreda', 'Gursum');
        $this->getJson('/api/v1/breakdown-reports/' . $outsideReport->id)->assertForbidden();
        $this->postJson('/api/v1/water-points', [
            'name' => 'Out of area',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Kersa',
            'scheme_type' => 'hand_pump',
        ])->assertForbidden();
        Sanctum::actingAs($technician->fresh());
        $this->patchJson('/api/v1/breakdown-reports/' . $insideReport->id, [
            'technician_diagnosis' => 'Worn pump seal identified during inspection.',
            'repair_actions' => 'Replace the worn seal and test pump operation.',
            'parts_used' => 'One pump seal kit.',
            'technician_notes' => 'Site inspected; repair is underway.',
        ])->assertOk()
            ->assertJsonPath('report.status', 'in_progress')
            ->assertJsonPath('report.technician_diagnosis', 'Worn pump seal identified during inspection.');
        $this->patchJson('/api/v1/breakdown-reports/' . $insideReport->id, [
            'supervisor_notes' => 'Technician must not write supervisor-only notes.',
        ])->assertForbidden();
        $this->patchJson('/api/v1/breakdown-reports/' . $insideReport->id, [
            'priority' => 'critical',
        ])->assertForbidden();
        $this->getJson('/api/v1/water-points')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/water-points/' . $inside->id)->assertOk();
        $this->getJson('/api/v1/water-points/' . $outside->id)->assertForbidden();
        $this->postJson('/api/v1/water-points', [
            'name' => 'Technician-created point',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Gursum',
            'scheme_type' => 'hand_pump',
        ])->assertForbidden();
    }


    public function test_supplier_can_quote_pending_request_and_fulfil_only_approved_assigned_order(): void
    {
        $supplier = User::create([
            'name' => 'Parts Supplier',
            'email' => 'parts-supplier@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $technician = User::create([
            'name' => 'Requesting Technician',
            'email' => 'requesting-tech@example.test',
            'password' => 'StrongPass123',
            'role' => 'technician',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin = User::create([
            'name' => 'Order Admin',
            'email' => 'order-admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $request = PartsRequest::create([
            'request_code' => 'PQR-TEST001',
            'requested_by' => $technician->id,
            'part_name' => 'Pump seal kit',
            'quantity' => 2,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($supplier);
        $this->patchJson('/api/v1/parts-requests/' . $request->id, [
            'status' => 'fulfilled',
        ])->assertUnprocessable();
        $this->patchJson('/api/v1/parts-requests/' . $request->id, [
            'status' => 'quoted',
            'quoted_price' => 850,
            'supplier_notes' => 'Available from local stock.',
        ])->assertOk()->assertJsonPath('parts_request.supplier_id', $supplier->id);

        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/parts-requests/' . $request->id, [
            'status' => 'approved',
        ])->assertOk();

        Sanctum::actingAs($supplier->fresh());
        $this->patchJson('/api/v1/parts-requests/' . $request->id, [
            'status' => 'fulfilled',
        ])->assertOk()->assertJsonPath('parts_request.status', 'fulfilled');
    }


    public function test_community_can_register_and_report_only_its_own_water_points(): void
    {
        $community = User::create([
            'name' => 'Community WASHCO',
            'email' => 'community-washco@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $otherCommunity = User::create([
            'name' => 'Other WASHCO',
            'email' => 'other-washco@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($community);
        $created = $this->postJson('/api/v1/water-points', [
            'name' => 'Community hand pump',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Gursum',
            'kebele' => 'Kebele 01',
            'scheme_type' => 'hand_pump',
        ])->assertCreated()->assertJsonPath('water_point.created_by', $community->id);
        $pointId = $created->json('water_point.id');

        Sanctum::actingAs($otherCommunity);
        $this->getJson('/api/v1/water-points/' . $pointId)->assertForbidden();

        Sanctum::actingAs($community);
        $this->postJson('/api/v1/breakdown-reports', [
            'water_point_id' => $pointId,
            'issue_type' => 'pump_failure',
            'description' => 'The community hand pump has stopped delivering water.',
            'priority' => 'high',
        ])->assertCreated();
    }

    public function test_supplier_generic_dashboard_never_exposes_breakdown_reports(): void
    {
        $supplier = User::create([
            'name' => 'Scoped Supplier',
            'email' => 'scoped-supplier@example.test',
            'password' => 'StrongPass123',
            'role' => 'supplier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $community = User::create([
            'name' => 'Private Reporter',
            'email' => 'private-reporter@example.test',
            'password' => 'StrongPass123',
            'role' => 'community',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $point = WaterPoint::create([
            'public_id' => 'AFW-PRIVATE01',
            'name' => 'Private community water point',
            'region' => 'Oromia',
            'zone' => 'East Hararghe',
            'woreda' => 'Gursum',
            'scheme_type' => 'hand_pump',
            'created_by' => $community->id,
        ]);
        BreakdownReport::create([
            'report_code' => 'AFR-PRIVATE01',
            'water_point_id' => $point->id,
            'reported_by' => $community->id,
            'issue_type' => 'pump_failure',
            'description' => 'The pump has stopped delivering water.',
            'priority' => 'high',
            'status' => 'submitted',
        ]);

        Sanctum::actingAs($supplier);
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('user.role', 'supplier')
            ->assertJsonPath('recent_reports', [])
            ->assertDontSee('AFR-PRIVATE01')
            ->assertDontSee('Private community water point');
    }


    public function test_phone_registration_sends_verification_sms_through_afromessage(): void
    {
        config([
            'services.afromessage.token' => 'test-api-token',
            'services.afromessage.identifier_id' => 'test-identifier',
            'services.afromessage.sender_name' => null,
        ]);

        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response([
                'acknowledge' => 'success',
                'response' => ['message_id' => 'test-message-id'],
            ], 200),
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Phone Member',
            'phone' => '0912345678',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertCreated()->assertJsonPath('verification_required', true);

        $this->assertDatabaseHas('users', [
            'phone' => '+251912345678',
            'role' => 'community',
            'is_active' => 0,
        ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.afromessage.com/api/send'
                && $request->hasHeader('Authorization', 'Bearer test-api-token')
                && $request['to'] === '+251912345678'
                && str_contains($request['message'], 'AquaFix verification code')
                && $request['from'] === 'test-identifier';
        });
    }

    public function test_phone_registration_is_not_created_when_afromessage_rejects_sms(): void
    {
        config([
            'services.afromessage.token' => 'test-api-token',
            'services.afromessage.identifier_id' => null,
            'services.afromessage.sender_name' => null,
        ]);

        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response([
                'acknowledge' => 'error',
                'response' => ['errors' => ['Sender is not approved.']],
            ], 200),
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Rejected Phone Member',
            'phone' => '0912345678',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertStatus(503)->assertJsonPath('message', 'We could not send the SMS verification code. Check your phone number and AfroMessage sender configuration, then try again.');

        $this->assertDatabaseMissing('users', [
            'phone' => '0912345678',
        ]);
    }


    public function test_phone_registration_normalizes_common_ethiopian_number_formats(): void
    {
        config(['services.afromessage.token' => 'test-api-token']);
        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response([
                'acknowledge' => 'success',
                'response' => ['message_id' => 'normalized-test-message'],
            ], 200),
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Normalized Phone Member',
            'phone' => '+251 91-234-5678',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['phone' => '+251912345678']);
        Http::assertSent(fn ($request) => $request['to'] === '+251912345678');
    }

    public function test_phone_verification_accepts_the_same_local_number_used_during_registration(): void
    {
        config(['services.afromessage.token' => 'test-api-token']);
        $verificationCode = null;

        Http::fake([
            'https://api.afromessage.com/api/send' => function ($request) use (&$verificationCode) {
                preg_match('/(\\d{6})/', $request['message'], $matches);
                $verificationCode = $matches[1] ?? null;

                return Http::response([
                    'acknowledge' => 'success',
                    'response' => ['message_id' => 'verification-test-message'],
                ], 200);
            },
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Phone Verification Member',
            'phone' => '0912345678',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertCreated();

        $this->assertNotNull($verificationCode);

        $this->postJson('/api/v1/auth/verify', [
            'identity' => '0912345678',
            'code' => $verificationCode,
        ])->assertOk()
            ->assertJsonPath('message', 'Contact verified. You can now sign in.');

        $this->assertDatabaseHas('users', [
            'phone' => '+251912345678',
            'is_active' => 1,
        ]);
    }

    public function test_phone_registration_returns_field_validation_for_invalid_ethiopian_number(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Invalid Phone Member',
            'phone' => '12345',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

}

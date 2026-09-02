<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use App\Actions\Auth\RegisterTenantAction;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
        ]);
    }

    public function test_user_cannot_access_contact_from_another_tenant_via_api(): void
    {
        $tenantAOwner = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Company A',
            'name' => 'Owner A',
            'email' => 'owner-a@test.local',
            'password' => 'password',
        ]);

        $tenantBOwner = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Company B',
            'name' => 'Owner B',
            'email' => 'owner-b@test.local',
            'password' => 'password',
        ]);

        set_tenant($tenantAOwner->tenant);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantAOwner->tenant_id,
            'name' => 'Secret Contact',
            'phone' => '01099998888',
            'normalized_phone' => '+201099998888',
            'owner_id' => $tenantAOwner->id,
            'status' => 'active',
        ]);

        $token = $tenantBOwner->createToken('api')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("/api/v1/contacts/{$contact->id}");

        $this->assertContains($response->status(), [403, 404]);
    }
}

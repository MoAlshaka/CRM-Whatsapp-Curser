<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_can_create_contact_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/contacts', [
            'name' => 'API Contact',
            'phone' => '01077776666',
            'email' => 'api@example.com',
            'status' => 'active',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'API Contact')
            ->assertJsonPath('data.normalized_phone', '+201077776666');

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'API Contact',
        ]);
    }

    public function test_can_list_and_filter_contacts_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/contacts', [
            'name' => 'Filter Me',
            'phone' => '01066665555',
            'status' => 'inactive',
        ])->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/contacts?search=Filter&status=inactive')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Filter Me');
    }
}

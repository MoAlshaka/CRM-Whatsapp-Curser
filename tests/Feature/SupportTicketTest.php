<?php

namespace Tests\Feature;

use App\Actions\Auth\RegisterTenantAction;
use App\Models\PlatformUser;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupportTicketTest extends TestCase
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
            PlatformAdminSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_tenant_can_create_support_ticket(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::test('app.support.index')
            ->set('subject', 'Webhook not connecting')
            ->set('body', 'Please check our Meta Cloud setup.')
            ->call('save');

        $this->assertDatabaseHas('support_tickets', [
            'tenant_id' => $this->owner->tenant_id,
            'subject' => 'Webhook not connecting',
            'status' => 'open',
        ]);
    }

    public function test_platform_admin_can_resolve_ticket(): void
    {
        $ticket = SupportTicket::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'user_id' => $this->owner->id,
            'subject' => 'Need invoice copy',
            'body' => 'Please send last invoice.',
            'status' => 'open',
        ]);

        $admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();

        $this->actingAs($admin, 'platform');

        Livewire::test('platform.support.index')
            ->call('resolve', $ticket->id);

        $this->assertSame('resolved', $ticket->fresh()->status);
    }

    public function test_tenant_cannot_see_another_tenant_ticket_on_support_page(): void
    {
        $other = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Other Co',
            'name' => 'Other Owner',
            'email' => 'other@co.test',
            'password' => 'password123',
        ]);
        $other->tenant->forceFill(['onboarding_completed_at' => now()])->save();

        SupportTicket::query()->create([
            'tenant_id' => $other->tenant_id,
            'user_id' => $other->id,
            'subject' => 'Secret ticket',
            'body' => 'Internal issue',
            'status' => 'open',
        ]);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/support')
            ->assertOk()
            ->assertDontSee('Secret ticket');
    }
}

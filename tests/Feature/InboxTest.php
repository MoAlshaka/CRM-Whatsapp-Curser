<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\DemoWhatsAppSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InboxTest extends TestCase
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
            DemoContactSeeder::class,
            DemoLeadSeeder::class,
            DemoWhatsAppSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($this->owner->tenant);
    }

    public function test_inbox_page_renders(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/inbox')
            ->assertOk()
            ->assertSee(__('inbox.title', [], 'ar'), false);
    }

    public function test_can_select_conversation_on_inbox(): void
    {
        $conversationId = Conversation::query()->firstOrFail()->id;

        Livewire::actingAs($this->owner, 'web')
            ->test('app.inbox.index')
            ->assertSee('Mohamed Hassan')
            ->call('selectConversation', $conversationId)
            ->assertSet('selectedConversationId', $conversationId)
            ->assertSee('مرحباً، أريد الاستفسار عن المنتجات.')
            ->assertSee('أهلاً بك! كيف يمكنني مساعدتك؟');
    }
}

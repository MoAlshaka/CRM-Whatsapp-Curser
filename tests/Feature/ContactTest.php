<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use App\Services\PhoneNormalizationService;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactTest extends TestCase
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
        set_tenant($this->owner->tenant);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
    }

    public function test_contacts_page_requires_authentication(): void
    {
        $this->get('/ar/app/contacts')->assertRedirect(route('login', ['locale' => 'ar']));
    }

    public function test_contacts_page_renders_for_tenant_user(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/contacts')
            ->assertOk()
            ->assertSee(__('contacts.title', [], 'ar'), false);
    }

    public function test_can_create_contact_via_livewire(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::actingAs($this->owner, 'web')
            ->test('app.contacts.index')
            ->set('formName', 'New Client')
            ->set('formPhone', '01055554444')
            ->set('formEmail', 'client@example.com')
            ->set('formOwnerId', (string) $this->owner->id)
            ->set('formStatus', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $normalized = app(PhoneNormalizationService::class)->normalize('01055554444');

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'New Client',
            'normalized_phone' => $normalized,
        ]);
    }

    public function test_can_filter_contacts_by_tag(): void
    {
        $this->actingAs($this->owner, 'web');

        $tag = Tag::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Hot',
            'slug' => 'hot',
            'color' => '#ef4444',
        ]);

        $contact = Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Tagged Contact',
            'phone' => '01011112222',
            'normalized_phone' => '+201011112222',
            'owner_id' => $this->owner->id,
            'status' => 'active',
        ]);

        $contact->tags()->sync([$tag->id => ['tenant_id' => $this->owner->tenant_id]]);

        Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Other Contact',
            'phone' => '01033334444',
            'normalized_phone' => '+201033334444',
            'owner_id' => $this->owner->id,
            'status' => 'active',
        ]);

        Livewire::actingAs($this->owner, 'web')
            ->test('app.contacts.index')
            ->set('tagId', (string) $tag->id)
            ->assertSee('Tagged Contact')
            ->assertDontSee('Other Contact');
    }
}

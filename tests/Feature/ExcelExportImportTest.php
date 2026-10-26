<?php

namespace Tests\Feature;

use App\Actions\Contacts\ExportContactsAction;
use App\Actions\Contacts\ImportContactsAction;
use App\Actions\Orders\ExportOrdersAction;
use App\Actions\Products\ExportProductsAction;
use App\Actions\Products\ImportProductsAction;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ExcelExportImportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        $this->tenant = $this->owner->tenant;
        set_tenant($this->tenant);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
    }

    public function test_can_export_contacts(): void
    {
        $action = app(ExportContactsAction::class);
        $response = $action->execute($this->tenant);

        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class, $response);
    }

    public function test_can_download_contact_sample_template(): void
    {
        $action = app(ExportContactsAction::class);
        $response = $action->downloadSample();

        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class, $response);
    }

    public function test_can_import_contacts_from_csv(): void
    {
        $csvContent = "\xEF\xBB\xBFName,Phone,Email,Company,Tags,Status\n"
            ."Client One,01011112222,one@example.com,Company 1,\"VIP, New\",active\n"
            ."Client Two,01233334444,two@example.com,Company 2,Regular,active\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'test_contacts_') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $action = app(ImportContactsAction::class);
        $result = $action->execute($this->tenant, $this->owner, $tempFile);

        @unlink($tempFile);

        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(0, $result['skipped']);
        $this->assertFalse($result['limit_reached']);

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $this->tenant->id,
            'normalized_phone' => '+201011112222',
            'name' => 'Client One',
        ]);

        $contact = Contact::query()->where('normalized_phone', '+201011112222')->first();
        $this->assertNotNull($contact);
        $this->assertTrue($contact->tags()->where('name', 'VIP')->exists());
    }

    public function test_import_contacts_skips_duplicates_for_same_tenant(): void
    {
        Contact::query()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Existing Person',
            'phone' => '01011112222',
            'normalized_phone' => '+201011112222',
            'status' => 'active',
        ]);

        $csvContent = "Name,Phone\nExisting Person,01011112222\nNew Person,01099998888\n";
        $tempFile = tempnam(sys_get_temp_dir(), 'test_contacts_dup_') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $action = app(ImportContactsAction::class);
        $result = $action->execute($this->tenant, $this->owner, $tempFile);

        @unlink($tempFile);

        $this->assertEquals(1, $result['imported']);
        $this->assertEquals(1, $result['skipped']);
    }

    public function test_can_export_products(): void
    {
        $action = app(ExportProductsAction::class);
        $response = $action->execute($this->tenant);

        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class, $response);
    }

    public function test_can_import_products_and_auto_create_category(): void
    {
        $csvContent = "Name,SKU,Category,Sale Price,Cost Price,Stock,Status\n"
            ."Summer T-Shirt,TSHIRT-01,Summer Clothes,299.99,150.00,40,active\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'test_products_') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $action = app(ImportProductsAction::class);
        $result = $action->execute($this->tenant, $this->owner, $tempFile);

        @unlink($tempFile);

        $this->assertEquals(1, $result['imported']);
        $this->assertEquals(0, $result['updated']);

        $this->assertDatabaseHas('products', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Summer T-Shirt',
            'sku' => 'TSHIRT-01',
        ]);

        $this->assertDatabaseHas('categories', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Summer Clothes',
        ]);
    }

    public function test_can_export_orders(): void
    {
        $action = app(ExportOrdersAction::class);
        $response = $action->execute($this->tenant);

        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class, $response);
    }

    public function test_livewire_contacts_export_action(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::actingAs($this->owner, 'web')
            ->test('app.contacts.index')
            ->call('export')
            ->assertFileDownloaded();
    }

    public function test_livewire_products_export_action(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::actingAs($this->owner, 'web')
            ->test('app.products.index')
            ->call('export')
            ->assertFileDownloaded();
    }

    public function test_livewire_orders_export_action(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.index')
            ->call('export')
            ->assertFileDownloaded();
    }
}

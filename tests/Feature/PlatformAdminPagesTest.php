<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use Database\Seeders\PlatformAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private PlatformUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PlatformAdminSeeder::class]);
        $this->admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();
    }

    public function test_platform_admin_pages_render(): void
    {
        $this->actingAs($this->admin, 'platform');

        $this->get('/ar/platform/usage')->assertOk();
        $this->get('/ar/platform/system/logs')->assertOk();
        $this->get('/ar/platform/system/failed-jobs')->assertOk();
        $this->get('/ar/platform/channels')->assertOk();
        $this->get('/ar/platform/users')->assertOk();
    }
}

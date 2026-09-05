<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);
    }

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        $user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($user, 'web')
            ->get('/ar/app/dashboard')
            ->assertRedirect(route('verification.notice', ['locale' => 'ar']));
    }

    public function test_user_can_verify_email_via_signed_link(): void
    {
        $user = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        $user->forceFill(['email_verified_at' => null])->save();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['locale' => 'ar', 'id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user, 'web')
            ->get($url)
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verify_email_page_can_resend_link(): void
    {
        Notification::fake();

        $user = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        $user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($user, 'web');

        Livewire::test('auth.verify-email')
            ->call('resend');

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CropTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_accounts_default_to_active(): void
    {
        $user = User::create([
            'name' => 'Active User',
            'email' => 'active@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_active_user_can_access_web_routes(): void
    {
        $user = User::create([
            'name' => 'Active Web User',
            'email' => 'active-web@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);

        $this->assertTrue($user->fresh()->is_active);
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/fields');
    }

    public function test_inactive_account_cannot_login_and_existing_mobile_token_is_rejected_and_revoked(): void
    {
        $user = User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);

        $plainToken = $user->createToken('mobile-test', ['schedules:read'])->plainTextToken;
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/login', [
            'email' => 'inactive@example.test',
            'password' => 'a-strong-password',
        ])->assertUnauthorized();

        $this->withToken($plainToken)
            ->getJson('/api/v1/schedules')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated. Contact your system administrator.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'mobile-test',
        ]);
    }

    public function test_sanctum_mobile_tokens_expire_after_configured_lifetime(): void
    {
        $this->assertSame(720, (int) config('sanctum.expiration'));

        CropTemplate::create([
            'id' => 'rice-security-test',
            'name' => 'Rice security test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        $user = User::create([
            'name' => 'Token User',
            'email' => 'token@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);

        $token = $user->createToken('mobile-test', ['schedules:read']);
        $token->accessToken->forceFill([
            'created_at' => now()->subMinutes(721),
        ])->save();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/schedules')
            ->assertUnauthorized();
    }

    public function test_inactive_user_is_not_given_a_mobile_token(): void
    {
        User::create([
            'name' => 'Disabled User',
            'email' => 'disabled@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'disabled@example.test',
            'password' => 'a-strong-password',
        ])->assertUnauthorized();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'name' => 'mobile-app',
        ]);
    }
}

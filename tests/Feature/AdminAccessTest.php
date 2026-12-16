<?php

namespace Tests\Feature;

use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_super_admin_can_be_created_only_when_no_users_exist(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('Set up Super Admin');

        $this->post('/setup', [
            'name' => 'First Admin',
            'email' => 'first-admin@example.test',
            'password' => 'CorrectHorse!Battery9',
            'password_confirmation' => 'CorrectHorse!Battery9',
        ])->assertRedirect('/admin');

        $user = User::query()->where('email', 'first-admin@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->role);
        $this->assertTrue(Hash::check('CorrectHorse!Battery9', $user->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.bootstrap_created', 'subject_id' => (string) $user->id]);

        $this->get('/setup')->assertNotFound();
    }

    public function test_job_order_users_can_manage_only_their_assigned_field_setups(): void
    {
        $user = User::create([
            'name' => 'Field Worker',
            'email' => 'standard@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $otherUser = User::create([
            'name' => 'Other Field Worker',
            'email' => 'other@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $template = CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        $ownField = $this->createField($user, $template, 'My field');
        $privateField = $this->createField($otherUser, $template, 'Private field');

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/admin/fields');

        $this->get('/admin/fields')
            ->assertOk()
            ->assertSee('My field')
            ->assertDontSee('Private field');

        $this->get('/admin/fields/summary?season=Dry&season_year=2027')
            ->assertOk()
            ->assertSee('My field')
            ->assertDontSee('Private field');

        $this->get("/admin/fields/{$ownField->id}")->assertOk();
        $this->get("/admin/fields/{$privateField->id}")->assertForbidden();
        $this->post('/admin/fields', $this->fieldPayload($template))->assertForbidden();
        $this->get("/admin/fields/{$ownField->id}/edit")->assertForbidden();
        $this->put("/admin/fields/{$ownField->id}", $this->fieldPayload($template))->assertForbidden();
        $this->post("/admin/fields/{$ownField->id}/activities/0", ['done' => 1, 'notes' => 'Completed field inspection.'])
            ->assertRedirect("/admin/fields/{$ownField->id}");
        $this->assertDatabaseHas('field_setups', ['id' => $ownField->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'field.activity_status_changed', 'subject_id' => $ownField->id]);
        $this->get('/admin/schedules')->assertOk();
        $this->get('/admin/fields/research-report')->assertForbidden();
        $this->get('/admin/fields/activity-history')->assertForbidden();
        $this->get('/admin/users/performance')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
        $this->get('/admin/database')->assertForbidden();

        $this->delete("/admin/fields/{$ownField->id}")->assertForbidden();
    }

    public function test_super_admin_can_create_a_permanent_account_with_a_strong_hashed_password(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $payload = [
            'name' => 'New Permanent User',
            'email' => 'new-user@example.test',
            'role' => User::ROLE_PERMANENT,
            'password' => 'weak-password',
            'password_confirmation' => 'weak-password',
        ];

        $this->actingAs($admin)
            ->post('/admin/users', $payload)
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'new-user@example.test']);

        $payload['password'] = 'CorrectHorse!Battery9';
        $payload['password_confirmation'] = 'CorrectHorse!Battery9';
        $this->post('/admin/users', $payload)->assertRedirect('/admin/users');

        $user = User::query()->where('email', 'new-user@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_PERMANENT, $user->role);
        $this->assertTrue(Hash::check('CorrectHorse!Battery9', $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_permanent_accounts_can_sign_in_to_the_web_but_not_the_mobile_api(): void
    {
        $user = User::create([
            'name' => 'Permanent User',
            'email' => 'standard@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_PERMANENT,
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'a-strong-password'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'a-strong-password',
        ])->assertOk()->assertJsonPath('user.role', User::ROLE_PERMANENT);
    }

    public function test_admin_can_update_a_user_without_replacing_the_existing_password(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $managedUser = User::create([
            'name' => 'Permanent User',
            'email' => 'standard@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_PERMANENT,
        ]);

        $this->actingAs($admin)
            ->put("/admin/users/{$managedUser->id}", [
                'name' => 'Updated Standard User',
                'email' => 'updated@example.test',
                'role' => User::ROLE_PERMANENT,
            ])
            ->assertRedirect('/admin/users');

        $managedUser->refresh();
        $this->assertSame('Updated Standard User', $managedUser->name);
        $this->assertTrue(Hash::check('another-strong-password', $managedUser->password));
    }

    public function test_database_rejects_a_role_outside_the_supported_role_set(): void
    {
        $this->expectException(QueryException::class);

        User::create([
            'name' => 'Invalid Role',
            'email' => 'invalid-role@example.test',
            'password' => 'a-strong-password',
            'role' => 'super-admin',
        ]);
    }

    private function createField(User $user, CropTemplate $template, string $name): FieldSetup
    {
        return FieldSetup::create([
            'id' => str($name)->slug()->toString(),
            'user_id' => $user->id,
            'field_worker_id' => $user->id,
            'field_name' => $name,
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-03', 'notes' => '']],
            'activity_status' => [],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function fieldPayload(CropTemplate $template): array
    {
        return [
            'field_name' => 'Attempted update',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
        ];
    }
}

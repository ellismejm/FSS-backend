<?php

namespace Tests\Feature;

use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_login_returns_a_token_that_can_read_schedules(): void
    {
        CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        User::create([
            'name' => 'Mobile User',
            'email' => 'mobile@example.test',
            'password' => 'a-strong-password',
            'role' => 'job_order',
        ]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'mobile@example.test',
            'password' => 'a-strong-password',
        ])->assertOk()->assertJsonPath('user.role', 'job_order');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.api_login.succeeded',
            'subject_id' => (string) User::query()->where('email', 'mobile@example.test')->value('id'),
        ]);

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.0.id', 'rice-test')
            ->assertJsonPath('data.0.schedule.0.das', 0);
    }

    public function test_all_five_account_roles_can_sign_in_to_the_mobile_api(): void
    {
        foreach (User::ROLES as $index => $role) {
            $email = "mobile-{$role}@example.test";
            User::create([
                'name' => "Mobile {$role}",
                'email' => $email,
                'password' => 'a-strong-password',
                'role' => $role,
            ]);

            $response = $this->postJson('/api/v1/login', [
                'email' => $email,
                'password' => 'a-strong-password',
            ])->assertOk()->assertJsonPath('user.role', $role);

            $this->assertNotEmpty($response->json('token'));
        }
    }

    public function test_mobile_user_can_create_update_and_delete_owned_field_setups(): void
    {
        $user = User::create([
            'name' => 'Mobile User',
            'email' => 'mobile@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_PERMANENT,
        ]);
        CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        $this->withToken($user->createToken('test', ['fields:read', 'fields:write'])->plainTextToken);
        $field = [
            'id' => 'field-client-id',
            'fieldName' => 'North Field',
            'researcherName' => 'Researcher One',
            'block' => 'III',
            'plot' => '13a',
            'cropEstablishment' => 'Direct seeding',
            'cropId' => 'rice-test',
            'area' => '1.25',
            'sowingDate' => '2026-12-03T00:00:00.000Z',
            'projectCode' => 'TEST-01',
            'activityStatus' => ['0' => ['done' => true, 'remarks' => 'Complete', 'completedAt' => '2026-12-04']],
        ];

        $this->postJson('/api/v1/fields', $field)
            ->assertCreated()
            ->assertJsonPath('data.id', 'field-client-id')
            ->assertJsonPath('data.fieldName', 'North Field')
            ->assertJsonPath('data.researcherName', 'Researcher One')
            ->assertJsonPath('data.study', 'Rice test')
            ->assertJsonPath('data.season', 'Dry')
            ->assertJsonPath('data.seasonYear', 2027)
            ->assertJsonPath('data.activitySchedule.0.scheduled_date', '2026-12-03')
            ->assertJsonPath('data.activityStatus.0.completedAt', '2026-12-04');
        $savedField = FieldSetup::query()->findOrFail('field-client-id');
        $savedField->update([
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-04', 'notes' => 'Field-specific adjustment'],
            ],
        ]);

        $this->putJson('/api/v1/fields/field-client-id', [
            ...$field,
            'fieldName' => 'Updated Field',
            'sowingDate' => '2026-12-05',
            'activityStatus' => ['0' => ['done' => true, 'completedAt' => '2026-12-05']],
        ])->assertOk()
            ->assertJsonPath('data.fieldName', 'Updated Field')
            ->assertJsonPath('data.researcherName', 'Researcher One')
            ->assertJsonPath('data.activitySchedule.0.scheduled_date', '2026-12-06')
            ->assertJsonPath('data.activitySchedule.0.notes', 'Field-specific adjustment')
            ->assertJsonPath('data.activityStatus.0.completedAt', '2026-12-05');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'field.activity_status_changed',
            'subject_id' => 'field-client-id',
            'user_id' => $user->id,
        ]);
        $apiActivityLog = \App\Models\AuditLog::query()
            ->where('action', 'field.activity_status_changed')
            ->where('subject_id', 'field-client-id')
            ->firstOrFail();
        $this->assertSame('mobile_api', $apiActivityLog->metadata['source']);
        $this->assertSame('Sowing', $apiActivityLog->metadata['activity']);
        $this->getJson('/api/v1/fields/field-client-id')->assertOk()->assertJsonPath('data.id', 'field-client-id');
        $this->deleteJson('/api/v1/fields/field-client-id')->assertNoContent();

        $this->assertDatabaseMissing('field_setups', ['id' => 'field-client-id']);
        foreach (['field.created', 'field.updated', 'field.deleted'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'action' => $action,
                'subject_id' => 'field-client-id',
                'user_id' => $user->id,
            ]);
        }
    }

    public function test_job_order_mobile_token_can_only_update_activity_status_and_notes_on_assigned_fields(): void
    {
        $worker = User::create(['name' => 'Assigned JO', 'email' => 'assigned-jo@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_JOB_ORDER]);
        $other = User::create(['name' => 'Other JO', 'email' => 'other-jo@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_JOB_ORDER]);
        $template = CropTemplate::create(['id' => 'jo-access-template', 'name' => 'JO access', 'schedule' => [['das' => 0, 'activity' => 'Sowing']]]);
        $field = FieldSetup::create([
            'id' => 'jo-assigned-field', 'user_id' => $other->id, 'field_worker_id' => $worker->id,
            'field_name' => 'Assigned Field', 'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id, 'sowing_date' => '2026-12-03',
            'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-03', 'notes' => '']],
            'activity_status' => ['0' => ['done' => false, 'completed_at' => null]],
        ]);
        $token = $worker->createToken('job-order-test', ['fields:read', 'schedules:read', 'fields:activity'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/fields')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->getJson('/api/v1/personnel')->assertForbidden();
        $this->withToken($token)->patchJson('/api/v1/fields/'.$field->id.'/activities/0', [
            'done' => true, 'notes' => 'Checked in the field.',
        ])->assertOk()
            ->assertJsonPath('data.activityStatus.0.done', true)
            ->assertJsonPath('data.activitySchedule.0.notes', 'Checked in the field.');
        $this->withToken($token)->putJson('/api/v1/fields/'.$field->id, [])->assertForbidden();
        $this->withToken($token)->deleteJson('/api/v1/fields/'.$field->id)->assertForbidden();
        $this->withToken($token)->patchJson('/api/v1/fields/'.$field->id.'/activities/0', ['done' => false, 'notes' => ''])->assertOk();
        $this->withToken($token)->patchJson('/api/v1/fields/'.$field->id.'/activities/1', ['done' => true, 'notes' => 'No such activity'])->assertNotFound();
    }

    public function test_mobile_users_cannot_read_other_users_fields(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'a-strong-password',
            'role' => 'job_order',
        ]);
        $other = User::create([
            'name' => 'Other',
            'email' => 'other@example.test',
            'password' => 'a-strong-password',
            'role' => 'job_order',
        ]);
        $template = CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        $field = FieldSetup::create([
            'id' => 'private-field',
            'user_id' => $owner->id,
            'field_worker_id' => $owner->id,
            'field_name' => 'Private field',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
            'activity_status' => [],
        ]);

        $this->withToken($other->createToken('test', ['fields:read'])->plainTextToken)
            ->getJson("/api/v1/fields/{$field->id}")
            ->assertNotFound();
    }

    public function test_api_requires_authentication_and_logout_revokes_the_current_token(): void
    {
        $this->getJson('/api/v1/schedules')->assertUnauthorized();
        $this->getJson('/api/v1/fields')->assertUnauthorized();
        $this->postJson('/api/v1/fields', [])->assertUnauthorized();
        $this->putJson('/api/v1/fields/missing', [])->assertUnauthorized();
        $this->deleteJson('/api/v1/fields/missing')->assertUnauthorized();
        $this->postJson('/api/v1/logout')->assertUnauthorized();

        $user = User::create([
            'name' => 'Logout User',
            'email' => 'logout@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $token = $user->createToken('logout-test', ['fields:read', 'fields:write'])->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/fields')->assertUnauthorized();
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'logout-test',
        ]);
    }

    public function test_mobile_write_abilities_follow_the_account_role(): void
    {
        foreach (User::ROLES as $role) {
            $user = User::create([
                'name' => "Ability {$role}",
                'email' => "ability-{$role}@example.test",
                'password' => 'a-strong-password',
                'role' => $role,
            ]);

            $login = $this->postJson('/api/v1/login', [
                'email' => $user->email,
                'password' => 'a-strong-password',
            ])->assertOk();

            $abilities = $user->tokens()->latest('id')->firstOrFail()->abilities;
            $this->assertContains('fields:read', $abilities);
            $this->assertContains('schedules:read', $abilities);
            $expectedGeneralWrite = in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_PERMANENT, User::ROLE_COS], true);
            $this->assertSame($expectedGeneralWrite, in_array('fields:write', $abilities, true), "Unexpected fields:write permission for {$role}.");
            $expectedActivityWrite = in_array($role, [User::ROLE_DIVISION_HEAD, User::ROLE_PERMANENT, User::ROLE_COS, User::ROLE_JOB_ORDER], true);
            $this->assertSame($expectedActivityWrite, in_array('fields:activity', $abilities, true), "Unexpected fields:activity permission for {$role}.");
        }
    }
}

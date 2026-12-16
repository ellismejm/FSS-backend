<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FieldSetup;
use App\Models\CropTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldActivityHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_filter_activity_history_by_field_actor_source_and_change_type(): void
    {
        $admin = User::create([
            'name' => 'History Admin',
            'email' => 'history-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $worker = User::create([
            'name' => 'History Worker',
            'email' => 'history-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        CropTemplate::create([
            'id' => 'history-template',
            'name' => 'History Template',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        $field = FieldSetup::create([
            'id' => 'history-field-one',
            'user_id' => $admin->id,
            'field_worker_id' => $worker->id,
            'field_name' => 'North Research Field',
            'crop_id' => 'history-template',
            'crop_template_version' => 1,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => '2027-01-10',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-01-10']],
            'activity_status' => [],
        ]);
        AuditLog::create([
            'user_id' => $worker->id,
            'actor_name' => $worker->name,
            'actor_email' => $worker->email,
            'action' => 'field.activity_status_changed',
            'subject_type' => 'field_setup',
            'subject_id' => $field->id,
            'description' => 'Updated completion details for Sowing (DAS 0).',
            'metadata' => [
                'source' => 'mobile_api',
                'field_name' => $field->field_name,
                'das' => '0',
                'activity' => 'Sowing',
                'changed_fields' => ['done', 'completed_at'],
                'before' => ['done' => false, 'completed_at' => null],
                'after' => ['done' => true, 'completed_at' => '2027-01-10'],
            ],
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/fields/activity-history?season=Dry&season_year=2027&source=mobile_api&change=completed_at&actor='.$worker->id.'&field='.$field->id)
            ->assertOk()
            ->assertSee('Activity Change History')
            ->assertSee('North Research Field')
            ->assertSee('Sowing')
            ->assertSee('History Worker')
            ->assertSee('Mobile app')
            ->assertSee('TOTAL CHANGES');

        $export = $this->get('/admin/fields/activity-history/export?season=Dry&season_year=2027&source=mobile_api&change=completed_at&actor='.$worker->id.'&field='.$field->id);
        $export->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $xlsxBytes = $export->streamedContent();
        $this->assertSame('PK', substr($xlsxBytes, 0, 2), 'Export must be a valid XLSX ZIP container.');
        $this->assertStringContainsString('xl/worksheets/sheet1.xml', $xlsxBytes);
    }

    public function test_field_worker_only_sees_history_for_assigned_fields(): void
    {
        $worker = User::create([
            'name' => 'Assigned Worker',
            'email' => 'assigned-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $otherWorker = User::create([
            'name' => 'Other Worker',
            'email' => 'other-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        CropTemplate::create([
            'id' => 'history-template',
            'name' => 'History Template',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        foreach ([
            ['id' => 'history-own-field', 'worker' => $worker, 'name' => 'My Assigned Field'],
            ['id' => 'history-private-field', 'worker' => $otherWorker, 'name' => 'Private Other Field'],
        ] as $row) {
            FieldSetup::create([
                'id' => $row['id'],
                'user_id' => $row['worker']->id,
                'field_worker_id' => $row['worker']->id,
                'field_name' => $row['name'],
                'crop_id' => 'history-template',
                'crop_template_version' => 1,
                'crop_establishment' => 'Direct seeding',
                'sowing_date' => '2027-01-10',
                'season' => 'Dry',
                'season_year' => 2027,
                'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-01-10']],
                'activity_status' => [],
            ]);
            AuditLog::create([
                'user_id' => $row['worker']->id,
                'actor_name' => $row['worker']->name,
                'actor_email' => $row['worker']->email,
                'action' => 'field.activity_status_changed',
                'subject_type' => 'field_setup',
                'subject_id' => $row['id'],
                'description' => 'Updated completion details for Sowing.',
                'metadata' => ['source' => 'web', 'field_name' => $row['name'], 'das' => '0', 'activity' => 'Sowing', 'changed_fields' => ['done'], 'before' => ['done' => false], 'after' => ['done' => true]],
                'created_at' => now(),
            ]);
        }

        $this->actingAs($worker)
            ->get('/admin/fields/activity-history')
            ->assertForbidden();
        $this->get('/admin/fields/activity-history/export')->assertForbidden();
    }

    public function test_history_rejects_invalid_date_ranges(): void
    {
        $admin = User::create([
            'name' => 'Date Filter Admin',
            'email' => 'date-filter-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/fields/activity-history?date_from=2027-02-10&date_to=2027-02-01')
            ->assertSessionHasErrors('date_to');
    }
}

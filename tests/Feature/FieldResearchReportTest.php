<?php

namespace Tests\Feature;

use App\Models\CropTemplate;
use App\Models\CropTemplateVersion;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldResearchReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_compares_field_snapshots_by_template_version(): void
    {
        $admin = User::create([
            'name' => 'Research Admin',
            'email' => 'research-report@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $template = CropTemplate::create([
            'id' => 'report-rice-template',
            'name' => 'Rice Operations',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
            'current_version' => 1,
        ]);
        $template->update(['current_version' => 2]);
        CropTemplateVersion::create([
            'template_id' => $template->id,
            'version' => 2,
            'name' => 'Rice Operations',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
            'change_summary' => 'Updated field guidance.',
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        FieldSetup::create([
            'id' => 'report-field-v1',
            'user_id' => $admin->id,
            'field_name' => 'Field Version One',
            'crop_id' => $template->id,
            'crop_template_version' => 1,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => '2027-01-10',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-01-10', 'notes' => 'First field'],
            ],
            'activity_status' => ['0' => ['done' => true, 'completed_at' => '2027-01-13']],
        ]);
        FieldSetup::create([
            'id' => 'report-field-v2',
            'user_id' => $admin->id,
            'field_name' => 'Field Version Two',
            'crop_id' => $template->id,
            'crop_template_version' => 2,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => '2027-02-10',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-02-12', 'notes' => 'Adjusted field date'],
            ],
            'activity_status' => ['0' => ['done' => true, 'completed_at' => '2027-02-12']],
        ]);

        $this->actingAs($admin)
            ->get('/admin/fields/research-report?season=Dry&season_year=2027')
            ->assertOk()
            ->assertSee('Field Research Report')
            ->assertSee('Rice Operations')
            ->assertSee('Field Version One')
            ->assertSee('Field Version Two')
            ->assertSee('Updated field guidance.')
            ->assertSee('100%')
            ->assertSee('50%')
            ->assertSee('10 Jan 2027')
            ->assertSee('12 Feb 2027')
            ->assertSee('Completed late')
            ->assertSee('Completed on time')
            ->assertSee('3 days')
            ->assertSee('Older completed records without an actual completion date');
    }

    public function test_report_can_include_all_seasons_and_restricts_field_workers_to_assigned_fields(): void
    {
        $worker = User::create([
            'name' => 'Field Worker',
            'email' => 'report-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $otherWorker = User::create([
            'name' => 'Other Worker',
            'email' => 'other-report-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $template = CropTemplate::create([
            'id' => 'report-access-template',
            'name' => 'Access Test Template',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        foreach ([
            ['id' => 'report-owned-field', 'name' => 'Owned Research Field', 'worker' => $worker->id, 'season' => 'Dry', 'year' => 2027],
            ['id' => 'report-other-field', 'name' => 'Private Research Field', 'worker' => $otherWorker->id, 'season' => 'Wet', 'year' => 2026],
        ] as $record) {
            FieldSetup::create([
                'id' => $record['id'],
                'user_id' => $record['worker'],
                'field_worker_id' => $record['worker'],
                'field_name' => $record['name'],
                'crop_id' => $template->id,
                'crop_template_version' => 1,
                'crop_establishment' => 'Direct seeding',
                'sowing_date' => '2027-01-10',
                'season' => $record['season'],
                'season_year' => $record['year'],
                'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-01-10']],
                'activity_status' => [],
            ]);
        }

        $this->actingAs($worker)
            ->get('/admin/fields/research-report?season=all')
            ->assertForbidden();
        $this->actingAs($worker)
            ->get('/admin/fields/activity-history')
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CropTemplate;
use App\Models\Division;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_templates_and_mobile_api_receives_the_change(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => 'super_admin',
        ]);
        CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        $this->get('/login')->assertOk()->assertSee('Sign in securely')->assertSee('Public self-registration is disabled');
        $this->post('/login', ['email' => $admin->email, 'password' => 'a-strong-password'])
            ->assertRedirect('/admin');
        $this->get('/admin/schedules')->assertOk()->assertSee('Rice test');
        $this->get('/admin/schedules/rice-test/edit')
            ->assertOk()
            ->assertSee('Days after sowing')
            ->assertSee('Activity description')
            ->assertDontSee('Schedule JSON');
        $this->put('/admin/schedules/rice-test', [
            'name' => 'Rice test updated',
            'crop_establishment' => 'transplanted',
            'schedule' => [['das' => 0, 'activity' => 'Updated sowing']],
        ])->assertRedirect('/admin/schedules');

        $mobile = User::create([
            'name' => 'Mobile',
            'email' => 'mobile@example.test',
            'password' => 'another-strong-password',
            'role' => 'job_order',
        ]);
        $login = $this->postJson('/api/v1/login', [
            'email' => $mobile->email,
            'password' => 'another-strong-password',
        ])->assertOk();

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Rice test updated')
            ->assertJsonPath('data.0.crop_establishment', 'transplanted')
            ->assertJsonPath('data.0.schedule.0.activity', 'Updated sowing');
    }

    public function test_schedule_template_edits_create_immutable_versions_and_can_restore_history(): void
    {
        $admin = User::create([
            'name' => 'Version Admin',
            'email' => 'version-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $template = CropTemplate::create([
            'id' => 'versioned-rice-template',
            'name' => 'Rice schedule',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        $this->actingAs($admin)->put('/admin/schedules/'.$template->id, [
            'name' => 'Rice schedule revised',
            'crop_establishment' => 'transplanted',
            'schedule' => [
                ['das' => 0, 'activity' => 'Transplanting'],
                ['das' => 20, 'activity' => 'Topdress'],
            ],
            'change_summary' => 'Adjusted operations for transplanted fields.',
        ])->assertRedirect('/admin/schedules');

        $this->assertDatabaseHas('crop_template_versions', [
            'template_id' => $template->id,
            'version' => 2,
            'name' => 'Rice schedule revised',
            'change_summary' => 'Adjusted operations for transplanted fields.',
        ]);
        $this->assertSame(2, $template->fresh()->current_version);
        $this->assertSame('Sowing', $template->fresh()->revisions()->where('version', 1)->firstOrFail()->schedule[0]['activity']);

        $this->post('/admin/schedules/'.$template->id.'/revisions/1/restore')
            ->assertRedirect('/admin/schedules/'.$template->id.'/edit');

        $this->assertSame(3, $template->fresh()->current_version);
        $this->assertSame('Sowing', $template->fresh()->schedule[0]['activity']);
        $this->assertDatabaseHas('crop_template_versions', [
            'template_id' => $template->id,
            'version' => 3,
            'change_summary' => 'Restored from version 1.',
        ]);
    }

    public function test_editing_a_template_does_not_change_existing_field_activity_snapshots(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'template-snapshot-admin@example.test',
            'password' => 'a-strong-password',
            'role' => 'super_admin',
        ]);
        $template = CropTemplate::create([
            'id' => 'snapshot-template',
            'name' => 'Original schedule',
            'crop_establishment' => 'direct_seeded',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 15, 'activity' => 'First fertilizer'],
            ],
        ]);
        $field = FieldSetup::create([
            'id' => (string) Str::uuid(),
            'user_id' => $admin->id,
            'field_name' => 'Snapshot protection field',
            'crop_id' => $template->id,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => '2027-01-10',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-01-10', 'notes' => 'Seedbed ready'],
                ['das' => 15, 'activity' => 'First fertilizer', 'scheduled_date' => '2027-01-25', 'notes' => 'Use field-specific rate'],
            ],
            'activity_status' => ['0' => ['done' => true, 'remarks' => 'Completed']],
        ]);

        $this->actingAs($admin)->put('/admin/schedules/'.$template->id, [
            'name' => 'Revised schedule',
            'crop_establishment' => 'transplanted',
            'schedule' => [
                ['das' => 0, 'activity' => 'Transplanting'],
                ['das' => 20, 'activity' => 'New fertilizer timing'],
            ],
        ])->assertRedirect('/admin/schedules');

        $this->assertSame('Revised schedule', $template->fresh()->name);
        $this->assertSame('Transplanting', $template->fresh()->schedule[0]['activity']);
        $this->assertSame('Sowing', $field->fresh()->activity_schedule[0]['activity']);
        $this->assertSame('2027-01-25', $field->fresh()->activity_schedule[1]['scheduled_date']);
        $this->assertSame('Use field-specific rate', $field->fresh()->activity_schedule[1]['notes']);
        $this->assertTrue($field->fresh()->activity_status['0']['done']);
    }

    public function test_admin_created_field_setups_are_visible_to_mobile_accounts(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => 'super_admin',
        ]);
        $template = CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);
        $mobile = User::create([
            'name' => 'Field Worker',
            'email' => 'mobile@example.test',
            'password' => 'another-strong-password',
            'role' => 'job_order',
        ]);

        $this->actingAs($admin)
            ->get('/admin/fields/create')
            ->assertOk()
            ->assertSee('Variety')
            ->assertSee('Seed class')
            ->assertDontSee('Study (field setup)')
            ->assertSee('Schedule template')
            ->assertSee('Field activities')
            ->assertSee('Sowing date')
            ->assertSee('Crop maturity')
            ->assertSee('Field worker')
            ->assertSee('Field supervisor');

        $this->post('/admin/fields', [
            'field_name' => 'Admin field',
            'variety' => 'NSIC Rc 222',
            'block' => 'III',
            'plot' => '13a',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'area' => '2.5',
            'sowing_date' => '2026-12-03',
            'field_worker_id' => $mobile->id,
            'project_code' => 'PROJECT-1',
            'activity_status_json' => '{"0":{"done":true,"remarks":"Finished"}}',
        ])
            ->assertRedirect('/admin/fields');
        $this->assertDatabaseHas('field_setups', [
            'field_name' => 'Admin field',
            'field_worker_id' => $mobile->id,
            'study' => 'Rice test',
        ]);
        $savedField = FieldSetup::query()->where('field_name', 'Admin field')->firstOrFail();
        $this->assertSame([
            ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-03'],
        ], $savedField->activity_schedule);
        $this->assertSame('Direct seeding', $savedField->crop_establishment);
        $this->assertSame('direct_seeded', $template->fresh()->crop_establishment);
        $this->post('/logout')->assertRedirect('/login');

        $login = $this->postJson('/api/v1/login', [
            'email' => $mobile->email,
            'password' => 'another-strong-password',
        ])->assertOk();

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/fields')
            ->assertOk()
            ->assertJsonPath('data.0.fieldName', 'Admin field')
            ->assertJsonPath('data.0.activityStatus.0.done', true);
    }

    public function test_field_activity_dates_notes_and_completion_are_saved_per_field_without_changing_template(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => 'super_admin',
        ]);
        $template = CropTemplate::create([
            'id' => 'rice-activity-test',
            'name' => 'Rice activity test',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 15, 'activity' => 'First fertilizer application'],
            ],
        ]);

        $this->actingAs($admin)->post('/admin/fields', [
            'field_name' => 'North Field',
            'researcher_name' => 'Dr. QA Researcher',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-01',
            'activity_status_json' => '{}',
        ])->assertRedirect('/admin/fields');

        $field = FieldSetup::query()->where('field_name', 'North Field')->firstOrFail();

        $this->put('/admin/fields/'.$field->id, [
            'field_name' => 'North Field',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-01',
            'activity_status_json' => '{"0":{"done":true,"completed_at":"2026-12-02"},"15":{"done":false}}',
            'activity_schedule_json' => json_encode([
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-02', 'notes' => 'Completed in the morning'],
                ['das' => 15, 'activity' => 'First fertilizer application', 'scheduled_date' => '2026-12-20', 'notes' => 'Rain expected; monitor field'],
            ]),
        ])->assertRedirect('/admin/fields');

        $field->refresh();
        $this->assertSame('2026-12-02', $field->activity_schedule[0]['scheduled_date']);
        $this->assertSame('Completed in the morning', $field->activity_schedule[0]['notes']);
        $this->assertTrue($field->activity_status['0']['done']);
        $this->assertSame('2026-12-02', $field->activity_status['0']['completed_at']);
        $this->assertSame('Dr. QA Researcher', $field->researcher_name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'field.activity_status_changed',
            'subject_id' => $field->id,
            'user_id' => $admin->id,
        ]);
        $completionLog = AuditLog::query()
            ->where('action', 'field.activity_status_changed')
            ->where('subject_id', $field->id)
            ->firstOrFail();
        $this->assertSame('Sowing', $completionLog->metadata['activity']);
        $this->assertSame('web', $completionLog->metadata['source']);
        $this->assertSame(false, $completionLog->metadata['before']['done']);
        $this->assertSame(true, $completionLog->metadata['after']['done']);
        $this->assertSame('2026-12-20', $field->activity_schedule[1]['scheduled_date']);
        $this->assertSame('Rain expected; monitor field', $field->activity_schedule[1]['notes']);
        $this->assertSame('Sowing', $template->fresh()->schedule[0]['activity']);
        $this->assertSame(15, $template->fresh()->schedule[1]['das']);

        $this->get('/admin/fields/'.$field->id)
            ->assertOk()
            ->assertSee('Completed in the morning')
            ->assertSee('Dr. QA Researcher')
            ->assertSee('2 December 2026')
            ->assertSee('Done')
            ->assertSee('Activity completion history')
            ->assertSee('Sowing')
            ->assertSee('Web system');
        $this->get('/admin/fields/'.$field->id.'/edit')
            ->assertOk()
            ->assertSee('activity_schedule_json')
            ->assertSee('Add notes...', false);
    }

    public function test_field_setup_summary_shows_totals_progress_and_filters(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => 'super_admin',
        ]);
        $template = CropTemplate::create([
            'id' => 'summary-template',
            'name' => 'Summary rice template',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 15, 'activity' => 'Fertilizer application'],
            ],
        ]);
        FieldSetup::create([
            'id' => 'summary-field-1',
            'user_id' => $admin->id,
            'field_name' => 'North Demo Field',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-01',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-01', 'notes' => ''],
                ['das' => 15, 'activity' => 'Fertilizer application', 'scheduled_date' => '2026-12-16', 'notes' => ''],
            ],
            'activity_status' => ['0' => ['done' => true], '15' => ['done' => false]],
        ]);
        FieldSetup::create([
            'id' => 'summary-field-2',
            'user_id' => $admin->id,
            'field_name' => 'South Demo Field',
            'crop_establishment' => 'Transplanting',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-02',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-02', 'notes' => ''],
            ],
            'activity_status' => ['0' => ['done' => true]],
        ]);

        $this->actingAs($admin)->get('/admin/fields/summary?status=all&month=2026-12')
            ->assertOk()
            ->assertSee('Field activity calendar')
            ->assertSee('North Demo Field')
            ->assertSee('South Demo Field')
            ->assertSee('3')
            ->assertSee('2')
            ->assertSee('1');

        $this->get('/admin/fields/summary?search=North')
            ->assertOk()
            ->assertSee('North Demo Field')
            ->assertDontSee('South Demo Field');
    }

    public function test_field_summary_defaults_to_the_current_rice_season_and_excludes_other_seasons(): void
    {
        Carbon::setTestNow('2026-12-07 10:00:00', 'Asia/Manila');
        try {
            $admin = User::create([
                'name' => 'Admin',
                'email' => 'admin@example.test',
                'password' => 'a-strong-password',
                'role' => 'super_admin',
            ]);
            $template = CropTemplate::create([
                'id' => 'season-template',
                'name' => 'Season template',
                'schedule' => [['das' => 0, 'activity' => 'Sowing']],
            ]);

            FieldSetup::create([
                'id' => 'dry-season-field',
                'user_id' => $admin->id,
                'field_name' => 'Dry Season 2027 Field',
                'crop_establishment' => 'Direct seeding',
                'crop_id' => $template->id,
                'sowing_date' => '2026-12-01',
                'season' => 'Dry',
                'season_year' => 2027,
                'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-01', 'notes' => '']],
                'activity_status' => ['0' => ['done' => false]],
            ]);
            FieldSetup::create([
                'id' => 'wet-season-field',
                'user_id' => $admin->id,
                'field_name' => 'Wet Season 2027 Field',
                'crop_establishment' => 'Direct seeding',
                'crop_id' => $template->id,
                'sowing_date' => '2027-06-01',
                'season' => 'Wet',
                'season_year' => 2027,
                'activity_schedule' => [['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-06-01', 'notes' => '']],
                'activity_status' => ['0' => ['done' => false]],
            ]);

            $this->actingAs($admin)->get('/admin/fields/summary')
                ->assertOk()
                ->assertSee('Dry SEASON 2027')
                ->assertSee('Dry Season 2027 Field')
                ->assertDontSee('Wet Season 2027 Field');

            $this->get('/admin/fields/summary?season=Wet&season_year=2027&month=2027-06&status=all')
                ->assertOk()
                ->assertSee('Wet SEASON 2027')
                ->assertSee('Wet Season 2027 Field')
                ->assertDontSee('Dry Season 2027 Field');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_field_activity_summary_keeps_month_navigation_inside_selected_rice_season_and_renders_mobile_agenda(): void
    {
        Carbon::setTestNow('2026-12-11 09:00:00', 'Asia/Manila');
        try {
            $admin = User::create([
                'name' => 'Calendar QA Admin',
                'email' => 'calendar-qa@example.test',
                'password' => 'a-strong-password',
                'role' => User::ROLE_SUPER_ADMIN,
            ]);
            $template = CropTemplate::create([
                'id' => 'calendar-season-template',
                'name' => 'Calendar Season Template',
                'schedule' => [['das' => 0, 'activity' => 'Sowing']],
            ]);
            FieldSetup::create([
                'id' => 'calendar-season-field',
                'user_id' => $admin->id,
                'field_name' => 'Wet Season Demo Field',
                'crop_id' => $template->id,
                'crop_establishment' => 'Direct seeding',
                'sowing_date' => '2027-05-05',
                'season' => 'Wet',
                'season_year' => 2027,
                'activity_schedule' => [
                    ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2027-05-05', 'notes' => 'Morning sowing'],
                ],
                'activity_status' => ['0' => ['done' => false]],
            ]);

            $this->actingAs($admin)
                ->get('/admin/fields/summary?season=Wet&season_year=2027&month=2027-12&status=all')
                ->assertOk()
                ->assertSee('May 2027')
                ->assertSee('Wet Season Demo Field')
                ->assertSee('calendar-mobile-agenda')
                ->assertSee('agenda-activity')
                ->assertSee('Morning sowing')
                ->assertSee('min="2027-05"', false)
                ->assertSee('max="2027-10"', false)
                ->assertSee('Season start');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_successful_web_and_mobile_logins_update_last_login_tracking(): void
    {
        $user = User::create([
            'name' => 'Login Tracking Staff',
            'email' => 'login-tracking@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_PERMANENT,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'a-strong-password',
        ])->assertRedirect('/admin');

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertSame('web', $user->fresh()->last_login_channel);

        $this->post('/logout')->assertRedirect('/login');
        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'a-strong-password',
        ])->assertOk();

        $this->assertSame('api', $user->fresh()->last_login_channel);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.api_login.succeeded',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_staff_accountability_page_displays_access_and_field_workload(): void
    {
        $admin = User::create([
            'name' => 'Accountability Admin',
            'email' => 'accountability-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $worker = User::create([
            'name' => 'Accountability Worker',
            'email' => 'accountability-worker@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $supervisor = User::create([
            'name' => 'Accountability Supervisor',
            'email' => 'accountability-supervisor@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_PERMANENT,
        ]);
        $template = CropTemplate::create([
            'id' => 'accountability-template',
            'name' => 'Accountability template',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 20, 'activity' => 'Fertilizer application'],
            ],
        ]);
        FieldSetup::create([
            'id' => 'accountability-field',
            'user_id' => $admin->id,
            'field_name' => 'Accountability Demo Field',
            'crop_id' => $template->id,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => now()->subDays(30)->toDateString(),
            'season' => 'Dry',
            'season_year' => now()->year,
            'field_worker_id' => $worker->id,
            'field_supervisor_id' => $supervisor->id,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => now()->subDays(30)->toDateString()],
                ['das' => 20, 'activity' => 'Fertilizer application', 'scheduled_date' => now()->subDays(10)->toDateString()],
            ],
            'activity_status' => ['0' => ['done' => true], '20' => ['done' => false]],
        ]);

        AuditLog::create([
            'user_id' => $worker->id,
            'action' => 'auth.login.succeeded',
            'subject_type' => 'user',
            'subject_id' => (string) $worker->id,
            'description' => 'Successful web sign-in for accountability QA.',
            'metadata' => ['channel' => 'web'],
        ]);

        $this->actingAs($admin)->get(route('admin.users.accountability'))
            ->assertOk()
            ->assertSee('Staff Accountability')
            ->assertSee('Last login')
            ->assertSee('Accountability Worker')
            ->assertSee('Staff workload summary')
            ->assertSee('accountability-mobile-list')
            ->assertSee('accountability-workload-grid')
            ->assertSee('Date and time (Philippine Time)');

        $this->get(route('admin.users.accountability', [
            'user_id' => $worker->id,
            'event' => 'assignment',
            'season' => 'Dry',
            'season_year' => 2027,
        ]))
            ->assertOk()
            ->assertSee('Accountability Worker')
            ->assertSee('name="season" value="Dry"', false)
            ->assertSee('name="season_year" value="2027"', false);

        $this->get(route('admin.users.accountability', [
            'season' => 'Wet',
            'season_year' => 2027,
            'user_id' => $worker->id,
            'event' => 'login',
            'from' => '2027-01-01',
            'to' => '2027-01-31',
        ]))
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee('name="season" value="Wet"', false)
            ->assertSee('name="from"', false);
    }

    public function test_staff_performance_report_filters_season_and_exports_excel(): void
    {
        $admin = User::create([
            'name' => 'Performance Report Admin',
            'email' => 'performance-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $worker = User::create([
            'name' => 'Performance Report Worker',
            'email' => 'performance-worker@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $template = CropTemplate::create([
            'id' => 'performance-report-template',
            'name' => 'Performance report template',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 20, 'activity' => 'Fertilizer application'],
            ],
        ]);
        FieldSetup::create([
            'id' => 'performance-report-field',
            'user_id' => $admin->id,
            'field_name' => 'Performance Report Field',
            'crop_id' => $template->id,
            'crop_establishment' => 'Direct seeding',
            'sowing_date' => now()->subDays(30)->toDateString(),
            'season' => 'Dry',
            'season_year' => now()->year,
            'field_worker_id' => $worker->id,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => now()->subDays(30)->toDateString()],
                ['das' => 20, 'activity' => 'Fertilizer application', 'scheduled_date' => now()->subDays(10)->toDateString()],
            ],
            'activity_status' => [
                '0' => ['done' => true, 'completed_at' => now()->subDays(30)->toDateString()],
                '20' => ['done' => false],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.performance', ['season' => 'Dry', 'season_year' => now()->year]))
            ->assertOk()
            ->assertSee('Staff Performance Report')
            ->assertSee('Performance Report Worker')
            ->assertSee('Performance Report Field')
            ->assertSee('On Time')
            ->assertSee('Overdue');

        $this->get(route('admin.users.performance.export', ['season' => 'Dry', 'season_year' => now()->year]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_staff_performance_report_shows_historical_dry_and_wet_season_trends(): void
    {
        $admin = User::create([
            'name' => 'Trend Report Admin',
            'email' => 'trend-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $worker = User::create([
            'name' => 'Trend Report Worker',
            'email' => 'trend-worker@example.test',
            'password' => 'another-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $template = CropTemplate::create([
            'id' => 'trend-report-template',
            'name' => 'Trend report template',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        foreach ([
            ['id' => 'trend-dry-field', 'name' => 'Trend Dry Field', 'season' => 'Dry', 'year' => 2026, 'date' => '2026-01-10', 'done' => true],
            ['id' => 'trend-wet-field', 'name' => 'Trend Wet Field', 'season' => 'Wet', 'year' => 2026, 'date' => '2026-06-10', 'done' => false],
            ['id' => 'trend-next-dry-field', 'name' => 'Trend Next Dry Field', 'season' => 'Dry', 'year' => 2027, 'date' => '2026-12-10', 'done' => true],
        ] as $data) {
            FieldSetup::create([
                'id' => $data['id'],
                'user_id' => $admin->id,
                'field_name' => $data['name'],
                'crop_id' => $template->id,
                'crop_establishment' => 'Direct seeding',
                'sowing_date' => $data['date'],
                'season' => $data['season'],
                'season_year' => $data['year'],
                'field_worker_id' => $worker->id,
                'activity_schedule' => [
                    ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => $data['date']],
                ],
                'activity_status' => [
                    '0' => $data['done']
                        ? ['done' => true, 'completed_at' => $data['date']]
                        : ['done' => false],
                ],
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.users.performance', [
                'season' => 'Dry',
                'season_year' => 2027,
                'user_id' => $worker->id,
            ]))
            ->assertOk()
            ->assertSee('Historical seasonal performance trends')
            ->assertSee('Dry 2026')
            ->assertSee('Wet 2026')
            ->assertSee('Dry 2027')
            ->assertSee('Selected staff member')
            ->assertSee('percentage points');

        $this->get(route('admin.users.performance.export', ['user_id' => $worker->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_super_admin_can_manage_divisions_assign_staff_and_view_division_performance(): void
    {
        $admin = User::create(['name' => 'Division Admin', 'email' => 'division-admin@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_SUPER_ADMIN]);
        $staff = User::create(['name' => 'Division Staff', 'email' => 'division-staff@example.test', 'password' => 'another-strong-password', 'role' => User::ROLE_PERMANENT]);
        $this->actingAs($admin)->post(route('admin.divisions.store'), ['name' => 'Crop Protection Division', 'code' => 'CPD', 'description' => 'Crop protection research.'])->assertRedirect(route('admin.divisions.index'));
        $division = Division::where('code', 'CPD')->firstOrFail();
        $this->put(route('admin.users.update', $staff), ['name' => $staff->name, 'email' => $staff->email, 'role' => $staff->role, 'division_id' => $division->id])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'division_id' => $division->id]);
        $this->get(route('admin.users.performance', ['division_id' => $division->id]))->assertOk()->assertSee('Performance by division')->assertSee('Crop Protection Division');
        $this->get(route('admin.users.performance.export', ['division_id' => $division->id]))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('admin.divisions.index'))->assertOk()->assertSee('Crop Protection Division');
    }

    public function test_division_directory_filters_by_search_and_status_and_shows_summary_counts(): void
    {
        $admin = User::create(['name' => 'Division Filter Admin', 'email' => 'division-filter-admin@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_SUPER_ADMIN]);
        $active = Division::create(['name' => 'Crop Protection Division', 'code' => 'CPD', 'is_active' => true]);
        Division::create(['name' => 'Rice Genetics Division', 'code' => 'RGD', 'is_active' => true]);
        Division::create(['name' => 'Inactive Research Unit', 'code' => 'IRU', 'is_active' => false]);
        User::create(['name' => 'Assigned CPD Staff', 'email' => 'assigned-cpd@example.test', 'password' => 'another-strong-password', 'role' => User::ROLE_PERMANENT, 'division_id' => $active->id]);

        $this->actingAs($admin)
            ->get(route('admin.divisions.index', ['search' => 'CPD']))
            ->assertOk()
            ->assertSee('Crop Protection Division')
            ->assertDontSee('Rice Genetics Division')
            ->assertSee('Assigned staff')
            ->assertSee('3');

        $this->get(route('admin.divisions.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inactive Research Unit')
            ->assertDontSee('Crop Protection Division</h3>');

        $this->get(route('admin.divisions.index', ['search' => str_repeat('x', 151)]))
            ->assertSessionHasErrors('search');
    }

    public function test_division_with_assigned_users_cannot_be_deleted(): void
    {
        $admin = User::create(['name' => 'Division Delete Admin', 'email' => 'division-delete-admin@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_SUPER_ADMIN]);
        $division = Division::create(['name' => 'Assigned Division', 'code' => 'AD']);
        User::create(['name' => 'Assigned Staff', 'email' => 'assigned-staff@example.test', 'password' => 'another-strong-password', 'role' => User::ROLE_PERMANENT, 'division_id' => $division->id]);
        $this->actingAs($admin)->delete(route('admin.divisions.destroy', $division))->assertSessionHasErrors('division');
        $this->assertDatabaseHas('divisions', ['id' => $division->id]);
    }

    public function test_job_order_accounts_can_open_their_field_worker_dashboard(): void
    {
        $mobile = User::create([
            'name' => 'Mobile',
            'email' => 'mobile@example.test',
            'password' => 'a-strong-password',
            'role' => 'job_order',
        ]);

        $this->actingAs($mobile)->get('/admin')->assertRedirect(route('admin.fields.index'));
    }
}

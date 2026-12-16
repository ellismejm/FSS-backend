<?php

namespace Tests\Feature;

use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTabSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_every_admin_tab_and_primary_screen(): void
    {
        $admin = User::create([
            'name' => 'QA Super Admin',
            'email' => 'qa-admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $worker = User::create([
            'name' => 'QA Field Worker',
            'email' => 'qa-worker@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_JOB_ORDER,
        ]);
        $template = CropTemplate::create([
            'id' => 'qa-rice-template',
            'name' => 'QA Rice Template',
            'schedule' => [
                ['das' => 0, 'activity' => 'Sowing'],
                ['das' => 15, 'activity' => 'First fertilizer application'],
            ],
        ]);
        $field = FieldSetup::create([
            'id' => 'qa-field-001',
            'user_id' => $admin->id,
            'field_worker_id' => $worker->id,
            'field_name' => 'QA North Field',
            'researcher_name' => 'QA Researcher',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
            'season' => 'Dry',
            'season_year' => 2027,
            'activity_schedule' => [
                ['das' => 0, 'activity' => 'Sowing', 'scheduled_date' => '2026-12-03'],
                ['das' => 15, 'activity' => 'First fertilizer application', 'scheduled_date' => '2026-12-18'],
            ],
            'activity_status' => ['0' => ['done' => true, 'completed_at' => '2026-12-03']],
        ]);

        $this->actingAs($admin);

        $urls = [
            '/admin',
            '/admin/fields/summary',
            '/admin/fields',
            '/admin/fields/create',
            '/admin/fields/'.$field->id,
            '/admin/fields/'.$field->id.'/edit',
            '/admin/schedules',
            '/admin/schedules/create',
            '/admin/schedules/'.$template->id.'/edit',
            '/admin/divisions',
            '/admin/users',
            '/admin/users/create',
            '/admin/users/'.$worker->id.'/edit',
            '/admin/users/accountability',
            '/admin/users/performance',
            '/admin/fields/research-report',
            '/admin/fields/activity-history',
            '/admin/audit',
            '/admin/database',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk("Expected {$url} to render successfully for Super Admin.");
        }
    }

    public function test_each_role_observes_its_expected_web_access_boundaries(): void
    {
        $template = CropTemplate::create([
            'id' => 'role-matrix-template',
            'name' => 'Role Matrix Template',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        foreach (User::ROLES as $role) {
            $user = User::create([
                'name' => "Role {$role}",
                'email' => "role-{$role}@example.test",
                'password' => 'a-strong-password',
                'role' => $role,
            ]);
            $this->actingAs($user);

            if ($role === User::ROLE_JOB_ORDER) {
                $this->get('/admin')->assertRedirect('/admin/fields');
                foreach (['/admin/fields/summary', '/admin/fields', '/admin/schedules'] as $url) {
                    $this->get($url)->assertOk("Job Order should have read-only access to {$url}.");
                }
                foreach (['/admin/fields/research-report', '/admin/fields/activity-history', '/admin/fields/activity-history/export', '/admin/fields/create'] as $url) {
                    $this->get($url)->assertForbidden("Job Order must not access {$url}.");
                }
            } else {
                foreach (['/admin', '/admin/fields/summary', '/admin/fields', '/admin/schedules', '/admin/fields/research-report', '/admin/fields/activity-history'] as $url) {
                    $this->get($url)->assertOk("Role {$role} should be able to view {$url}.");
                }
            }

            if (in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_PERMANENT, User::ROLE_COS], true)) {
                $this->get('/admin/fields/create')->assertOk();
            } else {
                $this->get('/admin/fields/create')->assertForbidden();
            }
            if (in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_PERMANENT, User::ROLE_COS], true)) {
                $this->get('/admin/schedules/create')->assertOk();
            } else {
                $this->get('/admin/schedules/create')->assertForbidden();
            }

            if ($role === User::ROLE_SUPER_ADMIN) {
                foreach (['/admin/users', '/admin/divisions', '/admin/audit', '/admin/database'] as $url) {
                    $this->get($url)->assertOk("Super Admin should be able to view {$url}.");
                }
            } else {
                foreach (['/admin/users', '/admin/divisions', '/admin/audit', '/admin/database'] as $url) {
                    $this->get($url)->assertForbidden("Role {$role} must not be able to view {$url}.");
                }
            }

            auth()->logout();
        }
    }
}

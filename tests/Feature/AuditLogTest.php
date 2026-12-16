<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_sign_in_and_sign_out_are_recorded_without_credentials(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'incorrect-password'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $admin->email, 'password' => 'a-strong-password'])
            ->assertRedirect('/admin');
        $this->post('/logout')->assertRedirect('/login');

        $logs = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(
            ['auth.login.failed', 'auth.login.succeeded', 'auth.logout'],
            $logs->pluck('action')->all(),
        );
        $this->assertSame($admin->id, $logs[1]->user_id);
        $this->assertSame('admin@example.test', $logs[1]->actor_email);
        $this->assertStringNotContainsString('incorrect-password', $logs->toJson());
    }

    public function test_field_changes_are_audited_and_audit_log_is_read_only_in_the_admin_ui(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $template = CropTemplate::create([
            'id' => 'rice-test',
            'name' => 'Rice test',
            'schedule' => [['das' => 0, 'activity' => 'Sowing']],
        ]);

        $this->actingAs($admin)
            ->post('/admin/fields', [
                'field_name' => 'North field',
                'crop_establishment' => 'Direct seeding',
                'crop_id' => $template->id,
                'sowing_date' => '2026-12-03',
            ])
            ->assertRedirect('/admin/fields');
        $fieldId = FieldSetup::query()->value('id');

        $this->put("/admin/fields/{$fieldId}", [
            'field_name' => 'North field updated',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
        ])->assertRedirect('/admin/fields');
        $this->delete("/admin/fields/{$fieldId}")->assertRedirect('/admin/fields');

        $this->get('/admin/audit')->assertOk()->assertSee('field.created')->assertSee('field.updated')->assertSee('field.deleted');
        $this->assertDatabaseCount('audit_logs', 3);
    }

    public function test_audit_page_supports_combined_filters_and_readable_event_details(): void
    {
        $admin = User::create(['name' => 'Audit Admin', 'email' => 'audit-admin@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_SUPER_ADMIN]);
        AuditLog::create(['user_id' => $admin->id, 'actor_name' => $admin->name, 'actor_email' => $admin->email, 'action' => 'field.updated', 'subject_type' => 'field_setup', 'subject_id' => 'F-100', 'description' => 'Updated the sowing date.', 'metadata' => ['channel' => 'web', 'before' => ['date' => '2026-12-01']], 'ip_address' => '127.0.0.1', 'created_at' => now()]);
        AuditLog::create(['action' => 'auth.login.failed', 'subject_type' => 'authentication', 'description' => 'Failed web sign-in attempt.', 'metadata' => ['channel' => 'web'], 'created_at' => now()]);

        $this->actingAs($admin)->get('/admin/audit?category=fields&actor=Audit%20Admin&search=F-100')
            ->assertOk()->assertSee('Audit Logs')->assertSee('Updated the sowing date.')
            ->assertSee('field.updated')->assertSee('Event metadata')->assertDontSee('Failed web sign-in attempt.');
    }

    public function test_audit_csv_export_honors_filters_and_sanitizes_formula_values(): void
    {
        $admin = User::create(['name' => '=HYPERLINK("bad")', 'email' => 'formula@example.test', 'password' => 'a-strong-password', 'role' => User::ROLE_SUPER_ADMIN]);
        AuditLog::create(['user_id' => $admin->id, 'actor_name' => $admin->name, 'actor_email' => $admin->email, 'action' => 'user.created', 'subject_type' => 'user', 'subject_id' => '77', 'description' => '+SUM(1,1)', 'metadata' => ['channel' => 'web'], 'created_at' => now()]);
        AuditLog::create(['action' => 'field.created', 'subject_type' => 'field_setup', 'description' => 'A different category.', 'created_at' => now()]);

        $response = $this->actingAs($admin)->get('/admin/audit/export?category=users');
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'+SUM", $content);
        $this->assertStringNotContainsString('A different category.', $content);
    }

    public function test_audit_entries_cannot_be_modified(): void
    {
        $log = $this->createAuditEntry();

        $this->expectException(LogicException::class);
        $log->update(['description' => 'Changed']);
    }

    public function test_audit_entries_cannot_be_deleted(): void
    {
        $log = $this->createAuditEntry();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    private function createAuditEntry(): AuditLog
    {
        return AuditLog::create([
            'action' => 'test.event',
            'subject_type' => 'test',
            'description' => 'Test entry',
            'created_at' => now(),
        ]);
    }
}

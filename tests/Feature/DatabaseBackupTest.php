<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CropTemplate;
use App\Models\DatabaseBackup;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_backup_and_restore_scheduler_records_without_replacing_users_or_audit_history(): void
    {
        Storage::fake('local');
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
        $field = FieldSetup::create([
            'id' => 'field-original',
            'user_id' => $admin->id,
            'field_name' => 'Original field',
            'crop_establishment' => 'Direct seeding',
            'crop_id' => $template->id,
            'sowing_date' => '2026-12-03',
            'activity_status' => [],
        ]);

        $this->actingAs($admin)->get('/admin/database')
            ->assertOk()
            ->assertSee('Database &amp; Backups', false);

        $this->post('/admin/database/backups')
            ->assertRedirect('/admin/database');

        $backup = DatabaseBackup::query()->firstOrFail();
        Storage::disk('local')->assertExists($backup->file_path);
        $this->get("/admin/database/backups/{$backup->id}/download")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->post("/admin/database/backups/{$backup->id}/verify")->assertRedirect('/admin/database');
        $this->assertNotNull($backup->fresh()->verified_at);
        $this->assertGreaterThan(0, $backup->fresh()->file_size_bytes);
        $auditCountAfterBackup = AuditLog::count();

        $template->update(['name' => 'Changed after backup']);
        $field->delete();
        CropTemplate::create([
            'id' => 'new-template',
            'name' => 'New template',
            'schedule' => [['das' => 0, 'activity' => 'New activity']],
        ]);

        $this->post("/admin/database/backups/{$backup->id}/restore")
            ->assertRedirect('/admin/database')
            ->assertSessionHas('status', 'Scheduler data restored from backup.');

        $this->assertDatabaseHas('crop_templates', ['id' => 'rice-test', 'name' => 'Rice test']);
        $this->assertDatabaseMissing('crop_templates', ['id' => 'new-template']);
        $this->assertDatabaseHas('field_setups', ['id' => $field->id, 'field_name' => 'Original field']);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'email' => $admin->email]);
        $this->assertSame($auditCountAfterBackup + 2, AuditLog::count());
        $this->assertSame(2, DatabaseBackup::count());
        $this->assertDatabaseHas('database_backups', ['backup_type' => 'pre_restore']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'database.backup.restored',
            'subject_id' => $backup->id,
        ]);
    }

    public function test_admin_cannot_restore_a_backup_that_fails_its_integrity_check(): void
    {
        Storage::fake('local');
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

        $this->actingAs($admin)->post('/admin/database/backups');
        $backup = DatabaseBackup::query()->firstOrFail();
        Storage::disk('local')->append($backup->file_path, 'tampered');

        $this->post("/admin/database/backups/{$backup->id}/restore")
            ->assertSessionHasErrors('backup');

        $this->assertDatabaseHas('crop_templates', ['id' => $template->id, 'name' => $template->name]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'database.backup.restored']);
    }
}

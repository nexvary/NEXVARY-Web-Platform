<?php

declare(strict_types=1);

namespace Tests\Personal;

use App\Models\User;
use App\Support\BackupAlert;
use App\Support\StorageHealthMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class BackupDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function account(bool $administrator): User
    {
        return User::query()->create(['name' => 'Fixture', 'email' => 'fixture@example.test',
            'password' => 'only-used-in-memory', 'email_verified_at' => now(),
            'is_admin' => $administrator, 'role' => $administrator ? 'owner' : 'viewer']);
    }

    public function test_guest_and_untrusted_users_cannot_read_private_archives(): void
    {
        $this->get('/secure-control/backups')->assertRedirect();
        $this->actingAs($this->account(false))->get('/secure-control/backups')->assertForbidden();
    }

    public function test_owner_access_requires_individual_capabilities_and_reauthentication(): void
    {
        $this->actingAs($this->account(true));
        config(['backup.key_file' => null]);
        $this->get('/secure-control/backups?lang=ar', ['X-Inertia' => 'true'])->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('backup.index', ['lang' => 'ar']));
        $this->get('/secure-control/backups?lang=ar')->assertOk()->assertSee('الخزنة الخاصة غير متاحة');
        $this->get('/secure-control/backups?lang=en')->assertOk()->assertSee('Private vault unavailable');
        $this->post('/secure-control/backups/queue')->assertRedirect();
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/secure-control/backups/download?id=abc')->assertForbidden();
        config(['backup.abilities' => ['view']]);
        foreach (['queue', 'cancel', 'resume-create', 'preview', 'cleanup', 'restore', 'verify', 'pin', 'unpin', 'settings'] as $op) {
            $this->post('/secure-control/backups/'.$op)->assertForbidden();
        }
        config(['backup.abilities' => []]);
        $this->get('/secure-control/backups')->assertForbidden();
    }

    public function test_invalid_paths_and_unconfirmed_deletion_are_rejected(): void
    {
        $this->actingAs($this->account(true))->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/secure-control/backups/cleanup', ['digest' => str_repeat('a', 64)])->assertSessionHasErrors('confirmed');
        $this->post('/secure-control/backups/restore', ['id' => '../mail', 'confirmed' => 1])->assertSessionHasErrors('id');
        $this->post('/secure-control/backups/settings', ['keep' => 1, 'history' => 4, 'hour' => 24, 'early' => 90])->assertSessionHasErrors(['keep', 'history', 'hour', 'early']);
        foreach (['cancel', 'resume-create'] as $action) {
            $this->post('/secure-control/backups/'.$action, ['op' => 'invalid'])->assertSessionHasErrors('op');
        }
        $this->post('/secure-control/backups/unknown')->assertNotFound();
    }

    public function test_thresholds_unavailable_data_and_mail_isolation(): void
    {
        $limits = ['used' => 90, 'account' => 100, 'disk_bytes' => 95, 'disk_limit' => 100];
        $this->assertSame(['inodes-90', 'disk-95'], StorageHealthMonitor::alerts($limits, [70, 80, 90, 95]));
        $this->assertSame([], StorageHealthMonitor::alerts([], [70, 80, 90, 95]));
        Notification::fake();
        config(['backup.alert_email' => 'sink@example.test']);
        BackupAlert::sendOnce('backup-verify-failed');
        Notification::assertNothingSent();
    }
}

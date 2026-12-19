<?php

declare(strict_types=1);

namespace Tests\Personal;

use App\Models\User;
use App\Support\FullBackup;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class BackupWorkflowTest extends TestCase
{
    use DatabaseMigrations;

    public function test_owner_operates_a_disposable_vault_through_authenticated_routes(): void
    {
        $owner = User::query()->create(['name' => 'Fixture', 'email' => 'owner@example.test', 'password' => 'fixture-only',
            'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner']);
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $root = sys_get_temp_dir().'/vault-http-'.bin2hex(random_bytes(10));
        $base = base_path();
        $storage = storage_path();
        $public = public_path();
        mkdir($root.'/site/storage/app', 0700, true);
        mkdir($root.'/site/public', 0700);
        mkdir($root.'/site/vendor', 0700);
        foreach (['.env', 'artisan', 'vendor/autoload.php'] as $file) {
            file_put_contents($root.'/site/'.$file, 'fixture');
        }
        file_put_contents($root.'/site/public/index.php', 'fixture');
        file_put_contents($root.'/key', random_bytes(48));
        chmod($root.'/key', 0600);
        config(['backup.key_file' => $root.'/key', 'backup.public_root' => $root.'/site/public', 'backup.uapi' => null,
            'backup.account.used' => null, 'backup.account.disk_bytes' => null]);
        try {
            $this->app->setBasePath($root.'/site');
            $this->app->useStoragePath($root.'/site/storage');
            $this->app->usePublicPath($root.'/site/public');
            $manager = new FullBackup;
            $send = function (string $op, array $params = []) {
                return $this->post('/secure-control/backups/'.$op, $params)->assertRedirect()->assertSessionHas('backupStatus', $op);
            };
            $send('queue');
            $owner->update(['role' => 'viewer']);
            try {
                $manager->run('tick');
                $this->fail('Revoked operator was allowed to create an archive');
            } catch (\RuntimeException $error) {
                $this->assertSame('Owner permission revoked', $error->getMessage());
            }
            $this->assertSame('Cancelled', $manager->state()['job']['status']);
            $this->assertCount(0, $manager->rows());
            $owner->update(['role' => 'owner']);
            $send('queue');
            $this->get('/secure-control/backups?lang=ar')->assertOk()->assertSee('إلغاء طلب النسخ');
            $send('cancel', ['op' => $manager->state()['job']['op']]);
            $this->assertSame('Cancelled', $manager->state()['job']['status']);
            $send('settings', ['keep' => 3, 'history' => 0, 'daily' => 1]);
            for ($n = 1; $n <= 3; $n++) {
                $send('queue');
                $send('resume-create', ['op' => $manager->state()['job']['op']]);
                $this->assertSame('Scheduled', $manager->state()['job']['status']);
                $this->assertCount($n - 1, $manager->rows());
                $manager->run('tick');
                $this->assertCount($n, $manager->rows());
                $this->assertNotContains('Interrupted', array_column($manager->state()['events'], 'status'));
            }
            $id = array_key_first($manager->rows());
            $send('verify', compact('id'));
            $this->assertSame('Pending', $manager->state()['job']['status']);
            $manager->run('tick');
            $this->assertSame('Completed', $manager->state()['job']['status']);
            $send('pin', compact('id'));
            $this->assertTrue($manager->rows()[$id]['protected']);
            $send('unpin', compact('id'));
            $this->get('/secure-control/backups?lang=en')->assertOk()->assertSee($id);
            $url = URL::temporarySignedRoute('backup.download', now()->addMinutes(5), compact('id'));
            $response = $this->get($url)->assertDownload($id.'.zip');
            $this->assertSame($manager->rows()[$id]['sha256'], hash_file('sha256', $response->baseResponse->getFile()->getPathname()));
            $send('restore', ['id' => $id, 'confirmed' => 1]);
            $this->assertFileDoesNotExist($manager->directory().'/recovery-'.$id.'/db');
            $manager->run('tick');
            $this->assertFileExists($manager->directory().'/recovery-'.$id.'/db');
            $manager->run('close-stage', $id);
            $send('settings', ['keep' => 2, 'history' => 0]);
            $send('preview');
            $preview = session('preview');
            $this->assertSame([$id], $preview['ids']);
            $this->post('/secure-control/backups/cleanup', ['confirmed' => 1, 'digest' => str_repeat('0', 64)])->assertSessionHas('backupStatus', 'failed');
            $this->assertCount(3, $manager->rows());
            $send('cleanup', ['confirmed' => 1, 'digest' => $preview['digest']]);
            $this->assertCount(2, $manager->rows());
            for ($i = 0; $i < 4; $i++) {
                mkdir($manager->directory().'/quarantine-'.$i, 0700);
            }
            $this->get('/secure-control/backups?lang=en')->assertSee('Recovery storage needs inspection');
            $send('queue');
            try {
                $manager->run('tick');
                $this->fail('Unbounded recovery growth');
            } catch (\RuntimeException $error) {
                $this->assertSame('Recovery storage needs inspection', $error->getMessage());
            }
            $this->assertCount(2, $manager->rows());
        } finally {
            $this->app->setBasePath($base);
            $this->app->useStoragePath($storage);
            $this->app->usePublicPath($public);
            File::deleteDirectory($root);
        }
    }
}

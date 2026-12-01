<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\StandaloneModules;
use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_standalone_flags_remain_independent_and_use_owner_settings_instead_of_route_configuration(): void
    {
        $this->withoutVite();
        config([
            'nexvary.edition' => 'mail-center',
            'app.url' => 'https://reader.example.test',
            'mail-center.rich_templates' => true,
            'mail-center.privacy_inspector' => true,
            'mail-center.confidential' => false,
        ]);
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::getRoutes()->refreshNameLookups();
        $userData = ['name' => 'Module fixture', 'password' => 'module-test-only', 'is_admin' => true, 'email_verified_at' => now()];
        $owner = User::query()->create(['role' => 'owner', 'email' => 'module-owner@example.test'] + $userData);
        $otherAdmin = User::query()->create(['role' => 'viewer', 'email' => 'module-viewer@example.test'] + $userData);
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Synthetic module fixture']);
        $index = route('admin.mail-center.modules.index', absolute: false);
        $update = route('admin.mail-center.modules.update', absolute: false);
        $library = route('admin.mail-center.library.index', 'templates', false);
        $privacy = route('admin.mail-center.privacy', $draft, false);
        $reader = 'https://reader.example.test/confidential/read';

        $this->actingAs($otherAdmin)->putJson($update, ['module' => 'confidential', 'enabled' => true])->assertForbidden();
        $this->actingAs($owner)->get($index)->assertInertia(fn (Assert $page) => $page
            ->where('modules.rich_templates', true)
            ->where('modules.privacy_inspector', true)
            ->where('modules.confidential', false));
        $this->putJson($update, ['module' => 'unrecognized', 'enabled' => true])->assertUnprocessable();

        for ($mask = 0; $mask < 8; $mask++) {
            $flags = [];
            foreach (StandaloneModules::NAMES as $bit => $name) {
                $enabled = (bool) ($mask & (1 << $bit));
                $this->put($update, ['module' => $name, 'enabled' => $enabled])->assertRedirect();
                $flags[$name] = $enabled;
            }
            $this->get($index)->assertInertia(fn (Assert $page) => $page->where('modules', $flags));
            $this->get($library)->assertInertia(fn (Assert $page) => $page->where('richTemplates', $flags['rich_templates']));
            $this->get($privacy)->assertInertia(fn (Assert $page) => $flags['privacy_inspector']
                ? $page->whereType('pngCopyToken', 'string')
                : $page->where('pngCopyToken', null));
            $this->get($reader)->assertStatus($flags['confidential'] ? 200 : 404);
        }
        $this->assertSame(3, DB::table('site_settings')->where('key', 'like', 'mail_center.module.%')->count());
        $this->assertDatabaseHas('security_audit_events', ['event' => 'mail.module.updated']);

        config(['nexvary.edition' => 'website']);
        $this->get($index)->assertNotFound();
        $this->putJson($update, ['module' => 'confidential', 'enabled' => false])->assertNotFound();
        $this->get($reader)->assertNotFound();
        $this->get($library)->assertInertia(fn (Assert $page) => $page->where('richTemplates', false));
    }
}

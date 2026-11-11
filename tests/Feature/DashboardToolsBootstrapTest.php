<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\CorporateToolsBootstrap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class DashboardToolsBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_page_reports_pending_module_after_code_only_upgrade(): void
    {
        $this->withoutVite();
        config(['white-label.enabled' => false]);
        foreach (array_reverse(CorporateToolsBootstrap::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'temporary-test-password', 'role' => 'owner', 'is_admin' => true, 'email_verified_at' => now()]);
        $this->actingAs($owner)->get('/secure-control/updates')->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/updates')->where('status.tools_schema_state', 'pending'));
    }

    public function test_initialization_requires_owner_and_password_confirmation(): void
    {
        $this->post('/secure-control/updates/initialize-tools')->assertRedirect('/secure-access/login');
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'temporary-test-password', 'role' => 'owner', 'is_admin' => true, 'email_verified_at' => now()]);
        $this->actingAs($owner)->post('/secure-control/updates/initialize-tools')->assertRedirect();
        $this->assertDatabaseCount('white_label_seo_audits', 0);
        $owner->update(['role' => 'admin']);
        $this->withSession(['auth.password_confirmed_at' => time()])->post('/secure-control/updates/initialize-tools')->assertForbidden();
    }

    public function test_partial_schema_is_never_automatically_reinitialized(): void
    {
        config(['white-label.enabled' => false]);
        Schema::drop('white_label_scheduled_runs');
        $this->assertSame('partial', app(CorporateToolsBootstrap::class)->state());
        $this->expectExceptionMessage('clean corporate module schema');
        app(CorporateToolsBootstrap::class)->initialize();
    }
}

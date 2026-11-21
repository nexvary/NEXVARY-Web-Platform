<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BusinessOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BusinessLaunchRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Public pages are accessible without authentication ────────────────────

    public function test_business_launch_index_returns_200(): void
    {
        $this->get(route('business.index'))->assertOk();
    }

    public function test_pricing_page_returns_200(): void
    {
        $this->get(route('business.pricing'))->assertOk();
    }

    public function test_company_formation_page_returns_200(): void
    {
        $this->get(route('business.service.company-formation'))->assertOk();
    }

    public function test_ein_assistance_page_returns_200(): void
    {
        $this->get(route('business.service.ein-assistance'))->assertOk();
    }

    public function test_domain_hosting_page_returns_200(): void
    {
        $this->get(route('business.service.domain-hosting'))->assertOk();
    }

    public function test_website_setup_page_returns_200(): void
    {
        $this->get(route('business.service.website-setup'))->assertOk();
    }

    public function test_application_form_returns_200(): void
    {
        $this->get(route('business.apply'))->assertOk();
    }

    public function test_order_status_page_returns_200(): void
    {
        $this->get(route('business.order.status'))->assertOk();
    }

    // ── Application wizard validation ─────────────────────────────────────────

    public function test_step1_requires_name_and_email(): void
    {
        $this->post(route('business.apply.store'), ['step' => 1])
            ->assertSessionHasErrors(['customer_name', 'customer_email']);
    }

    public function test_step1_advances_to_step2_with_valid_data(): void
    {
        $this->post(route('business.apply.store'), [
            'step' => 1,
            'customer_name' => 'Ahmed Al-Rashid',
            'customer_email' => 'ahmed@example.com',
            'preferred_language' => 'ar',
            'customer_type' => 'individual',
        ])->assertRedirect(route('business.apply', ['step' => 2]));
    }

    // ── Order status lookup ───────────────────────────────────────────────────

    public function test_order_status_lookup_returns_error_for_wrong_credentials(): void
    {
        $this->get(route('business.order.status', ['ref' => 'NBL-XXXX-0000', 'email' => 'nobody@example.com']))
            ->assertOk()
            ->assertSee('NBL-XXXX-0000');
    }

    // ── Admin routes require authentication ──────────────────────────────────

    public function test_admin_business_dashboard_redirects_unauthenticated(): void
    {
        $this->get(route('admin.business.dashboard'))->assertRedirect();
    }

    public function test_admin_orders_redirects_unauthenticated(): void
    {
        $this->get(route('admin.business.orders.index'))->assertRedirect();
    }

    // ── Admin routes require admin role ──────────────────────────────────────

    public function test_admin_business_dashboard_forbidden_for_non_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)
            ->get(route('admin.business.dashboard'))
            ->assertForbidden();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Domains\DnsLookup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_verify_dns_control_and_inspect_mail_records(): void
    {
        $this->withoutVite();
        $owner = $this->owner();
        $token = 'nexvary-mail-verification='.hash_hmac('sha256', "domain:v1:$owner->id:example.test", (string) config('app.key'));
        $dns = $this->mock(DnsLookup::class);
        $dns->shouldReceive('records')->once()->with('_nexvary-mail.example.test', DNS_TXT)->andReturn([['txt' => $token]]);
        $dns->shouldReceive('records')->once()->with('example.test', DNS_TXT)->andReturn([['txt' => 'v=spf1 include:sender.example.test -all']]);
        $dns->shouldReceive('records')->once()->with('_dmarc.example.test', DNS_TXT)->andReturn([['txt' => 'v=DMARC1; p=quarantine']]);
        $dns->shouldReceive('records')->once()->with('select1._domainkey.example.test', DNS_TXT)->andReturn([['txt' => 'v=DKIM1; k=rsa; p=sample-public-key']]);
        $dns->shouldReceive('records')->once()->with('example.test', DNS_MX)->andReturn([['pri' => 10, 'target' => 'mx.example.test']]);

        $this->actingAs($owner)->post(route('admin.mail-center.domains.scan'), [
            'domain' => 'Example.Test',
            'selector' => 'select1',
        ])->assertRedirect(route('admin.mail-center.domains.index'));
        $this->get(route('admin.mail-center.domains.index'))->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/domains')
            ->where('report.verified', true)
            ->where('report.domain', 'example.test')
            ->where('report.checks.mx.state', 'found')
            ->where('report.checks.spf.state', 'found')
            ->where('report.checks.dkim.state', 'found')
            ->where('report.checks.dmarc.state', 'found'));
    }

    public function test_bad_domains_and_non_owners_do_not_query_dns_and_missing_records_are_explained(): void
    {
        $this->withoutVite();
        $dns = $this->mock(DnsLookup::class);
        $dns->shouldReceive('records')->once()->with('_nexvary-mail.example.test', DNS_TXT)->andReturn([]);
        $dns->shouldReceive('records')->once()->with('example.test', DNS_TXT)->andReturn([['txt' => 'v=spf1 -all'], ['txt' => 'v=spf1 ~all']]);
        $dns->shouldReceive('records')->once()->with('_dmarc.example.test', DNS_TXT)->andReturn(null);
        $dns->shouldReceive('records')->once()->with('example.test', DNS_MX)->andReturn([['pri' => 0, 'target' => '.']]);

        $url = route('admin.mail-center.domains.scan');
        $this->postJson($url, ['domain' => 'example.test'])->assertUnauthorized();
        $this->actingAs($this->owner('admin'))->postJson($url, ['domain' => 'example.test'])->assertForbidden();
        $this->actingAs($this->owner())->postJson($url, ['domain' => 'https://127.0.0.1/'])->assertUnprocessable();
        $this->post($url, ['domain' => 'example.test'])->assertRedirect();

        $this->get(route('admin.mail-center.domains.index'))->assertInertia(fn (Assert $page) => $page
            ->where('report.verified', false)
            ->where('report.checks.mx.state', 'invalid')
            ->where('report.checks.spf.state', 'invalid')
            ->where('report.checks.dkim.state', 'selector_required')
            ->where('report.checks.dmarc.state', 'lookup_failed'));
    }

    private function owner(string $role = 'owner'): User
    {
        return User::query()->create([
            'name' => 'Domain fixture',
            'email' => $role.'-domain@example.test',
            'email_verified_at' => now(),
            'password' => 'domain-qa-test-password',
            'is_admin' => true,
            'role' => $role,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Mailbox\InboxSearch;
use App\Models\MailAccount;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_combines_encrypted_summary_fields_dates_and_owner_scope(): void
    {
        Http::preventStrayRequests();
        $owner = $this->owner();
        $other = $this->owner();
        $first = $this->account($owner, 'google');
        $second = $this->account($owner, 'microsoft');
        $foreign = $this->account($other, 'google');
        $match = $this->message($first, [
            'sender' => 'Research Desk <lab@example.test>', 'subject' => 'تقرير أبريل',
            'snippet' => 'Private UPDATE 2026', 'received_at' => '2026-04-01 00:00:00',
        ]);
        $this->message($first, ['sender' => $match->sender, 'subject' => $match->subject, 'snippet' => 'Other summary']);
        $this->message($second, ['sender' => $match->sender, 'subject' => $match->subject, 'snippet' => $match->snippet, 'unread' => false]);
        $this->message($first, ['sender' => $match->sender, 'subject' => $match->subject, 'snippet' => $match->snippet, 'received_at' => '2026-05-01 00:00:00']);
        $this->message($foreign, ['sender' => $match->sender, 'subject' => $match->subject, 'snippet' => $match->snippet]);
        $this->assertStringNotContainsString($match->snippet, DB::table('mail_messages')->find($match->id)->snippet);

        $this->withoutVite()->actingAs($owner);
        $url = route('admin.mail-center.inbox.search', ['read' => 'unread', 'sort' => 'oldest']);
        $response = $this->post($url, [
            'mail_search_sender' => 'RESEARCH DESK',
            'mail_search_subject' => 'أبريل',
            'mail_search_preview' => 'update 2026',
            'mail_search_after' => '2026-04-01',
            'mail_search_before' => '2026-04-30',
        ])->assertRedirect();
        $result = $response->headers->get('Location');
        $this->assertMatchesRegularExpression('/[?&]search=[A-Za-z0-9]{32}/', $result);
        $this->assertStringNotContainsString('update', $result);
        $this->assertStringNotContainsString('update', json_encode(session('mail.inbox.search'), JSON_THROW_ON_ERROR));
        $this->get($result)->assertInertia(fn (Assert $page) => $page
            ->where('search.mail_search_subject', 'أبريل')
            ->where('read', 'unread')
            ->where('sort', 'oldest')
            ->where('searchLimited', false)
            ->has('messages.data', 1)
            ->where('messages.data.0.id', $match->id));
        $audit = DB::table('security_audit_events')->where('event', 'admin.request')->get(['route', 'metadata']);
        $this->assertTrue($audit->contains('route', 'admin.mail-center.inbox.search'));
        foreach (['RESEARCH DESK', 'update 2026', 'search='] as $private) {
            $this->assertStringNotContainsString($private, $audit->toJson());
        }
        Http::assertNothingSent();

        $this->postJson(route('admin.mail-center.inbox.search', ['account' => $foreign->id]), [])->assertNotFound();
        $this->actingAs($other)->get($result)->assertNotFound();
    }

    public function test_search_paginates_and_expires_and_private_terms_are_not_flashed(): void
    {
        $owner = $this->owner();
        $account = $this->account($owner, 'google');
        for ($i = 0; $i < 26; $i++) {
            $this->message($account, ['subject' => 'Expected result']);
        }
        $this->withoutVite()->actingAs($owner);
        $search = route('admin.mail-center.inbox.search');
        $this->from(route('admin.mail-center.inbox.index'))->post($search, [
            'mail_search_subject' => 'Internal query',
            'mail_search_after' => '2026-04-30',
            'mail_search_before' => '2026-04-01',
        ])->assertSessionHasErrors('mail_search_before')->assertSessionMissing('_old_input.mail_search_subject');
        $result = $this->post($search, ['mail_search_subject' => 'Expected', 'mail_search_before' => '2026-04-30'])
            ->assertSessionHasNoErrors()->headers->get('Location');
        $first = $this->get($result)->assertInertia(fn (Assert $page) => $page->has('messages.data', 25));
        $next = $first->inertiaProps('messages.next_page_url');
        $this->assertStringNotContainsString('Expected', $next);
        $this->get($next)->assertInertia(fn (Assert $page) => $page->has('messages.data', 1));
        $this->delete($search.'?'.parse_url($result, PHP_URL_QUERY))
            ->assertRedirect(route('admin.mail-center.inbox.index'))->assertSessionMissing('mail.inbox.search');
        $this->get($result)->assertNotFound();

        $another = $this->post($search, ['mail_search_subject' => 'Expected'])->headers->get('Location');
        $this->travel(16)->minutes();
        $this->get($another)->assertNotFound()->assertSessionMissing('mail.inbox.search');
    }

    public function test_search_reports_when_its_candidate_limit_is_hit(): void
    {
        $owner = $this->owner();
        $account = $this->account($owner, 'google');
        $base = $this->message($account, ['subject' => 'fixture'])->getAttributes();
        unset($base['id']);
        for ($i = 0; $i < InboxSearch::CANDIDATES; $i += 100) {
            $rows = [];
            for ($j = $i; $j < min($i + 100, InboxSearch::CANDIDATES); $j++) {
                $rows[] = array_replace($base, ['remote_id_hash' => hash('sha256', 'search fixture '.$j)]);
            }
            DB::table('mail_messages')->insert($rows);
        }
        $this->withoutVite()->actingAs($owner);
        $result = $this->post(route('admin.mail-center.inbox.search'), ['mail_search_subject' => 'unmatched'])
            ->assertSessionHasNoErrors()->headers->get('Location');
        $this->get($result)->assertInertia(fn (Assert $page) => $page->where('searchLimited', true)->has('messages.data', 0));
    }

    private function owner(): User
    {
        return User::query()->create([
            'name' => 'Search owner', 'email' => fake()->unique()->safeEmail(), 'email_verified_at' => now(),
            'password' => 'disposable-search-password', 'role' => 'owner', 'is_admin' => true,
        ]);
    }

    private function account(User $owner, string $provider): MailAccount
    {
        return MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => $provider, 'remote_id_hash' => hash('sha256', $owner->id.$provider),
            'address' => $owner->email, 'credentials' => [],
        ]);
    }

    private function message(MailAccount $account, array $attributes): MailMessage
    {
        return MailMessage::query()->create($attributes + [
            'mail_account_id' => $account->id, 'remote_id_hash' => hash('sha256', fake()->unique()->uuid()),
            'sender' => 'sender@example.test', 'subject' => '', 'snippet' => '', 'received_at' => '2026-04-30 23:59:59', 'unread' => true,
        ]);
    }
}

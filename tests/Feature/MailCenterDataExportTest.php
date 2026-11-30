<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MailCenterDataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_requires_recent_confirmation_and_keeps_other_owners_and_secrets_out(): void
    {
        $owner = $this->owner('export');
        $other = $this->owner('other-export');
        $this->records($owner, 'own');
        $this->records($other, 'foreign');

        $url = route('admin.mail-center.data.export');
        $this->get($url)->assertRedirect();
        $this->actingAs($owner)->getJson($url)->assertStatus(423);
        $response = $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-ndjson')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $export = $response->streamedContent();
        $this->assertStringContainsString('own-memorandum', $export);
        $this->assertStringContainsString(base64_encode('own file contents'), $export);
        $this->assertStringNotContainsString('foreign-memorandum', $export);
        $this->assertStringNotContainsString('private-access-token', $export);
        $this->assertStringNotContainsString('private-history-cursor', $export);
        $this->assertStringNotContainsString('credentials', $export);

        $rows = array_map(fn (string $record): array => json_decode($record, true, flags: JSON_THROW_ON_ERROR), explode("\n", trim($export)));
        $this->assertSame(['type' => 'header', 'format' => 'nexvary-mail-export', 'version' => 1], $rows[0]);
        $this->assertSame(['type' => 'complete', 'records' => 3], end($rows));
    }

    private function records(User $user, string $label): void
    {
        $account = MailAccount::query()->create([
            'user_id' => $user->id,
            'address' => $user->email,
            'provider' => 'google',
            'remote_id_hash' => hash('sha256', $label),
            'credentials' => ['access_token' => 'private-access-token'],
        ]);
        $account->gmail_inbox_cursor = ['secret' => 'private-history-cursor'];
        $account->save();

        $draft = new MailDraft(['body' => $label.'-memorandum']);
        $draft->user_id = $user->id;
        $draft->save();
        $draft->attachments()->create([
            'name' => 'document.txt', 'media_type' => 'text/plain',
            'size' => strlen($label.' file contents'), 'contents' => base64_encode($label.' file contents'),
        ]);
    }

    private function owner(string $label): User
    {
        return User::query()->create([
            'name' => 'Mail export fixture', 'email' => $label.'@example.test', 'password' => 'mail-export-fixture-only',
            'email_verified_at' => now(), 'role' => 'owner', 'is_admin' => true,
        ]);
    }
}

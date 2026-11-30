<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Database\MailSchema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_upgraded_owner_must_explicitly_activate_the_additive_schema(): void
    {
        $this->withoutVite();
        Schema::dropIfExists('mail_account_preferences');
        Schema::dropIfExists('mail_library_items');
        Schema::dropIfExists('mail_attachments');
        Schema::dropIfExists('mail_deliveries');
        Schema::dropIfExists('mail_messages');
        Schema::dropIfExists('mail_identities');
        Schema::dropIfExists('mail_accounts');
        Schema::dropIfExists('mail_drafts');
        DB::table('migrations')->whereIn('migration', [
            '2026_11_30_100000_create_mail_drafts_table',
            '2026_11_30_100100_create_mail_accounts_table',
            '2026_11_30_100200_create_mail_identities_table',
            '2026_11_30_100300_create_mail_messages_table',
            '2026_11_30_100400_create_mail_deliveries_table',
            '2026_11_30_100500_create_mail_attachments_table',
            '2026_11_30_100600_create_mail_library_items_table',
            '2026_11_30_100700_add_provider_id_to_mail_messages',
            '2026_11_30_100800_add_recipient_groups_to_mail_drafts',
            '2026_11_30_100900_add_mail_account_preferences',
            '2026_11_30_101000_add_smtp_sender_verification',
            '2026_11_30_101100_add_imap_sync_cursor',
            '2026_11_30_101200_add_mail_account_sync_status',
            '2026_11_30_101300_add_graph_inbox_cursor',
            '2026_11_30_101400_add_gmail_inbox_cursor',
            '2026_11_30_101500_add_inbox_thread_key',
            '2026_11_30_101600_add_body_format_to_mail_drafts',
            '2026_11_30_101700_add_reply_context_to_mail_drafts',
            '2026_11_30_101800_add_mailbox_action_state',
        ])->delete();

        $owner = $this->user('owner');
        $admin = $this->user('admin');
        $migrationsBefore = DB::table('migrations')->pluck('migration')->all();
        $activate = route('admin.mail-center.setup.activate');
        $setup = route('admin.mail-center.setup.index');
        $mailCenter = route('admin.mail-center.index');
        $this->get('/health')->assertOk();
        $this->postJson($activate)->assertUnauthorized();
        $this->actingAs($admin)->postJson($activate)->assertForbidden();
        $this->actingAs($owner)->postJson($activate)->assertStatus(423);
        $this->get($mailCenter)->assertRedirect($setup);
        $this->get($setup)->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/setup')
            ->where('failed', false));
        $this->assertFalse(MailSchema::ready());

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post($activate)->assertRedirect($mailCenter);
        $this->assertTrue(MailSchema::ready());
        $activated = DB::table('migrations')->pluck('migration')->all();
        $this->assertCount(count($migrationsBefore) + 19, $activated);
        $this->assertSame([], array_diff($migrationsBefore, $activated));
        $this->assertModelExists($owner);
        $this->assertModelExists($admin);
        $this->post($activate)->assertRedirect($mailCenter);
        $this->assertSame($activated, DB::table('migrations')->pluck('migration')->all());
    }

    private function user(string $role): User
    {
        return User::query()->create([
            'name' => 'Schema tester',
            'email' => $role.'-schema@example.test',
            'email_verified_at' => now(),
            'password' => 'schema-test-password',
            'role' => $role,
            'is_admin' => true,
        ]);
    }
}

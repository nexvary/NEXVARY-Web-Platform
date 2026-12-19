<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\PersonalArchive;
use App\Support\PersonalCatalog;
use App\Support\PersonalMetadata;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('security:audit-verify', function (): int {
    $key = (string) config('app.key');
    $rows = DB::table('security_audit_events')->orderBy('created_at')->orderBy('id')->get();
    $expectedPrevious = null;

    foreach ($rows as $row) {
        if ($row->previous_hash !== $expectedPrevious) {
            $this->error("Audit chain break before event {$row->id}.");

            return 1;
        }

        $payload = [
            'actor_user_id' => $row->actor_user_id,
            'event' => $row->event,
            'method' => $row->method,
            'route' => $row->route,
            'ip_hash' => $row->ip_hash,
            'user_agent_hash' => $row->user_agent_hash,
            'metadata' => json_decode((string) $row->metadata, true, flags: JSON_THROW_ON_ERROR),
            'previous_hash' => $row->previous_hash,
            'created_at' => Carbon::parse($row->created_at)->toISOString(),
        ];

        $expectedHash = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $key);

        if (! hash_equals((string) $row->event_hash, $expectedHash)) {
            $this->error("Audit integrity failure at event {$row->id}.");

            return 1;
        }

        $expectedPrevious = $row->event_hash;
    }

    $this->info('Security audit chain verified: '.$rows->count().' event(s).');

    return 0;
})->purpose('Verify the tamper-evident security audit chain');

Schedule::command('model:prune')->daily();

if (config('nexvary.personal')) {
    Artisan::command('personal:init', function () {
        PersonalCatalog::initialize();
        $this->info('Personal content initialized. Projects and identifiers remain private.');
    });
    Artisan::command('personal:showcase', function () {
        $entries = json_decode(file_get_contents(database_path('personal/showcase.json')), true, 16, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($entries) {
            PersonalCatalog::extendCollection();
            foreach ($entries as $key => $entry) {
                if (! DB::table('content_blocks')->where('key', $key)->exists()) {
                    PersonalCatalog::write($key, $entry['translations'], 'published', $entry['position'], true);
                }
            }
            PersonalCatalog::extendStudio();
            PersonalCatalog::extendOwnerIdentities();
        });
        $this->info('Showcase added. Existing entries were preserved.');
    })->purpose('Publish the curated bilingual showcase on this installation');
    Artisan::command('personal:owner', function () {
        if (DB::table('users')->exists()) {
            $this->error('Initial installation only.');

            return 1;
        }
        $email = $this->ask('Email');
        $password = $this->secret('New password (16+ characters)');
        validator(compact('email', 'password'), ['email' => 'required|email', 'password' => 'required|string|min:16|max:72'])->validate();
        User::create(compact('email', 'password') + ['name' => 'Owner', 'role' => 'owner', 'is_admin' => true, 'email_verified_at' => now()]);

        return 0;
    });
}

if (config('nexvary.personal')) {
    Artisan::command('personal:backup', function () {
        $this->line(PersonalArchive::snapshot());
    });
    Artisan::command('personal:restore {archive}', function () {
        PersonalArchive::restore($this->argument('archive'));
        $this->info('Editorial snapshot restored.');
    });
    Artisan::command('personal:recover {email}', function () {
        $owner = User::where('email', $this->argument('email'))->where('role', 'owner')->firstOrFail();
        $password = $this->secret('New password (16+ characters)');
        validator(compact('password'), ['password' => 'required|string|min:16|max:72'])->validate();
        DB::transaction(function () use ($owner, $password) {
            $owner->password = $password;
            $owner->setRememberToken(Str::random(60));
            $owner->save();
            DB::table('sessions')->where('user_id', $owner->id)->delete();
            DB::table('password_reset_tokens')->where('email', $owner->email)->delete();
        });
    });
}

if (config('nexvary.personal')) {
    Artisan::command('personal:research-drafts', function () {
        $orcid = '0009-0004-6718-2360';
        $works = PersonalMetadata::lookup($orcid);
        if (! $works) {
            return 1;
        }
        foreach ($works as $index => $work) {
            if (! preg_match('~^10\.5281/zenodo\.(\d+)$~iD', $work['doi'], $matches)) {
                continue;
            }
            $key = 'research.zenodo-'.$matches[1];
            if (DB::table('content_blocks')->where('key', $key)->exists()) {
                continue;
            }
            $entry = PersonalMetadata::lookup($work['doi'])[0] ?? null;
            if (! $entry || strcasecmp($work['doi'], $entry['doi']) !== 0 ||
                ! preg_match('/Mahmoud,? Ahmed|Ahmed Mahmoud/i', $entry['authors'])) {
                $this->warn("Review manually $key");

                continue;
            }
            $entry['orcid'] = $orcid;
            $entry['review'] = 'Not assessed';
            PersonalCatalog::write($key, ['en' => $entry], 'draft', $index + 1, false);
            $this->line("Draft $key");
        }

        return 0;
    });
}

require __DIR__.'/backup-console.php';

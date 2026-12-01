<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use App\MailCenter\Domains\DnsLookup;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ConfidentialDomains
{
    public function __construct(private readonly DnsLookup $dns) {}

    public static function allowedHosts(): array
    {
        return array_values(array_filter(config('mail-center.confidential_reader_hosts', []), static fn (string $host): bool => str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && filter_var($host, FILTER_VALIDATE_IP) === false
            && $host !== parse_url((string) config('app.url'), PHP_URL_HOST)));
    }

    public function list(int $owner): Collection
    {
        if (self::allowedHosts() === []) {
            return collect();
        }

        return $this->ownerDomains($owner)->whereIn('hostname', self::allowedHosts())
            ->orderBy('hostname')->get()->map(fn (object $entry): array => [
                'id' => $entry->id,
                'host' => $entry->hostname,
                'record' => '_nexvary-confidential.'.$entry->hostname,
                'value' => 'nexvary-confidential='.$entry->challenge,
                'verified' => (int) $entry->verified_at > now()->subDays(30)->timestamp,
            ]);
    }

    public function create(int $owner, string $host): void
    {
        abort_unless(in_array($host, self::allowedHosts(), true), 404);
        DB::table('mail_confidential_domains')->insertOrIgnore([
            'user_id' => $owner, 'hostname' => $host, 'challenge' => bin2hex(random_bytes(32)),
        ]);
        abort_unless($this->ownerDomains($owner)->where('hostname', $host)->exists(), 404);
    }

    public function verify(int $owner, int $id): bool
    {
        $query = $this->ownerDomains($owner)->where('id', $id);
        $domain = $query->first();
        abort_unless($domain !== null && in_array($domain->hostname, self::allowedHosts(), true), 404);
        $expected = 'nexvary-confidential='.$domain->challenge;
        foreach ($this->dns->records('_nexvary-confidential.'.$domain->hostname, DNS_TXT) ?? [] as $record) {
            if (is_string($record['txt'] ?? null) && hash_equals($expected, $record['txt'])) {
                $query->where('challenge', $domain->challenge)->update(['verified_at' => now()->timestamp]);

                return true;
            }
        }

        $query->where('challenge', $domain->challenge)->update(['verified_at' => null]);

        return false;
    }

    public function remove(int $owner, int $id): void
    {
        abort_unless($this->ownerDomains($owner)->where('id', $id)->delete() === 1, 404);
    }

    public function verified(string $host, ?int $owner = null): bool
    {
        return in_array($host, self::allowedHosts(), true) && DB::table('mail_confidential_domains')
            ->where('hostname', $host)->where('verified_at', '>', now()->subDays(30)->timestamp)
            ->when($owner !== null, fn (Builder $query) => $query->where('user_id', $owner))->exists();
    }

    private function ownerDomains(int $owner): Builder
    {
        return DB::table('mail_confidential_domains')->where('user_id', $owner);
    }
}

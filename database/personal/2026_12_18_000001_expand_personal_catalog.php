<?php

use App\Support\PersonalCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('content_blocks')->where('key', 'me.site.home')->exists()) {
            return;
        }
        DB::transaction(function () {
            PersonalCatalog::extendCollection();
            foreach (DB::table('content_blocks')->whereIn('key', ['me.site.home', 'me.projects.cx-cloud', 'me.projects.mobile-quality', 'me.projects.rankforge'])->lockForUpdate()->get() as $row) {
                $data = json_decode($row->body, true, 16, JSON_THROW_ON_ERROR);
                $old = $data;
                if ($row->key === 'me.site.home') {
                    $data['summary'] = match ($data['summary'] ?? '') {
                        'Founder | Systems Engineer | Researcher' => 'Founder of Nexvary Inc.',
                        'مؤسس شركة | مهندس نظم | باحث' => 'مؤسس شركة Nexvary Inc.',
                        default => $data['summary'] ?? '',
                    };
                } else {
                    $data += match ($row->key) {
                        'me.projects.cx-cloud' => ['category' => 'cloud', 'platforms' => 'web'],
                        'me.projects.mobile-quality' => ['category' => 'android', 'platforms' => 'web'],
                        default => ['category' => 'windows'],
                    };
                }
                if ($old !== $data) {
                    DB::table('content_blocks')->where('id', $row->id)->update(['body' => json_encode($data, JSON_THROW_ON_ERROR)]);
                }
            }
        });
    }

    // The release updater restores the complete pre-upgrade snapshot.
    public function down(): void {}
};

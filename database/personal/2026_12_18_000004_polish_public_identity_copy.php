<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Replace only the eight exact shipped RC6.4 summaries. Preserve edited
        // entries, row IDs, publication state, verification, links and revisions.
        $replacements = [
            ['me.memberships.researcherid', 'en', 'ResearcherID supplied by the owner.', 'Researcher identifier on Web of Science.'],
            ['me.memberships.researcherid', 'ar', 'معرّف بحثي أفاد به المالك.', 'معرّف الباحث على منصة Web of Science.'],
            ['me.memberships.ieee-sight', 'en', 'Non-IEEE Member. Owner-reported registration; not an IEEE professional membership.', 'Registered with IEEE SIGHT as a non-IEEE member.'],
            ['me.memberships.ieee-sight', 'ar', 'مسجل بصفة غير عضو في IEEE، وفق إفادة المالك؛ ليست عضوية مهنية في IEEE.', 'مسجّل في مبادرة IEEE SIGHT بصفة مشارك من خارج عضوية IEEE.'],
            ['me.memberships.indico', 'en', 'Registered External User. This is not CERN employment or membership.', 'Registered external user of the CERN Indico platform.'],
            ['me.memberships.indico', 'ar', 'مستخدم خارجي مسجل، وليس موظفًا أو عضوًا في سيرن.', 'مستخدم خارجي مسجّل في منصة CERN Indico.'],
            ['me.memberships.region', 'en', 'Registered Author and Prospective Reviewer. No appointment as reviewer is asserted.', 'Registered author and prospective reviewer for REGION Journal.'],
            ['me.memberships.region', 'ar', 'مؤلف مسجل ومراجع محتمل، دون ادعاء تعيينه مراجعًا.', 'مؤلف مسجّل ومراجع محتمل لدى مجلة REGION.'],
        ];
        DB::transaction(function () use ($replacements) {
            foreach ($replacements as [$key, $locale, $before, $after]) {
                $row = DB::table('content_blocks')->where('key', $key)
                    ->where('locale', $locale)->lockForUpdate()->first();
                if (! $row) {
                    continue;
                }
                $body = json_decode($row->body, true, 16, JSON_THROW_ON_ERROR);
                if (($body['summary'] ?? null) !== $before) {
                    continue;
                }
                $body['summary'] = $after;
                DB::table('content_blocks')->where('id', $row->id)
                    ->update(['body' => json_encode($body, JSON_THROW_ON_ERROR)]);
            }
        });
    }

    // The offline updater restores the complete pre-upgrade snapshot.
    public function down(): void {}
};

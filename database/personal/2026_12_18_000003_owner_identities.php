<?php

use App\Support\PersonalCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('content_blocks')->where('key', 'me.site.home')->exists()) {
            DB::transaction(fn () => PersonalCatalog::extendOwnerIdentities());
        }
    }

    // Rollback restores the complete signed upgrade snapshot.
    public function down(): void {}
};

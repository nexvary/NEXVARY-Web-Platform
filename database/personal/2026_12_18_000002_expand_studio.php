<?php

use App\Support\PersonalCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('content_blocks')->where('key', 'me.site.home')->exists()) {
            DB::transaction(fn () => PersonalCatalog::extendStudio());
        }
    }

    // Restore the complete signed upgrade snapshot to roll back.
    public function down(): void {}
};

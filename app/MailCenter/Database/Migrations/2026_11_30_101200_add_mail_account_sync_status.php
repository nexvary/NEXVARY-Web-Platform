<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_accounts', 'last_synced_at')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->timestamp('last_synced_at')->nullable());
        }
        if (! Schema::hasColumn('mail_accounts', 'sync_failed')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->boolean('sync_failed')->default(false));
        }
    }

    public function down(): void
    {
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn(['last_synced_at', 'sync_failed']));
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_accounts', 'imap_sync_cursor')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->text('imap_sync_cursor')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn('imap_sync_cursor'));
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_accounts', 'gmail_inbox_cursor')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->mediumText('gmail_inbox_cursor')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn('gmail_inbox_cursor'));
    }
};

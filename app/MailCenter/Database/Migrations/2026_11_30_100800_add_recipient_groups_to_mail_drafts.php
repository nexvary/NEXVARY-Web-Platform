<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_drafts', 'recipient_groups')) {
            Schema::table('mail_drafts', fn (Blueprint $table) => $table->longText('recipient_groups')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('mail_drafts', fn (Blueprint $table) => $table->dropColumn('recipient_groups'));
    }
};

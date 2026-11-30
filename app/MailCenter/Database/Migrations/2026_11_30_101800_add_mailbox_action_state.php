<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_messages', 'starred')) {
            Schema::table('mail_messages', fn (Blueprint $table) => $table->boolean('starred')->default(false));
        }
        if (! Schema::hasColumn('mail_accounts', 'mailbox_revision')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->unsignedBigInteger('mailbox_revision')->default(0));
        }
    }

    public function down(): void
    {
        Schema::table('mail_messages', fn (Blueprint $table) => $table->dropColumn('starred'));
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn('mailbox_revision'));
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'mail_messages_thread_lookup';

    public function up(): void
    {
        if (! Schema::hasColumn('mail_messages', 'thread_key')) {
            Schema::table('mail_messages', fn (Blueprint $table) => $table->string('thread_key', 64)->nullable());
        }
        if (! Schema::hasIndex('mail_messages', self::INDEX)) {
            Schema::table('mail_messages', fn (Blueprint $table) => $table->index(['mail_account_id', 'thread_key', 'received_at'], self::INDEX));
        }
    }

    public function down(): void
    {
        Schema::table('mail_messages', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
            $table->dropColumn('thread_key');
        });
    }
};

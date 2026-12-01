<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return config('nexvary.edition') === 'mail-center';
    }

    public function up(): void
    {
        Schema::table('mail_confidential_messages', function (Blueprint $table): void {
            $table->char('notice_key', 64)->nullable()->unique();
            $table->unsignedSmallInteger('code_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('mail_confidential_messages', function (Blueprint $table): void {
            $table->dropUnique(['notice_key']);
            $table->dropColumn(['notice_key', 'code_attempts']);
        });
    }
};

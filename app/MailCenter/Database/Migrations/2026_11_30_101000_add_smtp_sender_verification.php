<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_accounts', 'smtp_verified_at')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->dateTime('smtp_verified_at')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn('smtp_verified_at'));
    }
};

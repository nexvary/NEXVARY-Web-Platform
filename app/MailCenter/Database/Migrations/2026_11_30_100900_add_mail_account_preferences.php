<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mail_accounts', 'enabled')) {
            Schema::table('mail_accounts', fn (Blueprint $table) => $table->boolean('enabled')->default(true));
        }
        if (! Schema::hasTable('mail_account_preferences')) {
            Schema::create('mail_account_preferences', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
                $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_account_preferences');
        Schema::table('mail_accounts', fn (Blueprint $table) => $table->dropColumn('enabled'));
    }
};

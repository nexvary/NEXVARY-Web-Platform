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
        Schema::table('mail_accounts', function (Blueprint $table): void {
            $table->text('mail_brand')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mail_accounts', function (Blueprint $table): void {
            $table->dropColumn('mail_brand');
        });
    }
};

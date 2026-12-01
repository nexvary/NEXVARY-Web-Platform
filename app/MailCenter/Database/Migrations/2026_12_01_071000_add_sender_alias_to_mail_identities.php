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
        Schema::table('mail_identities', function (Blueprint $table): void {
            $table->text('sender_alias')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mail_identities', function (Blueprint $table): void {
            $table->dropColumn('sender_alias');
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_accounts')) {
            return;
        }

        Schema::create('mail_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('remote_id_hash', 64);
            $table->text('address');
            $table->longText('credentials');
            $table->timestamp('access_expires_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'provider', 'remote_id_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_accounts');
    }
};

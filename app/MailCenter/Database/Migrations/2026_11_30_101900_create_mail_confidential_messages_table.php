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
        Schema::create('mail_confidential_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->longText('payload');
            $table->unsignedInteger('lifetime_seconds');
            $table->unsignedBigInteger('absolute_expiry');
            $table->unsignedBigInteger('expires_at')->nullable();
            $table->unsignedBigInteger('first_opened_at')->nullable();
            $table->unsignedInteger('open_limit')->nullable();
            $table->unsignedInteger('open_count')->default(0);
            $table->unsignedBigInteger('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_confidential_messages');
    }
};

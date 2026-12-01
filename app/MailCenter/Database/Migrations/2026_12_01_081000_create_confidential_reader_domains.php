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
        Schema::create('mail_confidential_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('hostname', 253)->unique();
            $table->char('challenge', 64);
            $table->unsignedBigInteger('verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_confidential_domains');
    }
};

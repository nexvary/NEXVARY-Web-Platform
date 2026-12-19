<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_deliveries')) {
            return;
        }
        Schema::create('mail_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('draft_id')->unique();
            $table->longText('message');
            $table->string('state', 32);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('dispatch_at');
            $table->timestamps();
            $table->index(['state', 'dispatch_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_deliveries');
    }
};

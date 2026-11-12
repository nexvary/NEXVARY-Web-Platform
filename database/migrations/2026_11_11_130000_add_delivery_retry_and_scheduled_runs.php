<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('white_label_alert_deliveries', function (Blueprint $table): void {
            $table->unsignedTinyInteger('attempts')->default(1);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->timestamp('next_attempt_at')->nullable()->index();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('finished_at')->nullable();
        });
        Schema::create('white_label_delivery_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_id')->constrained('white_label_alert_deliveries')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt');
            $table->string('status', 12);
            $table->string('error_code', 50)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('finished_at')->nullable();
            $table->unique(['delivery_id', 'attempt']);
        });
        Schema::create('white_label_scheduled_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('task', 30);
            $table->string('origin', 255);
            $table->date('scheduled_day');
            $table->string('deduplication_key', 64)->unique();
            $table->string('status', 12)->index();
            $table->string('result_code', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('white_label_scheduled_runs');
        Schema::dropIfExists('white_label_delivery_attempts');
        Schema::table('white_label_alert_deliveries', function (Blueprint $table): void {
            $table->dropColumn(['attempts', 'max_attempts', 'next_attempt_at', 'claimed_at', 'finished_at']);
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('white_label_access_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->string('action', 10);
            $table->string('target_hash', 64)->index();
            $table->text('target_encrypted');
            $table->string('reason', 200);
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('white_label_request_metrics', function (Blueprint $table): void {
            $table->id();
            $table->string('visitor_hash', 64)->index();
            $table->string('surface', 100)->index();
            $table->string('country', 2)->nullable();
            $table->string('device', 10);
            $table->string('referrer_host', 253)->nullable();
            $table->unsignedSmallInteger('status');
            $table->boolean('bot');
            $table->boolean('blocked');
            $table->timestamp('created_at')->index();
        });
        Schema::create('white_label_security_events', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 40)->index();
            $table->string('actor_hash', 64);
            $table->unsignedSmallInteger('status');
            $table->timestamp('created_at')->index();
        });
        Schema::create('white_label_alerts', function (Blueprint $table): void {
            $table->id();
            $table->string('fingerprint', 64)->unique();
            $table->string('kind', 40);
            $table->string('severity', 10);
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('created_at')->index();
        });
        Schema::create('white_label_alert_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alert_id')->constrained('white_label_alerts')->cascadeOnDelete();
            $table->unique('alert_id');
            $table->string('status', 10);
            $table->string('error_code', 50)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['white_label_alert_deliveries', 'white_label_alerts', 'white_label_security_events', 'white_label_request_metrics', 'white_label_access_policies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

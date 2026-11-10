<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('white_label_integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 30)->unique();
            $table->text('credentials_encrypted');
            $table->timestamps();
        });
        Schema::create('white_label_provider_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 30)->index();
            $table->json('data');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('white_label_provider_snapshots');
        Schema::dropIfExists('white_label_integrations');
    }
};

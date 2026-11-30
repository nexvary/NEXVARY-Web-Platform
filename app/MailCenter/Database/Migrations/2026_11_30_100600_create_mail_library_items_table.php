<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_library_items')) {
            return;
        }
        Schema::create('mail_library_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12);
            $table->string('fingerprint', 64)->nullable();
            $table->boolean('suppressed')->default(false);
            $table->longText('entry');
            $table->timestamps();
            $table->index(['user_id', 'kind', 'id']);
            $table->unique(['user_id', 'kind', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_library_items');
    }
};

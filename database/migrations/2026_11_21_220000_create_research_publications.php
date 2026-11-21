<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_publications', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120);
            $table->string('locale', 2);
            $table->string('category', 40);
            $table->string('status', 12)->default('draft');
            $table->boolean('featured')->default(false);
            $table->string('title');
            $table->text('summary');
            $table->json('details');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['slug', 'locale']);
            $table->index(['locale', 'status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_publications');
    }
};

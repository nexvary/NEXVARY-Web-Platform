<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_services', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name_en', 160);
            $table->string('name_ar', 160);
            $table->text('short_description_en')->nullable();
            $table->text('short_description_ar')->nullable();
            $table->text('scope_en')->nullable();
            $table->text('scope_ar')->nullable();
            $table->text('exclusions_en')->nullable();
            $table->text('exclusions_ar')->nullable();
            $table->string('category', 60)->default('professional');
            $table->boolean('available')->default(false);
            $table->boolean('purchasable')->default(false);
            $table->boolean('quote_only')->default(false);
            $table->decimal('price_usd', 10, 2)->nullable();
            $table->decimal('third_party_fee_usd', 10, 2)->nullable();
            $table->text('fee_note_en')->nullable();
            $table->text('fee_note_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_services');
    }
};

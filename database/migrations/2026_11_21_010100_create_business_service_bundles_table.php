<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_service_bundles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name_en', 160);
            $table->string('name_ar', 160);
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('active')->default(false);
            $table->boolean('price_approved')->default(false);
            $table->decimal('bundle_price_usd', 10, 2)->nullable();
            $table->decimal('third_party_fees_usd', 10, 2)->nullable()->comment('Total external fees included in bundle');
            $table->boolean('featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('business_service_bundle_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bundle_id')->constrained('business_service_bundles')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('business_services')->cascadeOnDelete();
            $table->boolean('included')->default(true);
            $table->text('note_en')->nullable();
            $table->text('note_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->unique(['bundle_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_service_bundle_items');
        Schema::dropIfExists('business_service_bundles');
    }
};

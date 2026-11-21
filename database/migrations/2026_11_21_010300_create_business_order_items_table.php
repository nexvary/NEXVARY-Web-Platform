<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('business_orders')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('business_services')->nullOnDelete();
            $table->string('service_snapshot_name', 200)->comment('Name at order time');
            $table->decimal('quoted_price_usd', 10, 2)->nullable();
            $table->decimal('quoted_third_party_fee_usd', 10, 2)->nullable();
            $table->string('fulfillment_status', 40)->default('pending');
            $table->text('fulfillment_notes')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('business_order_statuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('business_orders')->cascadeOnDelete();
            $table->string('status', 40);
            $table->string('previous_status', 40)->nullable();
            $table->text('note')->nullable();
            $table->string('changed_by', 160)->nullable();
            $table->boolean('notify_customer')->default(false);
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_order_statuses');
        Schema::dropIfExists('business_order_items');
    }
};

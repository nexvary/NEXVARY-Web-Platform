<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 24)->unique()->comment('Human-readable order ref e.g. NBL-2026-0001');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('draft');
            $table->string('customer_name', 200);
            $table->string('customer_email', 254);
            $table->string('customer_country', 2)->nullable();
            $table->string('preferred_language', 5)->default('en');
            $table->string('customer_type', 30)->default('individual');

            // Company details
            $table->string('company_name_preferred', 200)->nullable();
            $table->string('company_name_alt1', 200)->nullable();
            $table->string('company_name_alt2', 200)->nullable();
            $table->string('entity_type', 20)->nullable()->comment('llc or corporation');
            $table->string('business_activity', 500)->nullable();
            $table->boolean('company_already_formed')->default(false);

            // Domain and digital
            $table->string('desired_domain', 255)->nullable();
            $table->boolean('domain_already_owned')->default(false);
            $table->boolean('hosting_already_owned')->default(false);
            $table->string('website_language', 5)->nullable();
            $table->string('siteos_package', 20)->nullable();

            // Pricing snapshot at time of order
            $table->decimal('quoted_services_total', 10, 2)->nullable();
            $table->decimal('quoted_third_party_fees', 10, 2)->nullable();
            $table->decimal('quoted_grand_total', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');

            // Bundle reference if applicable
            $table->foreignId('bundle_id')->nullable()->constrained('business_service_bundles')->nullOnDelete();

            // Fulfillment and admin
            $table->text('internal_notes')->nullable();
            $table->string('assigned_to', 160)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_orders');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('business_orders')->cascadeOnDelete();
            $table->string('label', 200);
            $table->string('filename', 300);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->comment('bytes');
            $table->string('storage_path', 500)->comment('Private storage path, never public');
            $table->string('sha256', 64)->comment('File integrity check');
            $table->string('direction', 10)->default('customer_upload')->comment('customer_upload or nexvary_delivery');
            $table->string('uploaded_by', 160)->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamp('expires_at')->nullable()->comment('Secure download link expiry');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['order_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_documents');
    }
};

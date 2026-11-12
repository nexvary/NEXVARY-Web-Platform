<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('white_label_site_scans', function (Blueprint $table): void {
            $table->id();
            $table->string('origin', 255);
            $table->string('status', 20)->index();
            $table->json('paths');
            $table->unsignedSmallInteger('cursor')->default(0);
            $table->json('results');
            $table->boolean('probes_authorized')->default(false);
            $table->string('error_code', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('white_label_site_scans');
    }
};

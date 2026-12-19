<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_views', function (Blueprint $table) {
            $table->date('day');
            $table->string('section', 32);
            $table->string('locale', 2);
            $table->unsignedBigInteger('views')->default(0);
            $table->primary(['day', 'section', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_views');
    }
};

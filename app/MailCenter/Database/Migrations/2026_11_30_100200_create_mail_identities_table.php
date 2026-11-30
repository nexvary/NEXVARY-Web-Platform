<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_identities')) {
            return;
        }

        Schema::create('mail_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reply_account_id')->nullable()->constrained('mail_accounts')->nullOnDelete();
            $table->text('label');
            $table->text('display_name')->nullable();
            $table->text('signature')->nullable();
            $table->string('locale', 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_identities');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_messages')) {
            return;
        }

        Schema::create('mail_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $table->string('remote_id_hash', 64);
            $table->text('sender');
            $table->text('subject');
            $table->text('snippet');
            $table->dateTime('received_at')->index();
            $table->boolean('unread');
            $table->timestamps();
            $table->unique(['mail_account_id', 'remote_id_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_messages');
    }
};

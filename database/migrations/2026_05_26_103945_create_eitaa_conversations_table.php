<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('eitaa_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eitaa_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('eitaa_contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('peer_type')->default('user');
            $table->string('peer_id');
            $table->string('access_hash')->nullable();
            $table->string('title')->nullable();
            $table->string('username')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->text('last_message_preview')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['eitaa_account_id', 'peer_type', 'peer_id']);
            $table->index(['eitaa_account_id', 'last_message_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eitaa_conversations');
    }
};

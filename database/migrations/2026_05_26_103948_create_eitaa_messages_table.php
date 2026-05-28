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
        Schema::create('eitaa_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eitaa_conversation_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('eitaa_message_id')->nullable();
            $table->string('sender_eitaa_user_id')->nullable();
            $table->boolean('outgoing')->default(false);
            $table->text('body')->nullable();
            $table->string('status')->default('sent');
            $table->text('failure_reason')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['eitaa_conversation_id', 'eitaa_message_id']);
            $table->index(['eitaa_conversation_id', 'sent_at']);
            $table->index(['eitaa_conversation_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eitaa_messages');
    }
};

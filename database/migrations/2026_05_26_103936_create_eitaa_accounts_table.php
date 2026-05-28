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
        Schema::create('eitaa_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('eitaa_user_id')->nullable();
            $table->string('access_hash')->nullable();
            $table->string('phone', 32);
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->text('token')->nullable();
            $table->text('imei')->nullable();
            $table->string('status')->default('connected');
            $table->timestamp('token_refreshed_at')->nullable();
            $table->timestamp('contacts_synced_at')->nullable();
            $table->timestamp('dialogs_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'phone']);
            $table->unique(['user_id', 'eitaa_user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eitaa_accounts');
    }
};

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
        Schema::create('eitaa_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eitaa_account_id')->constrained()->cascadeOnDelete();
            $table->string('eitaa_user_id');
            $table->string('access_hash')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->boolean('is_self')->default(false);
            $table->boolean('is_contact')->default(false);
            $table->boolean('is_mutual_contact')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['eitaa_account_id', 'eitaa_user_id']);
            $table->index(['eitaa_account_id', 'phone']);
            $table->index(['eitaa_account_id', 'username']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eitaa_contacts');
    }
};

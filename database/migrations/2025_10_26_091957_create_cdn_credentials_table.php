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
        Schema::create('cdn_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('cdn_id')->constrained()->cascadeOnDelete();
            $table->uuid('user_id')->constrained()->cascadeOnDelete();
            $table->text('api_key'); // Encrypted
            $table->text('api_secret')->nullable(); // Encrypted
            $table->json('additional_config')->nullable();
            $table->timestamps();

            $table->index('cdn_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cdn_credentials');
    }
};

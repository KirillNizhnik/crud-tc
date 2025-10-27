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
        Schema::create('server_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('server_id')->constrained()->cascadeOnDelete();
            $table->uuid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['ssh', 'ftp', 'sftp'])->default('ssh');
            $table->string('username');
            $table->text('password')->nullable(); // Encrypted
            $table->integer('port')->default(22);
            $table->text('private_key')->nullable(); // Encrypted
            $table->timestamps();

            $table->index('server_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('server_credentials');
    }
};

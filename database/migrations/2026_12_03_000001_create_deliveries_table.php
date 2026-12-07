<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('client_name', 120);
            $table->string('client_email', 160)->nullable();
            $table->text('message')->nullable();
            $table->timestamp('expires_at');
            $table->unsignedSmallInteger('max_downloads')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->string('password_hash')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};

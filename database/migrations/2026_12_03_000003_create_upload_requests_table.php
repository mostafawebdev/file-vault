<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('client_name', 120);
            $table->text('note')->nullable();
            $table->timestamp('expires_at');
            $table->unsignedSmallInteger('max_files')->default(5);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('client_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_request_id')->constrained()->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->unsignedBigInteger('size_bytes');
            $table->string('mime', 120);
            $table->string('uploader_ip_hash', 64)->nullable();
            $table->timestamp('uploaded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_uploads');
        Schema::dropIfExists('upload_requests');
    }
};

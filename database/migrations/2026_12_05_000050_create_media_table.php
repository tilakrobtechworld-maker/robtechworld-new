<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_name');
            // Path relative to the disk root. Disk "public" = storage/app/public (uploads).
            // Disk "site" = public/ folder (legacy imported images, e.g. images/blog/xxx.jpg).
            $table->string('file_path');
            $table->string('disk', 30)->default('public');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->timestamps();

            $table->index('file_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};

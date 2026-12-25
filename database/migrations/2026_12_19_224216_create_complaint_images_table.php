<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->string('original_path');           // private disk (has EXIF)
            $table->string('display_path');            // public disk (metadata removed)
            $table->string('phash', 64)->nullable();   // hex perceptual hash
            $table->string('hash_algorithm', 20)->nullable();
            $table->decimal('exif_latitude', 10, 7)->nullable();
            $table->decimal('exif_longitude', 10, 7)->nullable();
            $table->timestamp('exif_taken_at')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_images');
    }
};

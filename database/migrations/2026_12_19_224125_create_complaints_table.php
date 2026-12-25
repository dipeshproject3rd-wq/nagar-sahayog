<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // e.g. NS-2026-000123
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->text('description');
            $table->unsignedTinyInteger('ward_no')->nullable();
            $table->string('landmark')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('location_source', 10);
            $table->string('status', 20)->default('pending');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('suspected_duplicate_of')->nullable()->constrained('complaints')->nullOnDelete();
            $table->unsignedSmallInteger('suspected_duplicate_distance')->nullable();
            $table->foreignId('duplicate_of')->nullable()->constrained('complaints')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category_id']);
            $table->index(['latitude', 'longitude']);
            $table->index('ward_no');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('image_file_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('original_name');
            $table->timestamps();

            $table->unique(['user_id', 'image_file_id']);
            $table->index(['user_id', 'id']);
            $table->index('image_file_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};

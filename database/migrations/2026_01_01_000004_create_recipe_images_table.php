<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Изображения рецепта.
 * original_path — оригинал без водяного знака (приватный диск, нужен для перерисовки знака),
 * path          — картинка с водяным знаком (публичная),
 * thumbnail     — миниатюра 350x200 webp с водяным знаком (публичная).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('original_path');
            $table->string('path');
            $table->string('thumbnail');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_images');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Рецепты. softDeletes() добавляет колонку deleted_at —
 * так реализовано «удаление с возможностью восстановления».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: категорию с рецептами удалить нельзя даже на уровне БД
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 20);
            $table->string('description', 250);
            $table->unsignedInteger('cooking_time'); // в минутах
            $table->string('difficulty', 10);        // легко / средне / сложно
            $table->decimal('price', 10, 2)->default(0); // 0 = бесплатный рецепт
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};

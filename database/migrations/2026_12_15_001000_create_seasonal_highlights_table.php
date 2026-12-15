<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_highlights', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('ribbon_text', 300);
            $table->string('badge_label', 80)->nullable();
            $table->string('subtitle', 300)->nullable();
            $table->longText('reflection')->nullable();
            $table->string('bible_verse', 400)->nullable();
            $table->string('theme_color', 20)->default('gold');
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->boolean('repeat_annually')->default(false)->index();
            $table->unsignedInteger('priority')->default(1)->index();
            $table->boolean('is_active')->default(true)->index();

            // Bloque 1: Escena Interactiva Antes / Después
            $table->boolean('has_interactive_scene')->default(false);
            $table->string('scene_before_image')->nullable();
            $table->string('scene_after_image')->nullable();
            $table->string('scene_action_label', 150)->nullable();
            $table->string('scene_revealed_message', 500)->nullable();
            $table->string('scene_effect', 30)->default('golden_dawn');

            // Bloque 2: Camino por Días / Novena
            $table->json('daily_steps')->nullable();

            // Bloque 3: Trivia Bíblica
            $table->json('trivia_questions')->nullable();

            // Bloque 4: Reto / Compromiso Comunitario
            $table->string('challenge_text', 500)->nullable();
            $table->string('challenge_button_label', 120)->nullable();
            $table->unsignedInteger('challenge_participants_count')->default(0);

            // Botón CTA externo opcional
            $table->string('cta_label', 120)->nullable();
            $table->string('cta_url', 2048)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_highlights');
    }
};

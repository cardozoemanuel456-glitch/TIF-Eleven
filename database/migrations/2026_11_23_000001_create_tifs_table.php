<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repositorio académico de TIF (Jira SCRUM-34 a SCRUM-40).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tifs', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 200);
            $table->text('descripcion')->nullable();
            // Un integrante por línea: los autores pueden ser egresados sin cuenta en Eleven.
            $table->text('integrantes')->nullable();
            $table->unsignedSmallInteger('cohorte')->nullable()->index();
            $table->string('tutor', 150)->nullable()->index();
            $table->string('palabras_clave', 300)->nullable();
            $table->string('repositorio_url', 500)->nullable();
            $table->string('documentacion_url', 500)->nullable();

            $table->string('estado', 20)->default('pendiente')->index();
            $table->text('motivo_rechazo')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_en')->nullable();
            $table->timestamp('publicado_en')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tecnologias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->timestamps();
        });

        Schema::create('tecnologia_tif', function (Blueprint $table) {
            $table->foreignId('tif_id')->constrained('tifs')->cascadeOnDelete();
            $table->foreignId('tecnologia_id')->constrained('tecnologias')->cascadeOnDelete();
            $table->primary(['tif_id', 'tecnologia_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tecnologia_tif');
        Schema::dropIfExists('tecnologias');
        Schema::dropIfExists('tifs');
    }
};

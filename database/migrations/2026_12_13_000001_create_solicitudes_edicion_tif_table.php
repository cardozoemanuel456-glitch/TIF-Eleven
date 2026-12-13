<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos del alumno para editar un TIF ya publicado. Un profesor los aprueba o rechaza.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_edicion_tif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tif_id')->constrained('tifs')->cascadeOnDelete();
            $table->foreignId('solicitado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo');
            $table->string('estado', 20)->default('pendiente')->index();
            $table->text('respuesta')->nullable();
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelta_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_edicion_tif');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones_institucionales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_docente', 150)->default('Prof. Docente Titular');
            $table->string('especialidad', 150)->nullable();
            $table->string('colegio', 150)->nullable();
            $table->string('unidad_educativa', 150)->default('Unidad Educativa Institucional');
            $table->string('distrito_educativo', 150)->nullable();
            $table->string('director', 150)->nullable();
            $table->unsignedSmallInteger('gestion_actual')->default(2026);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones_institucionales');
    }
};

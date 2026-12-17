<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->string('criterio', 40)->default('saber');
            $table->date('fecha')->nullable();
            $table->decimal('puntaje_maximo', 6, 2)->default(100.00);
            $table->decimal('peso_porcentual', 5, 2)->default(25.00);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->text('descripcion')->nullable();
            $table->timestamps();

            $table->index(['curso_id', 'materia_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones');
    }
};

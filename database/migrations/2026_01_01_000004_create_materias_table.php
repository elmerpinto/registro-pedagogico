<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->string('codigo', 20);
            $table->string('nombre', 120);
            $table->string('area', 100)->nullable();
            $table->foreignId('docente_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('docente_nombre', 120)->nullable();
            $table->unsignedTinyInteger('horas_semanales')->default(4);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['curso_id', 'codigo']);
            $table->index(['curso_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materias');
    }
};

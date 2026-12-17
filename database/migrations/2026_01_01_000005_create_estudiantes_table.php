<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero_lista')->default(1);
            $table->string('codigo_rude', 30)->nullable();
            $table->string('apellidos', 120);
            $table->string('nombres', 120);
            $table->string('documento_identidad', 30)->nullable();
            $table->string('genero', 10)->nullable();
            $table->string('email_apoderado', 120)->nullable();
            $table->string('telefono_apoderado', 30)->nullable();
            $table->string('estado', 20)->default('activo');
            $table->timestamps();

            $table->index(['curso_id', 'numero_lista']);
            $table->index(['curso_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};

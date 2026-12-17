<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero_pdc', 20)->nullable();
            $table->string('especialidad', 150);
            $table->string('anio_escolaridad', 80);
            $table->string('trimestre', 80)->nullable();
            $table->string('fecha', 80)->nullable();
            $table->text('contenidos');
            $table->json('payload_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planificaciones');
    }
};

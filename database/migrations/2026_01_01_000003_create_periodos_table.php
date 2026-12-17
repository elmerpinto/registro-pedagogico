<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->string('codigo', 20);
            $table->string('nombre', 80);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->decimal('peso_porcentual', 5, 2)->default(33.33);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('cerrado')->default(false);
            $table->timestamps();

            $table->unique(['curso_id', 'codigo']);
            $table->index(['curso_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos');
    }
};

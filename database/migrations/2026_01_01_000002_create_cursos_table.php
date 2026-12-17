<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 100);
            $table->string('paralelo', 15)->default('A');
            $table->string('nivel', 100)->default('Educación Secundaria Comunitaria Productiva');
            $table->unsignedSmallInteger('gestion')->default(2026);
            $table->string('turno', 30)->default('Mañana');
            $table->foreignId('docente_tutor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('nota_aprobacion', 5, 2)->default(51.00);
            $table->decimal('nota_maxima', 5, 2)->default(100.00);
            $table->decimal('umbral_asistencia_minima', 5, 2)->default(80.00);
            $table->boolean('activo')->default(true);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['gestion', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};

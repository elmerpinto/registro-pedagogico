<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->unsignedTinyInteger('anio_escolaridad')->default(6)->after('codigo');
            $table->index(['gestion', 'anio_escolaridad', 'paralelo']);
        });

        Schema::table('estudiantes', function (Blueprint $table) {
            $table->string('nombre_completo', 200)->nullable()->after('codigo_rude');
            $table->string('direccion', 255)->nullable()->after('telefono_apoderado');
        });
    }

    public function down(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->dropIndex(['gestion', 'anio_escolaridad', 'paralelo']);
            $table->dropColumn('anio_escolaridad');
        });

        Schema::table('estudiantes', function (Blueprint $table) {
            $table->dropColumn(['nombre_completo', 'direccion']);
        });
    }
};

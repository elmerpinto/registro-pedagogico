<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('configuraciones_institucionales', 'colegio')) {
            Schema::table('configuraciones_institucionales', function (Blueprint $table) {
                $table->dropColumn('colegio');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('configuraciones_institucionales', 'colegio')) {
            Schema::table('configuraciones_institucionales', function (Blueprint $table) {
                $table->string('colegio', 150)->nullable()->after('especialidad');
            });
        }
    }
};

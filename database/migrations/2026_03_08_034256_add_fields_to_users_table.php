<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Agregamos las columnas nuevas a la tabla que ya existe
            $table->string('institucion')->after('password');
            $table->string('nivel')->after('institucion');
            $table->string('licenciatura')->after('nivel');
            $table->tinyInteger('semestre')->nullable()->after('licenciatura');
            $table->string('tipo_inscripcion')->after('semestre');
            $table->enum('rol', ['admin', 'alumno'])->default('alumno')->after('tipo_inscripcion');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'institucion',
                'nivel',
                'licenciatura',
                'semestre',
                'tipo_inscripcion',
                'rol',
            ]);
        });
    }
};

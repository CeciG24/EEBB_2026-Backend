<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE users SET tipo_inscripcion = 'asistente' WHERE tipo_inscripcion IS NULL OR tipo_inscripcion = ''");

        DB::statement("ALTER TABLE users MODIFY tipo_inscripcion ENUM('asistente','participante_activo','experiencia_total','admin') NOT NULL DEFAULT 'asistente'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY tipo_inscripcion VARCHAR(255) NOT NULL");
    }
};

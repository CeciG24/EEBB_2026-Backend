<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade');  // si se borra el user, se borra su inscripción

            $table->enum('tipo', [
                'asistente',
                'participante_activo',
                'experiencia_total',
            ]);

            // Solo aplica cuando tipo = 'asistente'
            $table->enum('nivel', ['preparatoria', 'universidad'])->nullable();

            $table->decimal('monto', 8, 2); // 150.00 / 300.00 / 450.00 / 600.00

            $table->enum('estado', [
                'pendiente',
                'confirmado',
                'rechazado',
            ])->default('pendiente');

            $table->string('ruta_comprobante')->nullable(); // se llena cuando el alumno sube el archivo

            $table->timestamp('fecha_confirmacion')->nullable(); // se llena cuando el admin valida

            $table->foreignId('validado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete(); // si se borra el admin, el campo queda null

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};

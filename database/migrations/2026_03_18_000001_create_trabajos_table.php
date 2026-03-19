<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trabajos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade');

            $table->enum('tipo_convocatoria', [
                'concurso_carteles',
                'feria_innovacion',
                'muro_arte',
            ]);

            $table->string('ruta_archivo');

            $table->enum('estado', [
                'pendiente',
                'aceptado',
                'rechazado',
            ])->default('pendiente');

            $table->text('comentario_admin')->nullable();
            $table->timestamp('fecha_revision')->nullable();

            $table->foreignId('revisado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['user_id', 'tipo_convocatoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trabajos');
    }
};

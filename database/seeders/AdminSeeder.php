<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@eebb2026.com'],
            [
                'name'              => 'Administrador EEBB 2026',
                'password'          => Hash::make('admin123456'),
                'institucion'       => 'BUAP',
                'nivel'             => 'universidad',
                'licenciatura'      => 'Coordinación',
                'semestre'          => null,
                'tipo_inscripcion'  => 'asistente',
                'rol'               => 'admin',
            ]
        );
    }
}

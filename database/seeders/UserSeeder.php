<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Inscripcion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name'              => 'Juan Pérez García',
                'email'             => 'juan.perez@buap.mx',
                'password'          => Hash::make('password123'),
                'institucion'       => 'BUAP',
                'nivel'             => 'universidad',
                'licenciatura'      => 'Ingeniería en Biotecnología',
                'semestre'          => 5,
                'tipo_inscripcion'  => 'participante_activo',
                'rol'               => 'alumno',
                'tipo_inscripcion_enum' => 'participante_activo',
                'nivel_enum'        => 'universidad',
            ],
            [
                'name'              => 'María López Rodríguez',
                'email'             => 'maria.lopez@unam.mx',
                'password'          => Hash::make('password123'),
                'institucion'       => 'UNAM',
                'nivel'             => 'universidad',
                'licenciatura'      => 'Biología',
                'semestre'          => 7,
                'tipo_inscripcion'  => 'experiencia_total',
                'rol'               => 'alumno',
                'tipo_inscripcion_enum' => 'experiencia_total',
                'nivel_enum'        => 'universidad',
            ],
            [
                'name'              => 'Carlos Mendoza Sánchez',
                'email'             => 'carlos.mendoza@itesm.mx',
                'password'          => Hash::make('password123'),
                'institucion'       => 'ITESM',
                'nivel'             => 'preparatoria',
                'licenciatura'      => 'Preparatoria',
                'semestre'          => null,
                'tipo_inscripcion'  => 'asistente',
                'rol'               => 'alumno',
                'tipo_inscripcion_enum' => 'asistente',
                'nivel_enum'        => 'preparatoria',
            ],
            [
                'name'              => 'Sofía García Morales',
                'email'             => 'sofia.garcia@uv.mx',
                'password'          => Hash::make('password123'),
                'institucion'       => 'Universidad Veracruzana',
                'nivel'             => 'universidad',
                'licenciatura'      => 'Química',
                'semestre'          => 6,
                'tipo_inscripcion'  => 'participante_activo',
                'rol'               => 'alumno',
                'tipo_inscripcion_enum' => 'participante_activo',
                'nivel_enum'        => 'universidad',
            ],
            [
                'name'              => 'Roberto Flores Delgado',
                'email'             => 'roberto.flores@ipn.mx',
                'password'          => Hash::make('password123'),
                'institucion'       => 'IPN',
                'nivel'             => 'universidad',
                'licenciatura'      => 'Ing. Genómica',
                'semestre'          => 8,
                'tipo_inscripcion'  => 'experiencia_total',
                'rol'               => 'alumno',
                'tipo_inscripcion_enum' => 'experiencia_total',
                'nivel_enum'        => 'universidad',
            ],
        ];

        // Precios para inscripciones
        $precios = [
            'asistente' => [
                'preparatoria' => 150,
                'universidad'  => 300,
            ],
            'participante_activo' => [
                'preparatoria' => 450,
                'universidad'  => 450,
            ],
            'experiencia_total' => [
                'preparatoria' => 600,
                'universidad'  => 600,
            ],
        ];

        foreach ($users as $userData) {
            $tipo = $userData['tipo_inscripcion_enum'];
            $nivel = $userData['nivel_enum'];
            
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name'              => $userData['name'],
                    'password'          => $userData['password'],
                    'institucion'       => $userData['institucion'],
                    'nivel'             => $userData['nivel'],
                    'licenciatura'      => $userData['licenciatura'],
                    'semestre'          => $userData['semestre'],
                    'tipo_inscripcion'  => $userData['tipo_inscripcion'],
                    'rol'               => $userData['rol'],
                ]
            );

            // Crear inscripción si no existe
            Inscripcion::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'tipo'   => $tipo,
                    'nivel'  => $nivel,
                    'monto'  => $precios[$tipo][$nivel] ?? 0,
                    'estado' => 'pendiente',
                ]
            );
        }
    }
}


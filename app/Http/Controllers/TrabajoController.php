<?php

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use App\Models\Trabajo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrabajoController extends Controller
{
    public function index(Request $request)
    {
        $trabajos = Trabajo::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($trabajos);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tipo_convocatoria' => 'required|in:concurso_carteles,feria_innovacion,muro_arte',
            'archivo' => 'required|file|max:10240',
        ]);

        $extension = strtolower($request->file('archivo')->getClientOriginalExtension());
        $permitidas = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($extension, $permitidas, true)) {
            return response()->json([
                'error' => 'Formato no permitido. Usa PDF, JPG, JPEG o PNG.',
            ], 422);
        }

        $user = $request->user();

        $inscripcion = Inscripcion::where('user_id', $user->id)->first();
        if (!$inscripcion) {
            return response()->json(['error' => 'No tienes una inscripción registrada.'], 404);
        }

        if (in_array($user->tipo_inscripcion, ['asistente', 'participante_activo', 'experiencia_total'], true)
            && $inscripcion->tipo !== $user->tipo_inscripcion) {
            $inscripcion->update(['tipo' => $user->tipo_inscripcion]);
            $inscripcion = $inscripcion->fresh();
        }

        if ($inscripcion->estado !== 'confirmado') {
            return response()->json(['error' => 'Tu inscripción aún no está confirmada.'], 422);
        }

        if (!in_array($inscripcion->tipo, ['participante_activo', 'experiencia_total'], true)) {
            return response()->json(['error' => 'Tu plan no permite subir trabajos.'], 422);
        }

        if ($inscripcion->tipo === 'participante_activo') {
            $otroTrabajo = Trabajo::where('user_id', $user->id)
                ->where('tipo_convocatoria', '!=', $validated['tipo_convocatoria'])
                ->exists();

            if ($otroTrabajo) {
                return response()->json([
                    'error' => 'Tu plan Participante Activo permite una sola convocatoria.',
                ], 422);
            }
        }

        $trabajo = Trabajo::where('user_id', $user->id)
            ->where('tipo_convocatoria', $validated['tipo_convocatoria'])
            ->first();

        if ($trabajo && $trabajo->estado === 'aceptado') {
            return response()->json([
                'error' => 'Este trabajo ya fue aceptado y no puede modificarse.',
            ], 422);
        }

        if ($trabajo && $trabajo->estado === 'pendiente') {
            return response()->json([
                'error' => 'Tu trabajo está en revisión. Solo puedes reemplazarlo si es rechazado.',
            ], 422);
        }

        if ($trabajo && $trabajo->ruta_archivo) {
            Storage::disk('public')->delete($trabajo->ruta_archivo);
        }

        $path = $request->file('archivo')->store("trabajos/{$user->id}", 'public');

        if (!$trabajo) {
            $trabajo = Trabajo::create([
                'user_id' => $user->id,
                'tipo_convocatoria' => $validated['tipo_convocatoria'],
                'ruta_archivo' => $path,
                'estado' => 'pendiente',
            ]);
        } else {
            $trabajo->update([
                'ruta_archivo' => $path,
                'estado' => 'pendiente',
                'comentario_admin' => null,
                'fecha_revision' => null,
                'revisado_por' => null,
            ]);
        }

        return response()->json($trabajo->fresh()->load(['alumno', 'revisor']));
    }

    public function listarAdmin(Request $request)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $query = Trabajo::with(['alumno', 'revisor'])
            ->orderBy('created_at', 'desc');

        if ($request->has('estado') && $request->estado !== '') {
            $query->where('estado', $request->estado);
        }

        if ($request->has('tipo') && $request->tipo !== '') {
            $query->where('tipo_convocatoria', $request->tipo);
        }

        return response()->json($query->paginate(15));
    }

    public function cambiarEstadoAdmin(Request $request, int $id)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $validated = $request->validate([
            'estado' => 'required|in:aceptado,rechazado',
            'comentario_admin' => 'nullable|string|max:1000',
        ]);

        $trabajo = Trabajo::find($id);
        if (!$trabajo) {
            return response()->json(['error' => 'Trabajo no encontrado.'], 404);
        }

        $trabajo->update([
            'estado' => $validated['estado'],
            'comentario_admin' => $validated['comentario_admin'] ?? null,
            'fecha_revision' => now(),
            'revisado_por' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Estado del trabajo actualizado correctamente.',
            'trabajo' => $trabajo->fresh()->load(['alumno', 'revisor']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InscripcionController extends Controller
{
    /**
     * Obtener inscripción del usuario autenticado
     */
    public function miInscripcion(Request $request)
    {
        $inscripcion = Inscripcion::where('user_id', $request->user()->id)
            ->with(['alumno', 'validador'])
            ->first();

        if (!$inscripcion) {
            return response()->json([
                'error' => 'No tienes una inscripción registrada.',
            ], 404);
        }

        return response()->json($inscripcion);
    }

    /**
     * Actualizar estado de inscripción e intentar subir comprobante
     */
    public function actualizarInscripcion(Request $request)
    {
        $inscripcion = Inscripcion::where('user_id', $request->user()->id)->first();

        if (!$inscripcion) {
            return response()->json([
                'error' => 'No tienes una inscripción registrada.',
            ], 404);
        }

        $validated = $request->validate([
            'ruta_comprobante' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $data = [];

        if ($request->hasFile('ruta_comprobante')) {
            // Eliminar comprobante anterior si existe
            if ($inscripcion->ruta_comprobante) {
                Storage::disk('public')->delete($inscripcion->ruta_comprobante);
            }

            // Guardar nuevo comprobante en storage/app/public/comprobantes
            $path = $request->file('ruta_comprobante')
                ->store('comprobantes', 'public');
            $data['ruta_comprobante'] = $path;
            // El estado sigue siendo "pendiente" hasta que el admin confirme o rechace
        }

        $inscripcion->update($data);

        return response()->json([
            'message' => 'Comprobante subido correctamente.',
            'inscripcion' => $inscripcion->fresh()->load(['alumno', 'validador']),
        ]);
    }

    /**
     * Listar todas las inscripciones (solo para admin)
     */
    public function listar(Request $request)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $query = Inscripcion::with(['alumno', 'validador'])
            ->orderBy('created_at', 'desc');

        // Filtrar por estado
        if ($request->has('estado') && $request->estado !== '') {
            $query->where('estado', $request->estado);
        }

        // Filtrar por tipo
        if ($request->has('tipo') && $request->tipo !== '') {
            $query->where('tipo', $request->tipo);
        }

        // Paginar (15 por página)
        $inscripciones = $query->paginate(15);

        return response()->json($inscripciones);
    }

    /**
     * Validar inscripción (solo para admin)
     */
    public function validar(Request $request, $id)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $inscripcion = Inscripcion::find($id);

        if (!$inscripcion) {
            return response()->json(['error' => 'Inscripción no encontrada.'], 404);
        }

        $inscripcion->update([
            'estado'           => 'confirmado',
            'fecha_confirmacion' => now(),
            'validado_por'     => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Inscripción validada correctamente.',
            'inscripcion' => $inscripcion->load('alumno', 'validador'),
        ]);
    }

    /**
     * Cambiar estado de inscripción (solo para admin)
     */
    public function cambiarEstado(Request $request, $id)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $inscripcion = Inscripcion::find($id);

        if (!$inscripcion) {
            return response()->json(['error' => 'Inscripción no encontrada.'], 404);
        }

        $validated = $request->validate([
            'estado' => 'required|in:pendiente,confirmado,rechazada',
        ]);

        $data = ['estado' => $validated['estado']];
        if ($validated['estado'] === 'confirmado') {
            $data['fecha_confirmacion'] = now();
            $data['validado_por'] = $request->user()->id;
        } elseif ($validated['estado'] === 'rechazada') {
            // Cuando se rechaza, se elimina el comprobante para que el usuario suba uno nuevo
            if ($inscripcion->ruta_comprobante) {
                Storage::disk('public')->delete($inscripcion->ruta_comprobante);
                $data['ruta_comprobante'] = null;
            }
        }

        $inscripcion->update($data);

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'inscripcion' => $inscripcion->load('alumno', 'validador'),
        ]);
    }

    /**
     * Rechazar inscripción (solo para admin)
     */
    public function rechazar(Request $request, $id)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $inscripcion = Inscripcion::find($id);

        if (!$inscripcion) {
            return response()->json(['error' => 'Inscripción no encontrada.'], 404);
        }

        $inscripcion->update(['estado' => 'rechazada']);

        return response()->json([
            'message' => 'Inscripción rechazada.',
            'inscripcion' => $inscripcion,
        ]);
    }

    /**
     * Obtener estadísticas (solo para admin)
     */
    public function estadisticas(Request $request)
    {
        if (!$request->user()->esAdmin()) {
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $total = Inscripcion::count();
        $pendientes = Inscripcion::where('estado', 'pendiente')->count();
        $confirmados = Inscripcion::where('estado', 'confirmado')->count();
        $rechazados = Inscripcion::where('estado', 'rechazada')->count();
        $recaudado = Inscripcion::where('estado', 'confirmado')->sum('monto');
        
        $por_tipo = Inscripcion::select('tipo')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('tipo')
            ->get()
            ->toArray();

        return response()->json([
            'total' => $total,
            'pendientes' => $pendientes,
            'confirmados' => $confirmados,
            'rechazados' => $rechazados,
            'recaudado' => (float) $recaudado,
            'por_tipo' => $por_tipo,
        ]);
    }
}

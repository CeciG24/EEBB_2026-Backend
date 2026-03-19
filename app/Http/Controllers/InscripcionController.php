<?php

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InscripcionController extends Controller
{
    private function calcularMonto(string $tipo, string $nivel): float
    {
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

        return $precios[$tipo][$nivel] ?? 0;
    }

    private function sincronizarInscripcionConUsuario(Inscripcion $inscripcion, Request $request): Inscripcion
    {
        $tipoUsuario = $request->user()->tipo_inscripcion;
        $nivelUsuario = $request->user()->nivel;

        if (!in_array($tipoUsuario, ['asistente', 'participante_activo', 'experiencia_total'], true)) {
            return $inscripcion;
        }

        $cambios = [];
        if ($inscripcion->tipo !== $tipoUsuario) {
            $cambios['tipo'] = $tipoUsuario;
        }

        if ($inscripcion->nivel !== $nivelUsuario) {
            $cambios['nivel'] = $nivelUsuario;
        }

        $montoEsperado = $this->calcularMonto($tipoUsuario, $nivelUsuario);
        if ((float) $inscripcion->monto !== (float) $montoEsperado) {
            $cambios['monto'] = $montoEsperado;
        }

        if (!empty($cambios)) {
            $inscripcion->update($cambios);
            $inscripcion = $inscripcion->fresh();
        }

        return $inscripcion;
    }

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

        $inscripcion = $this->sincronizarInscripcionConUsuario($inscripcion, $request)->load(['alumno', 'validador']);

        return response()->json($inscripcion);
    }

    /**
     * Actualizar estado de inscripción e intentar subir comprobante
     */
    public function actualizarInscripcion(Request $request)
    {
        \Log::info('[InscripcionController] Solicitud recibida', [
            'user_id' => $request->user()->id,
            'has_file' => $request->hasFile('ruta_comprobante'),
            'files' => $request->files->keys(),
        ]);

        $inscripcion = Inscripcion::where('user_id', $request->user()->id)->first();

        if (!$inscripcion) {
            \Log::warning(' No se encontró inscripción para user_id:', ['user_id' => $request->user()->id]);
            return response()->json([
                'error' => 'No tienes una inscripción registrada.',
            ], 404);
        }

        $inscripcion = $this->sincronizarInscripcionConUsuario($inscripcion, $request);

        $validated = $request->validate([
            'ruta_comprobante' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        \Log::info('Validación exitosa', [
            'validated' => $validated,
        ]);

        $data = [];

        if ($request->hasFile('ruta_comprobante')) {
            \Log::info('Archivo detectado', [
                'original_name' => $request->file('ruta_comprobante')->getClientOriginalName(),
                'size' => $request->file('ruta_comprobante')->getSize(),
                'mime_type' => $request->file('ruta_comprobante')->getMimeType(),
            ]);

            // Eliminar comprobante anterior si existe
            if ($inscripcion->ruta_comprobante) {
                \Log::info('Eliminando comprobante anterior:', ['path' => $inscripcion->ruta_comprobante]);
                Storage::disk('public')->delete($inscripcion->ruta_comprobante);
            }

            // Guardar nuevo comprobante en storage/app/public/comprobantes
            $path = $request->file('ruta_comprobante')
                ->store('comprobantes', 'public');
            
            \Log::info('Archivo guardado exitosamente', [
                'path' => $path,
                'full_path' => Storage::disk('public')->path($path),
                'exists' => Storage::disk('public')->exists($path),
            ]);

            $data['ruta_comprobante'] = $path;
            
            // Si el estado anterior era "rechazado", cambiar a "pendiente" para que admin revise de nuevo
            if ($inscripcion->estado === 'rechazado') {
                \Log::info('Cambio de estado: rechazado → pendiente (nuevo comprobante subido)', [
                    'id' => $inscripcion->id,
                    'usuario' => $inscripcion->alumno->name,
                ]);
                $data['estado'] = 'pendiente';
            }
        } else {
            \Log::warning('No hay archivo en la solicitud');
        }

        $inscripcion->update($data);
        
        $inscripcionActualizada = $inscripcion->fresh()->load(['alumno', 'validador']);
        
        \Log::info('Inscripción actualizada', [
            'id' => $inscripcionActualizada->id,
            'ruta_comprobante' => $inscripcionActualizada->ruta_comprobante,
            'comprobante_url' => $inscripcionActualizada->comprobante_url,
        ]);

        return response()->json([
            'message' => 'Comprobante subido correctamente.',
            'inscripcion' => $inscripcionActualizada,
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
        \Log::info('[InscripcionController] Solicitud cambiarEstado', [
            'inscripcion_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        if (!$request->user()->esAdmin()) {
            \Log::warning(' Usuario no es admin');
            return response()->json([
                'error' => 'No tienes permisos para acceder a este recurso.',
            ], 403);
        }

        $inscripcion = Inscripcion::find($id);

        if (!$inscripcion) {
            \Log::warning(' Inscripción no encontrada', ['id' => $id]);
            return response()->json(['error' => 'Inscripción no encontrada.'], 404);
        }

        $validated = $request->validate([
            'estado' => 'required|in:pendiente,confirmado,rechazado',
        ]);

        \Log::info('Estado validado', ['estado' => $validated['estado']]);

        $data = ['estado' => $validated['estado']];
        if ($validated['estado'] === 'confirmado') {
            $data['fecha_confirmacion'] = now();
            $data['validado_por'] = $request->user()->id;
            \Log::info('Inscripción confirmada', ['admin' => $request->user()->name]);
        } elseif ($validated['estado'] === 'rechazado') {
            // Cuando se rechaza, se elimina el comprobante para que el usuario suba uno nuevo
            if ($inscripcion->ruta_comprobante) {
                \Log::info('Eliminando comprobante rechazado', ['path' => $inscripcion->ruta_comprobante]);
                Storage::disk('public')->delete($inscripcion->ruta_comprobante);
                $data['ruta_comprobante'] = null;
            }
        }

        $inscripcion->update($data);
        
        $inscripcionActualizada = $inscripcion->fresh()->load(['alumno', 'validador']);

        \Log::info('Estado cambio exitosamente', [
            'id' => $inscripcionActualizada->id,
            'nuevo_estado' => $inscripcionActualizada->estado,
            'comprobante' => $inscripcionActualizada->ruta_comprobante,
        ]);

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'inscripcion' => $inscripcionActualizada,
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

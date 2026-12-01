<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Solicitante;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SolicitanteController extends Controller
{
    /**
     * Devuelve solicitantes activos para apoyar el selector de Responsable que solicita.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));

        $solicitantes = Solicitante::query()
            ->where('estado', true)
            ->when($buscar !== '', function ($query) use ($buscar) {
                $terminos = preg_split('/\s+/', $buscar, -1, PREG_SPLIT_NO_EMPTY);

                $query->where(function ($q) use ($terminos) {
                    foreach ($terminos as $termino) {
                        $q->where('nombre', 'like', '%' . $termino . '%')
                          ->orWhere('cargo', 'like', '%' . $termino . '%');
                    }
                });
            })
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'cargo']);

        return response()->json($solicitantes);
    }

    /**
     * Registra un nuevo solicitante desde la interfaz de Registrar Salida.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'cargo'  => ['nullable', 'string', 'max:255'],
        ]);

        $nombre = trim($datos['nombre']);
        $nombreNormalizado = Str::lower($nombre);

        $duplicado = Solicitante::query()
            ->whereRaw('LOWER(nombre) = ?', [$nombreNormalizado])
            ->first();

        if ($duplicado) {
            return response()->json([
                'message'     => 'El solicitante ya se encuentra registrado en el sistema.',
                'errors'      => [
                    'nombre' => ['El solicitante ya se encuentra registrado en el sistema.'],
                ],
                'solicitante' => $duplicado->only(['id', 'nombre', 'cargo']),
            ], 422);
        }

        $solicitante = Solicitante::create([
            'nombre' => $nombre,
            'cargo'  => !empty($datos['cargo']) ? trim($datos['cargo']) : null,
            'estado' => true,
        ]);

        return response()->json([
            'message'     => 'Solicitante agregado correctamente.',
            'solicitante' => $solicitante->only(['id', 'nombre', 'cargo']),
        ], 201);
    }
}

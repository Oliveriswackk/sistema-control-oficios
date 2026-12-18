<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\FolioReservado;
use App\Services\Administracion\FoliosReservadosService;
use Illuminate\Http\Request;

class ReservadosController extends Controller
{
    public function index()
    {
        $folios = FolioReservado::with('coordinacion')
            ->where('estado', 'reservado')
            ->whereNull('numero_oficio')
            ->orderBy('coordinacion_id')
            ->orderBy('anio')
            ->orderBy('numero')
            ->get();

        return view('admin.reservados.index', compact('folios'));
    }

    public function previsualizar(
        Request $request,
        FoliosReservadosService $service
    ) {
        $validated = $request->validate([
            'folios' => ['required', 'array', 'min:1', 'max:500'],
            'folios.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $resultado = $service->previsualizar($validated['folios']);

        return response()->json([
            'success' => true,
            'data' => $resultado,
        ]);
    }

    public function liberar(
        Request $request,
        FoliosReservadosService $service
    ) {
        $validated = $request->validate([
            'folios' => ['required', 'array', 'min:1', 'max:500'],
            'folios.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $resultado = $service->liberar($validated['folios']);

        return response()->json([
            'success' => true,
            'message' => 'Los folios fueron liberados correctamente.',
            'data' => $resultado,
        ]);
    }
}

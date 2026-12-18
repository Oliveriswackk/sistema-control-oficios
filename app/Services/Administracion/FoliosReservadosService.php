<?php

namespace App\Services\Administracion;

use App\Models\BitacoraSistema;
use App\Models\ConsecutivoOficio;
use App\Models\FolioReservado;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoliosReservadosService
{
    
    public function previsualizar(array $ids): array
    {
        return DB::transaction(function () use ($ids) {
            $datos = $this->validarSeleccion($ids);

            return $this->formatearResultado($datos);
        });
    }

    /**
     * Libera los folios después de volver a validar la selección.
     */
    public function liberar(array $ids): array
    {
        return DB::transaction(function () use ($ids) {
            $datos = $this->validarSeleccion($ids);

            $folios = $datos['folios'];
            $consecutivo = $datos['consecutivo'];
            $numeros = $datos['numeros'];
            $primerNumero = $datos['primer_numero'];
            $nuevoUltimoNumero = $primerNumero - 1;

            $coordinacion = $folios->first()->coordinacion;

            $datosAnteriores = [
                'coordinacion_id' => $datos['coordinacion_id'],
                'coordinacion' => $coordinacion?->clave,
                'anio' => $datos['anio'],
                'ultimo_numero' => $datos['ultimo_numero'],
                'folios' => $numeros->all(),
                'cantidad' => $numeros->count(),
            ];

            // Se eliminan las reservas; no se crean oficios cancelados.
            FolioReservado::whereIn('id', $ids)->delete();

            $consecutivo->update([
                'ultimo_numero' => $nuevoUltimoNumero,
            ]);

            $datosNuevos = [
                'ultimo_numero' => $nuevoUltimoNumero,
                'siguiente_numero' => $nuevoUltimoNumero + 1,
            ];

            BitacoraSistema::create([
                'usuario_id' => auth()->id(),
                'modulo' => 'administracion.reservados',
                'accion' => 'folios_liberados',
                'entidad' => 'folios_reservados',
                'entidad_id' => null,
                'descripcion' => sprintf(
                    'Se liberaron %d folios reservados de la coordinación %s correspondientes a %d.',
                    $numeros->count(),
                    $coordinacion?->clave ?? $datos['coordinacion_id'],
                    $datos['anio']
                ),
                'datos_anteriores' => $datosAnteriores,
                'datos_nuevos' => $datosNuevos,
            ]);

            return $this->formatearResultado($datos);
        });
    }

   
    private function validarSeleccion(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids) || in_array(0, $ids, true)) {
            throw ValidationException::withMessages([
                'folios' => 'Selecciona al menos un folio válido.',
            ]);
        }

        if (count($ids) > 500) {
            throw ValidationException::withMessages([
                'folios' => 'No puedes liberar más de 500 folios por operación.',
            ]);
        }

        $foliosIniciales = FolioReservado::whereIn('id', $ids)->get();

        if ($foliosIniciales->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'folios' => 'Una o varias reservas ya no están disponibles. Actualiza la pantalla.',
            ]);
        }

        $coordinacionId = (int) $foliosIniciales->first()->coordinacion_id;
        $anio = (int) $foliosIniciales->first()->anio;

        foreach ($foliosIniciales as $folio) {
            if (
                (int) $folio->coordinacion_id !== $coordinacionId ||
                (int) $folio->anio !== $anio
            ) {
                throw ValidationException::withMessages([
                    'folios' => 'Solo puedes liberar folios de una misma coordinación y año.',
                ]);
            }
        }

        // Bloquea el consecutivo para evitar modificaciones simultáneas.
        $consecutivo = ConsecutivoOficio::where('coordinacion_id', $coordinacionId)
            ->where('anio', $anio)
            ->lockForUpdate()
            ->first();

        if (!$consecutivo) {
            throw ValidationException::withMessages([
                'folios' => 'No se encontró el consecutivo correspondiente.',
            ]);
        }

        // Vuelve a leer y bloquear las reservas seleccionadas.
        $folios = FolioReservado::with('coordinacion')
            ->whereIn('id', $ids)
            ->orderBy('numero')
            ->lockForUpdate()
            ->get();

        if ($folios->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'folios' => 'Las reservas cambiaron. Actualiza la pantalla e intenta nuevamente.',
            ]);
        }

        foreach ($folios as $folio) {
            if (
                $folio->estado !== 'reservado' ||
                $folio->numero_oficio !== null
            ) {
                throw ValidationException::withMessages([
                    'folios' => 'Uno o varios folios ya fueron utilizados o dejaron de estar disponibles.',
                ]);
            }
        }

        $numeros = $folios->pluck('numero')
            ->map(fn ($numero) => (int) $numero)
            ->sort()
            ->values();

        $primerNumero = (int) $numeros->first();
        $ultimoNumero = (int) $consecutivo->ultimo_numero;

        // La selección debe cubrir absolutamente todo el tramo final.
        $cantidadEsperada = $ultimoNumero - $primerNumero + 1;

        if (
            $cantidadEsperada <= 0 ||
            $cantidadEsperada !== $numeros->count()
        ) {
            throw ValidationException::withMessages([
                'folios' => 'No es posible liberar esta selección porque existen folios posteriores o intermedios que deben conservarse.',
            ]);
        }

        foreach ($numeros as $indice => $numero) {
            if ($numero !== $primerNumero + $indice) {
                throw ValidationException::withMessages([
                    'folios' => 'La selección contiene interrupciones en la secuencia. No se realizaron cambios.',
                ]);
            }
        }

        $ultimoOficio = DB::table('oficios')
            ->where('coordinacion_origen_id', $coordinacionId)
            ->where('tipo_oficio_id', 1)
            ->whereYear('fecha_oficio', $anio)
            ->max(DB::raw('CAST(consecutivo AS UNSIGNED)'));

        $ultimoOficio = (int) ($ultimoOficio ?? 0);

        if ($ultimoOficio >= $primerNumero) {
            throw ValidationException::withMessages([
                'folios' => 'Existen oficios registrados que impiden modificar este rango de forma segura.',
            ]);
        }

        return [
            'folios' => $folios,
            'consecutivo' => $consecutivo,
            'numeros' => $numeros,
            'primer_numero' => $primerNumero,
            'ultimo_numero' => $ultimoNumero,
            'coordinacion_id' => $coordinacionId,
            'anio' => $anio,
        ];
    }

    private function formatearResultado(array $datos): array
    {
        $coordinacion = $datos['folios']->first()->coordinacion;
        $nuevoUltimoNumero = $datos['primer_numero'] - 1;

        return [
            'cantidad' => $datos['numeros']->count(),
            'coordinacion' => $coordinacion?->clave ?? 'Coordinación',
            'anio' => $datos['anio'],
            'folios_liberados' => $datos['numeros']->all(),
            'ultimo_numero' => $nuevoUltimoNumero,
            'siguiente_numero' => $nuevoUltimoNumero + 1,
        ];
    }
}

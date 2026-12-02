<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Oficio;
use App\Models\OficioArchivo;
use App\Models\OficioArchivoVersion;
use App\Models\EstadoOficio;
use App\Services\OficioArchivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OficioArchivoController extends Controller
{
    public function store(
        Request $request,
        Oficio $oficio,
        OficioArchivoStorageService $archivoStorage
    )
    {
        
        $this->authorize('subirArchivo', $oficio);

        $request->validate([
            'archivo' => 'required|file|mimes:pdf|max:20480',
        ]);

        if (!$oficio->relacionDefinida()) {
            $mensaje =
                'Antes de subir el PDF, define la relación del oficio en Información. Esta confirmación es necesaria para evitar relaciones incorrectas y cierres automáticos indebidos.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $mensaje,
                ], 422);
            }

            return back()->with('error', $mensaje);
        }

        $file = $request->file('archivo');

        $hash = hash_file('sha256', $file->getRealPath());
        $nivelAcceso = $oficio->es_sensible
            ? 'privado'
            : 'publico';

        $rutaGuardada = null;

        try {
            DB::transaction(function () use (
                $oficio,
                $archivoStorage,
                $file,
                $hash,
                $nivelAcceso,
                &$rutaGuardada
            ): void {
                $archivo = OficioArchivo::firstOrCreate(
                    [
                        'oficio_id' => $oficio->id,
                    ],
                    [
                        'nombre_original' => $file->getClientOriginalName(),
                        'tipo_archivo' => $file->getClientMimeType(),
                        'nivel_acceso' => $nivelAcceso,
                    ]
                );

                $archivo->update([
                    'nombre_original' => $file->getClientOriginalName(),
                    'tipo_archivo' => $file->getClientMimeType(),
                    'nivel_acceso' => $nivelAcceso,
                ]);

                $ultimaVersion = $archivo->versiones()->max('version');
                $version = ($ultimaVersion ?? 0) + 1;
                $esReemplazo = $ultimaVersion != null;
                $versionAnteriorId = $esReemplazo
                    ? $archivo->versiones()
                        ->where('version', $ultimaVersion)
                        ->value('id')
                    : null;

                $path = $archivoStorage->storeUploaded($file, $oficio);
                $rutaGuardada = $path;

                $archivo->versiones()->update([
                    'es_actual' => false,
                ]);

                $versionArchivo = $archivo->versiones()->create([
                    'ruta' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'tamano' => $file->getSize(),
                    'hash_sha256' => $hash,
                    'version' => $version,
                    'es_actual' => true,
                    'es_publica' => !$oficio->es_sensible,
                    'subido_por_id' => auth()->id(),
                ]);

                $tipoOficioClave = $oficio->tipo?->clave
                    ?? $oficio->tipo()->value('clave');

                if (
                    !$oficio->es_sensible &&
                    $tipoOficioClave === 'enviado' &&
                    !$oficio->requiere_respuesta &&
                    (int) $oficio->estado_id === EstadoOficio::REGISTRADO
                ) {
                    $estadoAnterior = $oficio->estado_id;
                    $cerradoAnterior = $oficio->cerrado_en;

                    $oficio->update([
                        'estado_id' => EstadoOficio::CERRADO,
                        'cerrado_en' => now(),
                    ]);

                    $oficio->registrarEvento(
                        'oficio_cerrado_automaticamente',
                        'Oficio enviado cerrado automáticamente al contar con un PDF vigente y no requerir respuesta.',
                        $estadoAnterior,
                        EstadoOficio::CERRADO,
                        'oficio_archivo',
                        (int) $archivo->id,
                        \App\Models\OficioHistorial::TIPO_ACTOR_PROCESO,
                        [
                            'cerrado_en' => [
                                'anterior' => $cerradoAnterior,
                                'nuevo' => $oficio->cerrado_en,
                            ],
                            'version_archivo_id' => [
                                'anterior' => null,
                                'nuevo' => (int) $versionArchivo->id,
                            ],
                        ]
                    );
                }

                $oficio->registrarEvento(
                    $esReemplazo
                        ? 'archivo_reemplazado'
                        : 'archivo_subido',
                    $esReemplazo
                        ? "Se reemplazó el documento principal (versión {$version})"
                        : 'Se cargó el documento principal del oficio',
                    null,
                    null,
                    'oficio_archivo',
                    (int) $archivo->id,
                    \App\Models\OficioHistorial::TIPO_ACTOR_HUMANO,
                    [
                        'version_archivo_id' => [
                            'anterior' => $versionAnteriorId,
                            'nuevo' => (int) $versionArchivo->id,
                        ],
                        'version' => [
                            'anterior' => $ultimaVersion,
                            'nuevo' => $version,
                        ],
                        'hash_sha256' => [
                            'anterior' => null,
                            'nuevo' => $hash,
                        ],
                    ]
                );
            });
        } catch (\Throwable $exception) {
            if ($rutaGuardada !== null) {
                try {
                    $eliminado = Storage::disk(
                        $archivoStorage->diskFor($oficio)
                    )->delete($rutaGuardada);
                } catch (\Throwable $errorLimpieza) {
                    report($errorLimpieza);

                    throw new \RuntimeException(
                        'La transacción del PDF se revirtió, pero no fue posible retirar el archivo físico guardado.',
                        0,
                        $exception
                    );
                }

                if (!$eliminado) {
                    throw new \RuntimeException(
                        'La transacción del PDF se revirtió, pero no fue posible retirar el archivo físico guardado.',
                        0,
                        $exception
                    );
                }
            }

            throw $exception;
        }

        return back()->with('success', 'Archivo subido correctamente');
    }

    public function download(
        Oficio $oficio,
        OficioArchivoVersion $version,
        OficioArchivoStorageService $archivoStorage
    ): StreamedResponse {
        abort_unless(
            $version->archivo()
                ->where('oficio_id', $oficio->id)
                ->exists(),
            404
        );

        $this->authorize('verSensible', $oficio);

        $disk = $archivoStorage->diskForVersion($version);

        abort_unless(
            Storage::disk($disk)->exists($version->ruta),
            404
        );

        $nombre = \Illuminate\Support\Str::slug(
            $oficio->numero_oficio ?: 'oficio'
        ) . "-v{$version->version}.pdf";

        return Storage::disk($disk)->download(
            $version->ruta,
            $nombre
        );
    }
}

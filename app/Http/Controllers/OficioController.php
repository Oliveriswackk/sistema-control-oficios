<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOficioRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Services\OficioService;
use App\Services\OficioArchivoStorageService;
use App\Mail\OficioTurnadoMail;
use App\Models\Oficio;
use App\Models\Turnado;
use App\Models\EstadoOficio;
use App\Models\TipoOficio;
use App\Models\Coordinacion;
use App\Models\User;
use App\Models\FolioReservado;
use App\Models\Tag;
use App\Models\NotificacionTurnado;
use App\Models\TipoParticipacion;
use App\Models\OficioHistorial;
use App\Models\OficioRelacion;
use App\Jobs\DetectarRebotesJob;
use Carbon\Carbon;

class OficioController extends Controller
{
    private const CAMPOS_SENSIBLES_HISTORIAL = [
        'descripcion',
        'link_documento',
        'link_drive',
    ];

    private const ERROR_RELACION_CIRCULAR =
        'No se puede guardar la relación porque el antecedente seleccionado produciría o pertenece a una relación circular.';

    /*
    |--------------------------------------------------------------------------
    | LISTADO
    |--------------------------------------------------------------------------
    */
    public function index()
    {
        $oficios = Oficio::with(['estado', 'turnados'])
            ->latest()
            ->paginate(20);

        return view('oficios.index-ui', compact('oficios'));
    }


    public function indexUi()
    {
        $oficios = Oficio::with('estado')->latest()->get();

        return view('oficios.index-ui', compact('oficios'));
    }


    // Filtros
    private function aplicarFiltros($query, Request $request)
    {
        $puedeBuscarContenidoSensible =
            auth()->check() &&
            auth()->user()->hasPermission('puede_ver_sensibles');

        if ($request->filled('busqueda')) {
            $terminos = preg_split(
                '/\s+/',
                trim($request->busqueda)
            );

            foreach ($terminos as $termino) {
                $like = "%{$termino}%";

                $query->where(function ($q) use (
                    $like,
                    $puedeBuscarContenidoSensible
                ) {
                    $q->where('numero_oficio', 'like', $like)
                        ->orWhere('asunto', 'like', $like)
                        ->orWhere(function ($descripcionQuery) use (
                            $like,
                            $puedeBuscarContenidoSensible
                        ) {
                            $descripcionQuery->where(
                                'descripcion',
                                'like',
                                $like
                            );

                            if (!$puedeBuscarContenidoSensible) {
                                $descripcionQuery->where(
                                    'es_sensible',
                                    false
                                );
                            }
                        })
                        ->orWhere('remitente_nombre', 'like', $like)
                        ->orWhere('remitente_cargo', 'like', $like)
                        ->orWhere('remitente_dependencia', 'like', $like)
                        ->orWhere('destinatario_nombre', 'like', $like)
                        ->orWhere('destinatario_cargo', 'like', $like)
                        ->orWhere('destinatario_dependencia', 'like', $like)
                        ->orWhere('quien_elabora_nombre', 'like', $like)
                        ->orWhere('quien_elabora_cargo', 'like', $like)
                        ->orWhere(function ($tagQuery) use (
                            $like,
                            $puedeBuscarContenidoSensible
                        ) {
                            if (!$puedeBuscarContenidoSensible) {
                                $tagQuery->where(
                                    'es_sensible',
                                    false
                                );
                            }

                            $tagQuery->whereHas(
                                'tags',
                                function ($query) use ($like) {
                                    $query->where(
                                        'nombre',
                                        'like',
                                        $like
                                    );
                                }
                            );
                        });
                });
            }
        }

        if ($request->filled('estado_id')) {
            $query->where(
                'estado_id',
                $request->estado_id
            );
        }

        if ($request->filled('coordinacion_origen_id')) {
            $query->where(
                'coordinacion_origen_id',
                $request->coordinacion_origen_id
            );
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate(
                'fecha_oficio',
                '>=',
                $request->fecha_desde
            );
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate(
                'fecha_oficio',
                '<=',
                $request->fecha_hasta
            );
        }

        return $query;
    }


    public function dashboard(Request $request)
    {
        $request->validate([
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ]);

        $fechaMinima = Oficio::min('fecha_oficio');
        $fechaMaxima = Oficio::max('fecha_oficio');

        if (!$request->filled('fecha_desde')) {
            $request->merge([
                'fecha_desde' => $fechaMinima,
            ]);
        }

        if (!$request->filled('fecha_hasta')) {
            $request->merge([
                'fecha_hasta' => $fechaMaxima,
            ]);
        }

        $vista = $request->input('vista', 'enviados');

        $puedeVerTodos =
            auth()->user()->hasRole('admin') ||
            auth()->user()->hasRole('coordinador');

        if ($vista === 'todos' && !$puedeVerTodos) {
            $vista = 'enviados';
        }

        $tipoVista = [
            'enviados' => 'enviado',
            'recibidos' => 'recibido',
            'recibidos_cpc' => 'recibido_cpc',
        ];

        $oficiosQuery = Oficio::with([
            'estado',
            'tipo',
            'turnados.usuario',
            'turnados.tipoParticipacion',
            'turnados.estadoTurnado',
            'turnados.notificacion',
            'tags',
        ])->withCount([
            'historial as marcado_como_enviado_count' => function ($query) {
                $query->where(
                    'accion',
                    Oficio::ACCION_MARCADO_COMO_ENVIADO
                );
            },
        ]);

        if ($vista !== 'todos') {
            $tipoOficioId = TipoOficio::where(
                'clave',
                $tipoVista[$vista]
            )->value('id');

            $oficiosQuery->where(
                'tipo_oficio_id',
                $tipoOficioId
            );
        }

        $this->aplicarFiltros(
            $oficiosQuery,
            $request
        );

        $oficios = $oficiosQuery
            ->latest()
            ->get();

        if ($request->ajax()) {
            return $oficios
                ->map(function ($oficio) {
                    return view(
                        'oficios.partials.oficio-row',
                        compact('oficio')
                    )->render();
                })
                ->implode('');
        }

        $oficiosRelacionables = Oficio::select(
            'id',
            'numero_oficio',
            'asunto'
        )
        ->where(
            'estado_id',
            '!=',
            EstadoOficio::CANCELADO
        )
        ->latest()
        ->get();

        $coordinaciones = Coordinacion::where(
            'activo',
            true
        )
        ->orderBy('nombre')
        ->get();

        $estados = EstadoOficio::all();

        $tiposOficio = TipoOficio::all();

        return view(
            'dashboard',
            compact(
                'oficios',
                'oficiosRelacionables',
                'coordinaciones',
                'estados',
                'tiposOficio',
                'vista',
                'puedeVerTodos',
                'fechaMinima',
                'fechaMaxima'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | HOME (BANDEJA TRABAJO)
    |--------------------------------------------------------------------------
    */
    public function home()
    {
        $turnados = Turnado::with('oficio')
            ->where('usuario_id', Auth::id())
            ->whereHas('estadoTurnado', function ($query) {
                $query->whereIn('clave', [
                    \App\Models\EstadoTurnado::ACTIVO,
                    \App\Models\EstadoTurnado::EN_ATENCION,
                    \App\Models\EstadoTurnado::COMUNICADO_EXTERNAMENTE,
                ]);
            })
            ->latest()
            ->get();

        $oficiosRelacionables = Oficio::select(
            'id',
            'numero_oficio',
            'asunto'
        )
        ->where(
            'estado_id',
            '!=',
            EstadoOficio::CANCELADO
        )
        ->latest()
        ->get();

        $coordinaciones = Coordinacion::where(
            'activo',
            true
        )
        ->orderBy('nombre')
        ->get();

        $estados = EstadoOficio::all();

        $tiposOficio = TipoOficio::all();

        return view('home', compact(
            'turnados',
            'oficiosRelacionables',
            'coordinaciones',
            'estados',
            'tiposOficio'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR FORM 
    |--------------------------------------------------------------------------
    */
    public function create()
    {
        $this->authorize('create', Oficio::class);

        $foliosReservados = \App\Models\FolioReservado::where('estado', 'reservado')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'foliosReservados' => $foliosReservados,
        ]);
    }


    // CONSECUTIVOS
    public function proximoConsecutivo(Request $request, OficioService $oficioService)
    {

        if (!$request->coordinacion_id) {

            return response()->json([
                'error' => 'Coordinación requerida'
            ], 422);

        }

        return response()->json(

            $oficioService->obtenerSiguienteNumero(
                (int) $request->coordinacion_id,
                now()->toDateString()
            )

        );

    }


    public function coordinadorDeCoordinacion(Coordinacion $coordinacion)
    {
        $coordinador = $coordinacion->users()
            ->whereHas('roles', function ($query) {
                $query->where('clave', 'coordinador');
            })
            ->first();

        if (!$coordinador) {
            return response()->json([
                'coordinador' => null,
            ]);
        }

        return response()->json([
            'coordinador' => [
                'nombre' => $coordinador->name,
                'cargo' => $coordinador->cargo,
            ],
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | GUARDAR NUEVO OFICIO
    |--------------------------------------------------------------------------
    */
    public function store(StoreOficioRequest $request, OficioService $oficioService)
    {
        $this->authorize('create', Oficio::class);

        $respuestaId = $request->input('tipo_relacion') === 'relacionado'
            ? $request->input('respuesta_a_oficio_id')
            : null;

        if (
            $respuestaId &&
            $this->relacionFormariaCiclo((int) $respuestaId, null)
        ) {
            return response()->json([
                'success' => false,
                'message' => self::ERROR_RELACION_CIRCULAR,
            ], 422);
        }

        $tipo = (int) $request->tipo_oficio_id;

        $oficio = \Illuminate\Support\Facades\DB::transaction(function () use (
            $request,
            $oficioService,
            $respuestaId,
            $tipo
        ) {

            if ($tipo === 1) {

                if ($request->filled('folio_reservado_id')) {

                    $folio = \App\Models\FolioReservado::where(
                            'id',
                            $request->folio_reservado_id
                        )
                        ->where('estado', 'reservado')
                        ->lockForUpdate()
                        ->first();

                    if (!$folio) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'folio_reservado_id' => 'El folio reservado no está disponible.',
                        ]);
                    }

                    $coordinacionId = $folio->coordinacion_id;
                    $numero = $folio->numero;
                    $anio = $folio->anio;

                    $coordinacion = \App\Models\Coordinacion::findOrFail(
                        $coordinacionId
                    );

                    $numeroOficio =
                        "SESEA-{$coordinacion->clave}-" .
                        str_pad($numero, 3, '0', STR_PAD_LEFT) .
                        "-{$anio}";

                    $consecutivo = $numero;

                    $folio->update([
                        'estado' => 'usado',
                        'numero_oficio' => $numeroOficio,
                    ]);

                } else {

                    $datos = $oficioService->consumirSiguienteNumero(
                        $request->coordinacion_origen_id,
                        $request->fecha_oficio
                    );

                    $numeroOficio = $datos['numero_oficio'];
                    $consecutivo = $datos['consecutivo'];
                    $coordinacionId = $request->coordinacion_origen_id;
                }

            } else {

                $numeroOficio = $request->numero_oficio;
                $consecutivo = 0;
                $coordinacionId = null;
            }

            $nuevoOficio = Oficio::create([

                'uuid' => (string) Str::uuid(),

                'numero_oficio' => $numeroOficio,
                'consecutivo' => $consecutivo,

                'estado_id' => EstadoOficio::REGISTRADO,

                'tipo_oficio_id' => $request->tipo_oficio_id,

                'asunto' => $request->asunto,
                'descripcion' => $request->descripcion,

                'fecha_oficio' => $request->fecha_oficio,
                'fecha_recepcion' => $request->fecha_recepcion,
                'fecha_limite' => $request->fecha_limite,

                'requiere_respuesta' => $request->requiere_respuesta ?? 0,

                'respuesta_a_oficio_id' =>
                    $respuestaId && $respuestaId != 0
                        ? $respuestaId
                        : null,

                'es_sensible' => $request->es_sensible ?? 0,

                'remitente_nombre' => $request->remitente_nombre,
                'remitente_cargo' => $request->remitente_cargo,
                'remitente_dependencia' => $request->remitente_dependencia,

                'destinatario_nombre' => $request->destinatario_nombre,
                'destinatario_cargo' => $request->destinatario_cargo,
                'destinatario_dependencia' => $request->destinatario_dependencia,

                'quien_elabora_nombre' => $request->quien_elabora_nombre,
                'quien_elabora_cargo' => $request->quien_elabora_cargo,

                'link_documento' => $request->link_documento,
                'link_drive' => $request->link_drive,

                'usuario_registro_id' => auth()->id(),
                'responsable_inicial_id' => auth()->id(),

                'coordinacion_origen_id' => $coordinacionId,
            ]);

            if ($respuestaId) {
                $this->cerrarPeticionSensiblePorRespuesta(
                    (int) $respuestaId,
                    $nuevoOficio
                );
            }

            $tagsIds = [];

            if ($request->filled('tags')) {
                foreach (explode(',', $request->tags) as $tag) {
                    $tag = trim($tag);

                    if (!$tag) {
                        continue;
                    }

                    $tagModel = Tag::firstOrCreate([
                        'nombre' => mb_strtolower($tag),
                    ]);

                    $tagsIds[] = $tagModel->id;
                }

                $nuevoOficio->tags()->sync($tagsIds);
            }

            $atributosIniciales = array_intersect_key(
                $nuevoOficio->getAttributes(),
                array_flip($nuevoOficio->getFillable())
            );
            $cambiosIniciales = $this->construirCambios(
                [],
                $atributosIniciales,
                $nuevoOficio->es_sensible
            );

            if ($tagsIds) {
                $cambiosIniciales['tags'] = [
                    'anterior' => [],
                    'nuevo' => array_values($tagsIds),
                ];
            }

            $nuevoOficio->registrarEvento(
                'oficio_creado',
                'Oficio creado desde interfaz web',
                null,
                $nuevoOficio->estado_id,
                $nuevoOficio->respuesta_a_oficio_id
                    ? Oficio::class
                    : null,
                $nuevoOficio->respuesta_a_oficio_id
                    ? (int) $nuevoOficio->respuesta_a_oficio_id
                    : null,
                null,
                $cambiosIniciales
            );

            if ($request->input('tipo_relacion') === 'nueva') {
                $nuevoOficio->confirmarRelacionNueva();
            }

            if (
                (int) $nuevoOficio->tipo_oficio_id === 1 &&
                $nuevoOficio->requiere_respuesta
            ) {
                $estadoAnterior = $nuevoOficio->estado_id;

                $nuevoOficio->update([
                    'estado_id' => EstadoOficio::EN_SEGUIMIENTO,
                ]);

                $nuevoOficio->registrarEvento(
                    'oficio_en_seguimiento',
                    'El oficio enviado requiere respuesta y queda en seguimiento.',
                    $estadoAnterior,
                    EstadoOficio::EN_SEGUIMIENTO,
                    null,
                    null,
                    OficioHistorial::TIPO_ACTOR_PROCESO
                );
            }

            if ($nuevoOficio->respuesta_a_oficio_id) {
                $padre = Oficio::find(
                    $nuevoOficio->respuesta_a_oficio_id
                );

                if (
                    $padre &&
                    !$padre->es_sensible &&
                    $padre->requiere_respuesta
                ) {
                    $pendientes = $padre->turnados()
                        ->whereHas('tipoParticipacion', function ($query) {
                            $query->where('implica_responsabilidad', true);
                        })
                        ->whereHas('estadoTurnado', function ($query) {
                            $query->whereNotIn('clave', [
                                \App\Models\EstadoTurnado::ATENDIDO,
                                \App\Models\EstadoTurnado::COMUNICADO_EXTERNAMENTE,
                                \App\Models\EstadoTurnado::CERRADO,
                            ]);
                        })
                        ->exists();

                    if (!$pendientes) {
                        $estadoAnterior = $padre->estado_id;

                        $padre->update([
                            'estado_id' => EstadoOficio::CERRADO,
                            'cerrado_en' => now(),
                        ]);

                        $padre->registrarEvento(
                            'oficio_cerrado_automaticamente',
                            'El oficio fue cerrado automáticamente al registrar una respuesta y quedar atendidos todos los responsables.',
                            $estadoAnterior,
                            EstadoOficio::CERRADO,
                            Oficio::class,
                            (int) $nuevoOficio->id,
                            OficioHistorial::TIPO_ACTOR_PROCESO,
                            [
                                'cerrado_en' => [
                                    'anterior' => null,
                                    'nuevo' => $padre->cerrado_en,
                                ],
                            ]
                        );
                    }
                }
            }

            return $nuevoOficio;

        });

        if ($request->ajax()) {

            $oficio->load('estado', 'tags');

            $mensaje = 'Oficio creado correctamente';

            if (
                $tipo === 1 &&
                !$request->filled('folio_reservado_id') &&
                $request->input('numero_oficio') !== $oficio->numero_oficio
            ) {
                $mensaje = "Otro usuario pensó igual que tu y registraron un oficio al mismo tiempo. " .
                    "Se asignó el folio {$oficio->numero_oficio}.";
            }

            return response()->json([
                'row' => view(
                    'oficios.partials.oficio-row',
                    compact('oficio')
                )->render(),

                'message' => $mensaje,
                'numero_oficio' => $oficio->numero_oficio,
            ]);
        }

        $vistaDestino = match ((int) $oficio->tipo_oficio_id) {
            1 => 'enviados',
            2 => 'recibidos',
            3 => 'recibidos_cpc',
            default => 'enviados',
        };

        return redirect()
            ->route('dashboard', [
                'vista' => $vistaDestino,
            ])
            ->with(
                'success',
                'Oficio creado correctamente'
            );
    }

    private function cerrarPeticionSensiblePorRespuesta(
        int $oficioOriginalId,
        Oficio $respuesta
    ): void {
        $oficioOriginal = Oficio::query()
            ->whereKey($oficioOriginalId)
            ->lockForUpdate()
            ->first();

        if (
            !$oficioOriginal ||
            !$oficioOriginal->es_sensible ||
            !$oficioOriginal->requiere_respuesta ||
            (int) $oficioOriginal->estado_id !== EstadoOficio::EN_SEGUIMIENTO
        ) {
            return;
        }

        $eventoExistente = $oficioOriginal->historial()
            ->where(
                'accion',
                'oficio_cerrado_por_respuesta'
            )
            ->where(
                'entidad_relacionada',
                Oficio::class
            )
            ->where(
                'entidad_relacionada_id',
                $respuesta->id
            )
            ->exists();

        if ($eventoExistente) {
            return;
        }

        $estadoAnterior = $oficioOriginal->estado_id;
        $cerradoAnterior = $oficioOriginal->cerrado_en;

        $oficioOriginal->update([
            'estado_id' => EstadoOficio::CERRADO,
            'cerrado_en' => now(),
        ]);

        $identificadorRespuesta = $respuesta->numero_oficio
            ?: "ID {$respuesta->id}";

        $oficioOriginal->registrarEvento(
            'oficio_cerrado_por_respuesta',
            "La petición se cerró al registrar la respuesta {$identificadorRespuesta}.",
            $estadoAnterior,
            EstadoOficio::CERRADO,
            Oficio::class,
            (int) $respuesta->id,
            OficioHistorial::TIPO_ACTOR_PROCESO,
            [
                'cerrado_en' => [
                    'anterior' => $cerradoAnterior,
                    'nuevo' => $oficioOriginal->cerrado_en,
                ],
            ]
        );
    }

    public function marcarComoEnviado(Request $request, Oficio $oficio)
    {
        $usuario = $request->user();

        abort_unless(
            $usuario->hasRole('admin') ||
                $usuario->hasPermission('puede_registrar_oficios'),
            403
        );

        abort_unless(
            $oficio->es_sensible &&
                $oficio->tipo?->clave === 'enviado',
            404
        );

        $marcado = DB::transaction(function () use ($oficio) {
            $oficio = Oficio::query()
                ->whereKey($oficio->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $oficio->es_sensible &&
                    $oficio->tipo?->clave === 'enviado',
                404
            );

            if ($oficio->yaFueMarcadoComoEnviado()) {
                return false;
            }

            $estadoAnterior = $oficio->estado_id;
            $requiereRespuesta = (bool) $oficio->requiere_respuesta;
            $cerradoAnterior = $oficio->cerrado_en;
            $estadoNuevo = $requiereRespuesta
                ? EstadoOficio::EN_SEGUIMIENTO
                : EstadoOficio::CERRADO;
            $fechaCierre = $requiereRespuesta ? null : now();

            $oficio->update([
                'estado_id' => $estadoNuevo,
                'cerrado_en' => $fechaCierre,
            ]);

            $oficio->registrarEvento(
                Oficio::ACCION_MARCADO_COMO_ENVIADO,
                'El oficio sensible fue marcado como enviado.',
                $estadoAnterior,
                $estadoNuevo,
                null,
                null,
                OficioHistorial::TIPO_ACTOR_HUMANO,
                [
                    'cerrado_en' => [
                        'anterior' => $cerradoAnterior,
                        'nuevo' => $oficio->cerrado_en,
                    ],
                ]
            );

            return true;
        });

        if (!$marcado) {
            return back()->with(
                'info',
                'El oficio ya había sido marcado como enviado.'
            );
        }

        return back()->with(
            'success',
            'El oficio fue marcado como enviado.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESERVAR NO. OFICIOS
    |--------------------------------------------------------------------------
    */
    public function reservarFolios(Request $request, OficioService $service)
    {
        $this->authorize('create', Oficio::class);

        $request->validate([
            'coordinacion_id' => 'required|exists:coordinaciones,id',
            'fecha' => 'required|date',
            'cantidad' => 'required|integer|min:1|max:200',
        ]);

        return response()->json(
            $service->reservarNumeros(
                $request->coordinacion_id,
                $request->fecha,
                $request->cantidad
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR OFICIO
    |--------------------------------------------------------------------------
    */
    public function update(Request $request, Oficio $oficio)
    {
        $this->authorize('update', $oficio);

        $puedeVerContenido = $request->user()->can(
            'verSensible',
            $oficio
        );
        $esSensible = $request->has('es_sensible')
            ? $request->boolean('es_sensible')
            : $oficio->es_sensible;
        $tipoOficioClave = $oficio->tipo?->clave
            ?? $oficio->tipo()->value('clave');

        if ($oficio->es_sensible && !$puedeVerContenido) {
            if ($request->has('es_sensible') && !$esSensible) {
                abort(403);
            }

            $esSensible = true;
        }

        if (!$oficio->es_sensible && $esSensible) {
            $tieneVersionesPublicas = $oficio->archivos()
                ->whereHas('versiones', function ($query) {
                    $query->where(
                        'ruta',
                        'not like',
                        'oficios-sensibles/%'
                    );
                })
                ->exists();

            if ($tieneVersionesPublicas) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'No se puede clasificar como sensible mientras existan versiones públicas. Requieren una migración controlada.',
                ], 422);
            }
        }

        if (in_array($oficio->estado_id, [
            EstadoOficio::CERRADO,
            EstadoOficio::CANCELADO,
        ])) {
            return response()->json([
                'success' => false,
                'message' =>
                    'El oficio está cerrado o cancelado. No puede modificarse.',
            ], 422);
        }

        $request->validate([
            'tipo_relacion' => [
                'nullable',
                'in:nueva,relacionado',
            ],
            'respuesta_a_oficio_id' => [
                'required_if:tipo_relacion,relacionado',
                'nullable',
                'integer',
                'exists:oficios,id',
            ],
            'link_drive' => [
                in_array(
                    $tipoOficioClave,
                    ['recibido', 'recibido_cpc'],
                    true
                )
                    && !$esSensible
                    ? 'required'
                    : 'nullable',
                'string',
            ],
        ]);

        $tipoRelacion = $request->input('tipo_relacion');

        if ($tipoRelacion === 'relacionado') {
            $respuestaId = $request->input('respuesta_a_oficio_id');

            if (
                $this->relacionFormariaCiclo(
                    (int) $respuestaId,
                    (int) $oficio->id
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => self::ERROR_RELACION_CIRCULAR,
                ], 422);
            }
        } elseif ($tipoRelacion === 'nueva') {
            $respuestaId = null;
        } else {
            $respuestaId = $oficio->respuesta_a_oficio_id;
        }

        $datosActualizacion = [
            'asunto' => $request->input('asunto'),
            'descripcion' => $request->input('descripcion'),
            'fecha_oficio' => $request->input('fecha_oficio'),
            'fecha_recepcion' => $request->input('fecha_recepcion'),
            'fecha_limite' => $request->input('fecha_limite'),
            'requiere_respuesta' =>
                $request->boolean('requiere_respuesta'),
            'es_sensible' => $esSensible,
            'respuesta_a_oficio_id' => $respuestaId,

            'remitente_nombre' =>
                $request->input('remitente_nombre'),
            'remitente_cargo' =>
                $request->input('remitente_cargo'),
            'remitente_dependencia' =>
                $request->input('remitente_dependencia'),

            'destinatario_nombre' =>
                $request->input('destinatario_nombre'),
            'destinatario_cargo' =>
                $request->input('destinatario_cargo'),
            'destinatario_dependencia' =>
                $request->input('destinatario_dependencia'),

            'quien_elabora_nombre' =>
                $request->input('quien_elabora_nombre'),
            'quien_elabora_cargo' =>
                $request->input('quien_elabora_cargo'),

            'link_documento' =>
                $request->input('link_documento'),
            'link_drive' =>
                $request->input('link_drive'),
        ];

        if ($oficio->es_sensible && !$puedeVerContenido) {
            unset(
                $datosActualizacion['descripcion'],
                $datosActualizacion['link_documento'],
                $datosActualizacion['link_drive']
            );
        }

        DB::transaction(function () use (
            $oficio,
            $datosActualizacion,
            $tipoRelacion
        ): void {
            $atributosAnteriores = [];

            foreach (array_keys($datosActualizacion) as $atributo) {
                $atributosAnteriores[$atributo] =
                    $oficio->getAttribute($atributo);
            }

            $respuestaAnterior = $oficio->respuesta_a_oficio_id;
            $eraSensible = (bool) $oficio->es_sensible;

            $oficio->update($datosActualizacion);

            $atributosNuevos = [];

            foreach (array_keys($datosActualizacion) as $atributo) {
                $atributosNuevos[$atributo] =
                    $oficio->getAttribute($atributo);
            }

            $cambios = $this->construirCambios(
                $atributosAnteriores,
                $atributosNuevos,
                $eraSensible || (bool) $oficio->es_sensible
            );

            $respuestaNueva = $oficio->respuesta_a_oficio_id;
            $relacionCambio = (int) $respuestaAnterior !==
                (int) $respuestaNueva;

            $oficio->registrarEvento(
                'oficio_editado',
                'Se actualizaron datos generales del oficio',
                null,
                null,
                $relacionCambio && ($respuestaNueva || $respuestaAnterior)
                    ? Oficio::class
                    : null,
                $respuestaNueva
                    ? (int) $respuestaNueva
                    : ($respuestaAnterior
                        ? (int) $respuestaAnterior
                        : null),
                null,
                $cambios
            );

            if ($tipoRelacion === 'nueva') {
                $oficio->confirmarRelacionNueva();
            }
        });

        return response()->json([
            'success' => true,
            'message' =>
                'Oficio actualizado correctamente',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | DETALLES
    |--------------------------------------------------------------------------
    */
    public function detalle(Oficio $oficio)
    {
        $editable = Gate::allows('update', $oficio);

        $oficio->load([
            'archivos.versiones',
            'estado',
            'responsableActual.usuario',
            'responsableActual.coordinacion'
        ]);

        $oficiosRelacionables = Oficio::where('id', '!=', $oficio->id)
            ->orderBy('numero_oficio')
            ->get();

        return view(
            'oficios.modals.detalle',
            compact(
                'oficio',
                'editable',
                'oficiosRelacionables'
            )
        );
    }

    
    /*
    |--------------------------------------------------------------------------
    | VER
    |--------------------------------------------------------------------------
    */
    public function show(Oficio $oficio)
    {
        return response()->json(
            $oficio->load([
                'estado',
                'tipo',
                'turnados.usuario',
                'historial.usuario',
            ])
        );
    }


    /*
    |--------------------------------------------------------------------------
    | TURNAR
    |--------------------------------------------------------------------------
    */
    public function turnar(Request $request, Oficio $oficio)
    {
        $tipoOficioClave = $oficio->tipo?->clave
            ?? $oficio->tipo()->value('clave');

        if ($tipoOficioClave === 'enviado') {
            return back()->with(
                'error',
                'Los oficios enviados no se pueden turnar.'
            );
        }

        if (
            $oficio->es_sensible &&
            !in_array(
                $tipoOficioClave,
                ['recibido', 'recibido_cpc'],
                true
            )
        ) {
            return back()->with(
                'error',
                'Solo se pueden turnar oficios sensibles recibidos.'
            );
        }

        if (in_array($oficio->estado_id, [
            EstadoOficio::CERRADO,
            EstadoOficio::CANCELADO,
        ])) {
            return back()->with(
                'error',
                'No se puede turnar un oficio cerrado o cancelado.'
            );
        }

        $esReturnado = $request->boolean('returnar');

        $participaciones = $request->input('participacion', []);

        if (!is_array($participaciones) || empty($participaciones)) {
            return back()->with(
                'error',
                'Debe seleccionar al menos una coordinación.'
            );
        }

        $participacionesValidas = [];
        $responsableEncontrado = false;

        foreach ($participaciones as $coordId => $tipoId) {

            if (empty($tipoId)) {
                continue;
            }

            $coordinacion = Coordinacion::where('id', $coordId)
                ->where('activo', true)
                ->first();

            if (!$coordinacion) {
                return back()->with(
                    'error',
                    'Una de las coordinaciones seleccionadas no está disponible.'
                );
            }

            $tipoParticipacion = TipoParticipacion::where(
                'id',
                $tipoId
            )
            ->where('activo', true)
            ->first();

            if (!$tipoParticipacion) {
                return back()->with(
                    'error',
                    'Uno de los tipos de participación seleccionados no es válido.'
                );
            }

            $coordinador = $coordinacion->users()
                ->whereHas('roles', function ($query) {
                    $query->where('clave', 'coordinador');
                })
                ->first();

            if (!$coordinador) {
                return back()->with(
                    'error',
                    "La coordinación {$coordinacion->nombre} no tiene un coordinador asignado."
                );
            }

            if (
                $oficio->es_sensible &&
                !in_array(
                    $tipoParticipacion->clave,
                    ['responsable', 'apoyo', 'copiado'],
                    true
                )
            ) {
                return back()->with(
                    'error',
                    'Ese tipo de participación no está permitido para oficios sensibles.'
                );
            }

            if ($tipoParticipacion->implica_responsabilidad) {
                $responsableEncontrado = true;
            }

            $participacionesValidas[] = [
                'coordinacion_id' => $coordinacion->id,
                'tipo_participacion_id' => (int) $tipoId,
                'coordinador' => $coordinador,
            ];
        }

        if (!$responsableEncontrado) {
            return back()->with(
                'error',
                'Debe existir al menos un Responsable Operativo.'
            );
        }

        if (!$oficio->es_sensible) {
            $archivoActual = $oficio->archivos()
                ->whereHas('versiones', function ($query) {
                    $query->where('es_actual', true);
                })
                ->with([
                    'versiones' => function ($query) {
                        $query->where('es_actual', true);
                    }
                ])
                ->first();

            if (!$archivoActual || $archivoActual->versiones->isEmpty()) {
                return back()->with(
                    'error',
                    'No se puede turnar el oficio porque aún no tiene un PDF adjunto.'
                );
            }

            $versionActual = $archivoActual->versiones->first();
            $archivoStorage = app(OficioArchivoStorageService::class);
            $disk = $archivoStorage->diskForVersion(
                $versionActual
            );

            if (!Storage::disk($disk)->exists($versionActual->ruta)) {
                return back()->with(
                    'error',
                    'No se puede turnar el oficio porque el PDF adjunto no está disponible.'
                );
            }

            if (
                in_array(
                    $tipoOficioClave,
                    ['recibido', 'recibido_cpc'],
                    true
                ) &&
                (!is_string($oficio->link_drive) || trim($oficio->link_drive) === '')
            ) {
                return back()->with(
                    'error',
                    'No se puede turnar el oficio porque falta el enlace de Drive.'
                );
            }
        }

        /* ESTADOS DE TURNADO */

        $estadoActivo = \App\Models\EstadoTurnado::where(
            'clave',
            \App\Models\EstadoTurnado::ACTIVO
        )->firstOrFail();

        $estadoEnAtencion = \App\Models\EstadoTurnado::where(
            'clave',
            \App\Models\EstadoTurnado::EN_ATENCION
        )->firstOrFail();

        $estadoCerrado = \App\Models\EstadoTurnado::where(
            'clave',
            \App\Models\EstadoTurnado::CERRADO
        )->firstOrFail();

        /* CREAR TURNADOS */

        $turnados = DB::transaction(function () use (
            $oficio,
            $participacionesValidas,
            $request,
            $esReturnado,
            $estadoActivo,
            $estadoEnAtencion,
            $estadoCerrado
        ) {
            $turnadosAnterioresIds = [];
            $turnadosNuevosIds = [];

            /*
            |--------------------------------------------------------------------------
            | RETURNAR
            |--------------------------------------------------------------------------
            |
            | Si es returnado, se cierran únicamente los turnados que
            | actualmente están vigentes.
            |
            | Los registros NO se eliminan. Permanecen como historial.
            |
            */

            if ($esReturnado) {

                $turnadosActuales = $oficio->turnados()
                    ->whereIn('estado_turnado_id', [
                        $estadoActivo->id,
                        $estadoEnAtencion->id,
                    ])
                    ->get();

                foreach ($turnadosActuales as $turnadoAnterior) {
                    $estadoTurnadoAnterior =
                        $turnadoAnterior->estado_turnado_id;
                    $cerradoAnterior = $turnadoAnterior->cerrado_en;

                    $turnadoAnterior->update([
                        'estado_turnado_id' => $estadoCerrado->id,
                        'cerrado_en' => now(),
                    ]);

                    $turnadosAnterioresIds[] = (int) $turnadoAnterior->id;

                    $oficio->registrarEvento(
                        'turnado_returnado',
                        'El turnado fue returnado y sustituido por un nuevo turnado.',
                        null,
                        null,
                        Turnado::class,
                        (int) $turnadoAnterior->id,
                        OficioHistorial::TIPO_ACTOR_HUMANO,
                        [
                            'estado_turnado_id' => [
                                'anterior' => $estadoTurnadoAnterior,
                                'nuevo' => $turnadoAnterior->estado_turnado_id,
                            ],
                            'cerrado_en' => [
                                'anterior' => $cerradoAnterior,
                                'nuevo' => $turnadoAnterior->cerrado_en,
                            ],
                        ]
                    );
                }
            }

            /* NUEVO TURNADO */

            $turnados = [];

            foreach ($participacionesValidas as $participacion) {

                $turnado = Turnado::create([
                    'oficio_id' => $oficio->id,
                    'usuario_id' => $participacion['coordinador']->id,
                    'coordinacion_id' => $participacion['coordinacion_id'],
                    'tipo_participacion_id' => $participacion['tipo_participacion_id'],
                    'estado_turnado_id' => $estadoActivo->id,
                    'turnado_por_id' => auth()->id(),
                    'turnado_en' => now(),
                    'es_principal' => false,
                    'observaciones' => $request->observaciones,
                ]);
                $turnadosNuevosIds[] = (int) $turnado->id;

                $notificacion = NotificacionTurnado::create([
                    'turnado_id' => $turnado->id,
                    'destinatario_email' => $participacion['coordinador']->email,
                    'estado' => NotificacionTurnado::ESTADO_FALLIDO,
                    'intentos' => 0,
                ]);

                $turnados[] = [
                    'turnado' => $turnado,
                    'notificacion' => $notificacion,
                    'coordinador' => $participacion['coordinador'],
                ];
            }

            /* ESTADO DEL OFICIO */

            $estadoAnterior = $oficio->estado_id;

            $oficio->update([
                'estado_id' => EstadoOficio::TURNADO,
            ]);

            $oficio->registrarEvento(
                $esReturnado
                    ? 'oficio_returnado'
                    : 'oficio_turnado',
                $esReturnado
                    ? 'Se registró un returnado y se generó un nuevo turnado.'
                    : 'Se registró un nuevo turnado.',
                $estadoAnterior,
                EstadoOficio::TURNADO,
                count($turnadosNuevosIds) === 1
                    ? Turnado::class
                    : null,
                count($turnadosNuevosIds) === 1
                    ? $turnadosNuevosIds[0]
                    : null,
                OficioHistorial::TIPO_ACTOR_HUMANO,
                [
                    'turnados' => [
                        'anterior' => $turnadosAnterioresIds,
                        'nuevo' => $turnadosNuevosIds,
                    ],
                ]
            );

            return $turnados;
        });

        /* NOTIFICACIONES */

        $notificacionesExitosas = 0;
        $notificacionesFallidas = 0;

        foreach ($turnados as $item) {

            $turnado = $item['turnado'];
            $notificacion = $item['notificacion'];
            $coordinador = $item['coordinador'];

            $messageId = 'sco-notificacion-' .
                $notificacion->id .
                '-' .
                Str::uuid() .
                '@sco.local';

            $notificacion->update([
                'message_id' => $messageId,
                'intentos' => $notificacion->intentos + 1,
                'ultimo_intento_en' => now(),
                'ultimo_error' => null,
                'no_entregado_en' => null,
            ]);

            try {

                Mail::to($coordinador->email)
                    ->send(
                        new OficioTurnadoMail(
                            $turnado->load([
                                'oficio.archivos.versiones',
                                'oficio.turnados.tipoParticipacion',
                                'oficio.turnados.coordinacion',
                            ]),
                            $notificacion
                        )
                    );

                $notificacion->update([
                    'estado' => NotificacionTurnado::ESTADO_EXITOSO,
                    'enviado_en' => now(),
                    'ultimo_error' => null,
                ]);

                $notificacionesExitosas++;

            } catch (\Throwable $e) {

                report($e);

                $notificacion->update([
                    'estado' => NotificacionTurnado::ESTADO_FALLIDO,
                    'ultimo_error' => $e->getMessage(),
                ]);

                $notificacionesFallidas++;
            }
        }

        /* RESPUESTA */

        $accion = $esReturnado
            ? 'Returnado'
            : 'Turnado';

        if ($notificacionesFallidas > 0) {

            return back()->with(
                'warning',
                "{$accion} registrado. {$notificacionesExitosas} notificación(es) enviada(s) correctamente y {$notificacionesFallidas} quedó(aron) pendiente(s) de atención."
            );
        }

        return back()->with(
            'success',
            $esReturnado
                ? 'Returnado registrado y nuevo turnado notificado correctamente.'
                : 'Turnado registrado y notificado correctamente.'
        );
    }


    public function turnarModal(Oficio $oficio)
    {
        $coordinaciones = Coordinacion::where('activo', true)
            ->get();

        $tiposParticipacion = \App\Models\TipoParticipacion::where('activo', true)
            ->get();

        return view(
            'oficios.modals',
            compact(
                'oficio',
                'coordinaciones',
                'tiposParticipacion'
            )
        )->with('turnarModal', true);
    }


    /*
    |--------------------------------------------------------------------------
    | ATENDER TURNADO
    |--------------------------------------------------------------------------
    */
    public function atender(Turnado $turnado)
    {
        abort_unless(
            $turnado->usuario_id === auth()->id(),
            403
        );

        $this->procesarAtendido(
            $turnado,
            auth()->id()
        );

        return back()->with(
            'success',
            'Turnado atendido correctamente.'
        );
    }


    // SCO
    private function procesarAtendido(Turnado $turnado, int $usuarioId)
    {
        DB::transaction(function () use ($turnado, $usuarioId): void {
            $turnado = Turnado::query()
                ->whereKey($turnado->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($turnado->atendido_en) {
                return;
            }

            if (
                $turnado->estadoTurnado &&
                $turnado->estadoTurnado->clave === \App\Models\EstadoTurnado::CERRADO
            ) {
                return;
            }

            $estadoTurnadoAnterior = $turnado->estado_turnado_id;
            $atendidoAnterior = $turnado->atendido_en;

            $turnado->update([
                'estado_turnado_id' => 3,
                'atendido_en' => now(),
            ]);

            $oficio = Oficio::query()
                ->whereKey($turnado->oficio_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oficio->registrarEvento(
                'turnado_atendido',
                'El responsable marcó el turnado como atendido.',
                null,
                null,
                Turnado::class,
                (int) $turnado->id,
                OficioHistorial::TIPO_ACTOR_HUMANO,
                [
                    'estado_turnado_id' => [
                        'anterior' => $estadoTurnadoAnterior,
                        'nuevo' => $turnado->estado_turnado_id,
                    ],
                    'atendido_en' => [
                        'anterior' => $atendidoAnterior,
                        'nuevo' => $turnado->atendido_en,
                    ],
                ],
                $usuarioId
            );

            if ($oficio->estado_id === EstadoOficio::CERRADO) {
                return;
            }

            $pendientes = $this->tieneResponsablesPendientes($oficio);

            if ($pendientes) {
                $estadoAnterior = $oficio->estado_id;

                $oficio->update([
                    'estado_id' => EstadoOficio::EN_SEGUIMIENTO,
                ]);

                if ($estadoAnterior !== EstadoOficio::EN_SEGUIMIENTO) {
                    $oficio->registrarEvento(
                        'oficio_en_seguimiento',
                        'El oficio continúa en seguimiento porque hay responsables pendientes.',
                        $estadoAnterior,
                        EstadoOficio::EN_SEGUIMIENTO,
                        null,
                        null,
                        OficioHistorial::TIPO_ACTOR_PROCESO,
                        [],
                        $usuarioId
                    );
                }

                return;
            }

            $tieneRespuesta = Oficio::where(
                'respuesta_a_oficio_id',
                $oficio->id
            )->exists();

            if (
                !$oficio->requiere_respuesta ||
                $tieneRespuesta
            ) {
                $estadoAnterior = $oficio->estado_id;
                $cerradoAnterior = $oficio->cerrado_en;

                $oficio->update([
                    'estado_id' => EstadoOficio::CERRADO,
                    'cerrado_en' => now(),
                ]);

                $oficio->registrarEvento(
                    'oficio_cerrado_automaticamente',
                    'Oficio cerrado automáticamente al quedar atendidos o comunicados externamente todos los responsables y cumplirse las condiciones de cierre.',
                    $estadoAnterior,
                    EstadoOficio::CERRADO,
                    null,
                    null,
                    OficioHistorial::TIPO_ACTOR_PROCESO,
                    [
                        'cerrado_en' => [
                            'anterior' => $cerradoAnterior,
                            'nuevo' => $oficio->cerrado_en,
                        ],
                    ],
                    $usuarioId
                );

                return;
            }

            $estadoAnterior = $oficio->estado_id;

            $oficio->update([
                'estado_id' => EstadoOficio::EN_SEGUIMIENTO,
            ]);

            if ($estadoAnterior !== EstadoOficio::EN_SEGUIMIENTO) {
                $oficio->registrarEvento(
                    'oficio_en_seguimiento',
                    'El oficio continúa en seguimiento hasta registrar una respuesta.',
                    $estadoAnterior,
                    EstadoOficio::EN_SEGUIMIENTO,
                    null,
                    null,
                    OficioHistorial::TIPO_ACTOR_PROCESO,
                    [],
                    $usuarioId
                );
            }
        });
    }


    // Correo
    public function atenderDesdeCorreo(Turnado $turnado)
    {
        if ($turnado->atendido_en) {
            return view('turnados.atendido', [
                'turnado' => $turnado->load('oficio'),
                'yaAtendido' => true,
            ]);
        }

        $this->procesarAtendido(
            $turnado,
            $turnado->usuario_id
        );

        return view('turnados.atendido', [
            'turnado' => $turnado->load('oficio'),
            'yaAtendido' => false,
        ]);
    }


    public function reintentarNotificacion(NotificacionTurnado $notificacion)
    {
        $notificacion->load([
            'turnado.oficio.archivos.versiones',
            'turnado.oficio.turnados.tipoParticipacion',
            'turnado.oficio.turnados.coordinacion',
            'turnado.usuario',
            'turnado.coordinacion',
        ]);

        if ($notificacion->estado === NotificacionTurnado::ESTADO_EXITOSO) {
            return back()->with(
                'info',
                'Esta notificación ya fue enviada correctamente.'
            );
        }

        if (!in_array($notificacion->estado, [
            NotificacionTurnado::ESTADO_FALLIDO,
            NotificacionTurnado::ESTADO_NO_ENTREGADO,
        ], true)) {
            return back()->with(
                'info',
                'Esta notificación ya fue comunicada externamente.'
            );
        }

        $turnado = $notificacion->turnado;

        $messageId = 'sco-notificacion-' .
            $notificacion->id .
            '-' .
            Str::uuid() .
            '@sco.local';

        $notificacion->update([
            'message_id' => $messageId,
            'intentos' => $notificacion->intentos + 1,
            'ultimo_intento_en' => now(),
            'ultimo_error' => null,
            'no_entregado_en' => null,
        ]);

        try {

            Mail::to($notificacion->destinatario_email)
                ->send(
                    new OficioTurnadoMail(
                        $turnado,
                        $notificacion
                    )
                );

            $notificacion->update([
                'estado' => NotificacionTurnado::ESTADO_EXITOSO,
                'enviado_en' => now(),
                'ultimo_error' => null,
            ]);

            DetectarRebotesJob::dispatch()
                ->delay(now()->addSeconds(30));

            return back()->with(
                'success',
                'La notificación fue enviada correctamente.'
            );

        } catch (\Throwable $e) {

            report($e);

            $notificacion->update([
                'estado' => NotificacionTurnado::ESTADO_FALLIDO,
                'ultimo_error' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'No fue posible enviar la notificación. Puede intentar nuevamente.'
            );
        }
    }


    public function copiarAvisoNotificacion(NotificacionTurnado $notificacion)
    {
        $notificacion->load([
            'turnado.estadoTurnado',
            'turnado.tipoParticipacion',
        ]);

        if ($notificacion->estado === NotificacionTurnado::ESTADO_EXITOSO) {
            return back()->with(
                'info',
                'Esta notificación ya fue enviada correctamente.'
            );
        }

        if ($notificacion->estado === NotificacionTurnado::ESTADO_ENVIADO_MANUAL) {
            return back()->with(
                'info',
                'Esta comunicación ya fue registrada como externa.'
            );
        }

        $turnado = $notificacion->turnado;

        DB::transaction(function () use ($notificacion, $turnado): void {
            $notificacionEstadoAnterior = $notificacion->estado;
            $notificadoEnAnterior = $notificacion->notificado_manualmente_en;
            $notificadoPorAnterior =
                $notificacion->notificado_manualmente_por_id;

            $notificacion->update([
                'estado' => NotificacionTurnado::ESTADO_ENVIADO_MANUAL,
                'notificado_manualmente_en' => now(),
                'notificado_manualmente_por_id' => auth()->id(),
            ]);

            $notificacion->turnado->oficio->registrarEvento(
                'notificacion_comunicada_manualmente',
                'La notificación del turnado fue registrada como comunicación externa.',
                null,
                null,
                NotificacionTurnado::class,
                (int) $notificacion->id,
                OficioHistorial::TIPO_ACTOR_HUMANO,
                [
                    'estado_notificacion' => [
                        'anterior' => $notificacionEstadoAnterior,
                        'nuevo' => $notificacion->estado,
                    ],
                    'notificado_manualmente_en' => [
                        'anterior' => $notificadoEnAnterior,
                        'nuevo' => $notificacion->notificado_manualmente_en,
                    ],
                    'notificado_manualmente_por_id' => [
                        'anterior' => $notificadoPorAnterior,
                        'nuevo' => $notificacion->notificado_manualmente_por_id,
                    ],
                ]
            );

            if (!in_array(
                $turnado->estadoTurnado->clave,
                [
                    \App\Models\EstadoTurnado::ATENDIDO,
                    \App\Models\EstadoTurnado::CERRADO,
                ],
                true
            )) {
                $estadoExterno = \App\Models\EstadoTurnado::where(
                    'clave',
                    \App\Models\EstadoTurnado::COMUNICADO_EXTERNAMENTE
                )->firstOrFail();

                $estadoTurnadoAnterior = $turnado->estado_turnado_id;

                $turnado->update([
                    'estado_turnado_id' => $estadoExterno->id,
                ]);

                $turnado->oficio->registrarEvento(
                    'turnado_comunicado_externamente',
                    'El turnado fue marcado como comunicado externamente.',
                    null,
                    null,
                    Turnado::class,
                    (int) $turnado->id,
                    OficioHistorial::TIPO_ACTOR_HUMANO,
                    [
                        'estado_turnado_id' => [
                            'anterior' => $estadoTurnadoAnterior,
                            'nuevo' => $turnado->estado_turnado_id,
                        ],
                        'notificacion_id' => [
                            'anterior' => null,
                            'nuevo' => (int) $notificacion->id,
                        ],
                    ]
                );

                /*
                * Solo el Responsable Operativo participa
                * en la condición de cierre del oficio.
                */
                if ($turnado->tipoParticipacion?->implica_responsabilidad) {
                    $oficio = $turnado->oficio;

                    if (
                        $oficio->estado_id !== EstadoOficio::CERRADO &&
                        $oficio->estado_id !== EstadoOficio::CANCELADO &&
                        !$this->tieneResponsablesPendientes($oficio)
                    ) {
                        $tieneRespuesta = Oficio::where(
                            'respuesta_a_oficio_id',
                            $oficio->id
                        )->exists();

                        if (
                            !$oficio->requiere_respuesta ||
                            $tieneRespuesta
                        ) {
                            $estadoAnterior = $oficio->estado_id;
                            $cerradoAnterior = $oficio->cerrado_en;

                            $oficio->update([
                                'estado_id' => EstadoOficio::CERRADO,
                                'cerrado_en' => now(),
                            ]);

                            $oficio->registrarEvento(
                                'oficio_cerrado_automaticamente',
                                'Oficio cerrado automáticamente al quedar atendidos o comunicados externamente todos los responsables y cumplirse las condiciones de cierre.',
                                $estadoAnterior,
                                EstadoOficio::CERRADO,
                                null,
                                null,
                                OficioHistorial::TIPO_ACTOR_PROCESO,
                                [
                                    'cerrado_en' => [
                                        'anterior' => $cerradoAnterior,
                                        'nuevo' => $oficio->cerrado_en,
                                    ],
                                ]
                            );
                        }
                    }
                }
            }
        });

        return back()->with(
            'success',
            'La comunicación externa quedó registrada.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CANCELAR
    |--------------------------------------------------------------------------
    */
    public function cancelar(Oficio $oficio)
    {
        $this->authorize('cancelar', $oficio);

        $cancelado = DB::transaction(function () use ($oficio): bool {
            $oficio = Oficio::query()
                ->whereKey($oficio->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($oficio->estado_id, [
                EstadoOficio::CERRADO,
                EstadoOficio::CANCELADO,
            ])) {
                return false;
            }

            $estadoAnterior = $oficio->estado_id;
            $canceladoAnterior = $oficio->cancelado_en;

            $oficio->update([
                'estado_id' => EstadoOficio::CANCELADO,
                'cancelado_en' => now(),
            ]);

            $oficio->registrarEvento(
                'oficio_cancelado',
                'Oficio cancelado manualmente.',
                $estadoAnterior,
                EstadoOficio::CANCELADO,
                null,
                null,
                OficioHistorial::TIPO_ACTOR_HUMANO,
                [
                    'cancelado_en' => [
                        'anterior' => $canceladoAnterior,
                        'nuevo' => $oficio->cancelado_en,
                    ],
                ]
            );

            return true;
        });

        if (!$cancelado) {
            return response()->json([
                'success' => false,
                'message' =>
                    'El oficio está cerrado o cancelado y no puede cancelarse.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' =>
                'Oficio cancelado correctamente',
        ]);
    }

    private function construirCambios(
        array $anteriores,
        array $nuevos,
        bool $redactar = false
    ): array {
        $cambios = [];
        $atributos = array_unique(array_merge(
            array_keys($anteriores),
            array_keys($nuevos)
        ));

        foreach ($atributos as $atributo) {
            $anterior = $this->normalizarValorHistorial(
                $anteriores[$atributo] ?? null,
                $atributo
            );
            $nuevo = $this->normalizarValorHistorial(
                $nuevos[$atributo] ?? null,
                $atributo
            );

            if ($anterior === $nuevo) {
                continue;
            }

            if (
                is_scalar($anterior) &&
                is_scalar($nuevo) &&
                $anterior !== null &&
                $nuevo !== null &&
                is_numeric($anterior) &&
                is_numeric($nuevo) &&
                $anterior == $nuevo
            ) {
                continue;
            }

            $cambios[$atributo] = $redactar &&
                in_array(
                    $atributo,
                    self::CAMPOS_SENSIBLES_HISTORIAL,
                    true
                )
                ? ['redactado' => true]
                : [
                    'anterior' => $anterior,
                    'nuevo' => $nuevo,
                ];
        }

        return $cambios;
    }

    private function normalizarValorHistorial(
        mixed $valor,
        string $atributo
    ): mixed {
        if ($valor instanceof \DateTimeInterface) {
            return in_array($atributo, [
                'fecha_oficio',
                'fecha_recepcion',
                'fecha_limite',
            ], true)
                ? $valor->format('Y-m-d')
                : $valor->format('Y-m-d H:i:s');
        }

        if (
            $valor !== null &&
            str_ends_with($atributo, '_id') &&
            is_numeric($valor)
        ) {
            return (int) $valor;
        }

        return $valor;
    }


    private function relacionFormariaCiclo(
        int $respuestaId,
        ?int $oficioActualId
    ): bool {
        $visitados = [];
        $actualId = $respuestaId;

        while ($actualId > 0) {
            if (
                $oficioActualId !== null &&
                $actualId === $oficioActualId
            ) {
                return true;
            }

            if (isset($visitados[$actualId])) {
                return true;
            }

            $visitados[$actualId] = true;

            $actual = Oficio::query()
                ->select('id', 'respuesta_a_oficio_id')
                ->find($actualId);

            if (!$actual) {
                return false;
            }

            $actualId = (int) ($actual->respuesta_a_oficio_id ?? 0);
        }

        return false;
    }


    private function obtenerMotivoEstadoTrayectoria(
        Oficio $oficio,
        int $respuestasVinculadas,
        bool $turnadosActivosParaCierre
    ): ?string {
        if (!$oficio->estado || $oficio->estado->es_final) {
            return null;
        }

        if (
            $oficio->es_sensible &&
            $oficio->requiere_respuesta &&
            $respuestasVinculadas > 0
        ) {
            $detalle = 'Hay respuesta(s) vinculada(s); el cierre automático de una petición sensible requiere que estuviera En seguimiento al momento de registrar la respuesta. Se requiere validar el estado y el cierre.';
        } elseif (
            $respuestasVinculadas > 0 &&
            $turnadosActivosParaCierre
        ) {
            $detalle = sprintf(
                'Hay %d respuesta(s) vinculada(s), pero el cierre automático también espera la atención de los turnados de responsabilidad activos.',
                $respuestasVinculadas
            );
        } elseif ($oficio->requiere_respuesta && $respuestasVinculadas === 0) {
            $detalle = $turnadosActivosParaCierre
                ? 'Requiere respuesta y aún no hay una respuesta vinculada; también hay turnados de responsabilidad pendientes de atención.'
                : 'Requiere respuesta y aún no hay una respuesta vinculada.';
        } elseif ($turnadosActivosParaCierre) {
            $detalle = 'Hay turnados de responsabilidad pendientes de atención.';
        } elseif ($respuestasVinculadas > 0) {
            $detalle = sprintf(
                'Hay %d respuesta(s) vinculada(s) y no quedan turnados pendientes; se requiere validación o cierre manual.',
                $respuestasVinculadas
            );
        } else {
            $detalle = 'No hay respuesta requerida ni turnados pendientes; se requiere validación o cierre manual.';
        }

        $estado = $oficio->estado->nombre ?: 'Estado no final';

        return $estado . ': ' . $detalle;
    }


    private function obtenerTrayectoria(Oficio $oficio): array
    {
        $raiz = $oficio;
        $visitadosAntecedentes = [];

        while ($raiz->respuesta_a_oficio_id) {
            if (isset($visitadosAntecedentes[$raiz->id])) {
                break;
            }

            $visitadosAntecedentes[$raiz->id] = true;
            $padre = $raiz->oficioPadre()
                ->with(['estado', 'tipo'])
                ->first();

            if (
                !$padre ||
                isset($visitadosAntecedentes[$padre->id])
            ) {
                break;
            }

            $raiz = $padre;
        }

        $nodos = collect();
        $visitadosDescendientes = [];
        $ordenesRespuestas = [];
        $conteosRespuestas = [];
        $padres = [(int) $raiz->id => null];
        $conexionesPrincipales = [];

        $agregarDescendientes = function (
            Oficio $actual,
            ?int $padreId = null,
            ?int $ordenRespuesta = null,
            ?int $totalRespuestas = null
        ) use (
            &$agregarDescendientes,
            &$nodos,
            &$visitadosDescendientes,
            &$ordenesRespuestas,
            &$conteosRespuestas,
            &$padres,
            &$conexionesPrincipales
        ) {
            $actualId = (int) $actual->id;

            if (isset($visitadosDescendientes[$actualId])) {
                return;
            }

            $visitadosDescendientes[$actualId] = true;
            $padres[$actualId] = $padreId;

            $actual->loadMissing([
                'estado',
                'tipo',
            ]);

            $nodos->push($actual);

            if ($padreId !== null) {
                $conexionesPrincipales[] = [
                    'origen_id' => $padreId,
                    'destino_id' => $actualId,
                    'tipo' => 'respuesta',
                ];
            }

            if ($ordenRespuesta !== null && $totalRespuestas !== null) {
                $ordenesRespuestas[$actualId] = [
                    'orden' => $ordenRespuesta,
                    'total' => $totalRespuestas,
                ];
            }

            $respuestas = $actual->respuestas()
                ->with(['estado', 'tipo'])
                ->orderByRaw(
                    'COALESCE(fecha_recepcion, fecha_oficio) ASC'
                )
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $totalRespuestas = $respuestas->count();
            $conteosRespuestas[$actualId] = $totalRespuestas;

            foreach ($respuestas as $indice => $respuesta) {
                if (isset($visitadosDescendientes[$respuesta->id])) {
                    continue;
                }

                $agregarDescendientes(
                    $respuesta,
                    $actualId,
                    $indice + 1,
                    $totalRespuestas
                );
            }
        };

        $agregarDescendientes($raiz);

        $idsNodos = $nodos->map(
            fn (Oficio $nodo) => (int) $nodo->id
        );
        $conexionesReferenciales = [];
        $adyacencias = [];

        foreach ($conexionesPrincipales as $conexion) {
            $adyacencias[$conexion['origen_id']][] = $conexion['destino_id'];
        }

        $existeCamino = function (int $inicio, int $destino) use (
            &$adyacencias
        ): bool {
            $pendientes = [$inicio];
            $visitados = [];

            while ($pendientes) {
                $actual = array_pop($pendientes);

                if ($actual === $destino) {
                    return true;
                }

                if (isset($visitados[$actual])) {
                    continue;
                }

                $visitados[$actual] = true;

                foreach ($adyacencias[$actual] ?? [] as $siguiente) {
                    $pendientes[] = $siguiente;
                }
            }

            return false;
        };

        $relaciones = OficioRelacion::query()
            ->with('tipoRelacion')
            ->whereIn('oficio_origen_id', $idsNodos)
            ->whereIn('oficio_relacionado_id', $idsNodos)
            ->orderBy('oficio_origen_id')
            ->orderBy('oficio_relacionado_id')
            ->orderBy('tipo_relacion_id')
            ->orderBy('id')
            ->get();

        $paresPrincipales = collect($conexionesPrincipales)
            ->map(fn (array $conexion) =>
                $conexion['origen_id'] . ':' . $conexion['destino_id']
            )
            ->flip();
        $referenciasPorPar = [];

        foreach ($relaciones as $relacion) {
            $origenId = (int) $relacion->oficio_origen_id;
            $destinoId = (int) $relacion->oficio_relacionado_id;
            $par = $origenId . ':' . $destinoId;
            $tipoNombre = $relacion->tipoRelacion?->nombre ?: 'Referencia';
            $direccional = (bool) (
                $relacion->tipoRelacion?->direccional ?? true
            );

            if (
                $origenId === $destinoId ||
                $paresPrincipales->has($par)
            ) {
                continue;
            }

            if (isset($referenciasPorPar[$par])) {
                $indice = $referenciasPorPar[$par];
                $nombres = array_filter(explode(
                    ' · ',
                    $conexionesReferenciales[$indice]['tipo_nombre']
                ));
                if (!in_array($tipoNombre, $nombres, true)) {
                    $nombres[] = $tipoNombre;
                }
                $conexionesReferenciales[$indice]['tipo_nombre'] =
                    implode(' · ', $nombres);
                $conexionesReferenciales[$indice]['direccional'] =
                    $conexionesReferenciales[$indice]['direccional'] ||
                    $direccional;
                continue;
            }

            if ($existeCamino($destinoId, $origenId)) {
                continue;
            }

            $referenciasPorPar[$par] = count($conexionesReferenciales);
            $conexionesReferenciales[] = [
                'origen_id' => $origenId,
                'destino_id' => $destinoId,
                'tipo' => 'referencia',
                'tipo_nombre' => $tipoNombre,
                'direccional' => $direccional,
            ];
            $adyacencias[$origenId][] = $destinoId;
        }

        return [
            'raiz_id' => $raiz->id,
            'actual_id' => $oficio->id,
            'nodos' => $nodos->values()->all(),
            'padres' => $padres,
            'ordenes_respuestas' => $ordenesRespuestas,
            'conteos_respuestas' => $conteosRespuestas,
            'conexiones_principales' => $conexionesPrincipales,
            'conexiones_referenciales' => $conexionesReferenciales,
        ];
    }


    public function detalleJson(Oficio $oficio)
    {
        $puedeVerContenido = auth()->user()->can(
            'verSensible',
            $oficio
        );

        $oficio->load([
            'estado',
            'tipo',
            'oficioPadre',
            'responsableActual.usuario',
            'responsableActual.coordinacion',
            'tags',
        ]);

        if ($puedeVerContenido) {
            $oficio->load('archivos.versiones');
        }

        $trayectoria = $this->obtenerTrayectoria($oficio);
        $archivoStorage = app(OficioArchivoStorageService::class);
        $nodosTrayectoria = collect($trayectoria['nodos']);
        $todosEnEstadoFinal = $nodosTrayectoria->isNotEmpty() &&
            $nodosTrayectoria->every(
                fn (Oficio $nodo) => (bool) $nodo->estado?->es_final
            );

        return response()->json([
            'id' => $oficio->id,
            'numero_oficio' => $oficio->numero_oficio,
            'consecutivo' => $oficio->consecutivo,
            'asunto' => $oficio->asunto,
            'descripcion' => $puedeVerContenido
                ? $oficio->descripcion
                : null,
            'fecha_oficio' => optional($oficio->fecha_oficio)->format('Y-m-d'),
            'fecha_recepcion' => optional($oficio->fecha_recepcion)->format('Y-m-d'),
            'fecha_limite' => optional($oficio->fecha_limite)->format('Y-m-d'),
            'tipo_oficio_id' => $oficio->tipo_oficio_id,
            'remitente_nombre' => $oficio->remitente_nombre,
            'remitente_cargo' => $oficio->remitente_cargo,
            'remitente_dependencia' => $oficio->remitente_dependencia,
            'destinatario_nombre' => $oficio->destinatario_nombre,
            'destinatario_cargo' => $oficio->destinatario_cargo,
            'destinatario_dependencia' => $oficio->destinatario_dependencia,
            'quien_elabora_nombre' => $oficio->quien_elabora_nombre,
            'quien_elabora_cargo' => $oficio->quien_elabora_cargo,
            'link_documento' => $puedeVerContenido
                ? $oficio->link_documento
                : null,
            'link_drive' => $puedeVerContenido
                ? $oficio->link_drive
                : null,
            'requiere_respuesta' => $oficio->requiere_respuesta,
            'es_sensible' => $oficio->es_sensible,
            'puede_ver_contenido' => $puedeVerContenido,
            'respuesta_a_oficio_id' => $oficio->respuesta_a_oficio_id,
            'respuesta_a_oficio_numero' =>
                $oficio->oficioPadre?->numero_oficio,
            'relacion_nueva_confirmada' =>
                $oficio->respuesta_a_oficio_id === null
                && $oficio->relacionDefinida(),
            'estado' => [
                'clave' => $oficio->estado->clave,
                'nombre' => $oficio->estado->nombre,
                'color' => $oficio->estado->color,
            ],
            'responsable' => $oficio->responsableActual ? [
                'coordinacion' => $oficio->responsableActual->coordinacion->nombre,
                'usuario' => $oficio->responsableActual->usuario->name,
            ] : null,
            'tags' => $puedeVerContenido
                ? $oficio->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'nombre' => $tag->nombre,
                ];
            })->values()
                : [],
            'archivos' => $puedeVerContenido
                ? $oficio->archivos->map(function ($archivo) use (
                    $oficio,
                    $archivoStorage
                ) {
                return [
                    'id' => $archivo->id,
                    'nombre_original' => $archivo->nombre_original,
                    'versiones' => $archivo->versiones->map(function ($version) use (
                        $oficio,
                        $archivoStorage
                    ) {
                        $esPrivado = $archivoStorage->isPrivatePath(
                            $version->ruta
                        );

                        return [
                            'version' => $version->version,
                            'ruta' => $esPrivado ? null : $version->ruta,
                            'url' => $esPrivado || $oficio->es_sensible
                                ? route('oficios.archivos.download', [
                                    $oficio,
                                    $version,
                                ])
                                : Storage::disk('public')->url($version->ruta),
                            'es_actual' => $version->es_actual,
                        ];
                    })->values(),
                ];
            })->values()
                : [],
            'puede_cancelar' =>
                !in_array($oficio->estado_id, [
                    EstadoOficio::CERRADO,
                    EstadoOficio::CANCELADO,
                ]) &&
                auth()->user()->can('cancelar', $oficio),
            'trayectoria' => [
                'raiz_id' => $trayectoria['raiz_id'],
                'actual_id' => $trayectoria['actual_id'],
                'estado_general_final' => $todosEnEstadoFinal,
                'conexiones_principales' =>
                    $trayectoria['conexiones_principales'],
                'conexiones_referenciales' =>
                    $trayectoria['conexiones_referenciales'],
                'nodos' => $nodosTrayectoria->map(function ($nodo) use (
                    $trayectoria
                ) {
                    $fechaPrincipal = $nodo->cerrado_en
                        ? $nodo->cerrado_en->format('Y-m-d H:i:s')
                        : optional($nodo->fecha_oficio)->format('Y-m-d');
                    $fechaLimite = optional($nodo->fecha_limite)
                        ->format('Y-m-d');
                    $estadoFinal = (bool) $nodo->estado?->es_final;
                    $turnadosPendientes = !$estadoFinal &&
                        $this->tieneResponsablesPendientes($nodo);
                    $turnadosActivosCierre = !$estadoFinal &&
                        $this->tieneTurnadosActivosParaCierre($nodo);
                    $respuestasVinculadas =
                        $trayectoria['conteos_respuestas'][(int) $nodo->id]
                        ?? 0;

                    return [
                        'id' => $nodo->id,
                        'numero_oficio' => $nodo->numero_oficio,
                        'asunto' => $nodo->asunto,
                        'tipo_oficio_id' => $nodo->tipo_oficio_id,
                        'tipo_nombre' => $nodo->tipo?->nombre,
                        'estado_id' => $nodo->estado_id,
                        'estado' => [
                            'clave' => $nodo->estado?->clave,
                            'nombre' => $nodo->estado?->nombre,
                            'color' => $nodo->estado?->color,
                            'es_final' => $estadoFinal,
                        ],
                        'fecha_oficio' => optional($nodo->fecha_oficio)->format('Y-m-d'),
                        'fecha_recepcion' => optional($nodo->fecha_recepcion)->format('Y-m-d'),
                        'fecha_limite' => $fechaLimite,
                        'fecha_limite_superada' =>
                            $fechaLimite !== null &&
                            $fechaLimite < now()->toDateString() &&
                            !$estadoFinal,
                        'fecha_principal' => $fechaPrincipal,
                        'requiere_respuesta' => $nodo->requiere_respuesta,
                        'respuestas_vinculadas' => $respuestasVinculadas,
                        'turnados_pendientes' => $turnadosPendientes,
                        'turnados_activos_cierre' => $turnadosActivosCierre,
                        'motivo_estado' => $this->obtenerMotivoEstadoTrayectoria(
                            $nodo,
                            $respuestasVinculadas,
                            $turnadosActivosCierre
                        ),
                        'cerrado_en' => optional($nodo->cerrado_en)->format('Y-m-d H:i:s'),
                        'respuesta_a_oficio_id' => $nodo->respuesta_a_oficio_id,
                        'padre_id' =>
                            $trayectoria['padres'][(int) $nodo->id] ?? null,
                        'respuesta_orden' =>
                            $trayectoria['ordenes_respuestas'][(int) $nodo->id]
                                ['orden'] ?? null,
                        'total_respuestas' =>
                            $trayectoria['ordenes_respuestas'][(int) $nodo->id]
                                ['total'] ?? 0,
                        'created_at' => optional($nodo->created_at)
                            ->format('Y-m-d H:i:s'),
                    ];
                })->values(),
            ],
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | DATATABLE
    |--------------------------------------------------------------------------
    */
    public function datatable(Request $request)
    {
        $query = Oficio::with('estado');

        $this->aplicarFiltros(
            $query,
            $request
        );

        $oficios = $query->latest()->get();

        foreach ($oficios as $oficio) {
            if (
                $oficio->es_sensible &&
                !$request->user()->can('verSensible', $oficio)
            ) {
                $oficio->makeHidden([
                    'descripcion',
                    'link_documento',
                    'link_drive',
                ]);
            }
        }

        return response()->json($oficios);
    }


    /*
    |--------------------------------------------------------------------------
    | RESPONSABLES OFICIO
    |--------------------------------------------------------------------------
    */
    private function tieneResponsablesPendientes(Oficio $oficio): bool
    {
        return $oficio->turnados()
            ->whereHas('tipoParticipacion', function ($query) {
                $query->where('implica_responsabilidad', true);
            })
            ->whereNull('atendido_en')
            ->whereHas('estadoTurnado', function ($query) {
                $query->whereNotIn('clave', [
                    \App\Models\EstadoTurnado::ATENDIDO,
                    \App\Models\EstadoTurnado::COMUNICADO_EXTERNAMENTE,
                    \App\Models\EstadoTurnado::CERRADO,
                ]);
            })
            ->exists();
    }


    private function tieneTurnadosActivosParaCierre(Oficio $oficio): bool
    {
        return $oficio->turnados()
            ->whereHas('tipoParticipacion', function ($query) {
                $query->where('implica_responsabilidad', true);
            })
            ->whereHas('estadoTurnado', function ($query) {
                $query->whereNotIn('clave', [
                    \App\Models\EstadoTurnado::ATENDIDO,
                    \App\Models\EstadoTurnado::COMUNICADO_EXTERNAMENTE,
                    \App\Models\EstadoTurnado::CERRADO,
                ]);
            })
            ->exists();
    }

}
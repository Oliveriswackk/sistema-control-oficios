<?php

namespace Tests\Feature;

use App\Http\Controllers\OficioController;
use App\Http\Requests\StoreOficioRequest;
use App\Models\Oficio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use ReflectionMethod;
use Tests\TestCase;

class OficioRelationCycleTest extends TestCase
{
    private int $estadoId;
    private int $tipoOficioId;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('estados_oficio')) {
            Schema::create('estados_oficio', function (Blueprint $table) {
                $table->id();
                $table->string('clave')->nullable();
                $table->string('nombre')->nullable();
                $table->boolean('es_final')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tipos_oficio')) {
            Schema::create('tipos_oficio', function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('oficios')) {
            Schema::create('oficios', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('respuesta_a_oficio_id')->nullable();
                $table->unsignedBigInteger('tipo_oficio_id');
                $table->unsignedBigInteger('estado_id');
                $table->string('numero_oficio');
                $table->string('asunto');
                $table->date('fecha_oficio')->nullable();
                $table->date('fecha_recepcion')->nullable();
                $table->boolean('requiere_respuesta')->default(false);
                $table->dateTime('cerrado_en')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tipos_relacion')) {
            Schema::create('tipos_relacion', function (Blueprint $table) {
                $table->id();
                $table->string('nombre');
                $table->boolean('direccional')->default(true);
            });
        }

        if (!Schema::hasTable('oficio_relaciones')) {
            Schema::create('oficio_relaciones', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('oficio_origen_id');
                $table->unsignedBigInteger('oficio_relacionado_id');
                $table->unsignedBigInteger('tipo_relacion_id');
                $table->unsignedBigInteger('usuario_registro_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('oficio_historial')) {
            Schema::create('oficio_historial', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('oficio_id');
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->string('accion');
                $table->text('descripcion')->nullable();
                $table->unsignedBigInteger('estado_anterior_id')->nullable();
                $table->unsignedBigInteger('estado_nuevo_id')->nullable();
                $table->string('entidad_relacionada')->nullable();
                $table->unsignedBigInteger('entidad_relacionada_id')->nullable();
                $table->string('tipo_actor', 20)->nullable();
                $table->json('cambios')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('password');
                $table->string('remember_token')->nullable();
                $table->timestamps();
            });
        }

        $userId = DB::table('users')->insertGetId([
            'name' => 'History Test User',
            'email' => uniqid('history') . '@example.test',
            'password' => bcrypt('password'),
        ]);
        auth()->login(User::findOrFail($userId));

        $now = now();
        $this->estadoId = DB::table('estados_oficio')->insertGetId([
            'clave' => 'en_seguimiento',
            'nombre' => 'En seguimiento',
            'es_final' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->tipoOficioId = DB::table('tipos_oficio')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_valid_antecedent_does_not_create_a_cycle(): void
    {
        $actual = $this->crearOficio();
        $antecedente = $this->crearOficio();

        $this->assertFalse($this->relacionFormariaCiclo(
            $antecedente->id,
            $actual->id
        ));
    }

    public function test_self_relation_is_rejected(): void
    {
        $oficio = $this->crearOficio();

        $this->assertTrue($this->relacionFormariaCiclo(
            $oficio->id,
            $oficio->id
        ));
    }

    public function test_descendant_antecedent_is_rejected_as_an_indirect_cycle(): void
    {
        $actual = $this->crearOficio();
        $respuesta = $this->crearOficio($actual->id);
        $descendiente = $this->crearOficio($respuesta->id);

        $this->assertTrue($this->relacionFormariaCiclo(
            $descendiente->id,
            $actual->id
        ));
    }

    public function test_nonexistent_antecedent_is_rejected_by_store_validation(): void
    {
        $input = [
            'tipo_relacion' => 'relacionado',
            'respuesta_a_oficio_id' => 999999999,
        ];
        $request = StoreOficioRequest::create('/', 'POST', $input);
        $rules = $request->rules();
        $validator = Validator::make(
            $input,
            array_intersect_key(
                $rules,
                array_flip(['tipo_relacion', 'respuesta_a_oficio_id'])
            )
        );

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'respuesta_a_oficio_id',
            $validator->errors()->toArray()
        );
    }

    public function test_confirming_new_petition_only_records_the_confirmation(): void
    {
        $oficio = $this->crearOficio();
        $estadoId = $oficio->estado_id;
        $asunto = $oficio->asunto;

        $this->assertFalse($oficio->relacionDefinida());

        $oficio->confirmarRelacionNueva();

        $guardado = $oficio->fresh();
        $this->assertTrue($guardado->relacionDefinida());
        $this->assertNull($guardado->respuesta_a_oficio_id);
        $this->assertSame($estadoId, $guardado->estado_id);
        $this->assertSame($asunto, $guardado->asunto);
        $this->assertSame(
            1,
            $guardado->historial()
                ->where(
                    'accion',
                    Oficio::ACCION_RELACION_NUEVA_CONFIRMADA
                )
                ->count()
        );

        $guardado->confirmarRelacionNueva();
        $this->assertSame(
            1,
            $guardado->historial()
                ->where(
                    'accion',
                    Oficio::ACCION_RELACION_NUEVA_CONFIRMADA
                )
                ->count()
        );
    }

    public function test_trajectory_stops_when_existing_relations_form_a_cycle(): void
    {
        $primero = $this->crearOficio();
        $segundo = $this->crearOficio($primero->id);

        DB::table('oficios')
            ->where('id', $primero->id)
            ->update(['respuesta_a_oficio_id' => $segundo->id]);

        $trayectoria = $this->invocarMetodoPrivado(
            'obtenerTrayectoria',
            [$primero->fresh()]
        );

        $ids = collect($trayectoria['nodos'])
            ->pluck('id')
            ->all();

        $this->assertCount(2, $ids);
        $this->assertCount(2, array_unique($ids));
    }

    public function test_trajectory_orders_sibling_responses_by_dates_creation_and_id(): void
    {
        $root = $this->crearOficio();
        $fallbackDate = $this->crearOficio($root->id);
        $firstTie = $this->crearOficio($root->id);
        $secondTie = $this->crearOficio($root->id);
        $laterReception = $this->crearOficio($root->id);

        DB::table('oficios')->where('id', $fallbackDate->id)->update([
            'fecha_oficio' => '2026-02-01',
            'fecha_recepcion' => null,
            'created_at' => '2026-03-05 10:00:00',
        ]);
        DB::table('oficios')->where('id', $firstTie->id)->update([
            'fecha_oficio' => '2026-02-09',
            'fecha_recepcion' => '2026-02-02',
            'created_at' => '2026-03-05 09:00:00',
        ]);
        DB::table('oficios')->where('id', $secondTie->id)->update([
            'fecha_oficio' => '2026-02-10',
            'fecha_recepcion' => '2026-02-02',
            'created_at' => '2026-03-05 09:00:00',
        ]);
        DB::table('oficios')->where('id', $laterReception->id)->update([
            'fecha_oficio' => '2026-01-01',
            'fecha_recepcion' => '2026-02-03',
            'created_at' => '2026-03-01 09:00:00',
        ]);

        $trayectoria = $this->invocarMetodoPrivado(
            'obtenerTrayectoria',
            [$root->fresh()]
        );

        $idsRespuestas = collect($trayectoria['nodos'])
            ->reject(fn (Oficio $nodo) => $nodo->id === $root->id)
            ->pluck('id')
            ->all();

        $this->assertSame(
            [
                $fallbackDate->id,
                $firstTie->id,
                $secondTie->id,
                $laterReception->id,
            ],
            $idsRespuestas
        );
        $this->assertSame(
            [1, 2, 3, 4],
            [
                $trayectoria['ordenes_respuestas'][$fallbackDate->id]['orden'],
                $trayectoria['ordenes_respuestas'][$firstTie->id]['orden'],
                $trayectoria['ordenes_respuestas'][$secondTie->id]['orden'],
                $trayectoria['ordenes_respuestas'][$laterReception->id]['orden'],
            ]
        );
    }

    public function test_secondary_relations_are_included_without_repeating_or_cycling_the_tree(): void
    {
        $root = $this->crearOficio();
        $child = $this->crearOficio($root->id);
        $grandchild = $this->crearOficio($child->id);
        $typeId = DB::table('tipos_relacion')->insertGetId([
            'nombre' => 'Referencia',
            'direccional' => true,
        ]);

        DB::table('oficio_relaciones')->insert([
            [
                'oficio_origen_id' => $root->id,
                'oficio_relacionado_id' => $child->id,
                'tipo_relacion_id' => $typeId,
            ],
            [
                'oficio_origen_id' => $root->id,
                'oficio_relacionado_id' => $grandchild->id,
                'tipo_relacion_id' => $typeId,
            ],
            [
                'oficio_origen_id' => $grandchild->id,
                'oficio_relacionado_id' => $root->id,
                'tipo_relacion_id' => $typeId,
            ],
        ]);

        $trayectoria = $this->invocarMetodoPrivado(
            'obtenerTrayectoria',
            [$root->fresh()]
        );

        $this->assertCount(3, $trayectoria['nodos']);
        $this->assertCount(2, $trayectoria['conexiones_principales']);
        $this->assertSame(
            [[(int) $root->id, (int) $grandchild->id]],
            collect($trayectoria['conexiones_referenciales'])
                ->map(fn (array $edge) => [
                    $edge['origen_id'],
                    $edge['destino_id'],
                ])
                ->all()
        );
    }

    public function test_open_state_explanation_names_the_actual_closure_conditions(): void
    {
        $oficio = $this->crearOficio();
        $oficio->update(['requiere_respuesta' => true]);
        $oficio = $oficio->fresh()->load('estado');

        $reasonWithRepliesAndPendingTurnados = $this->invocarMetodoPrivado(
            'obtenerMotivoEstadoTrayectoria',
            [$oficio, 2, true]
        );
        $this->assertSame(
            'En seguimiento: Hay 2 respuesta(s) vinculada(s), pero el cierre automático también espera la atención de los turnados de responsabilidad activos.',
            $reasonWithRepliesAndPendingTurnados
        );

        $reasonWithNoRemainingConditions = $this->invocarMetodoPrivado(
            'obtenerMotivoEstadoTrayectoria',
            [$oficio, 1, false]
        );
        $this->assertStringContainsString(
            'se requiere validación o cierre manual',
            $reasonWithNoRemainingConditions
        );

        DB::table('estados_oficio')
            ->where('id', $this->estadoId)
            ->update(['es_final' => true]);
        $this->assertNull($this->invocarMetodoPrivado(
            'obtenerMotivoEstadoTrayectoria',
            [$oficio->fresh()->load('estado'), 1, false]
        ));
    }

    private function crearOficio(?int $antecedenteId = null): Oficio
    {
        $now = now();
        $id = DB::table('oficios')->insertGetId([
            'respuesta_a_oficio_id' => $antecedenteId,
            'tipo_oficio_id' => $this->tipoOficioId,
            'estado_id' => $this->estadoId,
            'numero_oficio' => 'PRUEBA-' . uniqid(),
            'asunto' => 'Oficio de prueba',
            'fecha_oficio' => $now->toDateString(),
            'fecha_recepcion' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Oficio::findOrFail($id);
    }

    private function relacionFormariaCiclo(
        int $antecedenteId,
        int $oficioActualId
    ): bool {
        return $this->invocarMetodoPrivado(
            'relacionFormariaCiclo',
            [$antecedenteId, $oficioActualId]
        );
    }

    private function invocarMetodoPrivado(string $metodo, array $argumentos)
    {
        $reflection = new ReflectionMethod(OficioController::class, $metodo);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs(
            new OficioController(),
            $argumentos
        );
    }
}

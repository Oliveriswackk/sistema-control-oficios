<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OficioHistorial extends Model
{
    protected $table = 'oficio_historial';

    public const TIPO_ACTOR_HUMANO = 'humano';

    public const TIPO_ACTOR_PROCESO = 'proceso';

    public const TIPO_ACTOR_MIGRACION = 'migracion';

    protected $fillable = [
        'oficio_id',
        'usuario_id',
        'accion',
        'descripcion',
        'estado_anterior_id',
        'estado_nuevo_id',
        'entidad_relacionada',
        'entidad_relacionada_id',
        'tipo_actor',
        'cambios',
    ];

    protected $casts = [
        'cambios' => 'array',
    ];

    protected $hidden = [
        'tipo_actor',
        'cambios',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function oficio()
    {
        return $this->belongsTo(Oficio::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }

    public function estadoAnterior()
    {
        return $this->belongsTo(
            EstadoOficio::class,
            'estado_anterior_id'
        );
    }

    public function estadoNuevo()
    {
        return $this->belongsTo(
            EstadoOficio::class,
            'estado_nuevo_id'
        );
    }
}
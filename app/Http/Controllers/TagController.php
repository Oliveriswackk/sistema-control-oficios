<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    public function buscar(Request $request)
    {
        $query = Tag::query()
            ->where(
                'nombre',
                'like',
                '%' . $request->q . '%'
            );

        if (!$request->user()->hasPermission('puede_ver_sensibles')) {
            $query->whereHas('oficios', function ($oficiosQuery) {
                $oficiosQuery->where('es_sensible', false);
            });
        }

        return $query->limit(10)->get();
    }

    public function agregarTag(Request $request, \App\Models\Oficio $oficio)
    {
        $this->authorize('verSensible', $oficio);

        $tag = DB::transaction(function () use ($request, $oficio): Tag {
            $tag = Tag::firstOrCreate([
                'nombre' => trim($request->nombre),
            ]);

            $resultado = $oficio->tags()->syncWithoutDetaching([
                $tag->id,
            ]);

            if ($resultado['attached']) {
                $oficio->registrarEvento(
                    'tag_agregado',
                    'Se agregó una etiqueta al oficio.',
                    null,
                    null,
                    Tag::class,
                    (int) $tag->id,
                    \App\Models\OficioHistorial::TIPO_ACTOR_HUMANO,
                    [
                        'tag_id' => [
                            'anterior' => null,
                            'nuevo' => (int) $tag->id,
                        ],
                    ]
                );
            }

            return $tag;
        });

        return response()->json([
            'success' => true,
            'tag' => $tag
        ]);
    }
    

    public function eliminarTag(\App\Models\Oficio $oficio, Tag $tag)
    {
        $this->authorize('verSensible', $oficio);

        DB::transaction(function () use ($oficio, $tag): void {
            $eliminadas = $oficio->tags()->detach($tag->id);

            if ($eliminadas > 0) {
                $oficio->registrarEvento(
                    'tag_eliminado',
                    'Se eliminó una etiqueta del oficio.',
                    null,
                    null,
                    Tag::class,
                    (int) $tag->id,
                    \App\Models\OficioHistorial::TIPO_ACTOR_HUMANO,
                    [
                        'tag_id' => [
                            'anterior' => (int) $tag->id,
                            'nuevo' => null,
                        ],
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'tag' => $tag
        ]);
    }
}
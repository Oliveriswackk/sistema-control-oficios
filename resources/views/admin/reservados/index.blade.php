@extends('layouts.app')

@section('title', 'Reservados')

@section('styles')
<style>
    /* Encabezado */
    .reservados-header {
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:22px;
    }

    .reservados-header h1 {
        font-size:1.45rem;
        font-weight:700;
        color:#343a40;
        margin:0;
    }

    .reservados-header p {
        color:#858796;
        margin:5px 0 0;
        font-size:.88rem;
    }

    .reservados-counter {
        color:#858796;
        font-size:.85rem;
        white-space:nowrap;
    }

    .reservados-counter strong {
        color:#3a3b45;
        font-size:1.05rem;
    }

    /* Buscador */
    .reservados-search {
        border:1px solid #e3e6f0;
        border-radius:8px;
        background:#fff;
        box-shadow:0 2px 8px rgba(0,0,0,.025);
    }

    .reservados-search .input-group-text {
        background:transparent;
        border:0;
        color:#858796;
        padding-left:16px;
    }

    .reservados-search input {
        border:0;
        background:transparent;
        box-shadow:none !important;
        height:46px;
        font-size:.92rem;
    }

    .reservados-hint {
        color:#858796;
        font-size:.82rem;
        margin:13px 0 20px;
    }

    /* Estado inicial: fantasma */
    .ghost-state {
        min-height:340px;
        display:flex;
        flex-direction:column;
        justify-content:center;
        align-items:center;
        text-align:center;
        padding:35px 20px;
    }

    .ghost-state p {
        color:#858796;
        font-size:.88rem;
        line-height:1.6;
        margin-top:20px;
    }

    .ghost-state strong {
        color:#5a5c69;
    }

    #ghost {
        position:relative;
        width:140px;
        height:170px;
        transform:scale(.8);
    }

    #red {
        animation:ghostUpDown infinite .5s;
        position:relative;
        width:140px;
        height:140px;
        display:grid;
        grid-template-columns:repeat(14,1fr);
        grid-template-rows:repeat(14,1fr);
        grid-template-areas:
            "a1 a2 a3 a4 a5 top0 top0 top0 top0 a10 a11 a12 a13 a14"
            "b1 b2 b3 top1 top1 top1 top1 top1 top1 top1 top1 b12 b13 b14"
            "c1 c2 top2 top2 top2 top2 top2 top2 top2 top2 top2 top2 c13 c14"
            "d1 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 d14"
            "e1 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 e14"
            "f1 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 top3 f14"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4 top4"
            "st0 st0 an4 st1 an7 st2 an10 an10 st3 an13 st4 an16 st5 st5"
            "an1 an2 an3 an5 an6 an8 an9 an9 an11 an12 an14 an15 an17 an18";
    }

    @keyframes ghostUpDown {
        0%,49% { transform:translateY(0); }
        50%,100% { transform:translateY(-10px); }
    }

    #top0,#top1,#top2,#top3,#top4,
    #st0,#st1,#st2,#st3,#st4,#st5 {
        background-color:#e32636;
    }

    #top0 {grid-area:top0}
    #top1 {grid-area:top1}
    #top2 {grid-area:top2}
    #top3 {grid-area:top3}
    #top4 {grid-area:top4}
    #st0 {grid-area:st0}
    #st1 {grid-area:st1}
    #st2 {grid-area:st2}
    #st3 {grid-area:st3}
    #st4 {grid-area:st4}
    #st5 {grid-area:st5}

    #an1 {grid-area:an1;animation:flicker0 infinite .5s}
    #an18 {grid-area:an18;animation:flicker0 infinite .5s}
    #an2 {grid-area:an2;animation:flicker1 infinite .5s}
    #an17 {grid-area:an17;animation:flicker1 infinite .5s}
    #an3 {grid-area:an3;animation:flicker1 infinite .5s}
    #an16 {grid-area:an16;animation:flicker1 infinite .5s}
    #an4 {grid-area:an4;animation:flicker1 infinite .5s}
    #an15 {grid-area:an15;animation:flicker1 infinite .5s}
    #an6 {grid-area:an6;animation:flicker0 infinite .5s}
    #an12 {grid-area:an12;animation:flicker0 infinite .5s}
    #an7 {grid-area:an7;animation:flicker0 infinite .5s}
    #an13 {grid-area:an13;animation:flicker0 infinite .5s}
    #an9 {grid-area:an9;animation:flicker1 infinite .5s}
    #an10 {grid-area:an10;animation:flicker1 infinite .5s}
    #an8 {grid-area:an8;animation:flicker0 infinite .5s}
    #an11 {grid-area:an11;animation:flicker0 infinite .5s}

    @keyframes flicker0 {
        0%,49% {background-color:#e32636}
        50%,100% {background-color:transparent}
    }

    @keyframes flicker1 {
        0%,49% {background-color:transparent}
        50%,100% {background-color:#e32636}
    }

    #eye,#eye1 {
        width:40px;
        height:50px;
        position:absolute;
        top:30px;
    }

    #eye {left:10px}
    #eye1 {right:30px}

    #eye::before,#eye1::before {
        content:"";
        background:#fff;
        width:20px;
        height:50px;
        transform:translateX(10px);
        display:block;
        position:absolute;
    }

    #eye::after,#eye1::after {
        content:"";
        background:#fff;
        width:40px;
        height:30px;
        transform:translateY(10px);
        display:block;
        position:absolute;
    }

    #pupil,#pupil1 {
        width:20px;
        height:20px;
        background:#2525a8;
        position:absolute;
        top:50px;
        z-index:1;
        animation:eyesMovement infinite 3s;
    }

    #pupil {left:10px}
    #pupil1 {right:50px}

    @keyframes eyesMovement {
        0%,49% {transform:translateX(0)}
        50%,99% {transform:translateX(10px)}
        100% {transform:translateX(0)}
    }

    #shadow {
        background:#000;
        width:140px;
        height:140px;
        position:absolute;
        border-radius:50%;
        transform:rotateX(80deg);
        filter:blur(20px);
        top:80%;
        animation:shadowMovement infinite .5s;
    }

    @keyframes shadowMovement {
        0%,49% {opacity:.5}
        50%,100% {opacity:.2}
    }

    /* Coordinaciones */
    .reserva-scope {
        display:none;
        background:#fff;
        border:1px solid #e3e6f0;
        border-radius:9px;
        margin-bottom:15px;
        overflow:hidden;
    }

    .reserva-scope-header {
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        padding:15px 17px;
        background:#fafbfe;
        border-bottom:1px solid #eaecf4;
    }

    .reserva-scope-heading {
        min-width:0;
    }

    .reserva-scope-title {
        font-size:.96rem;
        font-weight:700;
        color:#3a3b45;
        margin:0;
    }

    .reserva-scope-subtitle {
        color:#858796;
        font-size:.78rem;
        margin-top:4px;
    }

    .scope-count {
        color:#858796;
        font-size:.78rem;
        margin-left:5px;
        font-weight:500;
    }

    .scope-actions {
        display:flex;
        align-items:center;
        gap:10px;
    }

    .btn-scope-select {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:7px;
        border:1px solid #dce2f1;
        background:#fff;
        color:#4e73df;
        border-radius:6px;
        padding:7px 11px;
        font-size:.78rem;
        font-weight:600;
        white-space:nowrap;
        transition:background .15s,border-color .15s;
    }

    .btn-scope-select:hover {
        background:#f4f6ff;
        border-color:#b9c7ee;
    }

    /* Grupos y folios */
    .reserva-groups {
        padding:13px 17px 15px;
    }

    .reserva-group {
        padding:9px 0 12px;
    }

    .reserva-group + .reserva-group {
        border-top:1px solid #f0f1f6;
    }

    .reserva-group-heading {
        color:#858796;
        font-size:.73rem;
        margin-bottom:9px;
    }

    .reserva-group-heading i {
        font-size:.68rem;
        margin-right:5px;
    }

    .folios-grid {
        display:flex;
        flex-wrap:wrap;
        gap:8px;
    }

    .folio-item {
        position:relative;
        display:inline-flex;
        transition:opacity .2s,transform .2s;
    }

    .folio-checkbox {
        position:absolute;
        opacity:0;
        width:1px;
        height:1px;
        pointer-events:none;
    }

    .folio-chip {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-width:65px;
        padding:7px 11px;
        border:1px solid #e3e6f0;
        border-radius:6px;
        background:#fff;
        color:#4e5565;
        font-size:.82rem;
        font-weight:600;
        font-variant-numeric:tabular-nums;
        cursor:pointer;
        user-select:none;
        transition:background .15s,border-color .15s,color .15s;
    }

    .folio-chip:hover {
        background:#f7f8fc;
        border-color:#aebce4;
        color:#3458b4;
    }

    .folio-checkbox:checked + .folio-chip {
        background:#edf1ff;
        border-color:#4e73df;
        color:#3458b4;
        box-shadow:0 0 0 1px rgba(78,115,223,.08);
    }

    .folio-checkbox:focus-visible + .folio-chip {
        outline:2px solid #4e73df;
        outline-offset:2px;
    }

    .folio-item.is-hidden,
    .reserva-group.is-empty {
        display:none !important;
    }

    .folio-item.removing {
        opacity:0;
        transform:scale(.65);
    }

    /* Estados vacíos */
    .reservados-empty {
        background:#fff;
        border:1px dashed #d1d3e2;
        border-radius:9px;
        padding:42px 20px;
        text-align:center;
        color:#858796;
    }

    .reservados-empty i {
        font-size:2rem;
        color:#b7bfd3;
        margin-bottom:12px;
    }

    .reservados-empty h5 {
        color:#5a5c69;
        font-weight:700;
        font-size:1rem;
    }

    .reservados-empty p {
        font-size:.85rem;
        margin:0;
    }

    /* Barra de selección */
    .selection-bar {
        position:sticky;
        bottom:15px;
        z-index:20;
        display:none;
        align-items:center;
        justify-content:space-between;
        gap:15px;
        background:#fff;
        border:1px solid #e3e6f0;
        border-radius:10px;
        padding:13px 16px;
        margin-top:20px;
        box-shadow:0 5px 22px rgba(0,0,0,.12);
    }

    .selection-bar.visible {
        display:flex;
    }

    .selection-info strong {
        display:block;
        color:#3a3b45;
        font-size:.92rem;
    }

    .selection-info small {
        color:#858796;
        font-size:.76rem;
    }

    .selection-actions {
        display:flex;
        align-items:center;
        gap:12px;
    }

    .btn-limpiar-seleccion {
        border:0;
        background:transparent;
        color:#858796;
        font-size:.78rem;
        padding:6px;
    }

    .btn-limpiar-seleccion:hover {
        color:#4e73df;
    }

    .btn-liberar {
        display:inline-flex;
        align-items:center;
        gap:9px;
        background:#c0394b;
        color:#fff;
        border:0;
        border-radius:7px;
        padding:10px 15px;
        font-size:.85rem;
        font-weight:600;
        transition:background .2s,transform .2s;
        white-space:nowrap;
    }

    .btn-liberar:hover {
        background:#a92e40;
        color:#fff;
        transform:translateY(-1px);
    }

    .btn-liberar:disabled {
        opacity:.65;
        cursor:wait;
        transform:none;
    }

    .btn-liberar .fa-trash-alt {
        transition:transform .25s;
    }

    .btn-liberar:hover .fa-trash-alt {
        transform:scale(1.2) rotate(-10deg);
    }

    @media(max-width:576px) {
        .reservados-header {
            align-items:flex-start;
        }

        .reserva-scope-header {
            align-items:flex-start;
        }

        .scope-actions {
            width:100%;
        }

        .selection-bar {
            align-items:stretch;
            flex-direction:column;
        }

        .selection-actions {
            justify-content:space-between;
        }

        .btn-liberar {
            justify-content:center;
        }

        .folio-chip {
            min-width:57px;
            padding:7px 9px;
        }
    }
</style>
@endsection

@section('content')

@php
    $reservasPorCoordinacion = $folios->groupBy(
        fn ($folio) => $folio->coordinacion_id . '-' . $folio->anio
    );
@endphp

<div class="container-fluid">

    <div class="reservados-header">
        <div>
            <h1>Folios reservados</h1>
            <p>Consulta y administra los consecutivos que aún no han sido utilizados.</p>
        </div>

        <div class="reservados-counter">
            <i class="fas fa-bookmark mr-1"></i>
            <strong id="totalReservados">{{ $folios->count() }}</strong>
            totales reservados
        </div>
    </div>

    <div class="reservados-search">
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text">
                    <i class="fas fa-search"></i>
                </span>
            </div>

            <input
                type="text"
                id="buscadorReservados"
                class="form-control"
                placeholder="Buscar por coordinación, año o número de folio..."
                autocomplete="off"
            >
        </div>
    </div>

    <div id="contenedorReservas">

        {{-- Estado inicial: no mostrar coordinaciones hasta buscar --}}
        <div id="estadoInicialBusqueda" class="ghost-state">
            <div id="ghost">
                <div id="red">
                    <div id="pupil"></div>
                    <div id="pupil1"></div>
                    <div id="eye"></div>
                    <div id="eye1"></div>
                    <div id="top0"></div>
                    <div id="top1"></div>
                    <div id="top2"></div>
                    <div id="top3"></div>
                    <div id="top4"></div>
                    <div id="st0"></div>
                    <div id="st1"></div>
                    <div id="st2"></div>
                    <div id="st3"></div>
                    <div id="st4"></div>
                    <div id="st5"></div>
                    <div id="an1"></div>
                    <div id="an2"></div>
                    <div id="an3"></div>
                    <div id="an4"></div>
                    <div id="an5"></div>
                    <div id="an6"></div>
                    <div id="an7"></div>
                    <div id="an8"></div>
                    <div id="an9"></div>
                    <div id="an10"></div>
                    <div id="an11"></div>
                    <div id="an12"></div>
                    <div id="an13"></div>
                    <div id="an14"></div>
                    <div id="an15"></div>
                    <div id="an16"></div>
                    <div id="an17"></div>
                    <div id="an18"></div>
                </div>
                <div id="shadow"></div>
            </div>

            <p>
                <strong>¿Qué folio estamos buscando?</strong><br>
                Escribe una coordinación para consultar los folios reservados que aún no han sido utilizados.
            </p>
        </div>

        @forelse($reservasPorCoordinacion as $scopeKey => $scopeFolios)

            @php
                $primerFolio = $scopeFolios->first();
                $coordinacion = $primerFolio->coordinacion;

                $grupos = $scopeFolios->groupBy(
                    fn ($folio) => $folio->grupo_uuid
                        ? 'grupo-' . $folio->grupo_uuid
                        : 'individual-' . $folio->id
                );
            @endphp

            <section
                class="reserva-scope"
                data-scope="{{ $scopeKey }}"
            >
                <div class="reserva-scope-header">

                    <div class="reserva-scope-heading">
                        <h5 class="reserva-scope-title">
                            {{ $coordinacion?->nombre ?? 'Coordinación' }}

                            @if($coordinacion?->clave)
                                <span class="text-muted font-weight-normal">
                                    · {{ $coordinacion->clave }}
                                </span>
                            @endif

                            <span class="scope-count">
                                (<span class="scope-total">{{ $scopeFolios->count() }}</span>
                                disponibles)
                            </span>
                        </h5>

                        <div class="reserva-scope-subtitle">
                            Ejercicio {{ $primerFolio->anio }}
                        </div>
                    </div>

                    <div class="scope-actions">
                        <button
                            type="button"
                            class="btn-scope-select"
                            data-scope="{{ $scopeKey }}"
                        >
                            <i class="far fa-check-square"></i>
                            <span>Seleccionar todos</span>
                        </button>
                    </div>

                </div>

                <div class="reserva-groups">

                    @foreach($grupos as $grupoKey => $grupoFolios)

                        @php
                            $esGrupo = str_starts_with($grupoKey, 'grupo-');
                            $grupoId = $grupoKey;
                        @endphp

                        <div class="reserva-group" data-group="{{ $grupoId }}">

                            <div class="reserva-group-heading">
                                @if($esGrupo)
                                    <i class="fas fa-layer-group"></i>
                                    Reserva agrupada
                                @else
                                    <i class="far fa-bookmark"></i>
                                    Reserva individual
                                @endif
                            </div>

                            <div class="folios-grid">

                                @foreach($grupoFolios as $folio)

                                    @php
                                        $textoBusqueda = implode(' ', [
                                            $coordinacion?->nombre ?? '',
                                            $coordinacion?->clave ?? '',
                                            $folio->anio,
                                            $folio->numero,
                                            $folio->numero_oficio ?? '',
                                            $folio->usuario?->name ?? '',
                                        ]);
                                    @endphp

                                    <div
                                        class="folio-item"
                                        data-search="{{ mb_strtolower($textoBusqueda) }}"
                                    >
                                        <input
                                            type="checkbox"
                                            class="folio-checkbox"
                                            id="folio-{{ $folio->id }}"
                                            value="{{ $folio->id }}"
                                            data-number="{{ $folio->numero }}"
                                            data-scope="{{ $scopeKey }}"
                                            data-group="{{ $grupoId }}"
                                        >

                                        <label
                                            class="folio-chip"
                                            for="folio-{{ $folio->id }}"
                                            title="Seleccionar folio {{ $folio->numero }}"
                                        >
                                            {{ str_pad($folio->numero, 4, '0', STR_PAD_LEFT) }}
                                        </label>
                                    </div>

                                @endforeach

                            </div>
                        </div>

                    @endforeach

                </div>
            </section>

        @empty
            <div class="reservados-empty" id="sinReservas">
                <i class="fas fa-inbox"></i>
                <h5>No hay folios reservados</h5>
                <p>Cuando existan nuevas reservas aparecerán aquí.</p>
            </div>
        @endforelse

        <div class="reservados-empty d-none" id="sinResultados">
            <i class="fas fa-search"></i>
            <h5>No encontramos resultados</h5>
            <p>Prueba con otro término de búsqueda.</p>
        </div>

    </div>

    <div class="selection-bar" id="barraSeleccion">

        <div class="selection-info">
            <strong>
                <span id="cantidadSeleccionada">0</span> folios seleccionados
            </strong>
            <small id="detalleSeleccion">
                Selección lista para revisar.
            </small>
        </div>

        <div class="selection-actions">
            <button
                type="button"
                class="btn-limpiar-seleccion"
                id="limpiarSeleccion"
            >
                Limpiar selección
            </button>

            <button type="button" class="btn-liberar" id="btnLiberar">
                <i class="fas fa-trash-alt"></i>
                Liberar seleccionados
            </button>
        </div>

    </div>

</div>
@endsection

@section('scripts')
<script>
$(function () {
    const urlPrevisualizar = @json(route('admin.reservados.previsualizar'));
    const urlLiberar = @json(route('admin.reservados.liberar'));
    const csrf = @json(csrf_token());

    const $buscador = $('#buscadorReservados');
    const $barra = $('#barraSeleccion');
    const $cantidad = $('#cantidadSeleccionada');
    const $detalle = $('#detalleSeleccion');
    const $btnLiberar = $('#btnLiberar');

    let ultimoCheckbox = null;
    let procesando = false;

    function foliosSeleccionados() {
        return $('.folio-checkbox:checked');
    }

    function scopesSeleccionados() {
        return [...new Set(
            foliosSeleccionados().map(function () {
                return String($(this).data('scope'));
            }).get()
        )];
    }

    function mostrarAvisoSeleccion() {
        Swal.fire({
            toast:true,
            position:'top-end',
            icon:'info',
            title:'Selecciona folios de una misma coordinación y ejercicio.',
            showConfirmButton:false,
            timer:2800
        });
    }

    function actualizarInterfaz() {
        const $seleccionados = foliosSeleccionados();
        const cantidad = $seleccionados.length;
        const scopes = scopesSeleccionados();

        $cantidad.text(cantidad);
        $barra.toggleClass('visible', cantidad > 0);

        if (cantidad > 0) {
            $detalle.text('Una coordinación y un ejercicio.');
        }

        $btnLiberar.prop(
            'disabled',
            procesando || scopes.length !== 1
        );

        $('.reserva-scope').each(function () {
            const $scope = $(this);
            const $visibles = $scope.find('.folio-checkbox').filter(function () {
                return !$(this).closest('.folio-item').hasClass('is-hidden');
            });

            const seleccionadosVisibles = $visibles.filter(':checked').length;
            const todosSeleccionados =
                $visibles.length > 0 &&
                seleccionadosVisibles === $visibles.length;

            const $boton = $scope.find('.btn-scope-select');

            $boton.find('span').text(
                todosSeleccionados
                    ? 'Deseleccionar visibles'
                    : 'Seleccionar todos'
            );

            $boton.find('i')
                .toggleClass('fa-check-square', !todosSeleccionados)
                .toggleClass('fa-square', todosSeleccionados);
        });
    }

    function filtrarReservas() {
        const termino = $buscador.val().trim().toLowerCase();

        if (!termino) {
            $('.reserva-scope').hide();
            $('#estadoInicialBusqueda').show();
            $('#sinResultados').addClass('d-none');
            return;
        }

        $('#estadoInicialBusqueda').hide();

        let resultados = 0;

        $('.folio-item').each(function () {
            const texto = ($(this).attr('data-search') || '').toLowerCase();
            const coincide = texto.includes(termino);

            $(this).toggleClass('is-hidden', !coincide);

            if (coincide) resultados++;
        });

        $('.reserva-group').each(function () {
            const visibles = $(this).find('.folio-item:not(.is-hidden)').length;
            $(this).toggleClass('is-empty', visibles === 0);
        });

        $('.reserva-scope').each(function () {
            const visibles = $(this).find('.folio-item:not(.is-hidden)').length;
            $(this).toggle(visibles > 0);
        });

        $('#sinResultados').toggleClass('d-none', resultados > 0);

        actualizarInterfaz();
    }

    function escaparHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    function mostrarError(xhr) {
        const mensaje =
            xhr.responseJSON?.errors?.folios?.[0] ||
            xhr.responseJSON?.message ||
            'No fue posible completar la operación.';

        Swal.fire({
            icon:'error',
            title:'No se pudo continuar',
            text:mensaje,
            confirmButtonColor:'#4e73df'
        });
    }

    // Búsqueda instantánea.
    $buscador.on('input', filtrarReservas);

    // Selección individual y Shift + clic.
    // Se controla desde el label para que el rango sea consistente.
    $(document).on('click', '.folio-chip', function (event) {
        event.preventDefault();

        const actual = document.getElementById(this.htmlFor);

        if (!actual || procesando) return;

        const scopeActual = String($(actual).data('scope'));
        const nuevoEstado = !actual.checked;

        if (nuevoEstado) {
            const otrosScopes = scopesSeleccionados()
                .filter(scope => scope !== scopeActual);

            if (otrosScopes.length > 0) {
                mostrarAvisoSeleccion();
                return;
            }
        }

        actual.checked = nuevoEstado;

        if (event.shiftKey && ultimoCheckbox && ultimoCheckbox !== actual) {
            const visibles = $('.folio-checkbox').filter(function () {
                return !$(this).closest('.folio-item').hasClass('is-hidden');
            }).toArray();

            const inicio = visibles.indexOf(ultimoCheckbox);
            const fin = visibles.indexOf(actual);

            if (inicio !== -1 && fin !== -1) {
                const desde = Math.min(inicio, fin);
                const hasta = Math.max(inicio, fin);

                for (let i = desde; i <= hasta; i++) {
                    const checkbox = visibles[i];

                    if (String($(checkbox).data('scope')) === scopeActual) {
                        checkbox.checked = nuevoEstado;
                    }
                }
            }
        }

        ultimoCheckbox = actual;
        actualizarInterfaz();
    });

    // Seleccionar todos los folios visibles de una coordinación y ejercicio.
    $(document).on('click', '.btn-scope-select', function () {
        const scope = String($(this).data('scope'));

        const $visibles = $('.folio-checkbox').filter(function () {
            return String($(this).data('scope')) === scope &&
                !$(this).closest('.folio-item').hasClass('is-hidden');
        });

        if (!$visibles.length) return;

        const otrosScopes = scopesSeleccionados()
            .filter(scopeExistente => scopeExistente !== scope);

        if (otrosScopes.length > 0) {
            mostrarAvisoSeleccion();
            return;
        }

        const todosSeleccionados =
            $visibles.filter(':checked').length === $visibles.length;

        $visibles.prop('checked', !todosSeleccionados);

        ultimoCheckbox = null;
        actualizarInterfaz();
    });

    // Limpiar selección.
    $('#limpiarSeleccion').on('click', function () {
        $('.folio-checkbox').prop('checked', false);
        ultimoCheckbox = null;
        actualizarInterfaz();
    });

    function mostrarConfirmacion(datos) {
        return Swal.fire({
            icon:'warning',
            title:'¿Liberar estos folios?',
            html:`
                <div style="text-align:left;padding:5px 8px;">
                    <div style="margin-bottom:13px;">
                        <small style="color:#858796;">FOLIOS SELECCIONADOS</small>
                        <div style="font-size:21px;font-weight:700;">
                            ${datos.cantidad}
                        </div>
                    </div>

                    <div style="margin-bottom:13px;">
                        <small style="color:#858796;">COORDINACIÓN</small>
                        <div style="font-weight:600;">
                            ${escaparHtml(datos.coordinacion)}
                        </div>
                    </div>

                    <div style="margin-bottom:13px;">
                        <small style="color:#858796;">ÚLTIMO CONSECUTIVO RESULTANTE</small>
                        <div style="font-weight:600;">
                            ${datos.ultimo_numero}
                        </div>
                    </div>

                    <div style="background:#f4f6ff;border-radius:7px;padding:12px;">
                        <small style="color:#858796;">SIGUIENTE FOLIO DISPONIBLE</small>
                        <div style="font-size:20px;font-weight:700;color:#4e73df;">
                            ${datos.siguiente_numero}
                        </div>
                    </div>
                </div>

                <p style="font-size:12px;color:#858796;margin:14px 0 0;">
                    Esta acción es irreversible.
                </p>
            `,
            showCancelButton:true,
            confirmButtonText:'Sí, liberar folios',
            cancelButtonText:'Conservar reservas',
            confirmButtonColor:'#c0394b',
            cancelButtonColor:'#858796',
            reverseButtons:true,
            focusCancel:true
        });
    }

    function ejecutarLiberacion(ids) {
        procesando = true;
        actualizarInterfaz();

        Swal.fire({
            title:'Liberando folios...',
            text:'Estamos actualizando los consecutivos.',
            allowOutsideClick:false,
            allowEscapeKey:false,
            didOpen:() => Swal.showLoading()
        });

        $.ajax({
            url:urlLiberar,
            method:'POST',
            headers:{
                'X-CSRF-TOKEN':csrf
            },
            data:{
                folios:ids
            }
        })
        .done(function (respuesta) {
            const idsLiberados = ids.map(Number);

            $('.folio-checkbox').each(function () {
                if (idsLiberados.includes(Number(this.value))) {
                    $(this).closest('.folio-item').addClass('removing');
                }
            });

            setTimeout(function () {
                $('.folio-checkbox').each(function () {
                    if (idsLiberados.includes(Number(this.value))) {
                        $(this).closest('.folio-item').remove();
                    }
                });

                $('.reserva-group').each(function () {
                    if (!$(this).find('.folio-item').length) {
                        $(this).remove();
                    }
                });

                $('.reserva-scope').each(function () {
                    const $scope = $(this);
                    const restantes = $scope.find('.folio-checkbox').length;

                    $scope.find('.scope-total').text(restantes);

                    if (restantes === 0) {
                        $scope.remove();
                    }
                });

                $('#totalReservados').text($('.folio-checkbox').length);

                ultimoCheckbox = null;
                procesando = false;

                actualizarInterfaz();
                filtrarReservas();

                Swal.fire({
                    icon:'success',
                    title:'Folios liberados',
                    html:`
                        <p>Se liberaron correctamente
                            <strong>${respuesta.data.cantidad}</strong> folios.
                        </p>
                        <p class="mb-0">El siguiente folio disponible es
                            <strong>${respuesta.data.siguiente_numero}</strong>.
                        </p>
                    `,
                    confirmButtonColor:'#4e73df'
                });

                if (!$('.folio-checkbox').length) {
                    $('#contenedorReservas').html(`
                        <div class="reservados-empty">
                            <i class="fas fa-inbox"></i>
                            <h5>No hay folios reservados</h5>
                            <p>Cuando existan nuevas reservas aparecerán aquí.</p>
                        </div>
                    `);
                }
            },250);
        })
        .fail(function (xhr) {
            procesando = false;
            actualizarInterfaz();
            mostrarError(xhr);
        });
    }

    // Previsualización -> confirmación -> liberación.
    $btnLiberar.on('click', function () {
        if (procesando) return;

        const ids = foliosSeleccionados()
            .map(function () {
                return Number(this.value);
            })
            .get();

        if (!ids.length || scopesSeleccionados().length !== 1) {
            return;
        }

        procesando = true;
        actualizarInterfaz();

        Swal.fire({
            title:'Verificando selección...',
            text:'Comprobando que sea seguro liberar estos folios.',
            allowOutsideClick:false,
            allowEscapeKey:false,
            didOpen:() => Swal.showLoading()
        });

        $.ajax({
            url:urlPrevisualizar,
            method:'POST',
            headers:{
                'X-CSRF-TOKEN':csrf
            },
            data:{
                folios:ids
            }
        })
        .done(function (respuesta) {
            procesando = false;
            actualizarInterfaz();

            mostrarConfirmacion(respuesta.data).then(function (resultado) {
                if (resultado.isConfirmed) {
                    ejecutarLiberacion(ids);
                }
            });
        })
        .fail(function (xhr) {
            procesando = false;
            actualizarInterfaz();
            mostrarError(xhr);
        });
    });

    actualizarInterfaz();
    filtrarReservas();
});
</script>
@endsection

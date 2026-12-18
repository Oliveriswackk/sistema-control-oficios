<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    
    <title>Sistema de Control de Oficios</title>

    {{-- SB ADMIN --}}
    <link href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/sb-admin-2.css') }}" rel="stylesheet">

    {{-- DATATABLES --}}
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css" rel="stylesheet">

    {{-- DATEPICKER --}}
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"
    >

    {{-- FUENTE --}}
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">

    @yield('styles')
    <style>
        #contenedorArbolRelaciones {
            width: 100%;
        }

        .trayectoria-superficie {
            position: relative;
            width: 100%;
            min-height: 380px;
            padding: 42px 24px;
            overflow: hidden;
            border: 1px solid #e3e6f0;
            border-radius: 16px;
            background-color: #f8f9fc;
            background-image: radial-gradient(#d4d7de 1px, transparent 1px);
            background-size: 18px 18px;
        }

        .trayectoria-viewport {
            position: relative;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            padding: 10px 0;
        }

        .trayectoria-linea {
            position: absolute;
            top: 20px;
            bottom: 20px;
            left: 50%;
            width: 2px;
            transform: translateX(-50%);
            background: #d9dce3;
        }

        .trayectoria-item {
            position: relative;
            display: flex;
            width: 100%;
            min-height: 132px;
        }

        .trayectoria-item:nth-child(odd) {
            justify-content: flex-start;
            padding-right: calc(50% + 28px);
        }

        .trayectoria-item:nth-child(even) {
            justify-content: flex-end;
            padding-left: calc(50% + 28px);
        }

        .trayectoria-nodo {
            position: relative;
            display: flex;
            width: 100%;
            max-width: 360px;
            min-height: 92px;
            padding: 15px 17px;
            border: 1px solid rgba(222, 225, 232, .95);
            border-radius: 13px;
            background: rgba(255, 255, 255, .86);
            box-shadow: 0 3px 12px rgba(58, 59, 69, .045);
            text-align: left;
            cursor: pointer;
            transition:
                transform .18s ease,
                border-color .18s ease,
                box-shadow .18s ease,
                background-color .18s ease;
        }

        .trayectoria-item:nth-child(odd) .trayectoria-nodo:hover {
            transform: translateX(-4px);
        }

        .trayectoria-item:nth-child(even) .trayectoria-nodo:hover {
            transform: translateX(4px);
        }

        .trayectoria-nodo:hover {
            border-color: #cbd0da;
            background: rgba(255, 255, 255, .97);
            box-shadow: 0 7px 20px rgba(58, 59, 69, .09);
        }

        .trayectoria-punto {
            position: absolute;
            top: 50%;
            left: auto;
            right: -38px;
            z-index: 4;
            width: 18px;
            height: 18px;
            border: 4px solid #f8f9fc;
            border-radius: 50%;
            background: #adb2bc;
            box-shadow: 0 0 0 1px #d0d4dc;
            transform: translateY(-50%);
        }

        .trayectoria-item:nth-child(even) .trayectoria-punto {
            left: -38px;
            right: auto;
        }

        .trayectoria-info {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
        }

        .trayectoria-numero {
            color: #343a40;
            font-size: .9rem;
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .trayectoria-asunto {
            margin-top: 4px;
            color: #60646d;
            font-size: .84rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .trayectoria-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 11px;
            color: #858796;
            font-size: .7rem;
            line-height: 1.4;
        }

        .trayectoria-meta::before {
            content: "";
            width: 5px;
            height: 5px;
            flex: 0 0 auto;
            border-radius: 50%;
            background: #b7bbc4;
        }

        .trayectoria-actual {
            display: inline-flex;
            align-items: center;
            width: fit-content;
            margin-top: 9px;
            padding: 4px 9px;
            border-radius: 999px;
            background: rgba(78, 115, 223, .1);
            color: #4e73df;
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .01em;
        }

        .trayectoria-item.is-actual .trayectoria-nodo {
            border-color: rgba(78, 115, 223, .38);
            background: rgba(255, 255, 255, .96);
            box-shadow:
                0 5px 18px rgba(78, 115, 223, .09),
                0 0 0 1px rgba(78, 115, 223, .04);
        }

        .trayectoria-item.is-actual .trayectoria-punto {
            background: #4e73df;
            box-shadow:
                0 0 0 1px #4e73df,
                0 0 0 5px rgba(78, 115, 223, .12);
        }

        .trayectoria-item.is-actual .trayectoria-numero {
            color: #4e73df;
        }

        .trayectoria-item.is-raiz .trayectoria-punto {
            background: #858796;
        }

        .trayectoria-item.is-ultimo {
            min-height: 100px;
        }

        @media (max-width: 768px) {
            .trayectoria-superficie {
                padding: 32px 14px;
            }

            .trayectoria-viewport {
                max-width: 100%;
            }

            .trayectoria-item:nth-child(odd),
            .trayectoria-item:nth-child(even) {
                padding-left: 0;
                padding-right: 0;
                justify-content: center;
            }

            .trayectoria-item {
                min-height: 118px;
            }

            .trayectoria-nodo {
                max-width: calc(100% - 58px);
            }

            .trayectoria-punto,
            .trayectoria-item:nth-child(even) .trayectoria-punto {
                left: 50%;
                right: auto;
                transform: translate(-50%, -50%);
            }

            .trayectoria-item:nth-child(odd) .trayectoria-nodo:hover,
            .trayectoria-item:nth-child(even) .trayectoria-nodo:hover {
                transform: translateY(-2px);
            }
        }

        @media (max-width: 480px) {
            .trayectoria-superficie {
                padding: 24px 10px;
                border-radius: 12px;
                background-size: 16px 16px;
            }

            .trayectoria-item {
                min-height: 112px;
            }

            .trayectoria-nodo {
                max-width: calc(100% - 48px);
                min-height: 88px;
                padding: 12px 13px;
                border-radius: 11px;
            }

            .trayectoria-numero {
                font-size: .8rem;
            }

            .trayectoria-asunto {
                font-size: .76rem;
            }

            .trayectoria-meta {
                margin-top: 9px;
                font-size: .66rem;
            }

            .trayectoria-actual {
                font-size: .62rem;
            }
        }

        .oficio-dag {
            overflow: hidden;
            border: 1px solid #dadce0;
            border-radius: 8px;
            background: #f8f9fc;
        }

        .oficio-dag-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            border-bottom: 1px solid #dadce0;
            background: rgba(255, 255, 255, .9);
        }

        .oficio-dag-context,
        .oficio-dag-legend,
        .oficio-dag-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .oficio-dag-context {
            color: #60646d;
            font-size: .78rem;
        }

        .oficio-dag-context:empty {
            display: none;
        }

        .oficio-dag-legend {
            color: #747987;
            font-size: .7rem;
        }

        .oficio-dag-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .oficio-dag-legend-line {
            width: 19px;
            border-top: 2px solid #dadce0;
        }

        .oficio-dag-legend-line.is-reference {
            border-top-color: #9aa0a6;
            border-top-style: dashed;
        }

        .oficio-dag-controls .btn {
            min-width: 31px;
            padding: 4px 7px;
            line-height: 1.2;
        }

        .oficio-dag-stage {
            position: relative;
            height: min(68vh, 640px);
            min-height: 400px;
            overflow: hidden;
            cursor: grab;
            touch-action: none;
            background-color: #f8f9fc;
            background-image: radial-gradient(#d9dee8 .9px, transparent .9px);
            background-size: 20px 20px;
        }

        .oficio-dag-stage.is-panning {
            cursor: grabbing;
        }

        .oficio-dag-world {
            position: absolute;
            top: 0;
            left: 0;
            transform-origin: 0 0;
            will-change: transform;
        }

        .oficio-dag-edges,
        .oficio-dag-nodes {
            position: absolute;
            inset: 0;
        }

        .oficio-dag-edges {
            overflow: visible;
        }

        .oficio-dag-edge {
            fill: none;
            stroke: #dadce0;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
            vector-effect: non-scaling-stroke;
            transition: opacity .18s ease, stroke .18s ease,
                stroke-width .18s ease;
        }

        .oficio-dag-edge.is-reference {
            stroke: #9aa0a6;
            stroke-dasharray: 5 5;
            stroke-width: 1.45;
        }

        .oficio-dag-edge-anchor {
            fill: #fff;
            stroke: #aeb5c0;
            stroke-width: 1.4;
            vector-effect: non-scaling-stroke;
            transition: fill .18s ease, opacity .18s ease,
                stroke .18s ease, stroke-width .18s ease;
        }

        .oficio-dag-edge-anchor.is-reference {
            fill: #f8f9fc;
            stroke: #9aa0a6;
        }

        .oficio-dag-edge.is-dimmed {
            opacity: .13;
        }

        .oficio-dag-edge.is-highlighted {
            stroke: #1a73e8;
            opacity: 1;
            stroke-width: 2.35;
        }

        .oficio-dag-edge-anchor.is-dimmed {
            opacity: .13;
        }

        .oficio-dag-edge-anchor.is-highlighted {
            fill: #e8f0fe;
            stroke: #1a73e8;
            stroke-width: 2;
        }

        .oficio-dag-node {
            position: absolute;
            display: flex;
            flex-direction: column;
            width: 260px;
            height: 136px;
            padding: 14px 16px;
            overflow: hidden;
            border: 1px solid #dadce0;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(60, 64, 67, .08),
                0 2px 5px rgba(60, 64, 67, .05);
            font: inherit;
            text-align: left;
            transition: opacity .16s ease, box-shadow .16s ease,
                border-color .16s ease, transform .16s ease;
            cursor: pointer;
        }

        .oficio-dag-node:hover {
            z-index: 2;
            transform: translateY(-2px);
            box-shadow: 0 5px 14px rgba(60, 64, 67, .14),
                0 1px 3px rgba(60, 64, 67, .08);
        }

        .oficio-dag-node.is-highlighted {
            z-index: 2;
            border-color: #a8c7fa;
            box-shadow: 0 2px 8px rgba(26, 115, 232, .13);
        }

        .oficio-dag-node.is-dimmed {
            opacity: .24;
        }

        .oficio-dag-node.is-current {
            border-color: #dadce0;
            box-shadow: 0 1px 2px rgba(60, 64, 67, .08),
                0 2px 5px rgba(60, 64, 67, .05);
        }

        .oficio-dag-node.is-current::before {
            position: absolute;
            top: 10px;
            bottom: 10px;
            left: 0;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: #1a73e8;
            content: "";
        }

        .oficio-dag-node.is-current.is-highlighted {
            border-color: #a8c7fa;
            box-shadow: 0 2px 8px rgba(26, 115, 232, .13);
        }

        .oficio-dag-node.is-selected:not(.is-current) {
            border-color: #a8c7fa;
            box-shadow: 0 2px 6px rgba(26, 115, 232, .1);
        }

        .oficio-dag-node:focus {
            outline: 2px solid #1a73e8;
            outline-offset: 2px;
        }

        .oficio-dag-node-top,
        .oficio-dag-status {
            display: flex;
            align-items: center;
        }

        .oficio-dag-node-top {
            justify-content: space-between;
            min-height: 22px;
            gap: 6px;
        }

        .oficio-dag-number {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            color: #202124;
            font-size: .76rem;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .oficio-dag-response-order {
            margin-right: 6px;
            color: #5f6368;
            font-size: .68rem;
            font-weight: 600;
        }

        .oficio-dag-status {
            flex: 0 0 auto;
            gap: 5px;
            max-width: 112px;
            padding: 4px 8px;
            overflow: hidden;
            border: 1px solid #e8eaed;
            border-radius: 999px;
            background: #f1f3f4;
            color: #5f6368;
            font-size: .62rem;
            line-height: 1.2;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .oficio-dag-status.is-cerrado {
            border-color: #ceead6;
            background: #e6f4ea;
            color: #137333;
        }

        .oficio-dag-status.is-en_seguimiento {
            border-color: #d2e3fc;
            background: #e8f0fe;
            color: #1967d2;
        }

        .oficio-dag-status.is-turnado,
        .oficio-dag-status.is-vencido {
            border-color: #fce8b2;
            background: #fef7e0;
            color: #b06000;
        }

        .oficio-dag-status.is-registrado,
        .oficio-dag-status.is-cancelado,
        .oficio-dag-status.is-neutral {
            background: #f1f3f4;
            color: #5f6368;
        }

        .oficio-dag-subject {
            display: -webkit-box;
            min-height: 34px;
            margin-top: 9px;
            overflow: hidden;
            color: #3c4043;
            font-size: .78rem;
            line-height: 1.4;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }

        .oficio-dag-meta {
            margin-top: auto;
            color: #5f6368;
            font-size: .64rem;
            line-height: 1.45;
        }

        .oficio-dag-current {
            align-self: flex-start;
            margin-top: 6px;
            padding: 2px 7px;
            border-radius: 999px;
            background: #e8f0fe;
            color: #1a73e8;
            font-size: .6rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .oficio-dag-inspector {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 3px;
            min-height: 42px;
            padding: 7px 12px;
            overflow: hidden;
            border-top: 1px solid #dadce0;
            background: #fff;
            color: #5f6368;
            font-size: .72rem;
        }

        .oficio-dag-inspector-primary {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            min-width: 0;
            min-height: 20px;
            overflow: hidden;
            white-space: nowrap;
        }

        .oficio-dag-inspector-number {
            flex: 0 1 190px;
            min-width: 0;
            overflow: hidden;
            color: #202124;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .oficio-dag-inspector-status {
            max-width: 150px;
            padding: 3px 7px;
            font-size: .64rem;
        }

        .oficio-dag-inspector-subject {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            color: #5f6368;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .oficio-dag-inspector-context {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
            overflow-x: auto;
            scrollbar-width: thin;
            white-space: nowrap;
        }

        .oficio-dag-context-chip {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 5px;
            min-height: 18px;
            padding: 2px 7px;
            border-radius: 999px;
            background: #f1f3f4;
            color: #5f6368;
            font-size: .64rem;
            line-height: 1.2;
        }

        .oficio-dag-context-chip i {
            color: #5f6368;
            font-size: .62rem;
        }

        @media (max-width: 768px) {
            .oficio-dag-inspector {
                padding-right: 9px;
                padding-left: 9px;
            }

            .oficio-dag-inspector-primary {
                gap: 6px;
            }

            .oficio-dag-inspector-number {
                flex-basis: 130px;
            }

            .oficio-dag-inspector-status {
                max-width: 125px;
            }
        }

        .oficio-dag-empty {
            padding: 28px;
            color: #747987;
            text-align: center;
        }

        @media (max-width: 768px) {
            .oficio-dag-toolbar {
                flex-wrap: wrap;
            }

            .oficio-dag-legend {
                order: 3;
                width: 100%;
            }

            .oficio-dag-stage {
                height: 58vh;
                min-height: 360px;
            }
        }
    </style>

</head>

<body id="page-top">

<div id="wrapper">

    {{-- SIDEBAR --}}
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

        {{-- MARCA --}}
        <a
            class="sidebar-brand d-flex align-items-center justify-content-center"
            href="{{ route('dashboard') }}"
        >
            <div class="sidebar-brand-icon">
                <i class="fas fa-envelope"></i>
            </div>

            <div class="sidebar-brand-text mx-2">
                Oficios
            </div>
        </a>

        <hr class="sidebar-divider my-0">

        {{-- BANDEJA DE TRABAJO --}}
        <li class="nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('home') }}">
                <i class="fas fa-fw fa-home"></i>
                <span>Bandeja de Trabajo</span>
            </a>
        </li>

        <hr class="sidebar-divider">

        {{-- OPERACIÓN --}}
        <div class="sidebar-heading">
            Operación
        </div>

        <li class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('dashboard') }}">
                <i class="fas fa-inbox"></i>
                <span>Oficios</span>
            </a>
        </li>

        {{-- ADMINISTRACIÓN --}}
        @if(auth()->check() && (
            auth()->user()->hasRole('admin') ||
            auth()->user()->can('puede_registrar_oficios')
        ))
            <hr class="sidebar-divider">

            <div class="sidebar-heading">
                Gestión
            </div>

            <li class="nav-item {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                <a
                    class="nav-link"
                    href="{{ route('admin.reservados.index') }}"
                    title="Folios reservados"
                >
                    <i class="fas fa-fw fa-tools"></i>
                    <span>Folios reservados</span>
                </a>
            </li>
        @endif

        <hr class="sidebar-divider d-none d-md-block">

        {{-- CONTRAER SIDEBAR --}}
        <div class="text-center d-none d-md-inline">
            <button
                class="rounded-circle border-0"
                id="sidebarToggle"
            ></button>
        </div>

    </ul>

    {{-- CONTENT WRAPPER --}}
    <div id="content-wrapper" class="d-flex flex-column">

        <div id="content">

            {{-- TOPBAR --}}
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                <button
                    id="sidebarToggleTop"
                    class="btn btn-link d-md-none rounded-circle mr-3"
                >
                    <i class="fa fa-bars"></i>
                </button>

                <ul class="navbar-nav ml-auto">

                    @auth

                        <li class="nav-item dropdown no-arrow">

                            <a class="nav-link dropdown-toggle d-flex align-items-center"
                            href="#"
                            id="userDropdown"
                            role="button"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">

                                <!-- Avatar / Icono -->
                                <i class="fas fa-user-circle fa-lg text-gray-600"></i>

                                <!-- Info usuario -->
                                <div class="ml-2 d-flex flex-column text-left">

                                    <span class="text-gray-800 font-weight-bold small">
                                        {{ Auth::user()->name }}
                                    </span>

                                    <span class="text-gray-500" style="font-size: 11px; line-height: 1;">
                                        {{ Auth::user()->rolPrincipal?->nombre ?? 'Usuario' }}
                                    </span>

                                </div>

                            </a>

                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">

                                <form
                                    method="POST"
                                    action="{{ route('logout') }}"
                                >

                                    @csrf

                                    <button
                                        type="submit"
                                        class="dropdown-item"
                                    >
                                        <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>

                                        Cerrar sesión
                                    </button>

                                </form>

                            </div>

                        </li>

                    @endauth

                </ul>

            </nav>

            {{-- MAIN CONTENT --}}
            <div class="container-fluid">

                @yield('content')

            </div>

        </div>

        {{-- FOOTER --}}
        <footer class="sticky-footer bg-white">

            <div class="container my-auto">

                <div class="copyright text-center my-auto">

                    <span>
                        Sistema de Control de Oficios &copy; {{ date('Y') }} - Desarrollado por SESEA <span class="badge badge-secondary ml-1">v1.1.0</span>
                    </span>

                </div>

            </div>

        </footer>

    </div>

</div>


{{-- =========================================================
|  LIBRERÍAS BASE (CORE UI)
========================================================= --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>


{{-- SB ADMIN --}}
<script src="{{ asset('vendor/jquery-easing/jquery.easing.min.js') }}"></script>
<script src="{{ asset('js/sb-admin-2.min.js') }}"></script>

{{-- DEFINICIÓN DE URL BASE DE LARAVEL PARA JS --}}
<script>
    window.LaravelBaseUrl = "{{ url('/') }}";
</script>

{{-- JS DE OFICIOS --}}
<script src="{{ asset('js/oficios.js') }}?v=1.0.2"></script>
<script src="{{ asset('js/oficio-dag.js') }}?v=1.0.0"></script>
<script src="{{ asset('js/sugerencias.js') }}?v=1.0.0"></script>

{{-- =========================================================
|  PLUGINS EXTERNOS
========================================================= --}}
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    window.USER_CAN_EDIT = @json(
        auth()->user()->hasRole('admin') ||
        auth()->user()->hasPermission('puede_registrar_oficios')
    );
</script>

<script>
    window.USER_CAN_CANCEL = @json(
        auth()->user()->hasPermission('puede_registrar_oficios')
    );
</script>

{{-- =========================================================
|  SISTEMA DE ALERTAS (GLOBAL)
========================================================= --}}
<script>
    window.Alerts = {

        success(message) {
            return Swal.fire({
                icon: 'success',
                title: 'Éxito',
                text: message,
                confirmButtonText: 'Aceptar'
            });
        },

        error(message) {
            return Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                confirmButtonText: 'Aceptar'
            });
        },

        warning(message) {
            return Swal.fire({
                icon: 'warning',
                title: 'Atención',
                text: message,
                confirmButtonText: 'Aceptar'
            });
        },

        confirm(message) {
            return Swal.fire({
                icon: 'warning',
                title: 'Confirmación',
                text: message,
                showCancelButton: true,
                confirmButtonText: 'Sí',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            });
        }
    };
</script>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
{{-- =========================================================
|  FLASH MESSAGES (SESSION)
========================================================= --}}
@yield('scripts')

@if(session('success'))
<script>
    Alerts.success(@json(session('success')));
</script>
@endif

@if(session('error'))
<script>
    Alerts.error(@json(session('error')));
</script>
@endif

@if(session('warning'))
<script>
    Alerts.warning(@json(session('warning')));
</script>
@endif


{{-- =========================================================
|  CONFIRMACIONES GLOBALES (FORMULARIOS)
========================================================= --}}
<script>
    document.addEventListener('DOMContentLoaded', () => {

        // Atender turnado
        document.querySelectorAll('.form-atender-turnado')
            .forEach(form => {

                form.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    const result = await Alerts.confirm(
                        '¿Desea marcar este turnado como atendido?'
                    );

                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

            });

        // Cerrar oficio
        document.querySelectorAll('.form-cerrar-oficio')
            .forEach(form => {

                form.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    const result = await Alerts.confirm(
                        '¿Desea cerrar este oficio?'
                    );

                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

            });

    });
</script>


{{-- =========================================================
|  MODULO OFICIOS (MODAL GLOBAL SYSTEM)
========================================================= --}}
<script>

    
// =========================================================
// TAGS
// =========================================================
// Mostrar input
$(document).on('click', '#btn-mostrar-tag', function () {

    $('#contenedor-nuevo-tag').show();

    $('#input-tag').focus();

});


// Crear tag al presionar ENTER
$(document).on('keypress', '#input-tag', function (e) {

    if (e.which !== 13) {
        return;
    }

    e.preventDefault();

    const input = $(this);
    const oficioId = input.data('oficio-id');

    const nombres = input.val()
        .split(',')
        .map(function (nombre) {
            return nombre.trim();
        })
        .filter(function (nombre) {
            return nombre !== '';
        });

    if (!nombres.length) {
        return;
    }

    nombres.forEach(function (nombre) {

        $.post(
            `{{ url('oficios') }}/${oficioId}/tags`,
            {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nombre: nombre
            }
        )
        .done(function (response) {

            $('#btn-mostrar-tag').before(`
                <span
                    class="badge badge-info mr-1 tag-item"
                    data-tag-id="${response.tag.id}">

                    ${response.tag.nombre}

                    <span
                        class="ml-1 text-white btn-eliminar-tag"
                        data-tag-id="${response.tag.id}"
                        data-oficio-id="${oficioId}"
                        style="cursor:pointer;">

                        ×

                    </span>

                </span>
            `);

        });

    });

    input.val('');

});


// Eliminar tag
$(document).on('click', '.btn-eliminar-tag', function () {

    const tagId = $(this).data('tag-id');
    const oficioId = $(this).data('oficio-id');

    $.ajax({

        url: `{{ url('oficios') }}/${oficioId}/tags/${tagId}`,
        method: 'DELETE',

        data: {
            _token: $('meta[name="csrf-token"]').attr('content')
        }

    }).done(function () {

        $(`.tag-item[data-tag-id="${tagId}"]`).remove();

    });

});

window.Oficios = {

    /*
    |--------------------------------------------------------------------------
    | ABRIR MODAL
    |--------------------------------------------------------------------------
    */
    open(id, editable = false) {

        window.OficioDag.destroy();
        ModalState.reset();

        // Guardamos desde el inicio el ID del oficio.
            ModalState.original = {
            id: id
        };

            $('#detalleOficioActualId').val(id);

        $('#btnCancelarOficio').hide();

        $('#detalleNumeroOficio').text('Cargando...');
        $('#detalleConsecutivo').text('');
        $('#detalleTipoOficio').html('');
        $('#detalleEstado').html('');
        $('#detalleTags').html('');
        $('#detalleDocumentos').html('');

        $('#detalleResponsable').html(`
            <div class="text-center text-muted py-3">
                <i class="fas fa-spinner fa-spin mr-1"></i>
                Cargando información...
            </div>
        `);

        $('#modalDetalleOficio').modal('show');

        return $.get(
            `${window.LaravelBaseUrl}/oficios/${id}/detalle-json`,
            function (oficio) {

            ModalState.original = oficio;

                window.OficioDag.setTrajectory(oficio.trayectoria);


                /*
                |--------------------------------------------------------------------------
                | CANCELAR
                |--------------------------------------------------------------------------
                */

                const puedeCancelar =
                    window.USER_CAN_CANCEL === true &&
                    oficio.estado?.clave !== 'cerrado' &&
                    oficio.estado?.clave !== 'cancelado';

                $('#btnCancelarOficio').toggle(puedeCancelar);

                const bloqueado =
                    oficio.estado?.clave === 'cerrado' ||
                    oficio.estado?.clave === 'cancelado';

                $('#modalDetalleOficio')
                    .find('input, textarea, select')
                    .prop('readonly', bloqueado)
                    .prop('disabled', bloqueado);

                $('#btnGuardarOficio')
                    .prop('disabled', bloqueado || !ModalState.changed)
                    .toggle(!bloqueado);


                /*
                |--------------------------------------------------------------------------
                | IDENTIDAD
                |--------------------------------------------------------------------------
                */

                $('#detalleNumeroOficio').text(
                    oficio.numero_oficio || 'Sin número'
                );

                $('#detalleConsecutivo').text(
                    oficio.consecutivo
                        ? `Consecutivo ${oficio.consecutivo}`
                        : ''
                );

                $('#detalleTipoOficio').html(
                    oficio.tipo_oficio_nombre
                        ? `
                            <span class="badge badge-secondary px-2 py-1">
                                ${oficio.tipo_oficio_nombre}
                            </span>
                        `
                        : ''
                );

                if (oficio.estado) {

                    $('#detalleEstado').html(`
                        <span
                            class="badge px-2 py-1"
                            style="
                                background-color: ${oficio.estado.color || '#6c757d'};
                                color: #fff;
                            ">
                            ${oficio.estado.nombre}
                        </span>
                    `);

                } else {

                    $('#detalleEstado').html('');

                }


                /*
                |--------------------------------------------------------------------------
                | CONTENIDO
                |--------------------------------------------------------------------------
                */

                $('#detalleAsunto').val(
                    oficio.asunto || ''
                );

                $('#detalleDescripcion').val(
                    oficio.descripcion || ''
                ).prop(
                    'readonly',
                    oficio.puede_ver_contenido === false
                );


                /*
                |--------------------------------------------------------------------------
                | REMITENTE
                |--------------------------------------------------------------------------
                */

                $('#detalleRemitenteNombre').val(
                    oficio.remitente_nombre || ''
                );

                $('#detalleRemitenteCargo').val(
                    oficio.remitente_cargo || ''
                );

                $('#detalleRemitenteDependencia').val(
                    oficio.remitente_dependencia || ''
                );


                /*
                |--------------------------------------------------------------------------
                | DESTINATARIO
                |--------------------------------------------------------------------------
                */

                $('#detalleDestinatarioNombre').val(
                    oficio.destinatario_nombre || ''
                );

                $('#detalleDestinatarioCargo').val(
                    oficio.destinatario_cargo || ''
                );

                $('#detalleDestinatarioDependencia').val(
                    oficio.destinatario_dependencia || ''
                );

                /*
                |--------------------------------------------------------------------------
                | ELABORADOR INTERNO
                |--------------------------------------------------------------------------
                */

                if (parseInt(oficio.tipo_oficio_id, 10) === 1) {

                    $('#detalleElaborador').show();

                    $('#detalleElaboradorNombre').val(
                        oficio.quien_elabora_nombre || ''
                    );

                    $('#detalleElaboradorCargo').val(
                        oficio.quien_elabora_cargo || ''
                    );

                } else {

                    $('#detalleElaborador').hide();

                    $('#detalleElaboradorNombre').val('');
                    $('#detalleElaboradorCargo').val('');

                }

                /*
                |--------------------------------------------------------------------------
                | ATENCIÓN
                |--------------------------------------------------------------------------
                */

                $('#detalleFechaOficio').val(
                    oficio.fecha_oficio || ''
                );

                $('#detalleFechaRecepcion').val(
                    oficio.fecha_recepcion || ''
                );

                $('#detalleFechaLimite').val(
                    oficio.fecha_limite || ''
                );


                $(
                    `input[name="requiere_respuesta"][value="${oficio.requiere_respuesta ? 1 : 0}"]`
                ).prop('checked', true);


                $(
                    `input[name="es_sensible"][value="${oficio.es_sensible ? 1 : 0}"]`
                ).prop('checked', true);


                /*
                |--------------------------------------------------------------------------
                | ENLACE DE TRANSPARENCIA
                |--------------------------------------------------------------------------
                */

                $('#detalleLinkDocumento').val(
                    oficio.link_documento || ''
                ).prop(
                    'disabled',
                    oficio.puede_ver_contenido === false
                );

                $('#detalleLinkDrive').val(
                    oficio.link_drive || ''
                ).prop(
                    'disabled',
                    oficio.puede_ver_contenido === false
                );

                const tieneOficioPadre =
                    Boolean(oficio.respuesta_a_oficio_id) &&
                    String(oficio.respuesta_a_oficio_id) !== String(oficio.id);

                const tipoRelacion =
                    tieneOficioPadre
                        ? 'relacionado'
                        : oficio.relacion_nueva_confirmada
                            ? 'nueva'
                            : null;

                $('#modalDetalleOficio input[name="detalle_tipo_relacion"]')
                    .prop('checked', false);

                if (tipoRelacion) {
                    $(
                        `#modalDetalleOficio input[name="detalle_tipo_relacion"][value="${tipoRelacion}"]`
                    ).prop('checked', true);
                }

                $('#detalleOficioRelacionado')
                    .val(
                        tieneOficioPadre
                            ? oficio.respuesta_a_oficio_numero || ''
                            : ''
                    )
                    .prop('required', tieneOficioPadre);

                $('#detalleRespuestaAOficioId').val(
                    tieneOficioPadre
                        ? oficio.respuesta_a_oficio_id
                        : ''
                );

                $('#detalleOficioActualId').val(oficio.id);

                $('#detalleBloqueOficioRelacionado').toggle(
                    tieneOficioPadre
                );


                /*
                |--------------------------------------------------------------------------
                | RESPONSABLE
                |--------------------------------------------------------------------------
                |
                | Este bloque se conserva tal como está planteado.
                |
                */

                if (oficio.responsable) {

                    $('#detalleResponsable').html(`
                        <div class="card border-left-primary shadow-sm mb-3">
                            <div class="card-body py-3">

                                <div class="d-flex align-items-center">

                                    <div class="mr-3">

                                        <div
                                            class="rounded-circle border bg-light d-flex align-items-center justify-content-center"
                                            style="width:60px;height:60px;">

                                            <i class="fas fa-user text-secondary"></i>

                                        </div>

                                    </div>

                                    <div class="flex-grow-1">

                                        <div class="font-weight-bold text-dark">
                                            ${oficio.responsable.coordinacion}
                                        </div>

                                        <div class="text-muted">
                                            ${oficio.responsable.usuario}
                                        </div>

                                    </div>

                                    <div>

                                        <span class="badge badge-primary px-3 py-2">
                                            ${oficio.estado.nombre}
                                        </span>

                                    </div>

                                </div>

                            </div>
                        </div>
                    `);

                } else {

                    $('#detalleResponsable').html('');

                }


                /*
                |--------------------------------------------------------------------------
                | TAGS
                |--------------------------------------------------------------------------
                */

                let tagsHtml = '';

                if (Array.isArray(oficio.tags)) {

                    oficio.tags.forEach(function (tag) {

                        tagsHtml += `
                            <span
                                class="badge badge-info mr-1 tag-item"
                                data-tag-id="${tag.id}">

                                ${tag.nombre}

                                <span
                                    class="ml-1 text-white btn-eliminar-tag"
                                    data-tag-id="${tag.id}"
                                    data-oficio-id="${oficio.id}"
                                    style="cursor:pointer;">

                                    ×

                                </span>

                            </span>
                        `;

                    });

                }

                if (oficio.puede_ver_contenido !== false) {
                    tagsHtml += `
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        id="btn-mostrar-tag">

                        +

                    </button>

                    <div
                        id="contenedor-nuevo-tag"
                        class="mt-2"
                        style="display:none;">

                        <input
                            type="text"
                            id="input-tag"
                            data-oficio-id="${oficio.id}"
                            class="form-control form-control-sm"
                            placeholder="Agregar tags separados por coma">

                    </div>
                `;
                }

                $('#detalleTags').html(tagsHtml);


                /*
                |--------------------------------------------------------------------------
                | DOCUMENTOS
                |--------------------------------------------------------------------------
                */

                let documentosHtml = '';

                if (oficio.puede_ver_contenido === false) {
                    documentosHtml = `
                        <div class="border rounded p-3 text-muted">
                            El contenido y los documentos de este oficio están restringidos.
                        </div>
                    `;
                } else if (Array.isArray(oficio.archivos)) {

                    oficio.archivos.forEach(function (archivo) {

                        const versionActual = archivo.versiones.find(
                            function (version) {
                                return version.es_actual;
                            }
                        );

                        if (!versionActual) {
                            return;
                        }

                        documentosHtml += `
                            <div class="border rounded p-2 mb-2">

                                <strong>
                                    ${archivo.nombre_original}
                                </strong>

                                <br>

                                <small class="text-muted">
                                    V${versionActual.version} · versión actual
                                </small>

                                <br>

                                <div class="mt-2">

                                    <a
                                        href="${versionActual.url}"
                                        target="_blank"
                                        class="btn btn-sm btn-outline-primary">

                                        <i class="fas fa-file-pdf mr-1"></i>
                                        Ver PDF

                                    </a>

                                    ${Oficios.canEdit() ? `
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary ml-1"
                                            onclick="
                                                document
                                                    .getElementById('reemplazo-pdf-${archivo.id}')
                                                    .classList
                                                    .toggle('d-none')
                                            ">

                                            <i class="fas fa-sync-alt mr-1"></i>
                                            Reemplazar PDF

                                        </button>
                                    ` : ''}

                                </div>

                                ${Oficios.canEdit() ? `
                                    <div
                                        id="reemplazo-pdf-${archivo.id}"
                                        class="d-none mt-3">

                                        <form
                                            method="POST"
                                            action="${window.LaravelBaseUrl}/oficios/${oficio.id}/archivos"
                                            enctype="multipart/form-data">

                                            <input
                                                type="hidden"
                                                name="_token"
                                                value="${$('meta[name="csrf-token"]').attr('content')}">

                                            <div class="form-group mb-2">

                                                <label class="mb-1">
                                                    Nuevo PDF
                                                </label>

                                                <input
                                                    type="file"
                                                    name="archivo"
                                                    accept="application/pdf"
                                                    class="form-control form-control-sm"
                                                    required>

                                            </div>

                                            <button
                                                type="submit"
                                                class="btn btn-primary btn-sm">

                                                <i class="fas fa-upload mr-1"></i>
                                                Guardar nueva versión

                                            </button>

                                        </form>

                                    </div>
                                ` : ''}

                            </div>
                        `;

                    });

                }

                if (!documentosHtml) {

                    documentosHtml = `
                        <div class="border rounded p-3">

                            <div class="text-muted small mb-3">
                                Este oficio no tiene documentos cargados.
                            </div>

                            ${Oficios.canEdit() ? `
                                <form
                                    method="POST"
                                    action="${window.LaravelBaseUrl}/oficios/${oficio.id}/archivos"
                                    enctype="multipart/form-data">

                                    <input
                                        type="hidden"
                                        name="_token"
                                        value="${$('meta[name="csrf-token"]').attr('content')}">

                                    <div class="form-group mb-2">

                                        <label class="mb-1">
                                            Subir PDF principal
                                        </label>

                                        <input
                                            type="file"
                                            name="archivo"
                                            accept="application/pdf"
                                            class="form-control form-control-sm"
                                            required>

                                    </div>

                                    <button
                                        type="submit"
                                        class="btn btn-primary btn-sm">

                                        <i class="fas fa-upload mr-1"></i>
                                        Subir PDF

                                    </button>

                                </form>
                            ` : ''}

                        </div>
                    `;

                }

                $('#detalleDocumentos').html(
                    documentosHtml
                );


                /*
                |--------------------------------------------------------------------------
                | ESTADO INICIAL DEL MODAL
                |--------------------------------------------------------------------------
                */

                ModalState.changed = false;

            }
        )
        .fail(function (xhr) {

            console.error(xhr.responseText);

            $('#detalleNumeroOficio').text(
                'No se pudo cargar el oficio'
            );

            $('#detalleResponsable').html(`
                <div class="text-center text-danger py-3">
                    No se pudo cargar la información del oficio.
                </div>
            `);

            Alerts.error(
                'No se pudo cargar la información del oficio.'
            );

        });

    },

    /*
    |--------------------------------------------------------------------------
    | PERMISOS
    |--------------------------------------------------------------------------
    */
    canEdit() {
        return window.USER_CAN_EDIT === true;
    },

    canCancel(oficio) {

        return oficio.puede_cancelar === true;

    },

    bindPdfUploadGuard() {

        $(document)
            .off('submit.oficios', '#detalleDocumentos form')
            .on(
                'submit.oficios',
                '#detalleDocumentos form',
                function (event) {

                    const tipoRelacion = $(
                        '#modalDetalleOficio input[name="detalle_tipo_relacion"]:checked'
                    ).val();

                    const respuestaId =
                        tipoRelacion === 'relacionado'
                            ? $('#detalleRespuestaAOficioId').val()
                            : '';

                    if (
                        !tipoRelacion ||
                        (tipoRelacion === 'relacionado' && !respuestaId)
                    ) {
                        event.preventDefault();
                        $('#detalle-info-tab').tab('show');

                        Alerts.error(
                            'Antes de subir el PDF, define la relación del oficio en Información. Esta confirmación es necesaria para evitar relaciones incorrectas y cierres automáticos indebidos.'
                        );

                        $('#detalleRelacionNueva').trigger('focus');
                        return;
                    }

                    const oficio = ModalState.original;
                    const relacionYaGuardada =
                        tipoRelacion === 'relacionado'
                            ? String(oficio?.respuesta_a_oficio_id || '') ===
                                String(respuestaId)
                            : oficio?.respuesta_a_oficio_id == null &&
                                oficio?.relacion_nueva_confirmada === true;

                    if (!relacionYaGuardada) {
                        event.preventDefault();
                        $('#detalle-info-tab').tab('show');

                        Alerts.error(
                            'Guarda primero la relación con el botón «Guardar cambios» y después vuelve a subir el PDF.'
                        );
                    }
                }
            );
    },


    /*
    |--------------------------------------------------------------------------
    | DETECTAR CAMBIOS
    |--------------------------------------------------------------------------
    */
    enableChangeDetection() {

        $(document)
            .off(
                'change.oficios',
                '#modalDetalleOficio input[name="detalle_tipo_relacion"]'
            )
            .on(
                'change.oficios',
                '#modalDetalleOficio input[name="detalle_tipo_relacion"]',
                function () {

                    const esRespuesta = this.value === 'relacionado';

                    $('#detalleBloqueOficioRelacionado').toggle(esRespuesta);
                    $('#detalleOficioRelacionado').prop('required', esRespuesta);

                    if (!esRespuesta) {
                        $('#detalleOficioRelacionado').val('');
                        $('#detalleRespuestaAOficioId').val('');
                        $('#detalleOficiosRelacionadosResultados')
                            .empty()
                            .hide();
                    }
                }
            );

                $(document)
            .off(
                'input.oficios change.oficios',
                '#modalDetalleOficio input, #modalDetalleOficio textarea, #modalDetalleOficio select'
            )
            .on(
                'input.oficios change.oficios',
                '#modalDetalleOficio input, #modalDetalleOficio textarea, #modalDetalleOficio select',
                function () {

                    // Las etiquetas se guardan independientemente del formulario.
                    if (this.id === 'input-tag') {
                        return;
                    }

                    if (!ModalState.original) {
                        return;
                    }

                    const changed = Oficios.hasEditableChanges();

                    ModalState.changed = changed;

                    $('#btnGuardarOficio').prop('disabled', !changed);
                }
            );
    },

    getEditableData() {

        const requiereRespuesta = $(
            '#modalDetalleOficio input[name="requiere_respuesta"]:checked'
        ).val();

        const esSensible = $(
            '#modalDetalleOficio input[name="es_sensible"]:checked'
        ).val();
        const tipoRelacion = $(
            '#modalDetalleOficio input[name="detalle_tipo_relacion"]:checked'
        ).val();

        return {
            asunto: $('#detalleAsunto').val() || '',
            descripcion: $('#detalleDescripcion').val() || '',
            fecha_oficio: $('#detalleFechaOficio').val() || '',
            fecha_recepcion: $('#detalleFechaRecepcion').val() || '',
            fecha_limite: $('#detalleFechaLimite').val() || '',

            requiere_respuesta:
                requiereRespuesta !== undefined
                    ? parseInt(requiereRespuesta, 10)
                    : 0,

            es_sensible:
                esSensible !== undefined
                    ? parseInt(esSensible, 10)
                    : 0,

            remitente_nombre:
                $('#detalleRemitenteNombre').val() || '',

            remitente_cargo:
                $('#detalleRemitenteCargo').val() || '',

            remitente_dependencia:
                $('#detalleRemitenteDependencia').val() || '',

            destinatario_nombre:
                $('#detalleDestinatarioNombre').val() || '',

            destinatario_cargo:
                $('#detalleDestinatarioCargo').val() || '',

            destinatario_dependencia:
                $('#detalleDestinatarioDependencia').val() || '',

            quien_elabora_nombre:
                $('#detalleElaboradorNombre').val() || '',

            quien_elabora_cargo:
                $('#detalleElaboradorCargo').val() || '',

            link_documento:
                $('#detalleLinkDocumento').val() || '',
                
            link_drive:
                $('#detalleLinkDrive').val() || '',

            tipo_relacion: tipoRelacion || '',

            respuesta_a_oficio_id:
                tipoRelacion === 'relacionado'
                    ? $('#detalleRespuestaAOficioId').val() || ''
                    : ''
        };
    },

    hasEditableChanges() {

        if (!ModalState.original) {
            return false;
        }

        const current = Oficios.getEditableData();
        const respuestaOriginal =
            ModalState.original.respuesta_a_oficio_id;
        const relacionOriginalValida =
            Boolean(respuestaOriginal) &&
            String(respuestaOriginal) !== String(ModalState.original.id);

        const original = {
            asunto: ModalState.original.asunto || '',
            descripcion: ModalState.original.descripcion || '',
            fecha_oficio: ModalState.original.fecha_oficio || '',
            fecha_recepcion: ModalState.original.fecha_recepcion || '',
            fecha_limite: ModalState.original.fecha_limite || '',

            requiere_respuesta:
                ModalState.original.requiere_respuesta ? 1 : 0,

            es_sensible:
                ModalState.original.es_sensible ? 1 : 0,

            remitente_nombre:
                ModalState.original.remitente_nombre || '',

            remitente_cargo:
                ModalState.original.remitente_cargo || '',

            remitente_dependencia:
                ModalState.original.remitente_dependencia || '',

            destinatario_nombre:
                ModalState.original.destinatario_nombre || '',

            destinatario_cargo:
                ModalState.original.destinatario_cargo || '',

            destinatario_dependencia:
                ModalState.original.destinatario_dependencia || '',

            quien_elabora_nombre:
                ModalState.original.quien_elabora_nombre || '',

            quien_elabora_cargo:
                ModalState.original.quien_elabora_cargo || '',

            link_documento:
                ModalState.original.link_documento || '',

            link_drive:
                ModalState.original.link_drive || '',

            tipo_relacion:
                relacionOriginalValida
                    ? 'relacionado'
                    : ModalState.original.relacion_nueva_confirmada
                        ? 'nueva'
                        : '',

            respuesta_a_oficio_id:
                relacionOriginalValida
                    ? String(respuestaOriginal)
                    : ''
        };

        return JSON.stringify(current) !== JSON.stringify(original);
    },

    /*
    |--------------------------------------------------------------------------
    | CERRAR
    |--------------------------------------------------------------------------
    */
    bindClose() {

        $(document)
            .off('click.oficios', '#btnCerrarDetalle')
            .on('click.oficios', '#btnCerrarDetalle', function () {

                $('#modalDetalleOficio').modal('hide');

            });

    },

    /*
    |--------------------------------------------------------------------------
    | CANCELAR
    |--------------------------------------------------------------------------
    */
    bindCancel() {

        $(document)
            .off('click.oficios', '#btnCancelarOficio')
            .on('click.oficios', '#btnCancelarOficio', function () {

                const oficioId = ModalState.original?.id;

                if (!oficioId) {

                    Alerts.error(
                        'No se pudo identificar el oficio.'
                    );

                    return;
                }

                Alerts.confirm(
                    '¿Está seguro de cancelar este oficio?'
                )
                .then(function (result) {

                    if (!result.isConfirmed) {
                        return;
                    }

                    OficiosApi.cancelar(oficioId)

                        .done(function () {

                            Alerts.success(
                                'Oficio cancelado correctamente'
                            )
                            .then(function () {

                                $('#modalDetalleOficio')
                                    .modal('hide');

                                location.reload();

                            });

                        })

                        .fail(function (xhr) {

                            console.error(xhr.responseText);

                            if (xhr.status === 403) {

                                Alerts.error(
                                    'No tiene permiso para cancelar este oficio.'
                                );

                                return;
                            }

                            Alerts.error(
                                xhr.responseJSON?.message ||
                                'No se pudo cancelar el oficio.'
                            );

                        });

                });

            });

    },

    /*
    |--------------------------------------------------------------------------
    | GUARDAR
    |--------------------------------------------------------------------------
    */
    bindSave() {

        $(document)
            .off('click.oficios', '#btnGuardarOficio')
            .on('click.oficios', '#btnGuardarOficio', function () {

                if (!ModalState.original) {
                    Alerts.error('No se pudo identificar el oficio.');
                    return;
                }

                if (!Oficios.hasEditableChanges()) {
                    ModalState.changed = false;
                    $('#btnGuardarOficio').prop('disabled', true);
                    return;
                }

                const $button = $(this);
                const oficioId = ModalState.original.id;
                const data = Oficios.getEditableData();

                if (
                    data.tipo_relacion === 'relacionado' &&
                    !data.respuesta_a_oficio_id
                ) {
                    Alerts.error(
                        'Selecciona un oficio antecedente de las sugerencias.'
                    );
                    return;
                }

                $button
                    .prop('disabled', true)
                    .html(`
                        <i class="fas fa-spinner fa-spin mr-1"></i>
                        Guardando...
                    `);

                OficiosApi.update(oficioId, data)
                    .done(function (response) {

                        $('#modalDetalleOficio')
                            .find('input, textarea, select')
                            .prop('disabled', true);

                        Oficios.open(oficioId)
                            .done(function () {
                                $button
                                    .prop('disabled', true)
                                    .html(`
                                        <i class="fas fa-save mr-1"></i>
                                        Guardar cambios
                                    `);

                                Alerts.success(
                                    response.message || 'Oficio actualizado correctamente'
                                );
                            });
                    })
                    .fail(function (xhr) {

                        console.error(xhr.responseText);

                        $button
                            .prop('disabled', false)
                            .html(`
                                <i class="fas fa-save mr-1"></i>
                                Guardar cambios
                            `);

                        if (xhr.status === 403) {
                            Alerts.error(
                                'No tiene permiso para modificar este oficio.'
                            );
                            return;
                        }

                        if (xhr.status === 422) {
                            Alerts.error(
                                xhr.responseJSON?.message ||
                                'Los datos proporcionados no son válidos.'
                            );
                            return;
                        }

                        Alerts.error(
                            'No se pudieron guardar los cambios.'
                        );
                    });
            });
    },

    restoreOriginalValues() {

        if (!ModalState.original) {
            return;
        }

        const oficio = ModalState.original;

        $('#detalleAsunto').val(oficio.asunto || '');
        $('#detalleDescripcion').val(oficio.descripcion || '');

        $('#detalleRemitenteNombre').val(
            oficio.remitente_nombre || ''
        );

        $('#detalleRemitenteCargo').val(
            oficio.remitente_cargo || ''
        );

        $('#detalleRemitenteDependencia').val(
            oficio.remitente_dependencia || ''
        );

        $('#detalleDestinatarioNombre').val(
            oficio.destinatario_nombre || ''
        );

        $('#detalleDestinatarioCargo').val(
            oficio.destinatario_cargo || ''
        );

        $('#detalleDestinatarioDependencia').val(
            oficio.destinatario_dependencia || ''
        );

        $('#detalleElaboradorNombre').val(
            oficio.quien_elabora_nombre || ''
        );

        $('#detalleElaboradorCargo').val(
            oficio.quien_elabora_cargo || ''
        );

        $('#detalleFechaOficio').val(
            oficio.fecha_oficio || ''
        );

        $('#detalleFechaRecepcion').val(
            oficio.fecha_recepcion || ''
        );

        $('#detalleFechaLimite').val(
            oficio.fecha_limite || ''
        );

        $(
            `#modalDetalleOficio input[name="requiere_respuesta"][value="${oficio.requiere_respuesta ? 1 : 0}"]`
        ).prop('checked', true);

        $(
            `#modalDetalleOficio input[name="es_sensible"][value="${oficio.es_sensible ? 1 : 0}"]`
        ).prop('checked', true);

        $('#detalleLinkDocumento').val(
            oficio.link_documento || ''
        );

        $('#detalleLinkDrive').val(
            oficio.link_drive || ''
        );

        const tieneOficioPadre =
            Boolean(oficio.respuesta_a_oficio_id) &&
            String(oficio.respuesta_a_oficio_id) !== String(oficio.id);

        const tipoRelacion =
            tieneOficioPadre
                ? 'relacionado'
                : oficio.relacion_nueva_confirmada
                    ? 'nueva'
                    : null;

        $('#modalDetalleOficio input[name="detalle_tipo_relacion"]')
            .prop('checked', false);

        if (tipoRelacion) {
            $(
                `#modalDetalleOficio input[name="detalle_tipo_relacion"][value="${tipoRelacion}"]`
            ).prop('checked', true);
        }

        $('#detalleOficioRelacionado')
            .val(
                tieneOficioPadre
                    ? oficio.respuesta_a_oficio_numero || ''
                    : ''
            )
            .prop('required', tieneOficioPadre);

        $('#detalleRespuestaAOficioId').val(
            tieneOficioPadre
                ? oficio.respuesta_a_oficio_id
                : ''
        );

        $('#detalleOficioActualId').val(oficio.id);

        $('#detalleBloqueOficioRelacionado').toggle(
            tieneOficioPadre
        );
    },

    bindCloseGuard() {

        $(document)
            .off('hide.bs.modal.oficios', '#modalDetalleOficio')
            .on(
                'hide.bs.modal.oficios',
                '#modalDetalleOficio',
                function (event) {

                    if (ModalState.allowClose) {
                        ModalState.allowClose = false;
                        return;
                    }

                    if (!ModalState.changed) {
                        return;
                    }

                    event.preventDefault();

                    Swal.fire({
                        icon: 'warning',
                        title: 'Cambios sin guardar',
                        text: 'Este oficio tiene cambios sin guardar.',
                        showDenyButton: true,
                        showCancelButton: true,
                        confirmButtonText: 'Guardar cambios',
                        denyButtonText: 'Deshacer cambios',
                        cancelButtonText: 'Seguir editando',
                        reverseButtons: true
                    }).then(function (result) {

                        if (result.isConfirmed) {
                            $('#btnGuardarOficio').trigger('click');
                            return;
                        }

                        if (result.isDenied) {

                            Oficios.restoreOriginalValues();

                            ModalState.changed = false;

                            $('#btnGuardarOficio').prop(
                                'disabled',
                                true
                            );

                            ModalState.allowClose = true;

                            $('#modalDetalleOficio').modal('hide');
                        }
                    });
                }
            );
    },
};


$(document).on('change', '.turnado-check', function () {

    const row = $(this).closest('tr');
    const select = row.find('.tipo-participacion');

    if (this.checked) {

        row.addClass('table-primary');
        select.prop('disabled', false);

    } else {

        row.removeClass('table-primary');
        select.prop('disabled', true).val('');

    }

});

window.ModalState = {
    original: null,
    changed: false,
    allowClose: false,

    reset() {
        this.original = null;
        this.changed = false;
        this.allowClose = false;
    }
};

window.Oficios.bindClose();
window.Oficios.bindCancel();
window.Oficios.bindPdfUploadGuard();
window.Oficios.enableChangeDetection();
window.Oficios.bindSave();
window.Oficios.bindCloseGuard();

window.toggleNotificaciones = function (oficioId) {

    const menu = document.getElementById(
        `notificaciones-${oficioId}`
    );

    if (!menu) {
        return;
    }

    document.querySelectorAll('.notificaciones-menu').forEach(function (otroMenu) {

        if (otroMenu !== menu) {
            otroMenu.style.display = 'none';
        }

    });

    menu.style.display =
        menu.style.display === 'none' || menu.style.display === ''
            ? 'block'
            : 'none';
};


document.addEventListener('click', function () {

    document.querySelectorAll('.notificaciones-menu').forEach(function (menu) {
        menu.style.display = 'none';
    });

});

</script>

</body>
</html>
@extends('layouts.panel')

@section('title', 'Gestión de Usuarios - RECOLECTA')
@section('greeting', 'Gestión de Usuarios')
@section('role', 'Cuentas de acceso y permisos')

@push('estilos')
    <style>
        .tarjeta-catalogo {
            display: block;
            height: 100%;
            padding: 2rem 1rem;
            text-align: center;
            text-decoration: none;
            color: var(--color-dark);
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .75rem;
            transition: transform .15s ease-in-out, box-shadow .15s ease-in-out, border-color .15s ease-in-out;
        }

        .tarjeta-catalogo:hover {
            transform: translateY(-3px);
            border-color: var(--color-primary);
            box-shadow: 0 .5rem 1rem rgba(15, 23, 42, .08);
            color: var(--color-dark);
        }

        .icono-catalogo {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-muted);
            font-size: 1.75rem;
        }

        .tarjeta-catalogo-principal {
            border-color: var(--color-primary);
        }

        .tarjeta-catalogo-principal .icono-catalogo {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }
    </style>
@endpush

@section('content')

    @php
        /** @var array<int, array{ruta: string, icono: string, titulo: string, descripcion: string, principal?: bool}> $catalogos */
        $catalogos = [
            ['ruta' => 'panel.usuarios-roles.personal.index', 'icono' => 'bi-person-badge', 'titulo' => 'Personal', 'descripcion' => 'Personal con cuenta de acceso', 'principal' => true],
            ['ruta' => 'panel.usuarios-roles.usuarios.index', 'icono' => 'bi-person-gear', 'titulo' => 'Ciudadanos', 'descripcion' => 'Cuentas de ciudadanos'],
            ['ruta' => 'panel.usuarios-roles.funciones.index', 'icono' => 'bi-wrench-adjustable', 'titulo' => 'Funciones y permisos', 'descripcion' => 'Qué puede hacer cada función en el panel'],
        ];
    @endphp

    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
        @foreach ($catalogos as $catalogo)
            <div class="col">
                <a href="{{ route($catalogo['ruta']) }}"
                   class="tarjeta-catalogo shadow-sm {{ ($catalogo['principal'] ?? false) ? 'tarjeta-catalogo-principal' : '' }}">
                    <div class="icono-catalogo d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="bi {{ $catalogo['icono'] }}"></i>
                    </div>
                    <h5 class="fw-bold mb-1">{{ $catalogo['titulo'] }}</h5>
                    <p class="small texto-suave mb-0">{{ $catalogo['descripcion'] }}</p>
                </a>
            </div>
        @endforeach
    </div>

@endsection

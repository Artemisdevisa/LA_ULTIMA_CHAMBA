@extends('layouts.panel')

@section('title', 'Zonas - RECOLECTA')
@section('greeting', 'Zonas')
@section('role', 'Ubicación geográfica del servicio')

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
            ['ruta' => 'panel.zonas.departamentos.index', 'icono' => 'bi-flag',      'titulo' => 'Departamentos', 'descripcion' => 'Departamentos del país', 'principal' => true],
            ['ruta' => 'panel.zonas.provincias.index',    'icono' => 'bi-map',       'titulo' => 'Provincias',    'descripcion' => 'Provincias por departamento'],
            ['ruta' => 'panel.zonas.distritos.index',     'icono' => 'bi-pin-map',   'titulo' => 'Distritos',     'descripcion' => 'Distritos por provincia'],
            ['ruta' => 'panel.zonas.zonas-servicio.index', 'icono' => 'bi-geo-alt', 'titulo' => 'Zonas de servicio', 'descripcion' => 'Perímetros de recolección por distrito'],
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

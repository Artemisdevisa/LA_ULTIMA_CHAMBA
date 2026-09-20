@extends('layouts.panel')

@section('title', 'Vehículos - RECOLECTA')
@section('greeting', 'Vehículos')
@section('role', 'Gestión de la flota vehicular')

@push('estilos')
    <style>
        .etiqueta {
            display: inline-block;
            padding: .2rem .6rem;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 600;
            line-height: 1.4;
        }

        .etiqueta-verde {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .etiqueta-ambar {
            background-color: #FEF3C7;
            color: #B45309;
        }

        .etiqueta-azul {
            background-color: #DBEAFE;
            color: #1D4ED8;
        }

        .etiqueta-gris {
            background-color: #F1F5F9;
            color: var(--color-muted);
        }

        /* ---------- Tabla ---------- */
        .tabla-vehiculos {
            --bs-table-hover-bg: var(--color-light-bg);
            margin-bottom: 0;
        }

        .tabla-vehiculos thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-weight: 700;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--color-border);
        }

        .tabla-vehiculos th,
        .tabla-vehiculos td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .tabla-vehiculos tbody tr:last-child td {
            border-bottom: 0;
        }

        /* ---------- Paginación ---------- */
        .page-link {
            color: var(--color-dark);
            border-color: var(--color-border);
        }

        .page-link:hover {
            color: var(--color-primary);
            background-color: var(--color-primary-soft);
            border-color: var(--color-border);
        }

        .page-item.active .page-link {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-white);
        }

        .page-item.disabled .page-link {
            color: var(--color-muted);
            border-color: var(--color-border);
        }
    </style>
@endpush

@section('content')

    @php
        /** @var array<int, array{placa: string, marca: string, modelo: string, tipo: string, color: string, estado: string}> $vehiculos */
        $vehiculos = [
            ['placa' => 'ABC-123', 'marca' => 'Volvo',         'modelo' => 'FMX 2022',      'tipo' => 'Compactador',        'color' => 'Blanco',  'estado' => 'Activo'],
            ['placa' => 'DEF-456', 'marca' => 'Mercedes-Benz', 'modelo' => 'Actros 2021',   'tipo' => 'Volquete',           'color' => 'Naranja', 'estado' => 'Activo'],
            ['placa' => 'GHI-789', 'marca' => 'Scania',        'modelo' => 'P-Series 2020', 'tipo' => 'Compactador',        'color' => 'Blanco',  'estado' => 'En mantenimiento'],
            ['placa' => 'JKL-012', 'marca' => 'Iveco',         'modelo' => 'Trakker 2023',  'tipo' => 'Recolector lateral', 'color' => 'Verde',   'estado' => 'Activo'],
            ['placa' => 'MNO-345', 'marca' => 'Hino',          'modelo' => '500 2019',      'tipo' => 'Volquete',           'color' => 'Blanco',  'estado' => 'Inactivo'],
            ['placa' => 'PQR-678', 'marca' => 'Volvo',         'modelo' => 'FM 2022',       'tipo' => 'Compactador',        'color' => 'Blanco',  'estado' => 'Activo'],
        ];

        /** Color de etiqueta por tipo de vehículo. */
        $etiquetasPorTipo = [
            'Compactador'        => 'etiqueta-verde',
            'Volquete'           => 'etiqueta-ambar',
            'Recolector lateral' => 'etiqueta-azul',
        ];

        /** Color de etiqueta por estado operativo. */
        $etiquetasPorEstado = [
            'Activo'           => 'etiqueta-verde',
            'Inactivo'         => 'etiqueta-gris',
            'En mantenimiento' => 'etiqueta-ambar',
        ];
    @endphp

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">

            <div class="col-12 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0"
                           placeholder="Buscar por placa o modelo">
                </div>
            </div>

            <div class="col-6 col-lg-auto">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-neutro dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-funnel me-1"></i> Tipo
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Todos</a></li>
                        <li><a class="dropdown-item" href="#">Compactador</a></li>
                        <li><a class="dropdown-item" href="#">Volquete</a></li>
                        <li><a class="dropdown-item" href="#">Recolector lateral</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-6 col-lg-auto">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-neutro dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-toggles me-1"></i> Estado
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Todos</a></li>
                        <li><a class="dropdown-item" href="#">Activo</a></li>
                        <li><a class="dropdown-item" href="#">Inactivo</a></li>
                        <li><a class="dropdown-item" href="#">En mantenimiento</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-12 col-lg text-lg-end">
                <a href="#" class="btn btn-verde">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo vehículo
                </a>
            </div>

        </div>
    </div>

    {{-- ============ TABLA DE VEHÍCULOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Placa</th>
                        <th scope="col">Marca y modelo</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Color</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vehiculos as $vehiculo)
                        <tr>
                            <td class="fw-bold">{{ $vehiculo['placa'] }}</td>

                            <td>{{ $vehiculo['marca'] }} {{ $vehiculo['modelo'] }}</td>

                            <td>
                                <span class="etiqueta {{ $etiquetasPorTipo[$vehiculo['tipo']] ?? 'etiqueta-gris' }}">
                                    {{ $vehiculo['tipo'] }}
                                </span>
                            </td>

                            <td class="texto-suave">{{ $vehiculo['color'] }}</td>

                            <td>
                                <span class="etiqueta {{ $etiquetasPorEstado[$vehiculo['estado']] ?? 'etiqueta-gris' }}">
                                    {{ $vehiculo['estado'] }}
                                </span>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="#" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-rojo" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ PAGINACIÓN ============ --}}
    <nav class="mt-4" aria-label="Paginación de vehículos">
        <ul class="pagination justify-content-center mb-0">
            <li class="page-item disabled">
                <a class="page-link" href="#"><i class="bi bi-chevron-left"></i></a>
            </li>
            <li class="page-item active"><a class="page-link" href="#">1</a></li>
            <li class="page-item"><a class="page-link" href="#">2</a></li>
            <li class="page-item"><a class="page-link" href="#">3</a></li>
            <li class="page-item">
                <a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a>
            </li>
        </ul>
    </nav>

@endsection

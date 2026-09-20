@extends('layouts.panel')

@section('title', 'Marcas - RECOLECTA')
@section('greeting', 'Marcas')
@section('role', 'Gestión de marcas vehiculares')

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
        .tabla-marcas {
            --bs-table-hover-bg: var(--color-light-bg);
            margin-bottom: 0;
        }

        .tabla-marcas thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-weight: 700;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--color-border);
        }

        .tabla-marcas th,
        .tabla-marcas td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .tabla-marcas tbody tr:last-child td {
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
        /** @var array<int, array{placa: string, marca: string, modelo: string, tipo: string, color: string, estado: string}> $marcas */
        $marcas = [
            ['nombre' => 'ABC-123', 'descripcion' => 'Volvo',  'fecha_creacion' => '10/06/2022',  'estado' => 'Activo'],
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
                           placeholder="Buscar por nombre o descripción">
                </div>
            </div>


            <div class="col-12 col-lg text-lg-end">
                <a href="#" class="btn btn-verde">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Marca
                </a>
            </div>

        </div>
    </div>

    {{-- ============ TABLA DE VEHÍCULOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-marcas align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Fecha de Creación</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($marcas as $marca)
                        <tr>
                            <td class="fw-bold">{{ $marca['nombre'] }}</td>

                            <td>{{ $marca['descripcion'] }}</td>

                            <td class="texto-suave">{{ $marca['fecha_creacion'] }}</td>

                            <td>
                                <span class="etiqueta {{ $etiquetasPorEstado[$marca['estado']] ?? 'etiqueta-gris' }}">
                                    {{ $marca['estado'] }}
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

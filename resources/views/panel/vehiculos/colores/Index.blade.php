@extends('layouts.panel')

@section('title', 'Color - RECOLECTA')
@section('greeting', 'Colores')
@section('role', 'Gestión de colores de la flota vehicular')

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

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.vehiculos.listado') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por placa o modelo">
                </div>
            </div>
            @if (request('buscar'))
                <div class="col-auto">
                    <a href="{{ route('panel.vehiculos.listado') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-5 col-lg-auto">
                <div class="input-group">
                    <span class="input-group-text bg-white">Filas</span>
                    <input type="number" class="form-control px-2" name="filas" min="1" max="100"
                           style="width: 3.5rem;" value="{{ request('filas', 10) }}"
                           onchange="this.form.submit()">
                </div>
            </div>

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" id="btnNuevoVehiculo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Color
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE VEHÍCULOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Color Rgb</th>
                        <th scope="col">Acciones</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($colores as $color)
                        <tr>
                            <td class="fw-bold">{{ $color->nombre }}</td>

                            <td>{{ $color->color_rgb }}</td>

                            <td>{{ $color->descripcion }}</td>
                            
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-vehiculo"
                                            title="Editar" >
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-vehiculo"
                                                title="Eliminar" data-placa="">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center texto-suave py-4">
                                @if (request('buscar') || request('tipo'))
                                    Ningún color coincide con la búsqueda.
                                @else
                                    Aún no hay colores registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ PAGINACIÓN ============ --}}
    <div class="mt-4">
        
    </div>

@endsection

@push('scripts')

@endpush

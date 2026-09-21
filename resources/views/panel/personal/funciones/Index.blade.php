@extends('layouts.panel')

@section('title', 'Funciones - RECOLECTA')
@section('greeting', 'Funciones')
@section('role', 'Gestión de funciones del personal')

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

        .etiqueta-azul {
            background-color: #DBEAFE;
            color: #1D4ED8;
        }

        .etiqueta-gris {
            background-color: #F1F5F9;
            color: var(--color-muted);
        }

        /* ---------- Tabla ---------- */
        .tabla-funciones {
            --bs-table-hover-bg: var(--color-light-bg);
            margin-bottom: 0;
        }

        .tabla-funciones thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-weight: 700;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--color-border);
        }

        .tabla-funciones th,
        .tabla-funciones td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .tabla-funciones tbody tr:last-child td {
            border-bottom: 0;
        }
    </style>
@endpush

@section('content')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <a href="{{ route('panel.personal.funciones.create') }}" class="btn btn-verde">
                <i class="bi bi-plus-lg me-1"></i> Nueva Función
            </a>
        </div>
    </div>

    {{-- ============ TABLA DE FUNCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-funciones align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Tipo</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($funciones as $funcion)
                        <tr>
                            <td class="fw-bold">{{ $funcion->nombre }}</td>

                            <td>{{ $funcion->descripcion ?? '—' }}</td>

                            <td>
                                @if ($funcion->es_predefinida)
                                    <span class="etiqueta etiqueta-azul">Predefinida</span>
                                @else
                                    <span class="etiqueta etiqueta-gris">Personalizada</span>
                                @endif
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
                    @empty
                        <tr>
                            <td colspan="4" class="text-center texto-suave py-4">
                                Aún no hay funciones registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

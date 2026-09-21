@extends('layouts.panel')

@section('title', 'Funciones - RECOLECTA')
@section('greeting', 'Funciones')
@section('role', 'Gestión de funciones del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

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
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Personal</th>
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

                            <td>{{ $funcion->personal_count }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('panel.personal.funciones.show', $funcion) }}" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('panel.personal.funciones.edit', $funcion) }}" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @include('panel.personal._eliminar', [
                                        'ruta' => route('panel.personal.funciones.destroy', $funcion),
                                        'mensaje' => '¿Estás seguro de que deseas eliminar esta función?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                Aún no hay funciones registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@extends('layouts.panel')

@section('title', 'Vacaciones - RECOLECTA')
@section('greeting', 'Vacaciones')
@section('role', 'Vacaciones del personal nombrado y permanente')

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
            <a href="{{ route('panel.personal.vacaciones.create') }}" class="btn btn-verde">
                <i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones
            </a>
        </div>
    </div>

    {{-- ============ TABLA DE VACACIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">Año</th>
                        <th scope="col">Días programados</th>
                        <th scope="col">Días pendientes</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vacaciones as $vacacion)
                        <tr>
                            <td class="fw-bold">{{ $vacacion->personal->nombre }}</td>
                            <td>{{ $vacacion->anio }}</td>
                            <td>{{ $vacacion->dias_programados }}</td>
                            <td>{{ $vacacion->dias_pendientes }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('panel.personal.vacaciones.show', $vacacion) }}" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('panel.personal.vacaciones.edit', $vacacion) }}" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @include('panel.personal._eliminar', [
                                        'ruta' => route('panel.personal.vacaciones.destroy', $vacacion),
                                        'mensaje' => '¿Estás seguro de que deseas eliminar este registro de vacaciones?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay vacaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $vacaciones->links('pagination::bootstrap-5') }}
    </div>

@endsection

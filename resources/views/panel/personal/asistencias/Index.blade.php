@extends('layouts.panel')

@section('title', 'Asistencias - RECOLECTA')
@section('greeting', 'Asistencias')
@section('role', 'Asistencia diaria del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @php
        $etiquetasEstado = [
            'presente' => 'etiqueta-verde',
            'tardanza' => 'etiqueta-ambar',
            'falta' => 'etiqueta-roja',
        ];
    @endphp

    @include('panel.personal._alertas')

    {{-- ============ FILTROS Y ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.personal.asistencias.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="personal_id" class="form-label small fw-semibold mb-1">Personal</label>
                <select name="personal_id" id="personal_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) ($filtros['personal_id'] ?? '') === (string) $persona->id)>
                            {{ $persona->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="desde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" name="desde" id="desde" class="form-control @error('desde') is-invalid @enderror" value="{{ $filtros['desde'] ?? '' }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="hasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" name="hasta" id="hasta" class="form-control @error('hasta') is-invalid @enderror" value="{{ $filtros['hasta'] ?? '' }}">
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-outline-oscuro">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('panel.personal.asistencias.index') }}" class="btn btn-outline-neutro">Limpiar</a>
                <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>
                <a href="{{ route('panel.personal.asistencias.create') }}" class="btn btn-verde">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Asistencia
                </a>
            </div>

            @if ($errors->has('desde') || $errors->has('hasta') || $errors->has('personal_id'))
                <div class="col-12 text-danger small">
                    {{ $errors->first('personal_id') ?: ($errors->first('desde') ?: $errors->first('hasta')) }}
                </div>
            @endif
        </form>
    </div>

    {{-- ============ TABLA DE ASISTENCIAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Hora</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($asistencias as $asistencia)
                        <tr>
                            <td class="fw-bold">{{ $asistencia->personal->nombre }}</td>
                            <td>{{ $asistencia->fecha->format('d/m/Y') }}</td>
                            <td>{{ $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : '—' }}</td>
                            <td><span class="etiqueta {{ $etiquetasEstado[$asistencia->estado] ?? 'etiqueta-gris' }}">{{ ucfirst($asistencia->estado) }}</span></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('panel.personal.asistencias.show', $asistencia) }}" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('panel.personal.asistencias.edit', $asistencia) }}" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @include('panel.personal._eliminar', [
                                        'ruta' => route('panel.personal.asistencias.destroy', $asistencia),
                                        'mensaje' => '¿Estás seguro de que deseas eliminar esta asistencia?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay asistencias para mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $asistencias->links('pagination::bootstrap-5') }}
    </div>

@endsection

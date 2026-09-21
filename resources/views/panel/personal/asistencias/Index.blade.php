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

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro text-nowrap">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde text-nowrap" data-crear="modalAsistencia">
                <i class="bi bi-plus-lg me-1"></i> Nueva Asistencia
            </button>
        </div>
    </div>

    {{-- ============ FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.personal.asistencias.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="filtro_personal" class="form-label small fw-semibold mb-1">Personal</label>
                <select name="personal_id" id="filtro_personal" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) ($filtros['personal_id'] ?? '') === (string) $persona->id)>
                            {{ $persona->nombre_completo }}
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
                <button type="submit" class="btn btn-outline-oscuro text-nowrap">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('panel.personal.asistencias.index') }}" class="btn btn-outline-neutro text-nowrap">Limpiar</a>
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
                        @php
                            $hora = $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : null;
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $asistencia->personal->nombre_completo }}</td>
                            <td>{{ $asistencia->fecha->format('d/m/Y') }}</td>
                            <td>{{ $hora ?? '—' }}</td>
                            <td><span class="etiqueta {{ $etiquetasEstado[$asistencia->estado] ?? 'etiqueta-gris' }}">{{ ucfirst($asistencia->estado) }}</span></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalAsistenciaVer" :registro="[
                                        'personal' => $asistencia->personal->nombre_completo,
                                        'fecha' => $asistencia->fecha->format('d/m/Y'),
                                        'hora' => $hora ?? '—',
                                        'estado' => ucfirst($asistencia->estado),
                                    ]" />

                                    <x-boton-editar modal="modalAsistencia" :registro="[
                                        'id' => $asistencia->id,
                                        'personal_id' => $asistencia->personal_id,
                                        'fecha' => $asistencia->fecha->format('Y-m-d'),
                                        'hora_marcado' => $hora ?? '',
                                        'estado' => $asistencia->estado,
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.personal.asistencias.destroy', $asistencia)"
                                                      :nombre="'la asistencia del '.$asistencia->fecha->format('d/m/Y').' de '.$asistencia->personal->nombre_completo" />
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

    {{-- Modal para crear y editar una asistencia --}}
    <x-modal-crear-editar id="modalAsistencia" titulo="Nueva asistencia" titulo-editar="Editar asistencia" tamano="modal-lg"
                :accion="route('panel.personal.asistencias.store')"
                :base="route('panel.personal.asistencias.index')">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="asistencia_personal_id" class="form-label">Personal</label>
                <select class="form-select @error('personal_id') is-invalid @enderror"
                        id="asistencia_personal_id" name="personal_id" data-bloquear-al-editar required>
                    <option value="">Seleccione...</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                            {{ $persona->nombre_completo }} — {{ $persona->dni }}
                        </option>
                    @endforeach
                </select>
                @error('personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="asistencia_fecha" class="form-label">Fecha</label>
                <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                       id="asistencia_fecha" name="fecha" data-defecto="{{ now()->toDateString() }}"
                       value="{{ old('fecha', now()->toDateString()) }}" required>
                @error('fecha')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="asistencia_hora_marcado" class="form-label">Hora de marcado</label>
                <input type="time" class="form-control @error('hora_marcado') is-invalid @enderror"
                       id="asistencia_hora_marcado" name="hora_marcado" value="{{ old('hora_marcado') }}">
                @error('hora_marcado')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="asistencia_estado" class="form-label">Estado</label>
                <select class="form-select @error('estado') is-invalid @enderror"
                        id="asistencia_estado" name="estado" required>
                    <option value="">Seleccione...</option>
                    @foreach (\App\Models\Asistencia::ESTADOS as $estado)
                        <option value="{{ $estado }}" @selected(old('estado') === $estado)>{{ ucfirst($estado) }}</option>
                    @endforeach
                </select>
                <div class="form-text">Si la persona faltó, la hora se deja vacía.</div>
                @error('estado')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de una asistencia --}}
    <x-modal-detalle id="modalAsistenciaVer" titulo="Detalle de la asistencia">
        <dl class="row mb-0">
            <dt class="col-sm-4">Personal</dt>
            <dd class="col-sm-8" data-campo="personal"></dd>

            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8" data-campo="fecha"></dd>

            <dt class="col-sm-4">Hora de marcado</dt>
            <dd class="col-sm-8" data-campo="hora"></dd>

            <dt class="col-sm-4">Estado</dt>
            <dd class="col-sm-8" data-campo="estado"></dd>
        </dl>
    </x-modal-detalle>

@endsection

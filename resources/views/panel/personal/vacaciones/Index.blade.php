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

            <button type="button" class="btn btn-verde" data-crear="modalVacacion">
                <i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones
            </button>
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
                            <td class="fw-bold">{{ $vacacion->personal->nombre_completo }}</td>
                            <td>{{ $vacacion->anio }}</td>
                            <td>{{ $vacacion->dias_programados }}</td>
                            <td>{{ $vacacion->dias_pendientes }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalVacacionVer" :registro="[
                                        'personal' => $vacacion->personal->nombre_completo,
                                        'anio' => $vacacion->anio,
                                        'programados' => $vacacion->dias_programados,
                                        'pendientes' => $vacacion->dias_pendientes,
                                    ]" />

                                    <x-boton-editar modal="modalVacacion" :registro="$vacacion" />

                                    <x-boton-eliminar :ruta="route('panel.personal.vacaciones.destroy', $vacacion)"
                                                      :nombre="'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo" />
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

    {{-- Modal para crear y editar vacaciones --}}
    <x-modal-crear-editar id="modalVacacion" titulo="Nuevas vacaciones" titulo-editar="Editar vacaciones" tamano="modal-lg"
                :accion="route('panel.personal.vacaciones.store')"
                :base="route('panel.personal.vacaciones.index')">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="vacacion_personal_id" class="form-label">Personal</label>
                <select class="form-select @error('personal_id') is-invalid @enderror"
                        id="vacacion_personal_id" name="personal_id" data-bloquear-al-editar required>
                    <option value="">Seleccione...</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                            {{ $persona->nombre_completo }} — {{ $persona->dni }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Solo el personal nombrado o con contrato permanente.</div>
                @error('personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-2">
                <label for="vacacion_anio" class="form-label">Año</label>
                <input type="number" class="form-control @error('anio') is-invalid @enderror"
                       id="vacacion_anio" name="anio" data-defecto="{{ now()->year }}"
                       value="{{ old('anio', now()->year) }}" required>
                @error('anio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label for="vacacion_dias_programados" class="form-label">Programados</label>
                <input type="number" min="0" max="30" class="form-control @error('dias_programados') is-invalid @enderror"
                       id="vacacion_dias_programados" name="dias_programados"
                       value="{{ old('dias_programados') }}" required>
            </div>

            <div class="col-6 col-md-2">
                <label for="vacacion_dias_pendientes" class="form-label">Pendientes</label>
                <input type="number" min="0" max="30" class="form-control @error('dias_pendientes') is-invalid @enderror"
                       id="vacacion_dias_pendientes" name="dias_pendientes"
                       value="{{ old('dias_pendientes') }}" required>
            </div>

            {{-- Los mensajes de los días van a todo lo ancho: en las columnas angostas se cortan en muchas líneas. --}}
            <div class="col-12">
                @error('dias_programados')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
                @error('dias_pendientes')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
                <p class="small texto-suave mb-0">Máximo 30 días por año entre programados y pendientes.</p>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de las vacaciones --}}
    <x-modal-detalle id="modalVacacionVer" titulo="Detalle de las vacaciones">
        <dl class="row mb-0">
            <dt class="col-sm-5">Personal</dt>
            <dd class="col-sm-7" data-campo="personal"></dd>

            <dt class="col-sm-5">Año</dt>
            <dd class="col-sm-7" data-campo="anio"></dd>

            <dt class="col-sm-5">Días programados</dt>
            <dd class="col-sm-7" data-campo="programados"></dd>

            <dt class="col-sm-5">Días pendientes</dt>
            <dd class="col-sm-7" data-campo="pendientes"></dd>
        </dl>
    </x-modal-detalle>

@endsection

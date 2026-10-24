@extends('layouts.panel')

@section('title', 'Grupos de Personal - RECOLECTA')
@section('greeting', 'Grupos de Personal')
@section('role', 'Plantillas para crear programaciones más rápido')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.grupos-personal.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por grupo, zona, placa o conductor">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Programación
                </a>
                <button type="button" class="btn btn-verde" data-crear="modalGrupo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Grupo
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE GRUPOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Grupo</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Días</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grupos as $grupo)
                        <tr>
                            <td class="fw-bold">{{ $grupo->nombre }}</td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    {{ $grupo->turno->nombre }}
                                    <small>({{ substr($grupo->turno->hora_inicio, 0, 5) }}-{{ substr($grupo->turno->hora_fin, 0, 5) }})</small>
                                </span>
                            </td>
                            <td>{{ $grupo->zona->nombre }}</td>
                            <td>{{ $grupo->vehiculo->placa }}</td>
                            <td>
                                @foreach ($grupo->dias_semana as $dia)
                                    <span class="badge bg-light text-dark border">{{ mb_substr($dia, 0, 3) }}</span>
                                @endforeach
                            </td>
                            <td>{{ $grupo->conductor->nombre_completo }}</td>
                            <td>
                                @foreach ($grupo->ayudantes as $ayudante)
                                    <div class="small">{{ $ayudante->nombre_completo }}</div>
                                @endforeach
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-editar modal="modalGrupo" :registro="[
                                        'id' => $grupo->id,
                                        'nombre' => $grupo->nombre,
                                        'turno_id' => $grupo->turno_id,
                                        'zona_id' => $grupo->zona_id,
                                        'vehiculo_id' => $grupo->vehiculo_id,
                                        'conductor_id' => $grupo->conductor_id,
                                        'dias_semana' => $grupo->dias_semana,
                                        'ayudantes' => $grupo->ayudantes->pluck('id'),
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.grupos-personal.destroy', $grupo)"
                                                      :nombre="$grupo->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center texto-suave py-4">No hay grupos de personal registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($grupos->hasPages())
        <div class="mt-4">
            {{ $grupos->links() }}
        </div>
    @endif

    {{-- Modal para crear y editar grupo --}}
    <x-modal-crear-editar id="modalGrupo" titulo="Nuevo Grupo de Personal" titulo-editar="Editar Grupo de Personal"
                          tamano="modal-lg"
                          :accion="route('panel.grupos-personal.store')"
                          :base="route('panel.grupos-personal.index')">

        <div class="row g-3">
            <div class="col-12">
                <label for="nombre" class="form-label">Nombre del Grupo <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                       id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}"
                       placeholder="Ej. Grupo Norte - Mañana" required>
                @error('nombre')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="turno_id" class="form-label">Turno <span class="text-danger">*</span></label>
                <select name="turno_id" id="turno_id" class="form-select @error('turno_id') is-invalid @enderror" required>
                    <option value="">Seleccione un turno</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected(old('turno_id') == $turno->id)>
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})
                        </option>
                    @endforeach
                </select>
                @error('turno_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="zona_id" class="form-label">Zona <span class="text-danger">*</span></label>
                <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                    <option value="">Seleccione una zona</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected(old('zona_id') == $zona->id)>
                            {{ $zona->nombre }}{{ $zona->estado ? '' : ' (inactiva)' }}
                        </option>
                    @endforeach
                </select>
                @error('zona_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vehiculo_id" class="form-label">Vehículo <span class="text-danger">*</span></label>
                <select name="vehiculo_id" id="vehiculo_id" class="form-select @error('vehiculo_id') is-invalid @enderror" required>
                    <option value="">Seleccione un vehículo</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}" data-capacidad="{{ $vehiculo->capacidad_ocupantes }}"
                                @selected(old('vehiculo_id') == $vehiculo->id)>
                            {{ $vehiculo->placa }}@if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }}@endif
                            ({{ $vehiculo->capacidad_ocupantes }} personas){{ $vehiculo->estado ? '' : ' (inactivo)' }}
                        </option>
                    @endforeach
                </select>
                @error('vehiculo_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required>
                    <option value="">Seleccione un conductor</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}" @selected(old('conductor_id') == $conductor->id)>
                            {{ $conductor->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label d-block fw-semibold">Ayudantes <span class="text-danger">*</span></label>
                <div class="border rounded p-2 bg-light overflow-auto" style="max-height: 150px;">
                    @forelse ($ayudantes as $ayudante)
                        <div class="form-check">
                            <input class="form-check-input check-ayudante" type="checkbox" name="ayudantes[]"
                                   value="{{ $ayudante->id }}" id="ayudante_{{ $ayudante->id }}"
                                   @checked(in_array($ayudante->id, (array) old('ayudantes', [])))>
                            <label class="form-check-label small" for="ayudante_{{ $ayudante->id }}">
                                {{ $ayudante->nombre_completo }}
                            </label>
                        </div>
                    @empty
                        <span class="small texto-suave">No hay ayudantes activos registrados.</span>
                    @endforelse
                </div>
                <div class="form-text" id="resumenCapacidad">Selecciona al menos un ayudante.</div>
                @error('ayudantes')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('ayudantes.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label d-block fw-semibold">Días de Semana <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                    @foreach ($dias as $dia)
                        <div class="form-check">
                            <input class="form-check-input check-dia" type="checkbox" name="dias_semana[]"
                                   value="{{ $dia }}" id="grupo_dia_{{ $dia }}"
                                   @checked(in_array($dia, (array) old('dias_semana', [])))>
                            <label class="form-check-label fw-semibold small" for="grupo_dia_{{ $dia }}">{{ $dia }}</label>
                        </div>
                    @endforeach
                </div>
                @error('dias_semana')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('dias_semana.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('modalGrupo');
            const selectVehiculo = modal.querySelector('#vehiculo_id');
            const resumen = modal.querySelector('#resumenCapacidad');
            const ayudantes = () => modal.querySelectorAll('.check-ayudante');

            /** Cuenta conductor + ayudantes marcados y lo compara con la capacidad del vehículo. */
            function actualizarResumen() {
                const marcados = [...ayudantes()].filter((c) => c.checked).length;
                const capacidad = Number(selectVehiculo.selectedOptions[0]?.dataset.capacidad || 0);
                const personas = marcados + 1;

                resumen.classList.remove('text-danger');
                if (marcados === 0) {
                    resumen.textContent = 'Selecciona al menos un ayudante.';
                } else if (capacidad && personas > capacidad) {
                    resumen.textContent = `${personas} personas con el conductor: el vehículo solo admite ${capacidad}.`;
                    resumen.classList.add('text-danger');
                } else {
                    resumen.textContent = capacidad
                        ? `${personas} de ${capacidad} personas con el conductor.`
                        : `${marcados} ayudante(s) seleccionado(s).`;
                }
            }

            modal.addEventListener('change', (evento) => {
                if (evento.target.matches('.check-ayudante') || evento.target === selectVehiculo) {
                    actualizarResumen();
                }
            });

            // El modal genérico no rellena grupos de casillas: se marcan aquí, ya sea al crear
            // (todas vacías) o al editar (las del registro). El setTimeout deja que el modal termine antes.
            document.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-crear="modalGrupo"], [data-editar="modalGrupo"]');
                if (!boton) return;

                const registro = boton.dataset.registro ? JSON.parse(boton.dataset.registro) : {};
                setTimeout(() => {
                    ayudantes().forEach((c) => { c.checked = (registro.ayudantes ?? []).includes(Number(c.value)); });
                    modal.querySelectorAll('.check-dia').forEach((c) => { c.checked = (registro.dias_semana ?? []).includes(c.value); });
                    actualizarResumen();
                }, 0);
            });

            actualizarResumen();
        })();
    </script>
@endpush

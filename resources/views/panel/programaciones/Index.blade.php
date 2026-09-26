@extends('layouts.panel')

@section('title', 'Programación - RECOLECTA')
@section('greeting', 'Programación')
@section('role', 'Gestión de rutas y asignación operativa')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.programaciones.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por conductor, placa o turno">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-verde" data-crear="modalProgramacion">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Programación
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE PROGRAMACIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudante</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Período / Días</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programaciones as $prog)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-primary" style="width: 32px; height: 32px;">
                                        <i class="bi bi-clock"></i>
                                    </span>
                                    <div>
                                        <span class="fw-bold">{{ $prog->turno->nombre ?? '—' }}</span>
                                        @if ($prog->turno)
                                            <div class="small texto-suave">
                                                {{ substr($prog->turno->hora_inicio, 0, 5) }} - {{ substr($prog->turno->hora_fin, 0, 5) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <span class="badge bg-light text-dark border fw-bold fs-6">
                                        <i class="bi bi-truck me-1"></i>{{ $prog->vehiculo->placa ?? '—' }}
                                    </span>
                                    @if ($prog->vehiculo?->modelo)
                                        <div class="small texto-suave mt-1">
                                            {{ $prog->vehiculo->modelo->nombre }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $prog->conductor->nombre_completo ?? '—' }}</div>
                                @if ($prog->conductor)
                                    <div class="small texto-suave">DNI: {{ $prog->conductor->dni }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($prog->ayudante)
                                    <div>{{ $prog->ayudante->nombre_completo }}</div>
                                    <div class="small texto-suave">DNI: {{ $prog->ayudante->dni }}</div>
                                @else
                                    <span class="texto-suave fst-italic">Sin ayudante</span>
                                @endif
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $prog->dias_semana }}</div>
                                <div class="small texto-suave">
                                    {{ $prog->fecha_inicio->format('d/m/Y') }} al {{ $prog->fecha_termino->format('d/m/Y') }}
                                </div>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalProgramacionVer" :registro="[
                                        'turno' => $prog->turno ? ($prog->turno->nombre . ' (' . substr($prog->turno->hora_inicio, 0, 5) . ' - ' . substr($prog->turno->hora_fin, 0, 5) . ')') : '—',
                                        'vehiculo' => ($prog->vehiculo->placa ?? '—') . ($prog->vehiculo?->modelo ? ' - ' . $prog->vehiculo->modelo->nombre : ''),
                                        'conductor' => $prog->conductor->nombre_completo ?? '—',
                                        'ayudante' => $prog->ayudante->nombre_completo ?? 'Sin ayudante',
                                        'zona' => $prog->zona->nombre ?? ('Zona #' . $prog->zona_id),
                                        'dias_semana' => $prog->dias_semana,
                                        'periodo' => $prog->fecha_inicio->format('d/m/Y') . ' al ' . $prog->fecha_termino->format('d/m/Y'),
                                        'creado_en' => optional($prog->creado_en)->format('d/m/Y H:i') ?? '—',
                                        'actualizado_en' => optional($prog->actualizado_en)->format('d/m/Y H:i') ?? '—',
                                    ]" />

                                    <x-boton-editar modal="modalProgramacion" :registro="[
                                        'id' => $prog->id,
                                        'turno_id' => $prog->turno_id,
                                        'vehiculo_id' => $prog->vehiculo_id,
                                        'conductor_id' => $prog->conductor_id,
                                        'ayudante_id' => $prog->ayudante_id ?? '',
                                        'zona_id' => $prog->zona_id,
                                        'dias_semana' => $prog->dias_semana,
                                        'fecha_inicio' => $prog->fecha_inicio->format('Y-m-d'),
                                        'fecha_termino' => $prog->fecha_termino->format('Y-m-d'),
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.programaciones.destroy', $prog)"
                                                      :nombre="'Programación #' . $prog->id . ' (' . ($prog->vehiculo->placa ?? '') . ' - ' . ($prog->turno->nombre ?? '') . ')'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center texto-suave py-4">No hay programaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($programaciones->hasPages())
        <div class="mt-4">
            {{ $programaciones->links() }}
        </div>
    @endif

    {{-- Modal para crear y editar programación --}}
    <x-modal-crear-editar id="modalProgramacion" titulo="Nueva Programación" titulo-editar="Editar Programación"
                          tamano="modal-lg"
                          :accion="route('panel.programaciones.store')"
                          :base="route('panel.programaciones.index')">

        <div class="row g-3">
            {{-- Turno --}}
            <div class="col-12 col-md-6">
                <label for="turno_id" class="form-label">Turno <span class="text-danger">*</span></label>
                <select name="turno_id" id="turno_id" class="form-select @error('turno_id') is-invalid @enderror" required>
                    <option value="">Seleccione un turno</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}">
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})
                        </option>
                    @endforeach
                </select>
                @error('turno_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Vehículo --}}
            <div class="col-12 col-md-6">
                <label for="vehiculo_id" class="form-label">Vehículo <span class="text-danger">*</span></label>
                <select name="vehiculo_id" id="vehiculo_id" class="form-select @error('vehiculo_id') is-invalid @enderror" required>
                    <option value="">Seleccione un vehículo activo</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}">
                            {{ $vehiculo->placa }} @if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }} @endif
                        </option>
                    @endforeach
                </select>
                @error('vehiculo_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Conductor --}}
            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required>
                    <option value="">Seleccione un conductor</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}">
                            {{ $conductor->nombre_completo }} (DNI: {{ $conductor->dni }})
                        </option>
                    @endforeach
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Ayudante --}}
            <div class="col-12 col-md-6">
                <label for="ayudante_id" class="form-label">Ayudante (Opcional)</label>
                <select name="ayudante_id" id="ayudante_id" class="form-select @error('ayudante_id') is-invalid @enderror">
                    <option value="">Sin ayudante asignado</option>
                    @foreach ($ayudantes as $ayudante)
                        <option value="{{ $ayudante->id }}">
                            {{ $ayudante->nombre_completo }} (DNI: {{ $ayudante->dni }})
                        </option>
                    @endforeach
                </select>
                @error('ayudante_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Zona / Distrito --}}
            <div class="col-12 col-md-6">
                <label for="zona_id" class="form-label">Zona / Distrito <span class="text-danger">*</span></label>
                <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                    <option value="">Seleccione una zona</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                    @endforeach
                </select>
                @error('zona_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Días de la semana --}}
            <div class="col-12 col-md-6">
                <label for="dias_semana" class="form-label">Días de Semana <span class="text-danger">*</span></label>
                <input type="text" name="dias_semana" id="dias_semana"
                       class="form-control @error('dias_semana') is-invalid @enderror"
                       placeholder="Ej. Lunes a Sábado, L-M-V" maxlength="20" required>
                @error('dias_semana')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Fecha Inicio --}}
            <div class="col-12 col-md-6">
                <label for="fecha_inicio" class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
                <input type="date" name="fecha_inicio" id="fecha_inicio"
                       class="form-control @error('fecha_inicio') is-invalid @enderror" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Fecha Término --}}
            <div class="col-12 col-md-6">
                <label for="fecha_termino" class="form-label">Fecha de Término <span class="text-danger">*</span></label>
                <input type="date" name="fecha_termino" id="fecha_termino"
                       class="form-control @error('fecha_termino') is-invalid @enderror" required>
                @error('fecha_termino')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver detalle de programación --}}
    <x-modal-detalle id="modalProgramacionVer" titulo="Detalle de Programación" tamano="modal-lg">
        <dl class="row mb-0">
            <dt class="col-sm-4 texto-suave">Turno:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="turno"></dd>

            <dt class="col-sm-4 texto-suave">Vehículo Asignado:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="vehiculo"></dd>

            <dt class="col-sm-4 texto-suave">Conductor:</dt>
            <dd class="col-sm-8" data-campo="conductor"></dd>

            <dt class="col-sm-4 texto-suave">Ayudante:</dt>
            <dd class="col-sm-8" data-campo="ayudante"></dd>

            <dt class="col-sm-4 texto-suave">Zona / Cobertura:</dt>
            <dd class="col-sm-8" data-campo="zona"></dd>

            <dt class="col-sm-4 texto-suave">Días de Semana:</dt>
            <dd class="col-sm-8" data-campo="dias_semana"></dd>

            <dt class="col-sm-4 texto-suave">Período de Ejecución:</dt>
            <dd class="col-sm-8" data-campo="periodo"></dd>

            <dt class="col-sm-4 texto-suave">Registrado el:</dt>
            <dd class="col-sm-8" data-campo="creado_en"></dd>

            <dt class="col-sm-4 texto-suave">Última Actualización:</dt>
            <dd class="col-sm-8" data-campo="actualizado_en"></dd>
        </dl>
    </x-modal-detalle>

@endsection

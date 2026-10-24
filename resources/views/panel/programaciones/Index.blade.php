@extends('layouts.panel')

@section('title', 'Programación - RECOLECTA')
@section('greeting', 'Programación')
@section('role', 'Gestión de rutas y asignación operativa')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        .badge-dia {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-dark);
            border-radius: 0.25rem;
        }
        .fila-ayudante .btn-eliminar-ayudante {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
    </style>
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        @if ($erroresDeFiltro->any())
            <div class="alert alert-warning py-2" role="alert">
                <div class="fw-semibold">Se ignoró un filtro:</div>
                <ul class="mb-0 small">
                    @foreach ($erroresDeFiltro->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $hayFiltros = collect($filtros)->filter()->isNotEmpty();
        @endphp

        <form method="GET" action="{{ route('panel.programaciones.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-lg-3">
                <label for="filtro_q" class="form-label small mb-1">Búsqueda</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                    <input type="text" id="filtro_q" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                           placeholder="Conductor, placa o turno">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <label for="filtro_desde" class="form-label small mb-1">Fecha inicio</label>
                <input type="date" class="form-control" id="filtro_desde" name="desde" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="filtro_hasta" class="form-label small mb-1">Fecha fin</label>
                <input type="date" class="form-control" id="filtro_hasta" name="hasta" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="filtro_zona" class="form-label small mb-1">Zona</label>
                <select class="form-select" id="filtro_zona" name="zona_id">
                    <option value="">Todas</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected((string) $zona->id === $filtros['zona_id'])>{{ $zona->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label for="filtro_turno" class="form-label small mb-1">Turno</label>
                <select class="form-select" id="filtro_turno" name="turno_id">
                    <option value="">Todos</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected((string) $turno->id === $filtros['turno_id'])>{{ $turno->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label for="filtro_estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="filtro_estado" name="estado">
                    <option value="">Todos</option>
                    <option value="pendiente" @selected($filtros['estado'] === 'pendiente')>Pendiente</option>
                    <option value="iniciado" @selected($filtros['estado'] === 'iniciado')>Iniciada</option>
                    <option value="finalizada" @selected($filtros['estado'] === 'finalizada')>Finalizada</option>
                </select>
            </div>
            <div class="col-6 col-lg-1 d-flex gap-2">
                <button type="submit" class="btn btn-outline-oscuro flex-grow-1" title="Filtrar"><i class="bi bi-funnel"></i></button>
                @if ($hayFiltros)
                    <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="row g-2 align-items-center">
            <div class="col-12 d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="{{ route('panel.dashboard') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-speedometer2 me-1"></i> Ir al Dashboard
                </a>

                {{-- Exportan lo que cumple los filtros actuales, no solo la página visible --}}
                <a href="{{ route('panel.programaciones.exportar', request()->query()) }}" class="btn btn-outline-neutro">
                    <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
                </a>
                <a href="{{ route('panel.programaciones.imprimir', request()->query()) }}" target="_blank" class="btn btn-outline-neutro">
                    <i class="bi bi-printer me-1"></i> Imprimir / PDF
                </a>

                {{-- Plantillas de personal para crear programaciones más rápido --}}
                <a href="{{ route('panel.grupos-personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-people me-1"></i> Grupos de Personal
                </a>

                {{-- Mapa con todas las zonas registradas --}}
                <a href="{{ route('panel.zonas.mapa') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-map me-1"></i> Ver Mapa de Zonas
                </a>

                {{-- Botón Programación Masiva --}}
                <button type="button" class="btn btn-outline-primary" id="btn-programacion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalProgramacionMasiva">
                    <i class="bi bi-calendar-plus me-1"></i> Programación Masiva
                </button>

                {{-- Botón de Edición Masiva --}}
                <button type="button" class="btn btn-outline-oscuro" id="btn-edicion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalEdicionMasiva" disabled>
                    <i class="bi bi-pencil-square me-1"></i> Edición Masiva
                    <span class="badge bg-secondary ms-1" id="contador-seleccionados">0</span>
                </button>

                {{-- Botón Nueva Programación --}}
                <button type="button" class="btn btn-verde" data-crear="modalProgramacion" id="btn-abrir-crear">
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
                        <th scope="col" style="width: 40px;">
                            <input type="checkbox" id="check-todos" class="form-check-input" title="Seleccionar todas">
                        </th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Días y Período</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programaciones as $prog)
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input check-fila" value="{{ $prog->id }}">
                            </td>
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
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse ($prog->ayudantes as $ayu)
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person me-1"></i>{{ $ayu->nombre_completo }}
                                        </span>
                                    @empty
                                        <span class="texto-suave fst-italic">Sin ayudantes</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}
                                </span>
                            </td>
                            <td>
                                <div class="mb-1">
                                    @if (is_array($prog->dias_semana))
                                        @foreach ($prog->dias_semana as $dia)
                                            <span class="badge-dia me-1">{{ substr($dia, 0, 2) }}</span>
                                        @endforeach
                                    @else
                                        <span class="small fw-semibold">{{ $prog->dias_semana }}</span>
                                    @endif
                                </div>
                                <div class="small texto-suave">
                                    {{ $prog->fecha_inicio->format('d/m/Y') }} al {{ $prog->fecha_termino->format('d/m/Y') }}
                                </div>
                            </td>
                            <td>
                                @php
                                    $estadoProg = match ($prog->estado) {
                                        'finalizada' => ['etiqueta-verde', 'Finalizada'],
                                        'iniciado' => ['etiqueta-azul', 'Iniciada'],
                                        default => ['etiqueta-gris', 'Pendiente'],
                                    };
                                @endphp
                                <span class="etiqueta {{ $estadoProg[0] }}">{{ $estadoProg[1] }}</span>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalProgramacionVer" :registro="[
                                        'turno' => $prog->turno ? ($prog->turno->nombre . ' (' . substr($prog->turno->hora_inicio, 0, 5) . ' - ' . substr($prog->turno->hora_fin, 0, 5) . ')') : '—',
                                        'vehiculo' => ($prog->vehiculo->placa ?? '—') . ($prog->vehiculo?->modelo ? ' - ' . $prog->vehiculo->modelo->nombre : ''),
                                        'conductor' => $prog->conductor->nombre_completo ?? '—',
                                        'ayudantes' => $prog->ayudantes->pluck('nombre_completo')->implode(', ') ?: 'Sin ayudantes',
                                        'zona' => $prog->zona->nombre ?? ('Zona #' . $prog->zona_id),
                                        'dias_semana' => is_array($prog->dias_semana) ? implode(', ', $prog->dias_semana) : $prog->dias_semana,
                                        'periodo' => $prog->fecha_inicio->format('d/m/Y') . ' al ' . $prog->fecha_termino->format('d/m/Y'),
                                        'creado_en' => optional($prog->creado_en)->format('d/m/Y H:i') ?? '—',
                                        'actualizado_en' => optional($prog->actualizado_en)->format('d/m/Y H:i') ?? '—',
                                    ]" />

                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-historial"
                                            title="Ver historial de cambios"
                                            data-url="{{ route('panel.programaciones.historial', $prog) }}"
                                            data-titulo="Programación #{{ $prog->id }}">
                                        <i class="bi bi-clock-history"></i>
                                    </button>

                                    @if ($prog->estado !== 'finalizada')
                                    <form method="POST" action="{{ route('panel.programaciones.finalizar', $prog) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-verde" title="Finalizar programación"
                                                data-finalizar data-nombre="Programación #{{ $prog->id }} ({{ $prog->vehiculo->placa ?? '' }} - {{ $prog->turno->nombre ?? '' }})">
                                            <i class="bi bi-check2-circle"></i>
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-editar-prog"
                                            title="Editar programación"
                                            data-prog="{{ json_encode([
                                                'id' => $prog->id,
                                                'turno_id' => $prog->turno_id,
                                                'vehiculo_id' => $prog->vehiculo_id,
                                                'conductor_id' => $prog->conductor_id,
                                                'zona_id' => $prog->zona_id,
                                                'grupo_personal_id' => $prog->grupo_personal_id,
                                                'dias_semana' => $prog->dias_semana,
                                                'fecha_inicio' => $prog->fecha_inicio->format('Y-m-d'),
                                                'fecha_termino' => $prog->fecha_termino->format('Y-m-d'),
                                                'ayudantes' => $prog->ayudantes->pluck('id')->all(),
                                            ]) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <x-boton-eliminar :ruta="route('panel.programaciones.destroy', $prog)"
                                                      :nombre="'Programación #' . $prog->id . ' (' . ($prog->vehiculo->placa ?? '') . ' - ' . ($prog->turno->nombre ?? '') . ')'" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center texto-suave py-4">No hay programaciones registradas.</td>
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

    {{-- ============ MODAL CREAR / EDITAR PROGRAMACIÓN ============ --}}
    <x-modal-crear-editar id="modalProgramacion" titulo="Nueva Programación" titulo-editar="Editar Programación"
                          tamano="modal-lg"
                          :accion="route('panel.programaciones.store')"
                          :base="route('panel.programaciones.index')">

        <div class="row g-3">
            {{-- Grupo de personal: plantilla que precarga el resto del formulario --}}
            <div class="col-12">
                <label for="grupo_personal_id" class="form-label">
                    Grupo de personal <span class="texto-suave fw-normal">(opcional)</span>
                </label>
                <select name="grupo_personal_id" id="grupo_personal_id"
                        class="form-select @error('grupo_personal_id') is-invalid @enderror">
                    <option value="">Sin grupo (programación individual)</option>
                    @foreach ($grupos as $grupo)
                        <option value="{{ $grupo->id }}">{{ $grupo->nombre }}</option>
                    @endforeach
                </select>
                @error('grupo_personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">
                    Al elegir un grupo se precargan zona, turno, vehículo, conductor, ayudantes y días.
                    Puedes cambiarlos antes de validar.
                </div>
            </div>

            {{-- Resumen del grupo elegido: lo que trae de plantilla, tal como está en el formulario --}}
            <div class="col-12 d-none" id="resumenGrupo">
                <div class="row g-2 bg-light border rounded p-2 small">
                    <div class="col-6 col-md-3"><span class="texto-suave d-block">Grupo</span><strong data-resumen="grupo">—</strong></div>
                    <div class="col-6 col-md-3"><span class="texto-suave d-block">Zona</span><strong data-resumen="zona">—</strong></div>
                    <div class="col-6 col-md-3"><span class="texto-suave d-block">Turno</span><strong data-resumen="turno">—</strong></div>
                    <div class="col-6 col-md-3"><span class="texto-suave d-block">Vehículo</span><strong data-resumen="vehiculo">—</strong></div>
                </div>
            </div>

            {{-- Zona (Precarga por Zona) --}}
            <div class="col-12 col-md-6">
                <label for="zona_id" class="form-label">Zona <span class="text-danger">*</span></label>
                <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                    <option value="">Seleccione una zona</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                    @endforeach
                </select>
                @error('zona_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Al cambiar la zona se precargan los recursos operativos.</div>
            </div>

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

            {{-- Conductor (Solo nombre, sin DNI visible) --}}
            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required>
                    <option value="">Seleccione un conductor</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}">
                            {{ $conductor->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Solo personal con contrato vigente y sin vacaciones.</div>
            </div>

            {{-- Ayudantes Dinámicos --}}
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0 fw-semibold">
                        Ayudantes de Recolección <span class="text-danger">*</span>
                    </label>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-agregar-ayudante">
                        <i class="bi bi-plus-circle me-1"></i> Añadir Ayudante
                    </button>
                </div>
                <div class="form-text small texto-suave mb-2">Debe asignar al menos 1 ayudante obligatorio. Puede agregar más con el botón.</div>

                <div id="contenedor-ayudantes">
                    {{-- Fila inicial por defecto --}}
                    <div class="input-group mb-2 fila-ayudante">
                        <select name="ayudantes[]" class="form-select select-ayudante @error('ayudantes') is-invalid @enderror" required>
                            <option value="">Seleccione un ayudante</option>
                            @foreach ($ayudantes as $ayudante)
                                <option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>

                @error('ayudantes')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('ayudantes.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Días de la Semana (Checkboxes Lunes a Domingo) --}}
            <div class="col-12">
                <label class="form-label d-block fw-semibold">Días de Semana <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                    @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $dia)
                        <div class="form-check">
                            <input class="form-check-input check-dia-semana" type="checkbox" name="dias_semana[]"
                                   value="{{ $dia }}" id="dia_{{ $dia }}">
                            <label class="form-check-label fw-semibold small" for="dia_{{ $dia }}">
                                {{ $dia }}
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('dias_semana')
                    <div class="text-danger small mt-1">{{ $message }}</div>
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

            {{-- Validar disponibilidad: Guardar se habilita solo si no hay inconsistencias --}}
            <div class="col-12">
                <button type="button" class="btn btn-outline-oscuro" id="btn-validar-disponibilidad">
                    <i class="bi bi-shield-check me-1"></i> Validar Disponibilidad
                </button>
                <span class="form-text small ms-2">Para poder guardar, primero valida la disponibilidad.</span>
                <div id="resultado-validacion" class="mt-2" aria-live="polite"></div>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- ============ MODAL EDICIÓN MASIVA ============ --}}
    <div class="modal fade" id="modalEdicionMasiva" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('panel.programaciones.actualizacion-masiva') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edición Masiva de Programaciones</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Se actualizarán las <strong><span id="cantidad-modal-masivo">0</span> programaciones</strong> seleccionadas.
                    </div>

                    {{-- Contenedor dinámico de IDs seleccionados --}}
                    <div id="contenedor-ids-masivos"></div>

                    <div class="mb-3">
                        <label for="masivo_turno_id" class="form-label">Cambiar Turno (Opcional)</label>
                        <select name="turno_id" id="masivo_turno_id" class="form-select">
                            <option value="">-- Conservar turno actual --</option>
                            @foreach ($turnos as $turno)
                                <option value="{{ $turno->id }}">{{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="masivo_vehiculo_id" class="form-label">Cambiar Vehículo (Opcional)</label>
                        <select name="vehiculo_id" id="masivo_vehiculo_id" class="form-select">
                            <option value="">-- Conservar vehículo actual --</option>
                            @foreach ($vehiculos as $vehiculo)
                                <option value="{{ $vehiculo->id }}">{{ $vehiculo->placa }} @if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }} @endif</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-verde">Guardar Cambios Masivos</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ MODAL PROGRAMACIÓN MASIVA (CREACIÓN EN LOTE) ============ --}}
    <div class="modal fade" id="modalProgramacionMasiva" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('panel.programaciones.generacion-masiva') }}" class="modal-content" id="formProgramacionMasiva">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-calendar-plus text-primary me-2"></i>Programación Masiva
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small texto-suave mb-3">
                        Crea programaciones en bloque para un período a partir de los Grupos de Personal activos.
                        El sistema validará disponibilidad, feriados, vacaciones y contratos de cada grupo antes de guardar.
                    </p>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="masiva_fecha_inicio" class="form-label small fw-semibold">Fecha de Inicio <span class="text-danger">*</span></label>
                            <input type="date" name="fecha_inicio" id="masiva_fecha_inicio" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="masiva_fecha_termino" class="form-label small fw-semibold">Fecha de Fin <span class="text-danger">*</span></label>
                            <input type="date" name="fecha_termino" id="masiva_fecha_termino" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-semibold mb-0">
                                Grupos de Personal Activos <span class="text-danger">*</span>
                            </label>
                            <div class="form-check form-check-inline mb-0">
                                <input type="checkbox" id="check-todos-grupos-masivos" class="form-check-input">
                                <label for="check-todos-grupos-masivos" class="form-check-label small">Seleccionar todos</label>
                            </div>
                        </div>

                        <div class="border rounded p-2 bg-light overflow-auto" style="max-height: 260px;">
                            @php
                                $gruposActivosParaMasiva = $grupos->where('activo', true);
                            @endphp
                            @forelse ($gruposActivosParaMasiva as $g)
                                <div class="form-check border-bottom pb-2 mb-2 item-grupo-masivo">
                                    <input type="checkbox" name="grupo_ids[]" value="{{ $g->id }}"
                                           id="grupo_masivo_{{ $g->id }}" class="form-check-input check-grupo-masivo">
                                    <label for="grupo_masivo_{{ $g->id }}" class="form-check-label d-block ms-1">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                                            <strong class="text-dark">{{ $g->nombre }}</strong>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                {{ $g->turno->nombre }} ({{ substr($g->turno->hora_inicio, 0, 5) }}-{{ substr($g->turno->hora_fin, 0, 5) }})
                                            </span>
                                        </div>
                                        <div class="small texto-suave mt-1">
                                            <span class="me-2"><i class="bi bi-geo-alt me-1"></i>{{ $g->zona->nombre }}</span>
                                            <span class="me-2"><i class="bi bi-truck me-1"></i>{{ $g->vehiculo->placa }}</span>
                                            <span class="me-2"><i class="bi bi-person-badge me-1"></i>{{ $g->conductor->nombre_legible }}</span>
                                        </div>
                                        <div class="mt-1">
                                            @foreach ((array) $g->dias_semana as $dia)
                                                <span class="badge bg-light text-dark border me-1" style="font-size: 0.7rem;">{{ mb_substr($dia, 0, 3) }}</span>
                                            @endforeach
                                        </div>
                                    </label>
                                </div>
                            @empty
                                <div class="text-center py-3 texto-suave small">
                                    No hay grupos de personal activos registrados.
                                    <a href="{{ route('panel.grupos-personal.index') }}">Crear un grupo</a> primero.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-outline-primary" id="btn-validar-disponibilidad-masiva">
                            <i class="bi bi-shield-check me-1"></i> Validar Disponibilidad Masiva
                        </button>
                    </div>

                    <div id="resultado-validacion-masiva"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-verde" id="btn-guardar-masiva" disabled>
                        <i class="bi bi-check-lg me-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ MODAL HISTORIAL DE CAMBIOS ============ --}}
    <div class="modal fade" id="modalHistorial" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Historial de cambios <span class="texto-suave fw-normal" id="historial-titulo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="historial-contenido"></div>
            </div>
        </div>
    </div>

    {{-- ============ MODAL VER DETALLE ============ --}}
    <x-modal-detalle id="modalProgramacionVer" titulo="Detalle de Programación" tamano="modal-lg">
        <dl class="row mb-0">
            <dt class="col-sm-4 texto-suave">Turno:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="turno"></dd>

            <dt class="col-sm-4 texto-suave">Vehículo Asignado:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="vehiculo"></dd>

            <dt class="col-sm-4 texto-suave">Conductor:</dt>
            <dd class="col-sm-8" data-campo="conductor"></dd>

            <dt class="col-sm-4 texto-suave">Ayudantes:</dt>
            <dd class="col-sm-8" data-campo="ayudantes"></dd>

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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Catálogo de opciones de ayudantes disponibles
        const opcionesAyudantesHtml = `@foreach ($ayudantes as $ayudante)<option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}</option>@endforeach`;

        const contenedorAyudantes = document.getElementById('contenedor-ayudantes');
        const btnAgregarAyudante = document.getElementById('btn-agregar-ayudante');

        function actualizarBotonesEliminar() {
            const filas = contenedorAyudantes.querySelectorAll('.fila-ayudante');
            filas.forEach(fila => {
                const btn = fila.querySelector('.btn-eliminar-ayudante');
                if (btn) {
                    btn.disabled = filas.length <= 1;
                }
            });
        }

        // Agregar fila de ayudante dinámico
        btnAgregarAyudante.addEventListener('click', function () {
            const div = document.createElement('div');
            div.className = 'input-group mb-2 fila-ayudante';
            div.innerHTML = `
                <select name="ayudantes[]" class="form-select select-ayudante" required>
                    <option value="">Seleccione un ayudante</option>
                    ${opcionesAyudantesHtml}
                </select>
                <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante">
                    <i class="bi bi-trash"></i>
                </button>
            `;
            contenedorAyudantes.appendChild(div);
            actualizarBotonesEliminar();
        });

        // Quitar fila de ayudante
        contenedorAyudantes.addEventListener('click', function (e) {
            if (e.target.closest('.btn-eliminar-ayudante')) {
                const filas = contenedorAyudantes.querySelectorAll('.fila-ayudante');
                if (filas.length > 1) {
                    e.target.closest('.fila-ayudante').remove();
                    actualizarBotonesEliminar();
                }
            }
        });

        actualizarBotonesEliminar();

        // Limpiar ayudantes y checkboxes al abrir crear
        const btnAbrirCrear = document.getElementById('btn-abrir-crear');
        if (btnAbrirCrear) {
            btnAbrirCrear.addEventListener('click', function () {
                // Dejar solo 1 select de ayudante
                contenedorAyudantes.innerHTML = `
                    <div class="input-group mb-2 fila-ayudante">
                        <select name="ayudantes[]" class="form-select select-ayudante" required>
                            <option value="">Seleccione un ayudante</option>
                            ${opcionesAyudantesHtml}
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;
                actualizarBotonesEliminar();

                // Desmarcar todos los días
                document.querySelectorAll('.check-dia-semana').forEach(chk => chk.checked = false);
            });
        }

        // Cargar datos en edición (ayudantes dinámicos y checkboxes de días)
        document.querySelectorAll('.btn-editar-prog').forEach(btn => {
            btn.addEventListener('click', function () {
                const datos = JSON.parse(btn.dataset.prog);
                const modalEl = document.getElementById('modalProgramacion');

                // Primero se abre el modal (limpia, pone el modo editar y rellena los campos simples);
                // los días y los ayudantes se marcan después porque abrirModal los deja vacíos.
                abrirModal(modalEl, datos);

                // Rellenar checkboxes de días
                const dias = Array.isArray(datos.dias_semana) ? datos.dias_semana : [];
                document.querySelectorAll('.check-dia-semana').forEach(chk => {
                    chk.checked = dias.includes(chk.value);
                });

                // Rellenar ayudantes dinámicos
                const ayudanteIds = Array.isArray(datos.ayudantes) ? datos.ayudantes : [];
                contenedorAyudantes.innerHTML = '';

                if (ayudanteIds.length === 0) {
                    ayudanteIds.push('');
                }

                ayudanteIds.forEach((id, idx) => {
                    const div = document.createElement('div');
                    div.className = 'input-group mb-2 fila-ayudante';
                    div.innerHTML = `
                        <select name="ayudantes[]" class="form-select select-ayudante" required>
                            <option value="">Seleccione un ayudante</option>
                            ${opcionesAyudantesHtml}
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" ${ayudanteIds.length <= 1 ? 'disabled' : ''}>
                            <i class="bi bi-trash"></i>
                        </button>
                    `;
                    const select = div.querySelector('select');
                    select.value = id;
                    contenedorAyudantes.appendChild(div);
                });

                actualizarBotonesEliminar();
            });
        });

        // ============ PRECARGA POR ZONA ============
        const selectZona = document.getElementById('zona_id');
        if (selectZona) {
            selectZona.addEventListener('change', function () {
                const zonaId = this.value;
                if (!zonaId) return;

                const fechaInicio = document.getElementById('fecha_inicio').value || '';
                const fechaTermino = document.getElementById('fecha_termino').value || '';

                fetch(`/panel/programaciones/datos-zona/${zonaId}?fecha_inicio=${fechaInicio}&fecha_termino=${fechaTermino}`)
                    .then(res => res.json())
                    .then(data => {
                        // Actualizar conductores si vienen del servidor
                        if (data.conductores && data.conductores.length > 0) {
                            const selConductor = document.getElementById('conductor_id');
                            const actualConductor = selConductor.value;
                            selConductor.innerHTML = '<option value="">Seleccione un conductor</option>';
                            data.conductores.forEach(c => {
                                const opt = document.createElement('option');
                                opt.value = c.id;
                                opt.textContent = c.nombre;
                                if (String(c.id) === String(actualConductor)) opt.selected = true;
                                selConductor.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error('Error precargando datos de zona:', err));
            });
        }

        // ============ GRUPOS DE PERSONAL Y VALIDAR DISPONIBILIDAD ============
        @php
            $gruposParaJs = $grupos->mapWithKeys(fn ($grupo) => [$grupo->id => [
                'zona' => ['id' => $grupo->zona_id, 'texto' => $grupo->zona->nombre],
                'turno' => ['id' => $grupo->turno_id, 'texto' => $grupo->turno->nombre],
                'vehiculo' => ['id' => $grupo->vehiculo_id, 'texto' => $grupo->vehiculo->placa],
                'conductor' => ['id' => $grupo->conductor_id, 'texto' => $grupo->conductor->nombre_completo],
                'ayudantes' => $grupo->ayudantes->map(fn ($a) => ['id' => $a->id, 'texto' => $a->nombre_completo])->values(),
                'dias' => $grupo->dias_semana,
            ]]);
        @endphp
        const gruposPersonal = @json($gruposParaJs);

        const modalProg = document.getElementById('modalProgramacion');
        const formProg = modalProg.querySelector('form');
        const btnGuardarProg = formProg.querySelector('button[type="submit"]');
        const btnValidar = document.getElementById('btn-validar-disponibilidad');
        const resultadoValidacion = document.getElementById('resultado-validacion');

        /** Deja el formulario sin resultado de validación y con Guardar bloqueado (al abrirlo o antes de validar). */
        function reiniciarValidacion() {
            btnGuardarProg.disabled = true;
            resultadoValidacion.replaceChildren();
        }

        /**
         * Cualquier cambio en el formulario obliga a validar de nuevo antes de guardar. Si ya había un resultado
         * a la vista, en su lugar queda el aviso de que los datos cambiaron.
         */
        function invalidarValidacion() {
            btnGuardarProg.disabled = true;

            if (resultadoValidacion.querySelector('[data-aviso-cambio]')) {
                return;
            }

            const habiaResultado = resultadoValidacion.children.length > 0;
            resultadoValidacion.replaceChildren();

            if (habiaResultado) {
                const caja = document.createElement('div');
                caja.className = 'alert alert-info py-2 mb-2';
                caja.dataset.avisoCambio = '1';
                caja.textContent = 'Los datos han cambiado. Valida la disponibilidad nuevamente.';
                resultadoValidacion.appendChild(caja);
            }
        }

        /** Si el recurso del grupo no está en la lista (por ejemplo, contrato aún no vigente hoy), se agrega para que la validación decida. */
        function asegurarOpcion(select, recurso) {
            if (![...select.options].some(o => o.value === String(recurso.id))) {
                select.appendChild(new Option(recurso.texto, recurso.id));
            }
            select.value = recurso.id;
        }

        function agregarFilaAyudante(recurso, unico) {
            const div = document.createElement('div');
            div.className = 'input-group mb-2 fila-ayudante';
            div.innerHTML = `
                <select name="ayudantes[]" class="form-select select-ayudante" required>
                    <option value="">Seleccione un ayudante</option>
                    ${opcionesAyudantesHtml}
                </select>
                <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" ${unico ? 'disabled' : ''}>
                    <i class="bi bi-trash"></i>
                </button>
            `;
            asegurarOpcion(div.querySelector('select'), recurso);
            contenedorAyudantes.appendChild(div);
        }

        // Al elegir un grupo (solo si lo hace el usuario: el modal también dispara "change" al rellenarse en edición)
        document.getElementById('grupo_personal_id').addEventListener('change', function (evento) {
            const grupo = gruposPersonal[this.value];
            if (!evento.isTrusted || !grupo) return;

            asegurarOpcion(document.getElementById('zona_id'), grupo.zona);
            asegurarOpcion(document.getElementById('turno_id'), grupo.turno);
            asegurarOpcion(document.getElementById('vehiculo_id'), grupo.vehiculo);
            asegurarOpcion(document.getElementById('conductor_id'), grupo.conductor);

            contenedorAyudantes.innerHTML = '';
            grupo.ayudantes.forEach(ayudante => agregarFilaAyudante(ayudante, grupo.ayudantes.length <= 1));
            actualizarBotonesEliminar();

            document.querySelectorAll('.check-dia-semana').forEach(chk => {
                chk.checked = grupo.dias.includes(chk.value);
            });
        });

        function mostrarResultado(tipo, titulo, lineas) {
            const caja = document.createElement('div');
            caja.className = `alert alert-${tipo} py-2 mb-2`;
            const encabezado = document.createElement('div');
            encabezado.className = 'fw-semibold';
            encabezado.textContent = titulo;
            caja.appendChild(encabezado);

            if (lineas.length > 0) {
                const lista = document.createElement('ul');
                lista.className = 'mb-0 small';
                lineas.forEach(linea => {
                    const item = document.createElement('li');
                    item.textContent = linea;
                    lista.appendChild(item);
                });
                caja.appendChild(lista);
            }
            resultadoValidacion.appendChild(caja);
        }

        /** Sugerencias de reemplazo: cada una con un texto y, si hay a quién proponer, un botón para aplicarla. */
        function mostrarSugerencias(sugerencias) {
            const caja = document.createElement('div');
            caja.className = 'alert alert-info py-2 mb-2';

            const encabezado = document.createElement('div');
            encabezado.className = 'fw-semibold';
            encabezado.textContent = 'Sugerencias:';
            caja.appendChild(encabezado);

            const lista = document.createElement('ul');
            lista.className = 'mb-0 small';

            sugerencias.forEach((sugerencia) => {
                const item = document.createElement('li');
                item.className = 'mb-1';
                item.append(sugerencia.texto);

                if (sugerencia.por_id) {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'btn btn-sm btn-outline-primary py-0 ms-2';
                    boton.textContent = 'Aplicar';
                    boton.addEventListener('click', () => aplicarSugerencia(sugerencia));
                    item.appendChild(boton);
                }

                lista.appendChild(item);
            });

            caja.appendChild(lista);
            resultadoValidacion.appendChild(caja);
        }

        /** Cambia en el formulario a la persona con problemas por la que se propone y vuelve a validar. */
        function aplicarSugerencia(sugerencia) {
            const reemplazo = { id: sugerencia.por_id, texto: sugerencia.por_nombre };

            if (sugerencia.rol === 'conductor') {
                asegurarOpcion(document.getElementById('conductor_id'), reemplazo);
            } else {
                const select = [...contenedorAyudantes.querySelectorAll('select')].find((s) => s.value === String(sugerencia.reemplazar_id));
                if (!select) return;
                asegurarOpcion(select, reemplazo);
            }

            btnValidar.click();
        }

        /** Con un grupo elegido muestra su resumen con lo que hay ahora en el formulario. */
        const cajaResumenGrupo = document.getElementById('resumenGrupo');

        function actualizarResumenDelGrupo() {
            const grupo = document.getElementById('grupo_personal_id');
            cajaResumenGrupo.classList.toggle('d-none', grupo.value === '');

            if (grupo.value === '') return;

            const textoDe = (id) => document.getElementById(id).selectedOptions[0]?.textContent.replace(/\s+/g, ' ').trim() || '—';
            const escribir = (campo, texto) => { cajaResumenGrupo.querySelector(`[data-resumen="${campo}"]`).textContent = texto; };

            escribir('grupo', grupo.selectedOptions[0].textContent.trim());
            escribir('zona', textoDe('zona_id'));
            escribir('turno', textoDe('turno_id'));
            escribir('vehiculo', textoDe('vehiculo_id'));
        }

        btnValidar.addEventListener('click', async function () {
            btnValidar.disabled = true;
            reiniciarValidacion();

            const datos = new FormData(formProg);
            datos.delete('_method'); // la ruta de validación es POST aunque se esté editando
            datos.set('programacion_id', formProg.elements['registro_id'].value);

            try {
                const respuesta = await fetch(@json(route('panel.programaciones.validar-disponibilidad')), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: datos,
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok) {
                    throw new Error(resultado.message || 'No se pudo validar.');
                }

                if (!resultado.valido) {
                    mostrarResultado('danger', 'Hay errores que corregir:', resultado.errores);

                    if (resultado.sugerencias?.length > 0) {
                        mostrarSugerencias(resultado.sugerencias);
                    }
                    return;
                }

                mostrarResultado('success', `Disponibilidad confirmada: ${resultado.dias_de_recoleccion} día(s) de recolección. Ya puedes guardar.`, []);

                if (resultado.feriados_excluidos.length > 0) {
                    mostrarResultado(
                        'warning',
                        'Estos feriados quedan fuera del calendario (no se recolecta ese día):',
                        resultado.feriados_excluidos.map(f => `${f.fecha_texto} — ${f.descripcion}`),
                    );
                }

                btnGuardarProg.disabled = false;
            } catch (error) {
                mostrarResultado('danger', error.message || 'No se pudo validar la disponibilidad.', []);
            } finally {
                btnValidar.disabled = false;
            }
        });

        formProg.addEventListener('input', invalidarValidacion);
        formProg.addEventListener('change', invalidarValidacion);
        formProg.addEventListener('change', actualizarResumenDelGrupo);
        modalProg.addEventListener('show.bs.modal', reiniciarValidacion);
        contenedorAyudantes.addEventListener('click', evento => {
            if (evento.target.closest('.btn-eliminar-ayudante')) invalidarValidacion();
        });
        btnAgregarAyudante.addEventListener('click', () => invalidarValidacion());
        reiniciarValidacion();

        // ============ EDICIÓN MASIVA ============
        const checkTodos = document.getElementById('check-todos');
        const checksFila = document.querySelectorAll('.check-fila');
        const btnEdicionMasiva = document.getElementById('btn-edicion-masiva');
        const contadorSeleccionados = document.getElementById('contador-seleccionados');
        const cantidadModalMasivo = document.getElementById('cantidad-modal-masivo');
        const contenedorIdsMasivos = document.getElementById('contenedor-ids-masivos');

        function actualizarSeleccionMasiva() {
            const seleccionados = Array.from(checksFila).filter(c => c.checked).map(c => c.value);
            const total = seleccionados.length;

            contadorSeleccionados.textContent = total;
            cantidadModalMasivo.textContent = total;
            btnEdicionMasiva.disabled = total === 0;

            contenedorIdsMasivos.innerHTML = '';
            seleccionados.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'programacion_ids[]';
                input.value = id;
                contenedorIdsMasivos.appendChild(input);
            });
        }

        if (checkTodos) {
            checkTodos.addEventListener('change', function () {
                checksFila.forEach(c => c.checked = checkTodos.checked);
                actualizarSeleccionMasiva();
            });
        }

        checksFila.forEach(c => {
            c.addEventListener('change', function () {
                if (!c.checked && checkTodos) checkTodos.checked = false;
                actualizarSeleccionMasiva();
            });
        });

        // ============ PROGRAMACIÓN MASIVA (CREACIÓN EN LOTE) ============
        const formMasiva = document.getElementById('formProgramacionMasiva');
        if (formMasiva) {
            const btnValidarMasiva = document.getElementById('btn-validar-disponibilidad-masiva');
            const btnGuardarMasiva = document.getElementById('btn-guardar-masiva');
            const resValidacionMasiva = document.getElementById('resultado-validacion-masiva');
            const checkTodosGrupos = document.getElementById('check-todos-grupos-masivos');
            const checksGrupos = formMasiva.querySelectorAll('.check-grupo-masivo');

            function invalidarMasiva() {
                btnGuardarMasiva.disabled = true;
                if (resValidacionMasiva.children.length > 0 && !resValidacionMasiva.querySelector('[data-aviso]')) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-info py-2 small mb-0" data-aviso="1">
                            <i class="bi bi-info-circle me-1"></i> Los datos han cambiado. Valida la disponibilidad masiva nuevamente.
                        </div>
                    `;
                }
            }

            if (checkTodosGrupos) {
                checkTodosGrupos.addEventListener('change', function () {
                    checksGrupos.forEach(c => c.checked = checkTodosGrupos.checked);
                    invalidarMasiva();
                });
            }

            checksGrupos.forEach(c => {
                c.addEventListener('change', function () {
                    if (!c.checked && checkTodosGrupos) checkTodosGrupos.checked = false;
                    invalidarMasiva();
                });
            });

            formMasiva.querySelector('#masiva_fecha_inicio')?.addEventListener('input', invalidarMasiva);
            formMasiva.querySelector('#masiva_fecha_termino')?.addEventListener('input', invalidarMasiva);

            btnValidarMasiva.addEventListener('click', async function () {
                const inicio = formMasiva.querySelector('#masiva_fecha_inicio').value;
                const fin = formMasiva.querySelector('#masiva_fecha_termino').value;
                const seleccionados = Array.from(checksGrupos).filter(c => c.checked);

                if (!inicio || !fin) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-warning py-2 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i> Debes ingresar la fecha de inicio y fecha de fin.
                        </div>
                    `;
                    return;
                }

                if (seleccionados.length === 0) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-warning py-2 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i> Debes seleccionar al menos un grupo de personal.
                        </div>
                    `;
                    return;
                }

                btnValidarMasiva.disabled = true;
                btnValidarMasiva.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Validando...';
                resValidacionMasiva.replaceChildren();

                const formData = new FormData(formMasiva);

                try {
                    const resp = await fetch(@json(route('panel.programaciones.validar-masiva')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    const datos = await resp.json();

                    if (!resp.ok) {
                        throw new Error(datos.message || 'Error en la validación.');
                    }

                    if (!datos.valido) {
                        const lista = (datos.errores || []).map(e => `<li>${e}</li>`).join('');
                        resValidacionMasiva.innerHTML = `
                            <div class="alert alert-danger py-2 mb-0">
                                <div class="fw-semibold small"><i class="bi bi-x-circle me-1"></i> Conflictos detectados en los grupos:</div>
                                <ul class="mb-0 small ps-3 mt-1">${lista}</ul>
                            </div>
                        `;
                        btnGuardarMasiva.disabled = true;
                    } else {
                        let html = `
                            <div class="alert alert-success py-2 mb-2">
                                <div class="fw-semibold small">
                                    <i class="bi bi-check-circle me-1"></i> ¡Disponibilidad confirmada!
                                </div>
                                <div class="small">
                                    Se verificaron <strong>${datos.total_grupos}</strong> grupos de personal sin conflictos. Ya puedes guardar.
                                </div>
                            </div>
                        `;

                        if (datos.feriados_excluidos && datos.feriados_excluidos.length > 0) {
                            const listaFeriados = datos.feriados_excluidos.map(f => `<li>${f.fecha_texto} — ${f.descripcion}</li>`).join('');
                            html += `
                                <div class="alert alert-warning py-2 mb-0">
                                    <div class="fw-semibold small"><i class="bi bi-flag me-1"></i> Feriados oficiales excluidos de la recolección:</div>
                                    <ul class="mb-0 small ps-3 mt-1">${listaFeriados}</ul>
                                </div>
                            `;
                        }

                        resValidacionMasiva.innerHTML = html;
                        btnGuardarMasiva.disabled = false;
                    }
                } catch (err) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-danger py-2 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i> ${err.message || 'Error al validar disponibilidad masiva.'}
                        </div>
                    `;
                    btnGuardarMasiva.disabled = true;
                } finally {
                    btnValidarMasiva.disabled = false;
                    btnValidarMasiva.innerHTML = '<i class="bi bi-shield-check me-1"></i> Validar Disponibilidad Masiva';
                }
            });
        }
    });
</script>
@endpush

@push('scripts')
<script>
    (() => {
        const ETIQUETAS = { creada: 'Creada', modificada: 'Modificada', iniciada: 'Iniciada', finalizada: 'Finalizada' };
        const COLORES = { creada: 'success', modificada: 'primary', iniciada: 'info', finalizada: 'dark' };

        function linea(texto, clase = '') {
            const div = document.createElement('div');
            div.className = clase;
            div.textContent = texto;
            return div;
        }

        function tarjeta(registro) {
            const caja = document.createElement('div');
            caja.className = 'border rounded p-3 mb-3';

            const cabecera = document.createElement('div');
            cabecera.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 mb-1';
            const insignia = document.createElement('span');
            insignia.className = `badge text-bg-${COLORES[registro.accion] ?? 'secondary'}`;
            insignia.textContent = ETIQUETAS[registro.accion] ?? registro.accion;
            cabecera.append(insignia, linea(`${registro.fecha} · ${registro.usuario}`, 'small texto-suave'));
            caja.appendChild(cabecera);

            if (registro.detalle) {
                caja.appendChild(linea(registro.detalle, 'small'));
            }

            registro.cambios.forEach((cambio) => {
                const fila = document.createElement('div');
                fila.className = 'small mt-1';
                const campo = document.createElement('strong');
                campo.textContent = `${cambio.campo}: `;
                fila.appendChild(campo);

                if (cambio.antes === null) {
                    fila.append(cambio.despues);
                } else {
                    const antes = document.createElement('span');
                    antes.className = 'text-decoration-line-through texto-suave';
                    antes.textContent = cambio.antes;
                    fila.append(antes, ' → ', cambio.despues);
                }
                caja.appendChild(fila);
            });

            return caja;
        }

        document.addEventListener('click', async (evento) => {
            const boton = evento.target.closest('.btn-historial');
            if (!boton) return;

            const contenido = document.getElementById('historial-contenido');
            document.getElementById('historial-titulo').textContent = `· ${boton.dataset.titulo}`;
            contenido.replaceChildren(linea('Cargando…', 'texto-suave'));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();

            try {
                const respuesta = await fetch(boton.dataset.url, { headers: { Accept: 'application/json' } });
                if (!respuesta.ok) throw new Error();
                const registros = await respuesta.json();

                contenido.replaceChildren(...(registros.length
                    ? registros.map(tarjeta)
                    : [linea('Esta programación aún no tiene cambios registrados.', 'texto-suave')]));
            } catch (error) {
                contenido.replaceChildren(linea('No se pudo cargar el historial.', 'text-danger'));
            }
        });

        document.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-finalizar]');
            if (!boton) return;

            evento.preventDefault();

            Swal.fire({
                title: '¿Finalizar programación?',
                text: `${boton.dataset.nombre} ya no admitirá cambios ni recorridos.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, finalizar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#16A34A',
            }).then((resultado) => {
                if (resultado.isConfirmed) {
                    boton.closest('form').submit();
                }
            });
        });
    })();
</script>
@endpush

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

    @if ($errors->has('edicion_masiva'))
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold"><i class="bi bi-x-circle me-1"></i> No se aplicó la edición masiva:</div>
            <ul class="mb-0 small">
                @foreach ($errors->get('edicion_masiva') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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
                    <option value="reprogramado" @selected($filtros['estado'] === 'reprogramado')>Reprogramado</option>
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

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            {{-- Consultar y sacar la información: plantillas, Excel e impresión --}}
            <div class="d-flex flex-wrap gap-2">
                {{-- Plantillas de personal para crear programaciones más rápido --}}
                <a href="{{ route('panel.grupos-personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-people me-1"></i> Grupos de Personal
                </a>
                <a href="{{ route('panel.zonas.mapa') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-map me-1"></i> Ver Mapa de Zonas
                </a>

                {{-- Exportan lo que cumple los filtros actuales, no solo la página visible --}}
                <a href="{{ route('panel.programaciones.exportar', request()->query()) }}" class="btn btn-outline-neutro">
                    <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
                </a>
                <a href="{{ route('panel.programaciones.imprimir', request()->query()) }}" target="_blank" class="btn btn-outline-neutro">
                    <i class="bi bi-printer me-1"></i> Imprimir / PDF
                </a>
            </div>

            {{-- Crear y modificar programaciones; la acción principal va al final --}}
            <div class="d-flex flex-wrap gap-2">
                {{-- Botón de Edición Masiva --}}
                <button type="button" class="btn btn-outline-oscuro" id="btn-edicion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalEdicionMasiva" disabled>
                    <i class="bi bi-pencil-square me-1"></i> Edición Masiva
                    <span class="badge bg-secondary ms-1" id="contador-seleccionados">0</span>
                </button>

                {{-- Botón Programación Masiva --}}
                <button type="button" class="btn btn-outline-primary" id="btn-programacion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalProgramacionMasiva">
                    <i class="bi bi-calendar-plus me-1"></i> Programación Masiva
                </button>

                {{-- Botón Nueva Programación --}}
                <button type="button" class="btn btn-verde" data-crear="modalProgramacion" id="btn-abrir-crear">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Programación
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE PROGRAMACIONES: UNA FILA POR CADA DÍA (LÍNEA DEL DETALLE) ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <span class="small texto-suave">
                <i class="bi bi-info-circle me-1"></i>Cada fila es un día de recolección. Las programaciones más recientes van primero y sus días en orden de fecha.
            </span>
            <span class="small texto-suave">
                Mostrando {{ $lineas->firstItem() ?? 0 }}–{{ $lineas->lastItem() ?? 0 }} de {{ $lineas->total() }} registros
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col" style="width: 40px;">
                            <input type="checkbox" id="check-todos" class="form-check-input" title="Seleccionar todas las de esta página (no finalizadas)">
                        </th>
                        <th scope="col">Programación</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Estado del día</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lineas as $linea)
                        @php
                            $prog = $linea->programacion;
                            $posicion = $prog->recorridos->search(fn ($dia) => $dia->id === $linea->id) + 1;
                            $iniciaProgramacion = $loop->first || $lineas[$loop->index - 1]->programacion_id !== $linea->programacion_id;
                            $estadoProg = match ($prog->estado) {
                                'finalizada' => ['etiqueta-verde', 'Finalizada'],
                                'iniciado' => ['etiqueta-azul', 'Iniciada'],
                                'reprogramado' => ['etiqueta-ambar', 'Reprogramado'],
                                default => ['etiqueta-gris', 'Pendiente'],
                            };
                            $estadoDia = match ($linea->estado) {
                                'en_curso' => ['etiqueta-azul', 'En curso'],
                                'completado' => ['etiqueta-verde', 'Completado'],
                                'cancelado' => ['etiqueta-roja', 'Cancelado'],
                                default => $linea->fecha_ejecucion->isBefore(today())
                                    ? ['etiqueta-ambar', 'No realizado']
                                    : ['etiqueta-gris', 'Pendiente'],
                            };
                        @endphp
                        {{-- Una línea gruesa separa una programación de la siguiente --}}
                        <tr @class(['table-primary' => $linea->fecha_ejecucion->isToday()])
                            @style(['border-top: 2px solid #94a3b8' => $iniciaProgramacion && ! $loop->first])>
                            <td>
                                @if ($prog->estado !== 'finalizada')
                                    <input type="checkbox" class="form-check-input check-fila" value="{{ $prog->id }}"
                                           title="Selecciona la programación #{{ $prog->id }} (todos sus días)">
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-bold">#{{ $prog->id }} <span class="texto-suave fw-normal">· día {{ $posicion }} de {{ $prog->recorridos->count() }}</span></div>
                                <span class="etiqueta {{ $estadoProg[0] }}" style="font-size: 0.7rem;">{{ $estadoProg[1] }}</span>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $linea->fecha_ejecucion->format('d/m/Y') }}</div>
                                <div class="small texto-suave">{{ ucfirst($linea->fecha_ejecucion->locale('es')->dayName) }}</div>
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-semibold">{{ $prog->turno->nombre ?? '—' }}</span>
                                @if ($prog->turno)
                                    <div class="small texto-suave">{{ substr($prog->turno->hora_inicio, 0, 5) }} - {{ substr($prog->turno->hora_fin, 0, 5) }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border fw-bold">
                                    <i class="bi bi-truck me-1"></i>{{ $prog->vehiculo->placa ?? '—' }}
                                </span>
                            </td>
                            <td class="small fw-semibold">{{ $linea->conductor?->nombre_completo ?? '—' }}</td>
                            <td class="small">
                                @forelse ($linea->ayudantes as $ayu)
                                    <div class="text-nowrap"><i class="bi bi-person me-1 texto-suave"></i>{{ $ayu->nombre_completo }}</div>
                                @empty
                                    <span class="texto-suave fst-italic">Sin ayudantes</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul text-nowrap">{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}</span>
                            </td>
                            <td class="text-nowrap">
                                <span class="etiqueta {{ $estadoDia[0] }}">{{ $estadoDia[1] }}</span>
                                @if ($linea->hora_inicio_real)
                                    <div class="small texto-suave">{{ $linea->hora_inicio_real->format('H:i') }} – {{ $linea->hora_fin_real?->format('H:i') ?? '…' }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-ver-prog"
                                            title="Ver detalle de la programación #{{ $prog->id }}"
                                            data-id="{{ $prog->id }}"
                                            data-url="{{ route('panel.programaciones.show', $prog) }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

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

                                    {{-- Botón Modificar Programación (Cesta de Cambios) --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-modificar-prog btn-editar-prog"
                                            title="Modificar programación (Cesta de Cambios)"
                                            data-id="{{ $prog->id }}"
                                            data-url="{{ route('panel.programaciones.modificar-cesta', $prog) }}"
                                            data-turno-id="{{ $prog->turno_id }}"
                                            data-turno-nombre="{{ $prog->turno ? ($prog->turno->nombre . ' (' . substr($prog->turno->hora_inicio, 0, 5) . ' - ' . substr($prog->turno->hora_fin, 0, 5) . ')') : '—' }}"
                                            data-vehiculo-id="{{ $prog->vehiculo_id }}"
                                            data-vehiculo-placa="{{ $prog->vehiculo->placa ?? '—' }}@if ($prog->vehiculo?->modelo) - {{ $prog->vehiculo->modelo->nombre }}@endif"
                                            data-conductor-id="{{ $prog->conductor_id }}"
                                            data-conductor-nombre="{{ $prog->conductor->nombre_completo ?? '—' }}"
                                            data-ayudantes="{{ json_encode($prog->ayudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo])->values()) }}"
                                            data-zona="{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}"
                                            data-dias="{{ is_array($prog->dias_semana) ? implode(', ', $prog->dias_semana) : $prog->dias_semana }}"
                                            data-periodo="{{ $prog->fecha_inicio->format('d/m/Y') . ' al ' . $prog->fecha_termino->format('d/m/Y') }}"
                                            data-estado="{{ $estadoProg[1] }}"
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
                                                      :nombre="'Programación #' . $prog->id . ' (' . ($prog->vehiculo->placa ?? '') . ' - ' . ($prog->turno->nombre ?? '') . ') y todos sus días'" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center texto-suave py-4">No hay programaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($lineas->hasPages())
        <div class="mt-4">
            {{ $lineas->links() }}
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
                        <div class="mt-1">Solo cambian sus <strong>días pendientes desde hoy</strong>; los días ya realizados o en curso se conservan.
                            Las programaciones que cambien pasarán al estado <strong>Reprogramado</strong>.</div>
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
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <form method="POST" action="{{ route('panel.programaciones.generacion-masiva') }}" class="modal-content" id="formProgramacionMasiva">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-calendar-plus text-primary me-2"></i>Programación Masiva
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <p class="small texto-suave mb-3">
                        Configura y crea programaciones en bloque para un período a partir de los Grupos de Personal activos.
                        Puedes ajustar el personal asignado directamente en las tarjetas de cada grupo antes de generar la programación masiva.
                    </p>

                    {{-- Fase 1: Filtro Superior con Feriados Asíncronos y Filtro por Turno --}}
                    <div class="p-3 rounded bg-light border mb-4">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label for="masiva_fecha_inicio" class="form-label small fw-semibold">Fecha de Inicio <span class="text-danger">*</span></label>
                                <input type="date" name="fecha_inicio" id="masiva_fecha_inicio" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label for="masiva_fecha_termino" class="form-label small fw-semibold">Fecha de Fin <span class="text-danger">*</span></label>
                                <input type="date" name="fecha_termino" id="masiva_fecha_termino" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="masiva_feriados_rango" class="form-label small fw-semibold">Días Feriados en el Rango Seleccionado</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-muted"><i class="bi bi-flag"></i></span>
                                    <input type="text" id="masiva_feriados_rango" class="form-control form-control-sm bg-white" readonly
                                           placeholder="Elija fechas para consultar feriados...">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="small fw-semibold text-muted">Filtrar Turno:</span>
                                <div class="btn-group btn-group-sm" role="group" id="grupo-filtro-turnos-masiva">
                                    <button type="button" class="btn btn-primary active btn-filtro-turno" data-turno="todos">Todos</button>
                                    <button type="button" class="btn btn-outline-primary btn-filtro-turno" data-turno="mañana">Mañana</button>
                                    <button type="button" class="btn btn-outline-primary btn-filtro-turno" data-turno="tarde">Tarde</button>
                                    <button type="button" class="btn btn-outline-primary btn-filtro-turno" data-turno="noche">Noche</button>
                                </div>
                            </div>
                            <div class="form-check mb-0">
                                <input type="checkbox" id="check-todos-grupos-masivos" class="form-check-input">
                                <label for="check-todos-grupos-masivos" class="form-check-label small fw-semibold cursor-pointer">Seleccionar todos los visibles</label>
                            </div>
                        </div>
                    </div>

                    {{-- Fase 1: Tarjetas de Grupos (UI Dinámica) con Edición en Línea --}}
                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label small fw-semibold mb-0">
                            Grupos de Personal Activos <span class="text-danger">*</span>
                        </label>
                        <span class="small text-muted" id="contador-grupos-visibles"></span>
                    </div>

                    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3 mb-3" id="contenedor-tarjetas-grupos" style="max-height: 480px; overflow-y: auto;">
                        @php
                            $gruposActivosParaMasiva = $grupos->where('activo', true);
                        @endphp
                        @forelse ($gruposActivosParaMasiva as $g)
                            @php
                                $nombreTurno = mb_strtolower($g->turno->nombre ?? '');
                                $badgeTurnoColor = match(true) {
                                    str_contains($nombreTurno, 'mañana') => 'bg-warning text-dark',
                                    str_contains($nombreTurno, 'tarde') => 'bg-info text-dark',
                                    str_contains($nombreTurno, 'noche') => 'bg-dark text-white',
                                    default => 'bg-primary text-white',
                                };
                                // Un select por cada ayudante del grupo y, como mínimo, dos
                                $ayudantesDelGrupo = $g->ayudantes->pluck('id')->pad(max(2, $g->ayudantes->count()), null);
                            @endphp
                            <div class="col item-tarjeta-grupo" data-turno="{{ $nombreTurno }}" id="item_grupo_{{ $g->id }}">
                                <div class="card h-100 shadow-sm border card-grupo-trabajo">
                                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 border-bottom">
                                        <div class="form-check mb-0">
                                            <input type="checkbox" name="grupo_ids[]" value="{{ $g->id }}"
                                                   id="grupo_masivo_{{ $g->id }}" class="form-check-input check-grupo-masivo">
                                            <label for="grupo_masivo_{{ $g->id }}" class="form-check-label fw-bold text-dark cursor-pointer">
                                                {{ $g->nombre }}
                                            </label>
                                        </div>
                                        <span class="badge {{ $badgeTurnoColor }}">
                                            {{ $g->turno->nombre ?? 'Sin turno' }}
                                        </span>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                                            <span class="text-muted"><i class="bi bi-geo-alt text-danger me-1"></i>Zona:</span>
                                            <span class="fw-semibold text-truncate ms-2" style="max-width: 170px;">{{ $g->zona->nombre ?? '—' }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                                            <span class="text-muted"><i class="bi bi-truck text-primary me-1"></i>Vehículo:</span>
                                            <span class="badge bg-light text-dark border">{{ $g->vehiculo->placa ?? '—' }}</span>
                                        </div>
                                        <div class="mb-2 small">
                                            <span class="text-muted me-1"><i class="bi bi-calendar-week me-1"></i>Días:</span>
                                            @foreach ((array) $g->dias_semana as $dia)
                                                <span class="badge bg-light text-secondary border me-1" style="font-size: 0.68rem;">{{ mb_substr($dia, 0, 3) }}</span>
                                            @endforeach
                                        </div>

                                        <div class="p-2 rounded bg-light border mt-2">
                                            <div class="small fw-semibold text-muted mb-2 border-bottom pb-1">
                                                <i class="bi bi-pencil-square me-1"></i>Personal Asignado (Edición en Línea)
                                            </div>

                                            {{-- Conductor Editable --}}
                                            <div class="mb-2">
                                                <label class="form-label small mb-1 fw-semibold text-dark d-flex justify-content-between">
                                                    <span><i class="bi bi-person-badge text-success me-1"></i>Conductor</span>
                                                </label>
                                                <select name="grupos[{{ $g->id }}][conductor_id]"
                                                        class="form-select form-select-sm select-inline-conductor"
                                                        id="select_conductor_grupo_{{ $g->id }}"
                                                        data-grupo-id="{{ $g->id }}">
                                                    <option value="">-- Seleccionar Conductor --</option>
                                                    @foreach ($todosConductores as $cond)
                                                        <option value="{{ $cond->id }}" @selected($cond->id == $g->conductor_id)>
                                                            {{ $cond->nombre_completo }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            {{-- Ayudantes Editables --}}
                                            @foreach ($ayudantesDelGrupo as $posicion => $ayudanteId)
                                                <div class="{{ $loop->last ? 'mb-0' : 'mb-2' }}">
                                                    <label class="form-label small mb-1 fw-semibold text-dark d-flex justify-content-between">
                                                        <span><i class="bi bi-person text-info me-1"></i>Ayudante {{ $posicion + 1 }}</span>
                                                    </label>
                                                    <select name="grupos[{{ $g->id }}][ayudantes][]"
                                                            class="form-select form-select-sm select-inline-ayudante"
                                                            id="select_ayudante{{ $posicion + 1 }}_grupo_{{ $g->id }}"
                                                            data-grupo-id="{{ $g->id }}">
                                                        <option value="">-- Sin Ayudante {{ $posicion + 1 }} --</option>
                                                        @foreach ($todosAyudantes as $ayu)
                                                            <option value="{{ $ayu->id }}" @selected($ayu->id == $ayudanteId)>
                                                                {{ $ayu->nombre_completo }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center py-4 text-muted small">
                                No hay grupos de personal activos registrados.
                                <a href="{{ route('panel.grupos-personal.index') }}">Crear un grupo</a> primero.
                            </div>
                        @endforelse
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">
                            <i class="bi bi-info-circle me-1"></i> Valida la disponibilidad antes de guardar para verificar feriados y cruces de personal.
                        </span>
                        <button type="button" class="btn btn-outline-primary" id="btn-validar-disponibilidad-masiva">
                            <i class="bi bi-shield-check me-1"></i> Validar Disponibilidad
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

    {{-- ============ FASE 2: MODAL MODIFICAR PROGRAMACIÓN ('CESTA DE CAMBIOS') ============ --}}
    <div class="modal fade" id="modalModificarProgramacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Modificar Programación
                        </h5>
                        <span class="small text-muted" id="mod-prog-subtitulo">Ajuste de recursos y registro en historial</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    {{-- Barra resumen superior --}}
                    <div class="alert alert-light border py-2 px-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                        <div>
                            <span class="text-muted">Zona:</span> <strong id="mod-resumen-zona">—</strong> |
                            <span class="text-muted">Período:</span> <strong id="mod-resumen-periodo">—</strong> |
                            <span class="text-muted">Días:</span> <strong id="mod-resumen-dias">—</strong>
                        </div>
                        <div>
                            <span class="badge bg-secondary" id="mod-resumen-estado">Pendiente</span>
                        </div>
                    </div>

                    {{-- Estructura de 3 Columnas --}}
                    <div class="row g-3 mb-3">
                        {{-- Columna 1: Cambio de Turno --}}
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border">
                                <div class="card-header bg-light py-2 fw-bold small text-dark d-flex align-items-center">
                                    <i class="bi bi-clock text-primary me-2"></i>Cambio de Turno
                                </div>
                                <div class="card-body p-3 small">
                                    <div class="mb-2">
                                        <span class="text-muted d-block small">Turno Actual:</span>
                                        <div class="p-2 rounded bg-light border fw-semibold text-dark" id="mod-turno-actual-texto">—</div>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-nuevo-turno-select" class="form-label small fw-semibold text-muted mb-1">Nuevo Turno:</label>
                                        <select class="form-select form-select-sm" id="mod-nuevo-turno-select">
                                            <option value="">-- Seleccionar nuevo turno --</option>
                                            @foreach ($turnos as $t)
                                                <option value="{{ $t->id }}" data-nombre="{{ $t->nombre }} ({{ substr($t->hora_inicio, 0, 5) }} - {{ substr($t->hora_fin, 0, 5) }})">
                                                    {{ $t->nombre }} ({{ substr($t->hora_inicio, 0, 5) }} - {{ substr($t->hora_fin, 0, 5) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-motivo-turno-select" class="form-label small fw-semibold text-muted mb-1">Motivo predefinido:</label>
                                        <select class="form-select form-select-sm" id="mod-motivo-turno-select">
                                            @forelse ($motivosCambio ?? [] as $m)
                                                <option value="{{ $m->nombre }}">{{ $m->nombre }}</option>
                                            @empty
                                                <option value="Imprevistos">Imprevistos</option>
                                                <option value="Ajuste operativo">Ajuste operativo</option>
                                                <option value="Mantenimiento de ruta">Mantenimiento de ruta</option>
                                                <option value="Emergencia climática">Emergencia climática</option>
                                                <option value="Otro">Otro motivo</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mod-motivo-turno-texto" class="form-label small fw-semibold text-muted mb-1">Motivo del cambio:</label>
                                        <input type="text" class="form-control form-control-sm" id="mod-motivo-turno-texto" placeholder="Detalle o justificación...">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btn-agregar-cesta-turno">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Columna 2: Cambio de Vehículo --}}
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border">
                                <div class="card-header bg-light py-2 fw-bold small text-dark d-flex align-items-center">
                                    <i class="bi bi-truck text-primary me-2"></i>Cambio de Vehículo
                                </div>
                                <div class="card-body p-3 small">
                                    <div class="mb-2">
                                        <span class="text-muted d-block small">Vehículo Actual:</span>
                                        <div class="p-2 rounded bg-light border fw-semibold text-dark" id="mod-vehiculo-actual-texto">—</div>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-nuevo-vehiculo-select" class="form-label small fw-semibold text-muted mb-1">Nuevo Vehículo:</label>
                                        <select class="form-select form-select-sm" id="mod-nuevo-vehiculo-select">
                                            <option value="">-- Seleccionar nuevo vehículo --</option>
                                            @foreach ($vehiculos as $v)
                                                <option value="{{ $v->id }}" data-placa="{{ $v->placa }}@if ($v->modelo) ({{ $v->modelo->nombre }})@endif">
                                                    {{ $v->placa }} @if ($v->modelo) - {{ $v->modelo->nombre }} @endif (Cap: {{ $v->capacidad_ocupantes }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-motivo-vehiculo-select" class="form-label small fw-semibold text-muted mb-1">Motivo predefinido:</label>
                                        <select class="form-select form-select-sm" id="mod-motivo-vehiculo-select">
                                            @forelse ($motivosCambio ?? [] as $m)
                                                <option value="{{ $m->nombre }}">{{ $m->nombre }}</option>
                                            @empty
                                                <option value="Falla mecánica">Falla mecánica</option>
                                                <option value="Mantenimiento preventivo">Mantenimiento preventivo</option>
                                                <option value="Sustitución de flota">Sustitución de flota</option>
                                                <option value="Imprevistos">Imprevistos</option>
                                                <option value="Otro">Otro motivo</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mod-motivo-vehiculo-texto" class="form-label small fw-semibold text-muted mb-1">Motivo del cambio:</label>
                                        <input type="text" class="form-control form-control-sm" id="mod-motivo-vehiculo-texto" placeholder="Detalle o justificación...">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btn-agregar-cesta-vehiculo">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Columna 3: Cambio de Personal --}}
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border">
                                <div class="card-header bg-light py-2 fw-bold small text-dark d-flex align-items-center">
                                    <i class="bi bi-people text-primary me-2"></i>Cambio de Personal
                                </div>
                                <div class="card-body p-3 small">
                                    <div class="mb-2">
                                        <label for="mod-personal-reemplazar-select" class="form-label small fw-semibold text-muted mb-1">Personal a reemplazar:</label>
                                        <select class="form-select form-select-sm" id="mod-personal-reemplazar-select">
                                            <!-- Rellenado dinámicamente con Conductor y ayudantes -->
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-nuevo-personal-select" class="form-label small fw-semibold text-muted mb-1">Nuevo Personal (Reemplazo):</label>
                                        <select class="form-select form-select-sm" id="mod-nuevo-personal-select">
                                            <option value="">-- Seleccione reemplazo --</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label for="mod-motivo-personal-select" class="form-label small fw-semibold text-muted mb-1">Motivo predefinido:</label>
                                        <select class="form-select form-select-sm" id="mod-motivo-personal-select">
                                            @forelse ($motivosCambio ?? [] as $m)
                                                <option value="{{ $m->nombre }}">{{ $m->nombre }}</option>
                                            @empty
                                                <option value="Descanso médico">Descanso médico</option>
                                                <option value="Permiso particular">Permiso particular</option>
                                                <option value="Falta injustificada">Falta injustificada</option>
                                                <option value="Reasignación operativa">Reasignación operativa</option>
                                                <option value="Imprevistos">Imprevistos</option>
                                                <option value="Otro">Otro motivo</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mod-motivo-personal-texto" class="form-label small fw-semibold text-muted mb-1">Motivo del cambio:</label>
                                        <input type="text" class="form-control form-control-sm" id="mod-motivo-personal-texto" placeholder="Detalle o justificación...">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btn-agregar-cesta-personal">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- La 'Cesta' (Cambios Registrados) --}}
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-basket me-1 text-primary"></i>Cambios Registrados (Cesta de Modificaciones)
                            </h6>
                            <span class="badge bg-light text-dark border" id="contador-cesta-badge">0 cambios</span>
                        </div>
                        <div class="table-responsive border rounded bg-white">
                            <table class="table table-sm table-hover align-middle mb-0" id="tabla-cesta-cambios">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" style="width: 15%;">Tipo de cambio</th>
                                        <th scope="col" style="width: 25%;">Valor anterior</th>
                                        <th scope="col" style="width: 25%;">Valor nuevo</th>
                                        <th scope="col" style="width: 25%;">Motivo</th>
                                        <th scope="col" class="text-center" style="width: 10%;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpo-cesta-cambios">
                                    <tr id="fila-cesta-vacia">
                                        <td colspan="5" class="text-center py-3 text-muted fst-italic">
                                            No hay cambios registrados en la cesta todavía. Utilice los botones «+ Agregar cambio» en cada columna.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-verde" id="btn-guardar-cesta-cambios">
                        <i class="bi bi-check2-circle me-1"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ MODAL HISTORIAL DE CAMBIOS (ACCESO DIRECTO) ============ --}}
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

    {{-- ============ FASE 3: MODAL DE DETALLES DEL GRUPO (HISTORIAL - AVANCE 05) ============ --}}
    <div class="modal fade" id="modalProgramacionVer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-info-circle text-primary me-2"></i>Detalle de Programación <span id="ver-prog-subtitulo" class="texto-suave fw-normal fs-6"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    {{-- Información General --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-clock me-1 text-primary"></i>Turno y Horario</span>
                                <div class="fw-bold fs-6 text-dark" id="ver-turno">—</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-truck me-1 text-primary"></i>Vehículo Asignado</span>
                                <div class="fw-bold fs-6 text-dark" id="ver-vehiculo">—</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-geo-alt me-1 text-danger"></i>Zona / Cobertura</span>
                                <div class="fw-bold fs-6 text-dark" id="ver-zona">—</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-calendar-range me-1 text-info"></i>Período de Ejecución</span>
                                <div class="fw-bold fs-6 text-dark" id="ver-periodo">—</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-calendar-week me-1 text-secondary"></i>Días de Recolección</span>
                                <div class="fw-bold fs-6 text-dark" id="ver-dias">—</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <span class="text-muted small d-block mb-1"><i class="bi bi-shield-check me-1 text-success"></i>Estado Actual</span>
                                <div class="fw-bold fs-6" id="ver-estado">—</div>
                            </div>
                        </div>
                    </div>

                    {{-- Fase 3: Personal Asignado --}}
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-people-fill text-primary me-2"></i>Personal Asignado
                        </h6>
                        <div class="row g-3" id="ver-contenedor-personal">
                            <div class="col-12 text-center text-muted py-2">Cargando personal...</div>
                        </div>
                    </div>

                    {{-- Detalle día por día (un recorrido por fecha de recolección) --}}
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex justify-content-between">
                            <span><i class="bi bi-calendar3 text-primary me-2"></i>Detalle Día por Día</span>
                            <span class="small texto-suave fw-normal" id="ver-dias-resumen"></span>
                        </h6>
                        <div class="table-responsive border rounded bg-white" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">FECHA</th>
                                        <th scope="col">DÍA</th>
                                        <th scope="col">CONDUCTOR</th>
                                        <th scope="col">AYUDANTES</th>
                                        <th scope="col">ESTADO</th>
                                    </tr>
                                </thead>
                                <tbody id="ver-tabla-dias-cuerpo">
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-muted">Cargando días...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Fase 3: Historial de Cambios --}}
                    <div>
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-clock-history text-primary me-2"></i>Historial de Cambios
                        </h6>
                        <div class="table-responsive border rounded bg-white">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" style="width: 18%;">FECHA</th>
                                        <th scope="col" style="width: 14%;">TIPO</th>
                                        <th scope="col" style="width: 22%;">ANTERIOR</th>
                                        <th scope="col" style="width: 22%;">NUEVO</th>
                                        <th scope="col" style="width: 24%;">MOTIVO</th>
                                    </tr>
                                </thead>
                                <tbody id="ver-tabla-historial-cuerpo">
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-muted">Cargando historial...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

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
            // Cada programación aparece en varias filas (una por día): se cuenta y envía una sola vez
            const seleccionados = [...new Set(Array.from(checksFila).filter(c => c.checked).map(c => c.value))];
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
                // Marcar un día marca todas las filas de esa misma programación
                checksFila.forEach(otro => { if (otro.value === c.value) otro.checked = c.checked; });
                if (!c.checked && checkTodos) checkTodos.checked = false;
                actualizarSeleccionMasiva();
            });
        });

        // ============ FASE 1: PROGRAMACIÓN MASIVA (CREACIÓN EN LOTE) ============
        const formMasiva = document.getElementById('formProgramacionMasiva');
        if (formMasiva) {
            const inputMasivaInicio = document.getElementById('masiva_fecha_inicio');
            const inputMasivaFin = document.getElementById('masiva_fecha_termino');
            const inputMasivaFeriados = document.getElementById('masiva_feriados_rango');
            const btnValidarMasiva = document.getElementById('btn-validar-disponibilidad-masiva');
            const btnGuardarMasiva = document.getElementById('btn-guardar-masiva');
            const resValidacionMasiva = document.getElementById('resultado-validacion-masiva');
            const checkTodosGrupos = document.getElementById('check-todos-grupos-masivos');
            const tarjetasGrupos = formMasiva.querySelectorAll('.item-tarjeta-grupo');
            const contadorGruposVisibles = document.getElementById('contador-grupos-visibles');

            // Actualizar contador y visibilidad
            function actualizarContadorVisibles() {
                const visibles = formMasiva.querySelectorAll('.item-tarjeta-grupo:not(.d-none)');
                if (contadorGruposVisibles) {
                    contadorGruposVisibles.textContent = `Mostrando ${visibles.length} de ${tarjetasGrupos.length} grupos`;
                }
            }
            actualizarContadorVisibles();

            // Filtro por Turno (Todos, Mañana, Tarde, Noche)
            const botonesFiltroTurno = document.querySelectorAll('.btn-filtro-turno');
            botonesFiltroTurno.forEach(btn => {
                btn.addEventListener('click', function () {
                    botonesFiltroTurno.forEach(b => {
                        b.classList.remove('active', 'btn-primary');
                        b.classList.add('btn-outline-primary');
                    });
                    this.classList.add('active', 'btn-primary');
                    this.classList.remove('btn-outline-primary');

                    const turnoFiltro = this.dataset.turno.toLowerCase();
                    tarjetasGrupos.forEach(card => {
                        const turnoCard = (card.dataset.turno || '').toLowerCase();
                        if (turnoFiltro === 'todos' || turnoCard.includes(turnoFiltro)) {
                            card.classList.remove('d-none');
                        } else {
                            // Un grupo oculto no debe enviarse sin que el usuario lo vea
                            card.classList.add('d-none');
                            card.querySelector('.check-grupo-masivo').checked = false;
                        }
                    });

                    // Sincronizar checkbox "todos" con los visibles
                    if (checkTodosGrupos) checkTodosGrupos.checked = false;
                    actualizarContadorVisibles();
                    invalidarMasiva();
                });
            });

            // Consulta Asíncrona de Feriados en el Rango Seleccionado
            async function consultarFeriadosRango() {
                const inicio = inputMasivaInicio.value;
                const fin = inputMasivaFin.value;

                if (!inicio || !fin) {
                    inputMasivaFeriados.value = '';
                    inputMasivaFeriados.placeholder = 'Elija fechas para consultar feriados...';
                    return;
                }

                inputMasivaFeriados.value = 'Consultando feriados...';

                try {
                    const url = `{{ route('panel.programaciones.feriados-rango') }}?inicio=${encodeURIComponent(inicio)}&fin=${encodeURIComponent(fin)}`;
                    const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('Error al consultar feriados');
                    const datos = await res.json();
                    inputMasivaFeriados.value = datos.texto || 'Sin feriados en el rango';
                } catch (e) {
                    inputMasivaFeriados.value = 'No se pudo verificar feriados';
                }
            }

            inputMasivaInicio.addEventListener('change', () => {
                consultarFeriadosRango();
                invalidarMasiva();
            });
            inputMasivaFin.addEventListener('change', () => {
                consultarFeriadosRango();
                invalidarMasiva();
            });

            function invalidarMasiva() {
                btnGuardarMasiva.disabled = true;
                if (resValidacionMasiva.children.length > 0 && !resValidacionMasiva.querySelector('[data-aviso]')) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-info py-2 small mb-0" data-aviso="1">
                            <i class="bi bi-info-circle me-1"></i> Los datos han cambiado. Valida la disponibilidad nuevamente antes de guardar.
                        </div>
                    `;
                }
            }

            // Checkbox Seleccionar Todos (solo los visibles)
            if (checkTodosGrupos) {
                checkTodosGrupos.addEventListener('change', function () {
                    const visibles = formMasiva.querySelectorAll('.item-tarjeta-grupo:not(.d-none) .check-grupo-masivo');
                    visibles.forEach(c => c.checked = checkTodosGrupos.checked);
                    invalidarMasiva();
                });
            }

            // Cambios en checkboxes o selects inline de personal
            formMasiva.addEventListener('change', function (e) {
                if (e.target.matches('.check-grupo-masivo, .select-inline-conductor, .select-inline-ayudante')) {
                    // Si se modifica un select en una tarjeta, marcar automáticamente su checkbox si no estaba marcado
                    const tarjeta = e.target.closest('.item-tarjeta-grupo');
                    if (tarjeta && e.target.matches('select')) {
                        const chk = tarjeta.querySelector('.check-grupo-masivo');
                        if (chk) chk.checked = true;
                    }
                    invalidarMasiva();
                }
            });

            // Botón Validar Disponibilidad Masiva
            btnValidarMasiva.addEventListener('click', async function () {
                const inicio = inputMasivaInicio.value;
                const fin = inputMasivaFin.value;
                const checksMarcados = formMasiva.querySelectorAll('.check-grupo-masivo:checked');

                if (!inicio || !fin) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-warning py-2 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i> Debes ingresar la fecha de inicio y fecha de fin.
                        </div>
                    `;
                    return;
                }

                if (checksMarcados.length === 0) {
                    resValidacionMasiva.innerHTML = `
                        <div class="alert alert-warning py-2 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i> Debes seleccionar al menos un grupo de personal en las tarjetas.
                        </div>
                    `;
                    return;
                }

                btnValidarMasiva.disabled = true;
                btnValidarMasiva.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Validando disponibilidad...';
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

                    if (!resp.ok && resp.status !== 422) {
                        throw new Error(datos.message || 'Error en la validación.');
                    }

                    if (!datos.valido) {
                        let html = `
                            <div class="alert alert-danger py-2 mb-2">
                                <div class="fw-semibold small"><i class="bi bi-x-circle me-1"></i> Inconsistencias detectadas en la validación:</div>
                                <ul class="mb-0 small ps-3 mt-1">
                                    ${(datos.errores || []).map(e => `<li>${e}</li>`).join('')}
                                </ul>
                            </div>
                        `;

                        // Mostrar sugerencias si las hay
                        if (datos.sugerencias && datos.sugerencias.length > 0) {
                            html += `
                                <div class="alert alert-info py-2 mb-0">
                                    <div class="fw-semibold small"><i class="bi bi-lightbulb me-1"></i> Sugerencias de reemplazo recomendadas:</div>
                                    <div class="mt-2">
                            `;

                            datos.sugerencias.forEach(sug => {
                                html += `
                                    <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded border mb-1 small">
                                        <span>${sug.texto}</span>
                                        ${sug.por_id ? `
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-aplicar-sug-masiva ms-2"
                                                    data-grupo-id="${sug.grupo_id}" data-rol="${sug.rol}" data-reemplazo-id="${sug.por_id}" data-reemplazar-id="${sug.reemplazar_id}">
                                                Aplicar en tarjeta
                                            </button>
                                        ` : ''}
                                    </div>
                                `;
                            });

                            html += `</div></div>`;
                        }

                        resValidacionMasiva.innerHTML = html;
                        btnGuardarMasiva.disabled = true;
                    } else {
                        let html = `
                            <div class="alert alert-success py-2 mb-2">
                                <div class="fw-semibold small">
                                    <i class="bi bi-check-circle me-1"></i> ¡Disponibilidad confirmada correctamente!
                                </div>
                                <div class="small">
                                    Se verificaron <strong>${datos.total_grupos}</strong> grupos de personal sin inconsistencias. Ya puedes presionar <strong>Guardar</strong>.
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
                    btnValidarMasiva.innerHTML = '<i class="bi bi-shield-check me-1"></i> Validar Disponibilidad';
                }
            });

            // Aplicar sugerencia directamente en la tarjeta del grupo
            resValidacionMasiva.addEventListener('click', function (e) {
                const btnSug = e.target.closest('.btn-aplicar-sug-masiva');
                if (!btnSug) return;

                const grupoId = btnSug.dataset.grupoId;
                const rol = btnSug.dataset.rol;
                const reemplazoId = btnSug.dataset.reemplazoId;

                const tarjeta = document.getElementById(`item_grupo_${grupoId}`);
                if (!tarjeta) return;

                // Se reemplaza en el select donde está la persona con el problema (no siempre en el primero)
                const sel = rol === 'conductor'
                    ? tarjeta.querySelector('.select-inline-conductor')
                    : Array.from(tarjeta.querySelectorAll('.select-inline-ayudante')).find(s => s.value === btnSug.dataset.reemplazarId);
                if (sel) {
                    sel.value = reemplazoId;
                    sel.classList.add('bg-warning-subtle');
                    setTimeout(() => sel.classList.remove('bg-warning-subtle'), 1500);
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Reemplazo aplicado en la tarjeta. Vuelve a validar la disponibilidad.',
                    showConfirmButton: false,
                    timer: 2500,
                });

                invalidarMasiva();
            });

            // Guardar Masiva con Fetch y SweetAlert2
            formMasiva.addEventListener('submit', async function (e) {
                e.preventDefault();

                btnGuardarMasiva.disabled = true;
                btnGuardarMasiva.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

                const formData = new FormData(formMasiva);

                try {
                    const resp = await fetch(formMasiva.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    const datos = await resp.json();

                    if (!resp.ok) {
                        throw new Error(datos.message || (datos.errores ? datos.errores.join(' ') : 'Error al guardar'));
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '¡Programación Masiva Exitosa!',
                        text: datos.mensaje || 'Se crearon las programaciones correctamente.',
                        confirmButtonColor: '#16A34A',
                        confirmButtonText: 'Aceptar',
                    }).then(() => {
                        window.location.reload();
                    });
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al generar programación masiva',
                        text: err.message || 'Ocurrió un error inesperado.',
                    });
                    btnGuardarMasiva.disabled = false;
                    btnGuardarMasiva.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar';
                }
            });
        }

        // ============ FASE 2: MODIFICAR PROGRAMACIÓN INDIVIDUAL ('CESTA DE CAMBIOS') ============
        const modalModificarEl = document.getElementById('modalModificarProgramacion');
        if (modalModificarEl) {
            const modalModificarInstance = bootstrap.Modal.getOrCreateInstance(modalModificarEl);

            const todosConductoresList = @json($todosConductores->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre_completo]));
            const todosAyudantesList = @json($todosAyudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo]));

            let programacionActiva = null;
            let cestaCambios = [];

            // Abrir modal de Modificar Programación
            document.querySelectorAll('.btn-modificar-prog').forEach(btn => {
                btn.addEventListener('click', function () {
                    programacionActiva = {
                        id: this.dataset.id,
                        url: this.dataset.url,
                        turnoId: this.dataset.turnoId,
                        turnoNombre: this.dataset.turnoNombre,
                        vehiculoId: this.dataset.vehiculoId,
                        vehiculoPlaca: this.dataset.vehiculoPlaca,
                        conductorId: this.dataset.conductorId,
                        conductorNombre: this.dataset.conductorNombre,
                        ayudantes: JSON.parse(this.dataset.ayudantes || '[]'),
                        zona: this.dataset.zona,
                        dias: this.dataset.dias,
                        periodo: this.dataset.periodo,
                        estado: this.dataset.estado,
                    };

                    // Rellenar cabecera y resumen
                    document.getElementById('mod-prog-subtitulo').textContent = `Programación #${programacionActiva.id} (${programacionActiva.zona})`;
                    document.getElementById('mod-resumen-zona').textContent = programacionActiva.zona;
                    document.getElementById('mod-resumen-periodo').textContent = programacionActiva.periodo;
                    document.getElementById('mod-resumen-dias').textContent = programacionActiva.dias;
                    document.getElementById('mod-resumen-estado').textContent = programacionActiva.estado;

                    // Columna 1: Turno actual
                    document.getElementById('mod-turno-actual-texto').textContent = programacionActiva.turnoNombre;
                    document.getElementById('mod-nuevo-turno-select').value = '';
                    document.getElementById('mod-motivo-turno-texto').value = '';

                    // Columna 2: Vehículo actual
                    document.getElementById('mod-vehiculo-actual-texto').textContent = programacionActiva.vehiculoPlaca;
                    document.getElementById('mod-nuevo-vehiculo-select').value = '';
                    document.getElementById('mod-motivo-vehiculo-texto').value = '';

                    // Columna 3: Personal actual
                    const selectReemplazar = document.getElementById('mod-personal-reemplazar-select');
                    selectReemplazar.innerHTML = '';

                    // Opción conductor
                    const optCond = document.createElement('option');
                    optCond.value = `conductor:${programacionActiva.conductorId}`;
                    optCond.dataset.rol = 'conductor';
                    optCond.dataset.id = programacionActiva.conductorId;
                    optCond.dataset.nombre = programacionActiva.conductorNombre;
                    optCond.textContent = `Conductor: ${programacionActiva.conductorNombre}`;
                    selectReemplazar.appendChild(optCond);

                    // Opciones ayudantes
                    programacionActiva.ayudantes.forEach((ayu, idx) => {
                        const optAyu = document.createElement('option');
                        optAyu.value = `ayudante:${ayu.id}`;
                        optAyu.dataset.rol = 'ayudante';
                        optAyu.dataset.id = ayu.id;
                        optAyu.dataset.nombre = ayu.nombre;
                        optAyu.textContent = `Ayudante ${idx + 1}: ${ayu.nombre}`;
                        selectReemplazar.appendChild(optAyu);
                    });

                    actualizarOpcionesNuevoPersonal();
                    document.getElementById('mod-motivo-personal-texto').value = '';

                    // Reiniciar cesta
                    cestaCambios = [];
                    renderCesta();

                    modalModificarInstance.show();
                });
            });

            // Actualizar opciones del select de nuevo personal según lo elegido
            function actualizarOpcionesNuevoPersonal() {
                const selectReemplazar = document.getElementById('mod-personal-reemplazar-select');
                const selectNuevoPersonal = document.getElementById('mod-nuevo-personal-select');
                const optSeleccionada = selectReemplazar.selectedOptions[0];

                selectNuevoPersonal.innerHTML = '<option value="">-- Seleccione reemplazo --</option>';
                if (!optSeleccionada) return;

                const rol = optSeleccionada.dataset.rol;
                const idActual = optSeleccionada.dataset.id;
                const catalogo = rol === 'conductor' ? todosConductoresList : todosAyudantesList;

                catalogo.forEach(persona => {
                    if (String(persona.id) !== String(idActual)) {
                        const opt = document.createElement('option');
                        opt.value = persona.id;
                        opt.dataset.nombre = persona.nombre;
                        opt.textContent = persona.nombre;
                        selectNuevoPersonal.appendChild(opt);
                    }
                });
            }

            document.getElementById('mod-personal-reemplazar-select')?.addEventListener('change', actualizarOpcionesNuevoPersonal);

            // Renderizar la tabla temporal de la Cesta
            function renderCesta() {
                const cuerpoCesta = document.getElementById('cuerpo-cesta-cambios');
                const contadorBadge = document.getElementById('contador-cesta-badge');
                cuerpoCesta.innerHTML = '';

                contadorBadge.textContent = `${cestaCambios.length} cambio${cestaCambios.length === 1 ? '' : 's'}`;

                if (cestaCambios.length === 0) {
                    cuerpoCesta.innerHTML = `
                        <tr id="fila-cesta-vacia">
                            <td colspan="5" class="text-center py-3 text-muted fst-italic">
                                No hay cambios registrados en la cesta todavía. Utilice los botones «+ Agregar cambio» en cada columna.
                            </td>
                        </tr>
                    `;
                    return;
                }

                cestaCambios.forEach((item, index) => {
                    const badgeTipo = matchBadgeTipo(item.tipo);
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><span class="badge ${badgeTipo}">${item.tipo_texto}</span></td>
                        <td class="small text-muted"><span class="text-decoration-line-through">${item.valor_anterior_texto}</span></td>
                        <td class="small fw-bold text-dark">${item.valor_nuevo_texto}</td>
                        <td class="small">
                            <span class="badge bg-light text-dark border me-1">${item.motivo_predefinido}</span>
                            <span class="texto-suave">${item.motivo_detalle ? `(${item.motivo_detalle})` : ''}</span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-item-cesta" data-index="${index}" title="Quitar de la cesta">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `;
                    cuerpoCesta.appendChild(tr);
                });
            }

            function matchBadgeTipo(tipo) {
                switch (tipo) {
                    case 'turno': return 'bg-primary';
                    case 'vehiculo': return 'bg-dark text-white';
                    case 'personal': return 'bg-success';
                    default: return 'bg-secondary';
                }
            }

            // Quitar ítem de la cesta
            document.getElementById('cuerpo-cesta-cambios')?.addEventListener('click', function (e) {
                const btnEliminar = e.target.closest('.btn-eliminar-item-cesta');
                if (!btnEliminar) return;
                const idx = parseInt(btnEliminar.dataset.index, 10);
                cestaCambios.splice(idx, 1);
                renderCesta();
            });

            // Agregar Cambio de Turno
            document.getElementById('btn-agregar-cesta-turno')?.addEventListener('click', function () {
                const sel = document.getElementById('mod-nuevo-turno-select');
                const nuevoId = sel.value;
                if (!nuevoId) {
                    Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione un nuevo turno para agregarlo a la cesta.' });
                    return;
                }
                const nuevoTexto = sel.selectedOptions[0].dataset.nombre || sel.selectedOptions[0].textContent;
                const motivoPre = document.getElementById('mod-motivo-turno-select').value;
                const motivoDet = document.getElementById('mod-motivo-turno-texto').value.trim();

                // Eliminar previo cambio de turno si existía en la cesta
                cestaCambios = cestaCambios.filter(c => c.tipo !== 'turno');

                cestaCambios.push({
                    tipo: 'turno',
                    tipo_texto: 'Turno',
                    valor_anterior_id: programacionActiva.turnoId,
                    valor_anterior_texto: programacionActiva.turnoNombre,
                    valor_nuevo_id: nuevoId,
                    valor_nuevo_texto: nuevoTexto,
                    motivo_predefinido: motivoPre,
                    motivo_detalle: motivoDet,
                });

                renderCesta();
                sel.value = '';
                document.getElementById('mod-motivo-turno-texto').value = '';

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Cambio de turno agregado a la cesta',
                    showConfirmButton: false,
                    timer: 2000,
                });
            });

            // Agregar Cambio de Vehículo
            document.getElementById('btn-agregar-cesta-vehiculo')?.addEventListener('click', function () {
                const sel = document.getElementById('mod-nuevo-vehiculo-select');
                const nuevoId = sel.value;
                if (!nuevoId) {
                    Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione un nuevo vehículo para agregarlo a la cesta.' });
                    return;
                }
                const nuevoTexto = sel.selectedOptions[0].dataset.placa || sel.selectedOptions[0].textContent;
                const motivoPre = document.getElementById('mod-motivo-vehiculo-select').value;
                const motivoDet = document.getElementById('mod-motivo-vehiculo-texto').value.trim();

                // Eliminar previo cambio de vehículo si existía
                cestaCambios = cestaCambios.filter(c => c.tipo !== 'vehiculo');

                cestaCambios.push({
                    tipo: 'vehiculo',
                    tipo_texto: 'Vehículo',
                    valor_anterior_id: programacionActiva.vehiculoId,
                    valor_anterior_texto: programacionActiva.vehiculoPlaca,
                    valor_nuevo_id: nuevoId,
                    valor_nuevo_texto: nuevoTexto,
                    motivo_predefinido: motivoPre,
                    motivo_detalle: motivoDet,
                });

                renderCesta();
                sel.value = '';
                document.getElementById('mod-motivo-vehiculo-texto').value = '';

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Cambio de vehículo agregado a la cesta',
                    showConfirmButton: false,
                    timer: 2000,
                });
            });

            // Agregar Cambio de Personal
            document.getElementById('btn-agregar-cesta-personal')?.addEventListener('click', function () {
                const selReemplazar = document.getElementById('mod-personal-reemplazar-select');
                const selNuevo = document.getElementById('mod-nuevo-personal-select');

                const optReemplazar = selReemplazar.selectedOptions[0];
                const optNuevo = selNuevo.selectedOptions[0];

                if (!optNuevo || !selNuevo.value) {
                    Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el nuevo personal para agregarlo a la cesta.' });
                    return;
                }

                const rol = optReemplazar.dataset.rol;
                const anteriorId = optReemplazar.dataset.id;
                const anteriorNombre = optReemplazar.dataset.nombre;
                const nuevoId = selNuevo.value;
                const nuevoNombre = optNuevo.dataset.nombre || optNuevo.textContent;
                const motivoPre = document.getElementById('mod-motivo-personal-select').value;
                const motivoDet = document.getElementById('mod-motivo-personal-texto').value.trim();

                // Quitar cambio previo para esta misma persona si ya estaba
                cestaCambios = cestaCambios.filter(c => !(c.tipo === 'personal' && String(c.reemplazar_id) === String(anteriorId)));

                cestaCambios.push({
                    tipo: 'personal',
                    rol: rol,
                    tipo_texto: rol === 'conductor' ? 'Conductor' : 'Ayudante',
                    reemplazar_id: anteriorId,
                    valor_anterior_id: anteriorId,
                    valor_anterior_texto: `${rol === 'conductor' ? 'Conductor' : 'Ayudante'}: ${anteriorNombre}`,
                    valor_nuevo_id: nuevoId,
                    valor_nuevo_texto: `${rol === 'conductor' ? 'Conductor' : 'Ayudante'}: ${nuevoNombre}`,
                    motivo_predefinido: motivoPre,
                    motivo_detalle: motivoDet,
                });

                renderCesta();
                selNuevo.value = '';
                document.getElementById('mod-motivo-personal-texto').value = '';

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Cambio de personal agregado a la cesta',
                    showConfirmButton: false,
                    timer: 2000,
                });
            });

            // Guardar Cambios de la Cesta (Envío al backend y estado Reprogramado)
            document.getElementById('btn-guardar-cesta-cambios')?.addEventListener('click', async function () {
                if (cestaCambios.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cesta Vacía',
                        text: 'No hay cambios en la cesta. Utilice los botones «+ Agregar cambio» en alguna columna para registrar modificaciones.',
                    });
                    return;
                }

                const confirmacion = await Swal.fire({
                    title: '¿Guardar y reprogramar?',
                    text: `Se aplicarán ${cestaCambios.length} cambio(s) y el estado de la programación cambiará a Reprogramado.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, guardar y reprogramar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#16A34A',
                });

                if (!confirmacion.isConfirmed) return;

                const btnGuardar = this;
                btnGuardar.disabled = true;
                btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

                try {
                    const resp = await fetch(programacionActiva.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ cambios: cestaCambios }),
                    });

                    const datos = await resp.json();

                    if (!resp.ok) {
                        const lista = (datos.errores || [datos.message || 'Error al guardar']).map(e => `<li>${e}</li>`).join('');
                        Swal.fire({
                            icon: 'error',
                            title: 'Conflictos en la reprogramación',
                            html: `<div class="text-start small text-danger"><ul class="ps-3 mb-0">${lista}</ul></div>`,
                        });
                        return;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '¡Programación Reprogramada!',
                        text: datos.mensaje || 'Los cambios se aplicaron exitosamente y quedaron registrados en el historial.',
                        confirmButtonColor: '#16A34A',
                    }).then(() => {
                        window.location.reload();
                    });
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de conexión',
                        text: err.message || 'No se pudo guardar la modificación.',
                    });
                } finally {
                    btnGuardar.disabled = false;
                    btnGuardar.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Guardar';
                }
            });
        }

        // ============ FASE 3: MODAL DE DETALLES DEL GRUPO (PERSONAL E HISTORIAL) ============
        const modalVerEl = document.getElementById('modalProgramacionVer');
        if (modalVerEl) {
            const modalVerInstance = bootstrap.Modal.getOrCreateInstance(modalVerEl);

            document.querySelectorAll('.btn-ver-prog').forEach(btn => {
                btn.addEventListener('click', async function () {
                    const url = this.dataset.url;
                    const id = this.dataset.id;

                    // Abrir modal y mostrar placeholders
                    document.getElementById('ver-prog-subtitulo').textContent = `#${id}`;
                    document.getElementById('ver-turno').textContent = 'Cargando...';
                    document.getElementById('ver-vehiculo').textContent = 'Cargando...';
                    document.getElementById('ver-zona').textContent = 'Cargando...';
                    document.getElementById('ver-periodo').textContent = 'Cargando...';
                    document.getElementById('ver-dias').textContent = 'Cargando...';
                    document.getElementById('ver-estado').textContent = 'Cargando...';
                    document.getElementById('ver-contenedor-personal').innerHTML = '<div class="col-12 text-center text-muted py-3"><span class="spinner-border spinner-border-sm me-1"></span> Cargando personal...</div>';
                    document.getElementById('ver-tabla-historial-cuerpo').innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-1"></span> Cargando historial...</td></tr>';
                    document.getElementById('ver-tabla-dias-cuerpo').innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-1"></span> Cargando días...</td></tr>';
                    document.getElementById('ver-dias-resumen').textContent = '';

                    modalVerInstance.show();

                    try {
                        const resp = await fetch(url, {
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!resp.ok) throw new Error('No se pudo cargar la programación.');
                        const data = await resp.json();

                        document.getElementById('ver-prog-subtitulo').textContent = `#${data.id} - ${data.grupo_nombre}`;
                        document.getElementById('ver-turno').textContent = data.turno;
                        document.getElementById('ver-vehiculo').textContent = data.vehiculo;
                        document.getElementById('ver-zona').textContent = data.zona;
                        document.getElementById('ver-periodo').textContent = data.periodo;
                        document.getElementById('ver-dias').textContent = data.dias_semana;

                        // Estado con badge
                        const estadoEl = document.getElementById('ver-estado');
                        const estadoClase = matchEstadoClase(data.estado);
                        estadoEl.innerHTML = `<span class="badge ${estadoClase}">${data.estado.toUpperCase()}</span>`;

                        // Renderizar Personal Asignado (Conductor + Ayudantes)
                        const contPersonal = document.getElementById('ver-contenedor-personal');
                        contPersonal.innerHTML = '';

                        // Conductor
                        const colCond = document.createElement('div');
                        colCond.className = 'col-12 col-md-6';
                        colCond.innerHTML = `
                            <div class="card border-success border-2 shadow-sm h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-success"><i class="bi bi-person-badge me-1"></i>Conductor</span>
                                        <span class="small text-muted">${data.conductor?.numero_documento ? 'Doc: ' + data.conductor.numero_documento : ''}</span>
                                    </div>
                                    <div class="fw-bold fs-6 text-dark mt-1">${data.conductor?.nombre || 'Sin conductor asignado'}</div>
                                </div>
                            </div>
                        `;
                        contPersonal.appendChild(colCond);

                        // Ayudantes
                        (data.ayudantes || []).forEach((ayu, idx) => {
                            const colAyu = document.createElement('div');
                            colAyu.className = 'col-12 col-md-6';
                            colAyu.innerHTML = `
                                <div class="card border-info border-2 shadow-sm h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="badge bg-info text-dark"><i class="bi bi-person me-1"></i>Ayudante ${idx + 1}</span>
                                            <span class="small text-muted">${ayu.numero_documento ? 'Doc: ' + ayu.numero_documento : ''}</span>
                                        </div>
                                        <div class="fw-bold fs-6 text-dark mt-1">${ayu.nombre}</div>
                                    </div>
                                </div>
                            `;
                            contPersonal.appendChild(colAyu);
                        });

                        // Renderizar Detalle Día por Día
                        const tablaDias = document.getElementById('ver-tabla-dias-cuerpo');
                        const dias = data.detalle_dias || [];
                        const etiquetasDia = {
                            pendiente: ['etiqueta-gris', 'Pendiente'],
                            en_curso: ['etiqueta-azul', 'En curso'],
                            completado: ['etiqueta-verde', 'Completado'],
                            cancelado: ['etiqueta-ambar', 'Cancelado'],
                        };
                        const hechos = dias.filter(d => d.estado === 'completado').length;
                        document.getElementById('ver-dias-resumen').textContent = `${hechos} de ${dias.length} días completados`;

                        tablaDias.innerHTML = dias.length === 0
                            ? '<tr><td colspan="5" class="text-center py-3 text-muted fst-italic">Esta programación no tiene días generados.</td></tr>'
                            : dias.map(d => {
                                const [clase, texto] = etiquetasDia[d.estado] || ['etiqueta-gris', d.estado];
                                return `
                                    <tr>
                                        <td class="small fw-semibold text-nowrap">${d.fecha}</td>
                                        <td class="small">${d.dia}</td>
                                        <td class="small">${d.conductor}</td>
                                        <td class="small">${d.ayudantes}</td>
                                        <td><span class="etiqueta ${clase}">${texto}</span></td>
                                    </tr>
                                `;
                            }).join('');

                        // Renderizar Historial de Cambios
                        const tablaHistorial = document.getElementById('ver-tabla-historial-cuerpo');
                        tablaHistorial.innerHTML = '';

                        if (!data.historial || data.historial.length === 0) {
                            tablaHistorial.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted fst-italic">No hay cambios registrados en el historial de esta programación.</td></tr>';
                        } else {
                            data.historial.forEach(h => {
                                const tr = document.createElement('tr');
                                const badgeTipo = matchHistorialBadge(h.tipo);
                                tr.innerHTML = `
                                    <td class="small fw-semibold text-nowrap">
                                        <i class="bi bi-calendar-event me-1 text-muted"></i>${h.fecha}
                                        <div class="texto-suave" style="font-size: 0.72rem;">${h.usuario}</div>
                                    </td>
                                    <td><span class="badge ${badgeTipo}">${h.tipo}</span></td>
                                    <td class="small text-muted"><span class="text-decoration-line-through">${h.anterior}</span></td>
                                    <td class="small fw-bold text-dark">${h.nuevo}</td>
                                    <td class="small">${h.motivo}</td>
                                `;
                                tablaHistorial.appendChild(tr);
                            });
                        }
                    } catch (e) {
                        document.getElementById('ver-contenedor-personal').innerHTML = `<div class="col-12 text-danger small py-2">${e.message}</div>`;
                        document.getElementById('ver-tabla-historial-cuerpo').innerHTML = `<tr><td colspan="5" class="text-center text-danger small py-3">${e.message}</td></tr>`;
                    }
                });
            });

            function matchEstadoClase(estado) {
                switch (estado) {
                    case 'finalizada': return 'bg-success';
                    case 'iniciado': return 'bg-primary';
                    case 'reprogramado': return 'bg-warning text-dark';
                    default: return 'bg-secondary';
                }
            }

            function matchHistorialBadge(tipo) {
                switch (tipo?.toLowerCase()) {
                    case 'turno': return 'bg-primary';
                    case 'vehículo':
                    case 'vehiculo': return 'bg-dark text-white';
                    case 'personal': return 'bg-success';
                    case 'creada': return 'bg-secondary';
                    case 'finalizada': return 'bg-dark';
                    default: return 'bg-info text-dark';
                }
            }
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

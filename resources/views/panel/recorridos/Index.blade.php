@extends('layouts.panel')

@section('title', 'Gestión de Recorridos - RECOLECTA')
@section('greeting', 'Gestión de Recorridos')
@section('role', 'Control de ejecución diaria y validación de asistencias')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        .badge-asistencia-ok {
            background-color: #DCFCE7;
            color: #15803D;
            border: 1px solid #86EFAC;
            font-weight: 600;
        }
        .badge-asistencia-falta {
            background-color: #FEE2E2;
            color: #B91C1C;
            border: 1px solid #FCA5A5;
            font-weight: 600;
        }
        .badge-reten {
            background-color: #FEF3C7;
            color: #B45309;
            border: 1px solid #FCD34D;
            font-weight: 600;
        }
        .card-metrica-recorrido {
            border-left: 4px solid var(--color-primary);
        }
        .card-metrica-pendiente {
            border-left: 4px solid var(--color-warning);
        }
        .alerta-reten-caja {
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
        }
    </style>
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES (CABECERA ESTÁNDAR) ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" id="buscador-recorridos" class="form-control border-start-0 ps-0"
                           placeholder="Buscar por conductor, vehículo, zona o código...">
                </div>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-verde" id="btnNuevoRecorrido"
                        data-crear="modalNuevoRecorridoManual">
                    <i class="bi bi-plus-lg me-1"></i> + Nuevo Recorrido
                </button>
            </div>
        </div>
    </div>

    {{-- ============ RESUMEN OPERATIVO DE HOY ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="tarjeta shadow-sm p-3 card-metrica-pendiente">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-uppercase fw-semibold texto-suave small">Rutas Pendientes Hoy</span>
                        <h3 class="fw-bold mb-0 mt-1 text-warning">{{ $programacionesPendientes->count() }}</h3>
                    </div>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 44px; height: 44px;">
                        <i class="bi bi-clock-history fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="tarjeta shadow-sm p-3 card-metrica-recorrido">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-uppercase fw-semibold texto-suave small">Recorridos de Hoy</span>
                        <h3 class="fw-bold mb-0 mt-1 text-success">{{ $recorridosHoy->total() ?? $recorridosHoy->count() }}</h3>
                    </div>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 44px; height: 44px;">
                        <i class="bi bi-truck fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="tarjeta shadow-sm p-3" style="border-left: 4px solid var(--color-dark);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-uppercase fw-semibold texto-suave small">Fecha Operativa</span>
                        <h5 class="fw-bold mb-0 mt-1 text-dark">{{ \Carbon\Carbon::parse($fechaHoy)->format('d/m/Y') }}</h5>
                    </div>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-dark" style="width: 44px; height: 44px;">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ TABLA 1: RUTAS PENDIENTES DE HOY ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-hourglass-split text-warning"></i>
                    Rutas Pendientes de Hoy
                </h5>
                <p class="texto-suave small mb-0">Programaciones vigentes para la fecha actual que aún no han iniciado su recorrido.</p>
            </div>
            <span class="etiqueta etiqueta-ambar fs-6 px-3 py-2">
                {{ $programacionesPendientes->count() }} pendientes
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle" id="tabla-rutas-pendientes">
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Conductor Titular</th>
                        <th scope="col">Ayudantes Titulares</th>
                        <th scope="col">Estado Asistencia</th>
                        <th scope="col" class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programacionesPendientes as $prog)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-primary" style="width: 32px; height: 32px;">
                                        <i class="bi bi-clock"></i>
                                    </span>
                                    <div>
                                        <span class="fw-bold text-dark">{{ $prog->turno->nombre ?? '—' }}</span>
                                        @if ($prog->turno)
                                            <div class="small texto-suave">{{ substr($prog->turno->hora_inicio, 0, 5) }} - {{ substr($prog->turno->hora_fin, 0, 5) }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($prog->vehiculo)
                                    <span class="fw-bold text-dark">{{ $prog->vehiculo->placa }}</span>
                                    <div class="small texto-suave">{{ $prog->vehiculo->modelo?->nombre ?? 'Vehículo' }}</div>
                                @else
                                    <span class="texto-suave">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-geo-alt me-1 text-primary"></i>{{ $prog->zona->nombre ?? '—' }}
                                </span>
                            </td>
                            <td>
                                @if ($prog->conductor)
                                    <div>
                                        <span class="fw-semibold">{{ $prog->conductor->nombre_completo }}</span>
                                    </div>
                                    @if ($prog->conductor_asistio)
                                        <span class="etiqueta etiqueta-verde mt-1">
                                            <i class="bi bi-check-circle-fill me-1"></i> Asistió Hoy
                                        </span>
                                    @else
                                        <span class="etiqueta etiqueta-roja mt-1">
                                            <i class="bi bi-x-circle-fill me-1"></i> No Asistió
                                        </span>
                                    @endif
                                @else
                                    <span class="texto-suave">Sin conductor</span>
                                @endif
                            </td>
                            <td>
                                @forelse ($prog->ayudantes as $ayudanteProg)
                                    <div class="mb-1">
                                        <span class="fw-semibold">{{ $ayudanteProg->nombre_completo }}</span>
                                        <div>
                                            @if ($ayudanteProg->asistio_hoy)
                                                <span class="etiqueta etiqueta-verde">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Asistió Hoy
                                                </span>
                                            @else
                                                <span class="etiqueta etiqueta-roja">
                                                    <i class="bi bi-x-circle-fill me-1"></i> No Asistió
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <span class="texto-suave">No asignado</span>
                                @endforelse
                            </td>
                            <td>
                                @if (! $prog->requiere_reten)
                                    <span class="etiqueta etiqueta-verde px-2 py-1">
                                        <i class="bi bi-shield-check me-1"></i> Personal Completo
                                    </span>
                                @else
                                    <span class="etiqueta etiqueta-roja px-2 py-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Requiere Retén
                                    </span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm {{ $prog->requiere_reten ? 'btn-outline-rojo' : 'btn-verde' }} btn-iniciar-ruta"
                                        data-crear="modalIniciarRecorrido"
                                        data-prog-id="{{ $prog->id }}"
                                        data-prog-turno="{{ $prog->turno->nombre ?? 'Turno' }}"
                                        data-prog-vehiculo="{{ $prog->vehiculo->placa ?? 'Vehículo' }} ({{ $prog->vehiculo->modelo?->nombre ?? '' }})"
                                        data-prog-zona="{{ $prog->zona->nombre ?? 'Zona' }}"
                                        data-prog-conductor="{{ $prog->conductor?->nombre_completo ?? '—' }}"
                                        data-prog-conductor-asistio="{{ $prog->conductor_asistio ? '1' : '0' }}"
                                        data-prog-ayudantes="{{ $prog->ayudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo, 'asistio' => $a->asistio_hoy])->toJson() }}">
                                    <i class="bi bi-play-circle me-1"></i> Iniciar Recorrido
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 texto-suave">
                                <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                                No hay programaciones pendientes para iniciar hoy.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ TABLA 2: RECORRIDOS EN CURSO ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-truck text-success"></i>
                    Recorridos en Curso (Hoy)
                </h5>
                <p class="texto-suave small mb-0">Rutas iniciadas durante el día actual en monitoreo operativo.</p>
            </div>
            <span class="etiqueta etiqueta-verde fs-6 px-3 py-2">
                {{ $recorridosHoy->total() ?? $recorridosHoy->count() }} registrados
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle" id="tabla-recorridos-hoy">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Conductor en Ruta</th>
                        <th scope="col">Ayudantes en Ruta</th>
                        <th scope="col">Inicio Real</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recorridosHoy as $rec)
                        <tr>
                            <td>
                                <span class="fw-bold font-monospace text-primary">#REC-{{ str_pad($rec->id, 4, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $rec->programacion?->turno?->nombre ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-dark">{{ $rec->programacion?->vehiculo?->placa ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $rec->programacion?->zona?->nombre ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <div>
                                    <span class="fw-semibold">{{ $rec->conductor?->nombre_completo ?? '—' }}</span>
                                </div>
                                @if ($rec->conductor_id === $rec->programacion?->conductor_id)
                                    <span class="etiqueta etiqueta-gris">Titular</span>
                                @else
                                    <span class="etiqueta etiqueta-ambar">
                                        <i class="bi bi-arrow-repeat me-1"></i> Retén
                                    </span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $ayudantesTitulares = $rec->programacion?->ayudantes->pluck('id') ?? collect();
                                @endphp
                                @forelse ($rec->ayudantes as $ayudanteRec)
                                    <div class="mb-1">
                                        <span class="fw-semibold">{{ $ayudanteRec->nombre_completo }}</span>
                                        @if ($ayudantesTitulares->contains($ayudanteRec->id))
                                            <span class="etiqueta etiqueta-gris">Titular</span>
                                        @else
                                            <span class="etiqueta etiqueta-ambar">
                                                <i class="bi bi-arrow-repeat me-1"></i> Retén
                                            </span>
                                        @endif
                                    </div>
                                @empty
                                    <span class="texto-suave">Sin ayudante</span>
                                @endforelse
                            </td>
                            <td>
                                <div class="small fw-semibold">
                                    <i class="bi bi-clock me-1 text-primary"></i>
                                    {{ $rec->hora_inicio_real ? $rec->hora_inicio_real->format('H:i') : '—' }}
                                </div>
                            </td>
                            <td>
                                @if ($rec->estado === 'en_curso')
                                    <span class="etiqueta etiqueta-azul">
                                        <i class="bi bi-arrow-clockwise me-1"></i> En Curso
                                    </span>
                                @elseif ($rec->estado === 'completado')
                                    <span class="etiqueta etiqueta-verde">
                                        <i class="bi bi-check2-all me-1"></i> Completado
                                    </span>
                                @else
                                    <span class="etiqueta etiqueta-gris">{{ ucfirst($rec->estado) }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-2 justify-content-end align-items-center">
                                    {{-- Botón Ver Detalle --}}
                                    <x-boton-ver modal="modalRecorridoDetalle" :registro="[
                                        'codigo' => '#REC-' . str_pad($rec->id, 4, '0', STR_PAD_LEFT),
                                        'turno' => $rec->programacion?->turno?->nombre ?? '—',
                                        'vehiculo' => ($rec->programacion?->vehiculo?->placa ?? '—') . ' (' . ($rec->programacion?->vehiculo?->modelo?->nombre ?? '') . ')',
                                        'zona' => $rec->programacion?->zona?->nombre ?? '—',
                                        'conductor' => ($rec->conductor?->nombre_completo ?? '—') . ($rec->conductor_id !== $rec->programacion?->conductor_id ? ' (Retén Asignado)' : ' (Titular)'),
                                        'ayudante' => $rec->ayudantes->isEmpty()
                                            ? 'Sin ayudante'
                                            : $rec->ayudantes->map(fn ($a) => $a->nombre_completo . ($ayudantesTitulares->contains($a->id) ? '' : ' (Retén)'))->implode(', '),
                                        'hora_inicio' => $rec->hora_inicio_real ? $rec->hora_inicio_real->format('d/m/Y H:i:s') : '—',
                                        'hora_fin' => $rec->hora_fin_real ? $rec->hora_fin_real->format('d/m/Y H:i:s') : 'En ejecución',
                                        'estado' => ucfirst($rec->estado),
                                    ]" />

                                    {{-- Finalizar ruta si está en curso --}}
                                    @if ($rec->estado === 'en_curso')
                                        <form method="POST" action="{{ route('panel.recorridos.update', $rec) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="estado" value="completado">
                                            <button type="submit" class="btn btn-sm btn-outline-verde" title="Finalizar Recorrido">
                                                <i class="bi bi-flag-fill"></i>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Eliminar recorrido --}}
                                    <x-boton-eliminar :ruta="route('panel.recorridos.destroy', $rec)" :nombre="'Recorrido #'.$rec->id" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 texto-suave">
                                <i class="bi bi-truck fs-3 d-block mb-1 text-muted"></i>
                                Aún no se han iniciado recorridos hoy.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($recorridosHoy->hasPages())
            <div class="mt-3">
                {{ $recorridosHoy->links() }}
            </div>
        @endif
    </div>

    {{-- ============ MODAL 1: INICIAR RECORRIDO DESDE FILA (ASISTENCIA Y RETÉN) ============ --}}
    <x-modal-crear-editar
        id="modalIniciarRecorrido"
        titulo="Iniciar Recorrido Operativo"
        titulo-editar="Modificar Recorrido"
        :accion="route('panel.recorridos.store')"
        :base="route('panel.recorridos.index')"
        tamano="modal-lg">

        <input type="hidden" name="programacion_id" id="input_programacion_id" value="{{ old('programacion_id') }}">

        @error('programacion_id')
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>{{ $message }}</div>
            </div>
        @enderror

        {{-- Resumen de la ruta --}}
        <div class="p-3 bg-light rounded-3 border mb-3">
            <div class="row g-2 text-center text-sm-start">
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Turno</span>
                    <strong id="resumen_turno" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Vehículo</span>
                    <strong id="resumen_vehiculo" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Zona / Distrito</span>
                    <strong id="resumen_zona" class="text-dark">—</strong>
                </div>
            </div>
        </div>

        {{-- SECCIÓN CONDUCTOR --}}
        <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3" style="border-left: 4px solid var(--color-primary) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-badge me-1"></i> Conductor Titular
                </h6>
                <span id="nombre_conductor_titular" class="fw-bold text-dark">—</span>
            </div>

            {{-- Alerta Conductor Presente --}}
            <div id="alerta_conductor_ok" class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                <div>
                    <strong>Asistencia Confirmada:</strong> El conductor titular asistió hoy y está listo para iniciar la ruta.
                </div>
            </div>

            {{-- Alerta Conductor Ausente --}}
            <div id="alerta_conductor_falta" class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                <div>
                    <strong>¡Atención Operativa!</strong> El conductor titular <u>no marcó asistencia hoy</u>.
                    Para iniciar el recorrido, es <strong>obligatorio</strong> asignar a un conductor de retén disponible.
                </div>
            </div>

            {{-- Selector de Retén Conductor --}}
            <div id="grupo_conductor_reten" class="mt-2">
                <label for="select_conductor_reten" class="form-label fw-semibold">
                    Asignar Conductor de Retén (Sustituto) <span class="text-danger">*</span>
                </label>
                <select name="conductor_sustituto_id" id="select_conductor_reten"
                        class="form-select @error('conductor_sustituto_id') is-invalid @enderror">
                    <option value="">-- Seleccione un Conductor de Retén --</option>
                    @foreach ($retenesConductores as $retCon)
                        <option value="{{ $retCon->id }}" {{ (string) old('conductor_sustituto_id') === (string) $retCon->id ? 'selected' : '' }}>
                            {{ $retCon->nombre_completo }} {{ $retCon->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                        </option>
                    @endforeach
                </select>
                @error('conductor_sustituto_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @error('conductor_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Solo se muestran los trabajadores registrados con función de Conductor.</div>
            </div>
        </div>

        {{-- SECCIÓN AYUDANTES: una tarjeta por cada ayudante de la programación --}}
        <div id="contenedor_ayudantes"></div>

        {{-- Plantilla de una tarjeta de ayudante (JS la clona por cada uno) --}}
        <template id="plantilla_ayudante">
            <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3 tarjeta-ayudante" style="border-left: 4px solid var(--color-warning) !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-people me-1"></i> Ayudante
                    </h6>
                    <span class="fw-bold text-dark nombre-ayudante">—</span>
                </div>

                <div class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 alerta-ayudante-ok d-none">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><strong>Asistencia Confirmada:</strong> este ayudante asistió hoy y está listo para la ruta.</div>
                </div>

                <div class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 alerta-ayudante-falta d-none">
                    <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                    <div>
                        <strong>¡Atención Operativa!</strong> Este ayudante <u>no marcó asistencia hoy</u>.
                        Para iniciar el recorrido, es <strong>obligatorio</strong> asignarle un retén disponible.
                    </div>
                </div>

                <div class="grupo-ayudante-reten mt-2 d-none">
                    <label class="form-label fw-semibold">
                        Asignar Ayudante de Retén (Sustituto) <span class="text-danger">*</span>
                    </label>
                    <select class="form-select select-ayudante-reten">
                        <option value="">-- Seleccione un Ayudante de Retén --</option>
                        @foreach ($retenesAyudantes as $retAyu)
                            <option value="{{ $retAyu->id }}">
                                {{ $retAyu->nombre_completo }} {{ $retAyu->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback d-block error-ayudante-reten d-none"></div>
                    <div class="form-text small texto-suave">Solo se muestran los trabajadores registrados con función de Ayudante.</div>
                </div>
            </div>
        </template>

    </x-modal-crear-editar>

    {{-- ============ MODAL 2: NUEVO RECORRIDO MANUAL / CONTINGENCIA (BOTÓN CABECERA) ============ --}}
    <x-modal-crear-editar
        id="modalNuevoRecorridoManual"
        titulo="Registrar Nuevo Recorrido (Manual / Contingencia)"
        titulo-editar="Modificar Recorrido"
        :accion="route('panel.recorridos.store')"
        :base="route('panel.recorridos.index')"
        tamano="modal-lg">

        <div class="mb-3">
            <label for="manual_programacion_id" class="form-label fw-semibold">
                Seleccionar Programación / Ruta Pendiente <span class="text-danger">*</span>
            </label>
            <select name="programacion_id" id="manual_programacion_id"
                    class="form-select @error('programacion_id') is-invalid @enderror" required>
                <option value="">-- Seleccionar programación de hoy --</option>
                @foreach ($programacionesPendientes as $progPend)
                    <option value="{{ $progPend->id }}"
                            data-turno="{{ $progPend->turno->nombre ?? 'Turno' }}"
                            data-vehiculo="{{ $progPend->vehiculo->placa ?? 'Vehículo' }} ({{ $progPend->vehiculo->modelo?->nombre ?? '' }})"
                            data-zona="{{ $progPend->zona->nombre ?? 'Zona' }}"
                            data-conductor="{{ $progPend->conductor?->nombre_completo ?? '—' }}"
                            data-conductor-asistio="{{ $progPend->conductor_asistio ? '1' : '0' }}"
                            data-ayudantes="{{ $progPend->ayudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo, 'asistio' => $a->asistio_hoy])->toJson() }}"
                            {{ old('programacion_id') == $progPend->id ? 'selected' : '' }}>
                        #{{ $progPend->id }} — {{ $progPend->turno->nombre ?? 'Turno' }} | {{ $progPend->vehiculo->placa ?? 'Vehículo' }} | Conductor: {{ $progPend->conductor?->nombre_completo ?? 'Sin conductor' }} ({{ $progPend->zona->nombre ?? 'Zona' }})
                    </option>
                @endforeach
            </select>
            @error('programacion_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text small texto-suave">Seleccione la programación programada para hoy que se iniciará de forma manual o contingente.</div>
        </div>

        {{-- Resumen dinámico de la ruta seleccionada --}}
        <div id="manual_resumen_contenedor" class="p-3 bg-light rounded-3 border mb-3 d-none">
            <div class="row g-2 text-center text-sm-start">
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Turno</span>
                    <strong id="manual_resumen_turno" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Vehículo</span>
                    <strong id="manual_resumen_vehiculo" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Zona / Distrito</span>
                    <strong id="manual_resumen_zona" class="text-dark">—</strong>
                </div>
            </div>
        </div>

        {{-- Conductor Titular y Retén --}}
        <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3" style="border-left: 4px solid var(--color-primary) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-badge me-1"></i> Conductor
                </h6>
                <span id="manual_nombre_conductor" class="fw-bold text-dark">—</span>
            </div>

            <div id="manual_alerta_conductor_ok" class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                <div><strong>Asistencia Confirmada:</strong> El conductor titular asistió hoy y está disponible.</div>
            </div>

            <div id="manual_alerta_conductor_falta" class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                <div><strong>¡Atención Operativa!</strong> El conductor titular <u>no marcó asistencia hoy</u>. Asigne un retén obligatorio.</div>
            </div>

            <div class="mt-2">
                <label for="manual_select_conductor_reten" class="form-label fw-semibold">
                    Conductor de Retén (Sustituto / Contingencia)
                </label>
                <select name="conductor_sustituto_id" id="manual_select_conductor_reten" class="form-select">
                    <option value="">-- Usar Conductor Titular (o seleccionar retén sustituto) --</option>
                    @foreach ($retenesConductores as $retCon)
                        <option value="{{ $retCon->id }}">
                            {{ $retCon->nombre_completo }} {{ $retCon->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text small texto-suave">Seleccione únicamente si requiere cambiar al conductor o sustituir una falta.</div>
            </div>
        </div>

        {{-- Ayudantes dinámicos para modal manual --}}
        <div id="manual_contenedor_ayudantes"></div>

        <template id="plantilla_ayudante_manual">
            <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3 tarjeta-ayudante-manual" style="border-left: 4px solid var(--color-warning) !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-people me-1"></i> Ayudante
                    </h6>
                    <span class="fw-bold text-dark nombre-ayudante-manual">—</span>
                </div>

                <div class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 alerta-ayudante-manual-ok d-none">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><strong>Asistencia Confirmada:</strong> Este ayudante asistió hoy.</div>
                </div>

                <div class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 alerta-ayudante-manual-falta d-none">
                    <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                    <div><strong>¡Atención Operativa!</strong> Este ayudante <u>no marcó asistencia hoy</u>. Debe asignar un retén.</div>
                </div>

                <div class="grupo-ayudante-manual-reten mt-2">
                    <label class="form-label fw-semibold">
                        Ayudante de Retén (Sustituto / Contingencia)
                    </label>
                    <select class="form-select select-ayudante-manual-reten">
                        <option value="">-- Usar Ayudante Titular (o seleccionar retén) --</option>
                        @foreach ($retenesAyudantes as $retAyu)
                            <option value="{{ $retAyu->id }}">
                                {{ $retAyu->nombre_completo }} {{ $retAyu->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </template>

        <div class="row g-2">
            <div class="col-12 col-md-6">
                <label for="manual_fecha_ejecucion" class="form-label fw-semibold">Fecha de Operación</label>
                <input type="date" name="fecha_ejecucion" id="manual_fecha_ejecucion" class="form-control" value="{{ $fechaHoy }}" readonly>
            </div>
            <div class="col-12 col-md-6">
                <label for="manual_hora_inicio" class="form-label fw-semibold">Hora de Inicio Real</label>
                <input type="time" name="hora_inicio_real" id="manual_hora_inicio" class="form-control" value="{{ now()->format('H:i') }}">
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- ============ MODAL 3: DETALLE DEL RECORRIDO ============ --}}
    <x-modal-detalle id="modalRecorridoDetalle" titulo="Detalle del Recorrido" tamano="modal-lg">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Código de Recorrido</span>
                <strong class="fs-5 text-primary" data-campo="codigo">—</strong>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Estado</span>
                <span class="badge bg-light text-dark border fs-6" data-campo="estado">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Turno</span>
                <span class="fw-bold" data-campo="turno">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Vehículo</span>
                <span class="fw-bold" data-campo="vehiculo">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Zona Operativa</span>
                <span class="fw-bold" data-campo="zona">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Conductor en Ruta</span>
                <span class="fw-bold" data-campo="conductor">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Ayudante en Ruta</span>
                <span class="fw-bold" data-campo="ayudante">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Hora Inicio Real</span>
                <span class="fw-semibold" data-campo="hora_inicio">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Hora Fin Real</span>
                <span class="fw-semibold" data-campo="hora_fin">—</span>
            </div>
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============ FILTRADO EN VIVO POR TEXTO (BUSCADOR SUPERIOR) ============
        const buscador = document.getElementById('buscador-recorridos');
        if (buscador) {
            buscador.addEventListener('input', function () {
                const query = this.value.toLowerCase().trim();
                ['tabla-rutas-pendientes', 'tabla-recorridos-hoy'].forEach(function (tablaId) {
                    const tabla = document.getElementById(tablaId);
                    if (!tabla) return;
                    const filas = tabla.querySelectorAll('tbody tr');
                    filas.forEach(function (fila) {
                        if (fila.querySelector('td[colspan]')) return;
                        const texto = fila.textContent.toLowerCase();
                        fila.style.display = texto.includes(query) ? '' : 'none';
                    });
                });
            });
        }

        // ============ MODAL 1: INICIAR RUTA DESDE FILA ============
        const botonesIniciar = document.querySelectorAll('.btn-iniciar-ruta');
        botonesIniciar.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const progId = btn.dataset.progId;
                const turno = btn.dataset.progTurno;
                const vehiculo = btn.dataset.progVehiculo;
                const zona = btn.dataset.progZona;
                const conductor = btn.dataset.progConductor;
                const conductorAsistio = btn.dataset.progConductorAsistio === '1';
                const ayudantes = JSON.parse(btn.dataset.progAyudantes || '[]');

                // Rellenar cabecera del modal
                const inputProgId = document.getElementById('input_programacion_id');
                if (inputProgId) inputProgId.value = progId;

                const resTurno = document.getElementById('resumen_turno');
                if (resTurno) resTurno.textContent = turno;

                const resVehiculo = document.getElementById('resumen_vehiculo');
                if (resVehiculo) resVehiculo.textContent = vehiculo;

                const resZona = document.getElementById('resumen_zona');
                if (resZona) resZona.textContent = zona;

                // Conductor
                const nomCond = document.getElementById('nombre_conductor_titular');
                if (nomCond) nomCond.textContent = conductor;

                const alertaCondOk = document.getElementById('alerta_conductor_ok');
                const alertaCondFalta = document.getElementById('alerta_conductor_falta');
                const grupoCondReten = document.getElementById('grupo_conductor_reten');
                const selCondReten = document.getElementById('select_conductor_reten');

                if (conductorAsistio) {
                    if (alertaCondOk) alertaCondOk.classList.remove('d-none');
                    if (alertaCondFalta) alertaCondFalta.classList.add('d-none');
                    if (selCondReten) {
                        selCondReten.required = false;
                        selCondReten.value = '';
                    }
                    if (grupoCondReten) grupoCondReten.classList.add('d-none');
                } else {
                    if (alertaCondOk) alertaCondOk.classList.add('d-none');
                    if (alertaCondFalta) alertaCondFalta.classList.remove('d-none');
                    if (selCondReten) selCondReten.required = true;
                    if (grupoCondReten) grupoCondReten.classList.remove('d-none');
                }

                // Ayudantes dinámicos clonados desde la plantilla
                const contenedorAyudantes = document.getElementById('contenedor_ayudantes');
                const plantillaAyudante = document.getElementById('plantilla_ayudante');
                if (contenedorAyudantes && plantillaAyudante) {
                    contenedorAyudantes.innerHTML = '';

                    ayudantes.forEach(function (ayudante) {
                        const tarjeta = plantillaAyudante.content.cloneNode(true);

                        tarjeta.querySelector('.nombre-ayudante').textContent = ayudante.nombre;

                        const alertaOk = tarjeta.querySelector('.alerta-ayudante-ok');
                        const alertaFalta = tarjeta.querySelector('.alerta-ayudante-falta');
                        const grupoReten = tarjeta.querySelector('.grupo-ayudante-reten');
                        const selectReten = tarjeta.querySelector('.select-ayudante-reten');

                        selectReten.name = `ayudantes_retenes[${ayudante.id}]`;

                        if (ayudante.asistio) {
                            alertaOk.classList.remove('d-none');
                            grupoReten.classList.add('d-none');
                            selectReten.required = false;
                        } else {
                            alertaFalta.classList.remove('d-none');
                            grupoReten.classList.remove('d-none');
                            selectReten.required = true;
                        }

                        contenedorAyudantes.appendChild(tarjeta);
                    });
                }
            });
        });

        // ============ MODAL 2: SELECCIÓN DINÁMICA DE PROGRAMACIÓN MANUAL ============
        const selectProgManual = document.getElementById('manual_programacion_id');
        if (selectProgManual) {
            selectProgManual.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                const contenedorResumen = document.getElementById('manual_resumen_contenedor');
                const contenedorAyudantes = document.getElementById('manual_contenedor_ayudantes');
                const plantillaAyudanteManual = document.getElementById('plantilla_ayudante_manual');

                if (!opt || !opt.value) {
                    if (contenedorResumen) contenedorResumen.classList.add('d-none');
                    if (contenedorAyudantes) contenedorAyudantes.innerHTML = '';
                    const nomCond = document.getElementById('manual_nombre_conductor');
                    if (nomCond) nomCond.textContent = '—';
                    const alOk = document.getElementById('manual_alerta_conductor_ok');
                    if (alOk) alOk.classList.add('d-none');
                    const alFalta = document.getElementById('manual_alerta_conductor_falta');
                    if (alFalta) alFalta.classList.add('d-none');
                    return;
                }

                if (contenedorResumen) contenedorResumen.classList.remove('d-none');

                const turno = opt.dataset.turno || '—';
                const vehiculo = opt.dataset.vehiculo || '—';
                const zona = opt.dataset.zona || '—';
                const conductor = opt.dataset.conductor || '—';
                const conductorAsistio = opt.dataset.conductorAsistio === '1';
                const ayudantes = JSON.parse(opt.dataset.ayudantes || '[]');

                const elTurno = document.getElementById('manual_resumen_turno');
                if (elTurno) elTurno.textContent = turno;
                const elVehiculo = document.getElementById('manual_resumen_vehiculo');
                if (elVehiculo) elVehiculo.textContent = vehiculo;
                const elZona = document.getElementById('manual_resumen_zona');
                if (elZona) elZona.textContent = zona;

                const nomCond = document.getElementById('manual_nombre_conductor');
                if (nomCond) nomCond.textContent = conductor;

                const alOk = document.getElementById('manual_alerta_conductor_ok');
                const alFalta = document.getElementById('manual_alerta_conductor_falta');
                const selReten = document.getElementById('manual_select_conductor_reten');

                if (conductorAsistio) {
                    if (alOk) alOk.classList.remove('d-none');
                    if (alFalta) alFalta.classList.add('d-none');
                    if (selReten) selReten.required = false;
                } else {
                    if (alOk) alOk.classList.add('d-none');
                    if (alFalta) alFalta.classList.remove('d-none');
                    if (selReten) selReten.required = true;
                }

                // Renderizar ayudantes
                if (contenedorAyudantes && plantillaAyudanteManual) {
                    contenedorAyudantes.innerHTML = '';
                    ayudantes.forEach(function (ayu) {
                        const tarjeta = plantillaAyudanteManual.content.cloneNode(true);
                        tarjeta.querySelector('.nombre-ayudante-manual').textContent = ayu.nombre;

                        const aOk = tarjeta.querySelector('.alerta-ayudante-manual-ok');
                        const aFalta = tarjeta.querySelector('.alerta-ayudante-manual-falta');
                        const sReten = tarjeta.querySelector('.select-ayudante-manual-reten');

                        sReten.name = `ayudantes_retenes[${ayu.id}]`;

                        if (ayu.asistio) {
                            aOk.classList.remove('d-none');
                            sReten.required = false;
                        } else {
                            aFalta.classList.remove('d-none');
                            sReten.required = true;
                        }

                        contenedorAyudantes.appendChild(tarjeta);
                    });
                }
            });
        }
    });
</script>
@endpush

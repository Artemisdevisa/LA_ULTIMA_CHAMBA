@extends('layouts.panel')

@section('title', 'Dashboard de Programaciones - RECOLECTA')

@section('content')

    {{-- Encabezado --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-speedometer2 me-2 text-success"></i>Dashboard de Programaciones
            </h4>
            <p class="small texto-suave mb-0">
                Monitoreo general, métricas operativas y gestión de personal faltante.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-oscuro btn-sm">
                <i class="bi bi-calendar3 me-1"></i> Ir a Programaciones
            </a>
            <a href="{{ route('panel.cambios.historial.index') }}" class="btn btn-outline-verde btn-sm">
                <i class="bi bi-arrow-left-right me-1"></i> Gestión de Cambios
            </a>
        </div>
    </div>

    {{-- Tarjetas KPI Resumen --}}
    <div class="row g-3 mb-4">
        {{-- Total Programaciones --}}
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3 border-start border-4 border-dark">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small fw-semibold texto-suave text-uppercase">Total Programaciones</div>
                        <div class="display-6 fw-bold mt-1 text-dark">{{ $totalProgramaciones }}</div>
                    </div>
                    <div class="p-2 rounded bg-light text-dark">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
                <div class="small texto-suave mt-2">
                    <i class="bi bi-layers me-1"></i> En el período seleccionado
                </div>
            </div>
        </div>

        {{-- Programaciones Completadas --}}
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small fw-semibold text-success text-uppercase">Completadas</div>
                        <div class="display-6 fw-bold mt-1 text-success">{{ $completadas }}</div>
                    </div>
                    <div class="p-2 rounded bg-success-subtle text-success">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
                <div class="small texto-suave mt-2">
                    <span class="text-success fw-semibold">
                        {{ $totalProgramaciones > 0 ? round(($completadas / $totalProgramaciones) * 100, 1) : 0 }}%
                    </span> del total programado
                </div>
            </div>
        </div>

        {{-- Programaciones Incompletas (Reprogramadas o Pendientes) --}}
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small fw-semibold text-warning text-uppercase">Incompletas</div>
                        <div class="display-6 fw-bold mt-1 text-warning">{{ $incompletas }}</div>
                    </div>
                    <div class="p-2 rounded bg-warning-subtle text-warning">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
                <div class="small texto-suave mt-2">
                    <i class="bi bi-exclamation-circle me-1"></i> Pendientes o reprogramadas
                </div>
            </div>
        </div>

        {{-- Personal Faltante --}}
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3 border-start border-4 border-danger">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small fw-semibold text-danger text-uppercase">Personal Faltante</div>
                        <div class="display-6 fw-bold mt-1 text-danger">{{ $personalFaltante }}</div>
                    </div>
                    <div class="p-2 rounded bg-danger-subtle text-danger">
                        <i class="bi bi-person-x fs-4"></i>
                    </div>
                </div>
                <div class="small texto-suave mt-2">
                    <i class="bi bi-shield-exclamation me-1"></i> Sin conductor o ayudantes
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros de Búsqueda --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.dashboard') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-fecha" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-calendar-event me-1 text-muted"></i> Fecha de operación:
                </label>
                <input type="date" name="fecha" id="filtro-fecha" class="form-control form-control-sm"
                       value="{{ $fecha }}">
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-turno" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-clock me-1 text-muted"></i> Turno:
                </label>
                <select name="turno_id" id="filtro-turno" class="form-select form-select-sm">
                    <option value="">Todos los turnos</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" {{ (string) $turnoId === (string) $turno->id ? 'selected' : '' }}>
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin ?? $turno->hora_termino, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-estado" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-funnel me-1 text-muted"></i> Visualización:
                </label>
                <select name="estado" id="filtro-estado" class="form-select form-select-sm">
                    <option value="" {{ empty($filtroEstado) ? 'selected' : '' }}>Requieren atención (Incompletas / Faltante)</option>
                    <option value="faltante" {{ $filtroEstado === 'faltante' ? 'selected' : '' }}>Solo Personal Faltante</option>
                    <option value="pendiente" {{ $filtroEstado === 'pendiente' ? 'selected' : '' }}>Solo Pendientes</option>
                    <option value="reprogramado" {{ $filtroEstado === 'reprogramado' ? 'selected' : '' }}>Solo Reprogramadas</option>
                    <option value="completado" {{ $filtroEstado === 'completado' ? 'selected' : '' }}>Solo Completadas</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-verde btn-sm flex-grow-1">
                    <i class="bi bi-search me-1"></i> Buscar
                </button>
                <a href="{{ route('panel.dashboard') }}" class="btn btn-outline-neutro btn-sm" title="Limpiar filtros">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Tabla de Programaciones que Requieren Atención --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Programaciones que Requieren Atención
                </h5>
                <p class="small texto-suave mb-0">
                    Mostrando programaciones incompletas o que carecen de conductor o ayudantes asignados.
                </p>
            </div>
            <span class="badge bg-light text-dark border">
                Total: {{ $programacionesAtencion->total() }}
            </span>
        </div>

        @if ($programacionesAtencion->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                <h6 class="fw-bold mb-1">¡Todo en orden!</h6>
                <p class="small texto-suave mb-0">
                    No se encontraron programaciones con incidencias o falta de personal para los filtros seleccionados.
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th scope="col" style="width: 70px;">Prog. #</th>
                            <th scope="col">Zona</th>
                            <th scope="col">Turno</th>
                            <th scope="col">Vigencia y Días</th>
                            <th scope="col">Conductor</th>
                            <th scope="col">Ayudantes</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @foreach ($programacionesAtencion as $prog)
                            @php
                                $faltaConductor = is_null($prog->conductor_id);
                                $faltaAyudantes = $prog->ayudantes->isEmpty();
                                $requierePersonal = $faltaConductor || $faltaAyudantes;
                            @endphp
                            <tr>
                                <td class="fw-bold">
                                    #{{ $prog->id }}
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $prog->zona?->nombre ?? 'Zona #' . $prog->zona_id }}</div>
                                    <div class="text-muted" style="font-size: .75rem;">
                                        <i class="bi bi-truck me-1"></i>{{ $prog->vehiculo?->placa ?? 'Sin vehículo' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-clock me-1"></i>{{ $prog->turno?->nombre ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div>{{ $prog->fecha_inicio?->format('d/m/Y') }} al {{ $prog->fecha_termino?->format('d/m/Y') }}</div>
                                    <div class="text-muted" style="font-size: .75rem;">
                                        {{ is_array($prog->dias_semana) ? implode(', ', $prog->dias_semana) : $prog->dias_semana }}
                                    </div>
                                </td>
                                <td>
                                    @if ($faltaConductor)
                                        <span class="badge bg-danger-subtle text-danger border border-danger">
                                            <i class="bi bi-person-x me-1"></i>Sin Conductor
                                        </span>
                                    @else
                                        <div class="fw-semibold text-truncate" style="max-width: 160px;" title="{{ $prog->conductor->nombre_completo }}">
                                            <i class="bi bi-person-badge text-success me-1"></i>{{ $prog->conductor->nombre_completo }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($faltaAyudantes)
                                        <span class="badge bg-danger-subtle text-danger border border-danger">
                                            <i class="bi bi-people-fill me-1"></i>Sin Ayudantes
                                        </span>
                                    @else
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($prog->ayudantes as $ayudante)
                                                <span class="badge bg-secondary-subtle text-secondary border">
                                                    {{ $ayudante->primer_nombre ?? $ayudante->nombre_completo }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($prog->estado === \App\Models\Programacion::ESTADO_REPROGRAMADO)
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-arrow-repeat me-1"></i>Reprogramado
                                        </span>
                                    @elseif ($prog->estado === \App\Models\Programacion::ESTADO_FINALIZADA || $prog->estado === 'completado')
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle me-1"></i>Completado
                                        </span>
                                    @else
                                        <span class="badge bg-info text-dark">
                                            <i class="bi bi-hourglass-split me-1"></i>Pendiente
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        @if ($requierePersonal)
                                            <button type="button" class="btn btn-sm btn-verde btn-asignar-personal"
                                                    data-id="{{ $prog->id }}"
                                                    data-bs-toggle="tooltip"
                                                    title="Asignar conductor o ayudantes faltantes">
                                                <i class="bi bi-person-plus-fill me-1"></i>Asignar Personal
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-verde btn-asignar-personal"
                                                    data-id="{{ $prog->id }}"
                                                    data-bs-toggle="tooltip"
                                                    title="Modificar personal asignado">
                                                <i class="bi bi-people me-1"></i>Ver Personal
                                            </button>
                                        @endif
                                        <a href="{{ route('panel.programaciones.index', ['buscar' => $prog->id]) }}"
                                           class="btn btn-sm btn-outline-neutro"
                                           title="Ver programación completa">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $programacionesAtencion->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Asignar Personal Faltante --}}
    <div class="modal fade" id="modalAsignarPersonal" tabindex="-1" aria-labelledby="modalAsignarPersonalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalAsignarPersonalLabel">
                        <i class="bi bi-person-check-fill text-success me-2"></i>Asignar Personal - Programación #<span id="txt-prog-id"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Loader --}}
                    <div id="modal-asignar-loading" class="text-center py-5">
                        <div class="spinner-border text-success" role="status">
                            <span class="visually-hidden">Cargando personal disponible...</span>
                        </div>
                        <p class="small texto-suave mt-2">Buscando conductores y ayudantes disponibles sin conflictos...</p>
                    </div>

                    {{-- Contenido del Modal --}}
                    <div id="modal-asignar-contenido" style="display: none;">
                        {{-- Resumen de la programación --}}
                        <div class="alert alert-light border d-flex flex-wrap gap-3 align-items-center mb-4 py-2 px-3">
                            <div>
                                <span class="texto-suave small d-block">Zona:</span>
                                <strong id="txt-prog-zona">—</strong>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <span class="texto-suave small d-block">Turno:</span>
                                <strong id="txt-prog-turno">—</strong>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <span class="texto-suave small d-block">Fechas de operación:</span>
                                <strong id="txt-prog-fechas">—</strong>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <span class="texto-suave small d-block">Días:</span>
                                <strong id="txt-prog-dias">—</strong>
                            </div>
                        </div>

                        <form id="formAsignarPersonal">
                            <input type="hidden" id="asignar-programacion-id">

                            {{-- Asignación de Conductor --}}
                            <div class="card p-3 mb-3 border">
                                <label for="select-conductor" class="form-label fw-bold small text-uppercase mb-1">
                                    <i class="bi bi-person-badge text-success me-1"></i> Conductor
                                </label>
                                <p class="small texto-suave mb-2">
                                    Seleccione el conductor disponible para este rango y turno (sin vacaciones ni superposiciones).
                                </p>
                                <select id="select-conductor" class="form-select form-select-sm">
                                    <option value="">-- Sin conductor asignado --</option>
                                </select>
                                <div id="feedback-conductor" class="small mt-1 text-muted"></div>
                            </div>

                            {{-- Asignación de Ayudantes --}}
                            <div class="card p-3 mb-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold small text-uppercase mb-0">
                                        <i class="bi bi-people-fill text-success me-1"></i> Ayudantes de Recolección
                                    </label>
                                    <span class="small badge bg-light text-muted border" id="badge-max-ayudantes">
                                        Máximo: 2 ayudantes
                                    </span>
                                </div>
                                <p class="small texto-suave mb-2">
                                    Seleccione los ayudantes disponibles. No se pueden duplicar ni asignar al mismo conductor.
                                </p>
                                <div id="contenedor-selects-ayudantes" class="d-flex flex-column gap-2">
                                    {{-- Se generan dinámicamente --}}
                                </div>
                            </div>

                            {{-- Alerta informativa --}}
                            <div class="alert alert-info py-2 px-3 small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Solo se muestran trabajadores con contrato vigente durante todo el período, sin vacaciones aprobadas y sin superposiciones en el mismo turno.
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-neutro btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-verde btn-sm" id="btn-guardar-asignacion">
                        <i class="bi bi-check-lg me-1"></i> Guardar Asignación
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const modalEl = document.getElementById('modalAsignarPersonal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;

    const loadingEl = document.getElementById('modal-asignar-loading');
    const contenidoEl = document.getElementById('modal-asignar-contenido');
    const selectConductor = document.getElementById('select-conductor');
    const contenedorAyudantes = document.getElementById('contenedor-selects-ayudantes');
    const btnGuardar = document.getElementById('btn-guardar-asignacion');

    let conductoresDisponibles = [];
    let ayudantesDisponibles = [];
    let maxAyudantes = 2;
    let programacionActualId = null;

    // Abrir modal y cargar personal disponible
    document.querySelectorAll('.btn-asignar-personal').forEach(button => {
        button.addEventListener('click', async function () {
            const id = this.getAttribute('data-id');
            if (!id || !modal) return;

            programacionActualId = id;
            document.getElementById('txt-prog-id').textContent = id;
            document.getElementById('asignar-programacion-id').value = id;

            // Reset UI
            loadingEl.style.display = 'block';
            contenidoEl.style.display = 'none';
            btnGuardar.disabled = true;
            modal.show();

            try {
                const response = await fetch(`/panel/dashboard/personal-disponible/${id}`, {
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    throw new Error('No se pudo cargar la información de disponibilidad.');
                }

                const data = await response.json();
                const prog = data.programacion;

                document.getElementById('txt-prog-zona').textContent = prog.zona;
                document.getElementById('txt-prog-turno').textContent = prog.turno;
                document.getElementById('txt-prog-fechas').textContent = prog.fechas;
                document.getElementById('txt-prog-dias').textContent = prog.dias_semana;

                maxAyudantes = prog.max_ayudantes || 2;
                document.getElementById('badge-max-ayudantes').textContent = `Capacidad: hasta ${maxAyudantes} ayudantes`;

                conductoresDisponibles = data.conductores_disponibles || [];
                ayudantesDisponibles = data.ayudantes_disponibles || [];

                // Poblar select conductor
                selectConductor.innerHTML = '<option value="">-- Sin conductor asignado --</option>';
                // Si el conductor actual no está en la lista de disponibles (por ejemplo ya asignado a esta misma), incluirlo
                if (prog.conductor_actual && !conductoresDisponibles.some(c => c.id === prog.conductor_actual.id)) {
                    const opt = document.createElement('option');
                    opt.value = prog.conductor_actual.id;
                    opt.textContent = `${prog.conductor_actual.nombre} (Actual)`;
                    selectConductor.appendChild(opt);
                }

                conductoresDisponibles.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = `${c.nombre_completo} (DNI: ${c.numero_documento})`;
                    selectConductor.appendChild(opt);
                });

                if (prog.conductor_actual) {
                    selectConductor.value = prog.conductor_actual.id;
                }

                // Generar selects para ayudantes según capacidad
                contenedorAyudantes.innerHTML = '';
                const ayudantesActuales = prog.ayudantes_actuales || [];

                for (let i = 0; i < maxAyudantes; i++) {
                    const div = document.createElement('div');
                    div.className = 'input-group input-group-sm';

                    const span = document.createElement('span');
                    span.className = 'input-group-text';
                    span.textContent = `Ayudante #${i + 1}:`;

                    const select = document.createElement('select');
                    select.className = 'form-select select-ayudante-item';
                    select.name = `ayudantes[${i}]`;
                    select.innerHTML = '<option value="">-- Seleccionar ayudante disponible --</option>';

                    // Si hay ayudante actual para este índice, agregarlo si no está
                    const actual = ayudantesActuales[i];
                    if (actual && !ayudantesDisponibles.some(a => a.id === actual.id)) {
                        const opt = document.createElement('option');
                        opt.value = actual.id;
                        opt.textContent = `${actual.nombre} (Actual)`;
                        select.appendChild(opt);
                    }

                    ayudantesDisponibles.forEach(a => {
                        const opt = document.createElement('option');
                        opt.value = a.id;
                        opt.textContent = `${a.nombre_completo} (DNI: ${a.numero_documento})`;
                        select.appendChild(opt);
                    });

                    if (actual) {
                        select.value = actual.id;
                    }

                    div.appendChild(span);
                    div.appendChild(select);
                    contenedorAyudantes.appendChild(div);
                }

                loadingEl.style.display = 'none';
                contenidoEl.style.display = 'block';
                btnGuardar.disabled = false;

            } catch (err) {
                console.error(err);
                loadingEl.style.display = 'none';
                Swal.fire({
                    icon: 'error',
                    title: 'Error de conexión',
                    text: err.message || 'No se pudo obtener la lista de personal disponible.'
                });
            }
        });
    });

    // Guardar asignación
    if (btnGuardar) {
        btnGuardar.addEventListener('click', async function () {
            if (!programacionActualId) return;

            const conductorId = selectConductor.value ? parseInt(selectConductor.value) : null;
            const ayudantesElements = document.querySelectorAll('.select-ayudante-item');
            const ayudantes = [];

            ayudantesElements.forEach(sel => {
                if (sel.value) {
                    ayudantes.push(parseInt(sel.value));
                }
            });

            // Validar que conductor no sea ayudante
            if (conductorId && ayudantes.includes(conductorId)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Personal Duplicado',
                    text: 'El conductor seleccionado no puede ser asignado también como ayudante.'
                });
                return;
            }

            // Validar que no haya ayudantes repetidos
            const unicos = new Set(ayudantes);
            if (unicos.size !== ayudantes.length) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Ayudantes Duplicados',
                    text: 'Ha seleccionado el mismo ayudante en más de una casilla.'
                });
                return;
            }

            btnGuardar.disabled = true;
            btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

            try {
                const response = await fetch(`/panel/dashboard/asignar-personal/${programacionActualId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        conductor_id: conductorId,
                        ayudantes: ayudantes
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    const errorMsg = data.errores ? data.errores.join('<br>') : (data.message || 'Error al guardar la asignación.');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Asignación',
                        html: errorMsg
                    });
                    btnGuardar.disabled = false;
                    btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar Asignación';
                    return;
                }

                modal.hide();
                await Swal.fire({
                    icon: 'success',
                    title: '¡Personal Asignado!',
                    text: data.message || 'Se ha actualizado el personal de la programación exitosamente.',
                    timer: 1600,
                    showConfirmButton: false
                });

                window.location.reload();

            } catch (err) {
                console.error(err);
                btnGuardar.disabled = false;
                btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar Asignación';
                Swal.fire({
                    icon: 'error',
                    title: 'Error Inesperado',
                    text: 'Ocurrió un error de red al procesar la asignación.'
                });
            }
        });
    }
});
</script>
@endpush

@extends('layouts.panel')

@section('title', 'Gestión de Cambios - Historial de Modificaciones - RECOLECTA')
@section('greeting', 'Gestión de Cambios')
@section('role', 'Auditoría de modificaciones operativas, reprogramaciones y cambios masivos')

{{-- Recursos y textos comunes de DataTables (window.TablasPanel) --}}
@include('panel._datatables')

@section('content')

    {{-- Barra de acciones (igual en todos los listados: Volver a la izquierda, crear a la derecha) --}}
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.cambios.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btn-abrir-cambio-masivo">
            <i class="bi bi-stack me-1"></i> Nuevo Cambio Masivo
        </button>
    </div>

    {{-- Filtros de Búsqueda --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form id="formFiltros" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-fecha-inicio" class="form-label small fw-semibold text-muted mb-1">Fecha Inicio:</label>
                <input type="date" name="fecha_inicio" id="filtro-fecha-inicio" class="form-control form-control-sm"
                       value="{{ $fechaInicio }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-fecha-fin" class="form-label small fw-semibold text-muted mb-1">Fecha Fin:</label>
                <input type="date" name="fecha_fin" id="filtro-fecha-fin" class="form-control form-control-sm"
                       value="{{ $fechaFin }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="filtro-tipo" class="form-label small fw-semibold text-muted mb-1">Tipo de Cambio:</label>
                <select name="tipo_cambio" id="filtro-tipo" class="form-select form-select-sm">
                    <option value="todos" {{ empty($tipoCambio) || $tipoCambio === 'todos' ? 'selected' : '' }}>Todos los tipos</option>
                    <option value="turno" {{ $tipoCambio === 'turno' ? 'selected' : '' }}>Cambio de Turno</option>
                    <option value="vehiculo" {{ $tipoCambio === 'vehiculo' ? 'selected' : '' }}>Cambio de Vehículo</option>
                    <option value="conductor" {{ $tipoCambio === 'conductor' ? 'selected' : '' }}>Cambio de Conductor</option>
                    <option value="ayudantes" {{ $tipoCambio === 'ayudantes' ? 'selected' : '' }}>Cambio de Ayudantes</option>
                    <option value="masivo" {{ $tipoCambio === 'masivo' ? 'selected' : '' }}>Operación Masiva</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-verde btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <button type="button" id="btnLimpiarFiltros" class="btn btn-outline-neutro btn-sm" title="Limpiar" aria-label="Limpiar filtros">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabla de Historial --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h5 class="fw-bold mb-3">
            <i class="bi bi-journal-text text-success me-2"></i>Registros de Modificaciones
        </h5>

        <div class="table-responsive">
            <table id="tablaHistorial" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Fecha y Hora</th>
                        <th scope="col">Programación</th>
                        <th scope="col">Tipo / Acción</th>
                        <th scope="col">Usuario</th>
                        <th scope="col">Motivo / Descripción</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody class="small"></tbody>
            </table>
        </div>
    </div>

    {{-- MODAL 1: Detalle Visual del Cambio (#modalDetallesCambio) --}}
    <div class="modal fade" id="modalDetallesCambio" tabindex="-1" aria-labelledby="modalDetallesCambioLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalDetallesCambioLabel">
                        <i class="bi bi-info-circle-fill text-success me-2"></i>Detalle de Modificación #<span id="dtl-id"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Metadatos del Cambio --}}
                    <div class="row g-2 mb-4 bg-light p-3 rounded border">
                        <div class="col-6 col-md-3">
                            <span class="text-muted small d-block">Fecha y Hora:</span>
                            <strong id="dtl-fecha" class="small">—</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted small d-block">Usuario Responsable:</span>
                            <strong id="dtl-usuario" class="small">—</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted small d-block">Acción / Tipo:</span>
                            <strong id="dtl-accion" class="small text-uppercase">—</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted small d-block">Programación Afectada:</span>
                            <strong id="dtl-prog" class="small">—</strong>
                        </div>
                        <div class="col-12 mt-2 pt-2 border-top">
                            <span class="text-muted small d-block">Motivo / Justificación:</span>
                            <span id="dtl-motivo" class="small text-dark fw-semibold">—</span>
                        </div>
                    </div>

                    {{-- Comparación Visual: Rojo para Valores Anteriores, Verde para Valores Nuevos --}}
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-arrow-left-right me-2 text-primary"></i>Campos Modificados (Antes vs. Después)
                    </h6>

                    <div id="dtl-contenedor-comparacion" class="d-flex flex-column gap-3">
                        {{-- Inyectado dinámicamente con JavaScript --}}
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-neutro btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL 2: Configuración de Cambio Masivo (#modalCambioMasivo) --}}
    <div class="modal fade" id="modalCambioMasivo" tabindex="-1" aria-labelledby="modalCambioMasivoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalCambioMasivoLabel">
                        <i class="bi bi-stack text-success me-2"></i>Nuevo Cambio Masivo en Programaciones
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="formCambioMasivo">
                    <div class="modal-body p-4">
                        <p class="small texto-suave mb-4">
                            Reemplaza un turno, conductor, ocupante o vehículo en todos los días pendientes del rango de fechas de una zona.
                            Solo cambian esos días: los días fuera del rango y la programación general quedan igual.
                        </p>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="cm-fecha-inicio" class="form-label small fw-bold text-uppercase mb-1">
                                    Fecha Inicio <span class="text-danger">*</span>
                                </label>
                                <input type="date" id="cm-fecha-inicio" class="form-control form-control-sm" min="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="cm-fecha-fin" class="form-label small fw-bold text-uppercase mb-1">
                                    Fecha Fin <span class="text-danger">*</span>
                                </label>
                                <input type="date" id="cm-fecha-fin" class="form-control form-control-sm" min="{{ today()->toDateString() }}" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="cm-zona" class="form-label small fw-bold text-uppercase mb-1">
                                    Zona <span class="text-danger">*</span>
                                </label>
                                <select id="cm-zona" class="form-select form-select-sm" required>
                                    <option value="">-- Seleccione una zona --</option>
                                    @foreach ($zonas as $z)
                                        <option value="{{ $z->id }}">{{ $z->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="cm-tipo-cambio" class="form-label small fw-bold text-uppercase mb-1">
                                    Tipo de Cambio <span class="text-danger">*</span>
                                </label>
                                <select id="cm-tipo-cambio" class="form-select form-select-sm" required>
                                    <option value="turno">Cambio de Turno</option>
                                    <option value="conductor">Cambio de Conductor</option>
                                    <option value="ocupante">Cambio de Ocupante (Ayudante)</option>
                                    <option value="vehiculo">Cambio de Vehículo</option>
                                </select>
                            </div>
                        </div>

                        {{-- Sección de Recursos: Origen vs Destino --}}
                        <div class="card p-3 mb-3 bg-light border">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="cm-recurso-origen" class="form-label small fw-bold text-danger text-uppercase mb-1">
                                        <i class="bi bi-x-circle me-1"></i> Recurso a Reemplazar (Actual) <span class="text-danger">*</span>
                                    </label>
                                    <select id="cm-recurso-origen" class="form-select form-select-sm" required>
                                        {{-- Poblado dinámicamente por JS --}}
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="cm-recurso-destino" class="form-label small fw-bold text-success text-uppercase mb-1">
                                        <i class="bi bi-check-circle me-1"></i> Nuevo Recurso (Destino) <span class="text-danger">*</span>
                                    </label>
                                    <select id="cm-recurso-destino" class="form-select form-select-sm" required>
                                        {{-- Poblado dinámicamente por JS --}}
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Motivo y Justificación --}}
                        <div class="mb-3">
                            <label for="cm-motivo" class="form-label small fw-bold text-uppercase mb-1">
                                Motivo Predefinido <span class="text-danger">*</span>
                            </label>
                            <select id="cm-motivo" class="form-select form-select-sm" required>
                                <option value="">-- Seleccione un motivo --</option>
                                @foreach ($motivos as $m)
                                    <option value="{{ $m->nombre }}">{{ $m->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-0">
                            <label for="cm-descripcion" class="form-label small fw-bold text-uppercase mb-1">
                                Detalle del Motivo <span class="text-danger">*</span>
                            </label>
                            <textarea id="cm-descripcion" class="form-control form-control-sm" rows="2" maxlength="200" required
                                      placeholder="Explique el motivo del cambio (por ejemplo, el vehículo entra a mantenimiento esa semana)..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-neutro btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-verde btn-sm" id="btn-previsualizar-masivo">
                            <i class="bi bi-arrow-right-circle me-1"></i> Siguiente: Resumen de Operación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL 3: Resumen de la Operación y Advertencia (#modalResumenCambioMasivo) --}}
    <div class="modal fade" id="modalResumenCambioMasivo" tabindex="-1" aria-labelledby="modalResumenCambioMasivoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom bg-light">
                    <h5 class="modal-title fw-bold" id="modalResumenCambioMasivoLabel">
                        <i class="bi bi-shield-check text-success me-2"></i>Resumen de la Operación de Cambio Masivo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- 1. Configuración General --}}
                    <div class="mb-4">
                        <h6 class="fw-bold text-uppercase small text-muted border-bottom pb-2 mb-3">
                            <i class="bi bi-gear-fill me-1"></i> 1. Configuración General
                        </h6>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <span class="text-muted small d-block">Rango de Fechas:</span>
                                <strong id="res-rango-fechas" class="small">—</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted small d-block">Zona Geográfica:</span>
                                <strong id="res-zona" class="small">—</strong>
                            </div>
                            <div class="col-sm-6 mt-2">
                                <span class="text-muted small d-block">Tipo de Recurso:</span>
                                <strong id="res-tipo-recurso" class="small">—</strong>
                            </div>
                            <div class="col-sm-6 mt-2">
                                <span class="text-muted small d-block">Días que se modificarán:</span>
                                <span id="res-total-afectadas" class="badge bg-primary fs-6">0 días</span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Gestión de Recursos --}}
                    <div class="mb-4">
                        <h6 class="fw-bold text-uppercase small text-muted border-bottom pb-2 mb-3">
                            <i class="bi bi-shuffle me-1"></i> 2. Gestión de Recursos
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <div class="p-3 rounded bg-danger-subtle border border-danger">
                                    <div class="small text-danger fw-bold text-uppercase mb-1">Recurso a Reemplazar</div>
                                    <div id="res-recurso-origen" class="fw-bold text-danger fs-6">—</div>
                                </div>
                            </div>
                            <div class="col-md-2 d-flex align-items-center justify-content-center text-center">
                                <i class="bi bi-arrow-right fs-2 text-muted"></i>
                            </div>
                            <div class="col-md-5">
                                <div class="p-3 rounded bg-success-subtle border border-success">
                                    <div class="small text-success fw-bold text-uppercase mb-1">Nuevo Recurso Asignado</div>
                                    <div id="res-recurso-destino" class="fw-bold text-success fs-6">—</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 bg-light p-3 rounded border">
                            <div class="small text-muted">Motivo: <strong id="res-motivo" class="text-dark">—</strong></div>
                            <div class="small text-muted mt-1">Detalle del motivo: <span id="res-descripcion" class="text-dark">—</span></div>
                        </div>

                        {{-- Días que se van a modificar (fecha y programación) --}}
                        <div class="mt-3">
                            <div class="small text-muted mb-1">Días afectados:</div>
                            <div id="res-dias" class="d-flex flex-wrap gap-1 small" style="max-height: 120px; overflow-y: auto;"></div>
                        </div>
                    </div>

                    {{-- Advertencia Amarilla de Acción Irreversible --}}
                    <div class="alert alert-warning border border-warning d-flex align-items-start gap-3 p-3 mb-0" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-3 text-warning flex-shrink-0"></i>
                        <div>
                            <h6 class="fw-bold mb-1 text-dark">Advertencia de Acción Irreversible</h6>
                            <p class="small mb-0 text-dark">
                                Esta operación modificará todos los días listados arriba (solo los del rango) y dejará un registro en el
                                historial por cada día. Los días fuera del rango y la programación general no cambian. ¿Está seguro de continuar?
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-neutro btn-sm" id="btn-volver-configuracion">
                        <i class="bi bi-arrow-left me-1"></i> Modificar Configuración
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" id="btn-confirmar-cambio-masivo">
                        <i class="bi bi-check-circle-fill me-1"></i> Confirmar y Aplicar Cambio Masivo
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const rutaListado = @json(route('panel.cambios.historial.index'));
    const formFiltros = document.getElementById('formFiltros');

    async function pedirJson(url, opciones = {}) {
        const respuesta = await fetch(url, {
            ...opciones,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        const datos = await respuesta.json().catch(() => ({}));

        if (!respuesta.ok) {
            const mensaje = respuesta.status === 401
                ? 'Tu sesión venció. Vuelve a iniciar sesión.'
                : respuesta.status === 419
                    ? 'La sesión caducó. Recarga la página e inténtalo de nuevo.'
                    : datos.message || 'No se pudo completar la operación.';
            throw new Error(mensaje);
        }

        return datos;
    }

    function avisarError(error) {
        Swal.fire({ icon: 'error', title: 'No se pudo completar la operación', text: error.message });
    }

    /** Evita que un texto guardado se interprete como HTML dentro de la tabla. */
    function escapar(texto) {
        const div = document.createElement('div');
        div.textContent = texto ?? '';
        return div.innerHTML;
    }

    const insigniasAccion = {
        cambio_masivo: '<span class="badge bg-primary-subtle text-primary border border-primary"><i class="bi bi-stack me-1"></i>Cambio Masivo</span>',
        reprogramada: '<span class="badge bg-warning-subtle text-warning border border-warning"><i class="bi bi-arrow-repeat me-1"></i>Reprogramada</span>',
        creada: '<span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-plus-circle me-1"></i>Creada</span>',
    };

    const tabla = new DataTable('#tablaHistorial', {
        processing: true,
        serverSide: false,
        ajax: (_datos, responder) => {
            const filtros = new URLSearchParams(new FormData(formFiltros)).toString();
            pedirJson(`${rutaListado}?${filtros}`).then(responder).catch((error) => {
                responder({ data: [] });
                avisarError(error);
            });
        },
        order: [[1, 'desc']],
        pageLength: 15,
        lengthMenu: [15, 25, 50, 100],
        language: { ...TablasPanel.idioma, emptyTable: 'No se encontraron registros de cambios.', zeroRecords: 'Ningún registro coincide con la búsqueda.' },
        columns: [
            { data: 'id', className: 'fw-bold text-muted', render: (valor, tipo) => tipo === 'display' ? `#${valor}` : valor },
            { data: 'fecha', render: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' }, className: 'text-nowrap' },
            {
                data: 'programacion_id',
                render: (valor, tipo, fila) => {
                    // El día modificado (un cambio individual o masivo es de un día); sin fecha, es de toda la programación
                    const dia = fila.dia
                        ? `<div class="fw-semibold text-primary" style="font-size: .75rem;">Día ${escapar(fila.dia)}</div>`
                        : '<div class="text-muted" style="font-size: .75rem;">Toda la programación</div>';
                    if (tipo !== 'display') return `Prog. #${valor} ${fila.zona} ${fila.turno} ${fila.dia ?? ''}`;
                    if (!fila.programacion_url) return `<span class="text-muted">Prog. #${valor}</span>${dia}`;
                    return `<div class="fw-semibold"><a href="${escapar(fila.programacion_url)}" class="text-decoration-none">Prog. #${valor}</a></div>
                        <div class="text-muted" style="font-size: .75rem;">${escapar(fila.zona)} &bull; ${escapar(fila.turno)}</div>${dia}`;
                },
            },
            {
                data: 'accion',
                render: (valor, tipo) => {
                    if (tipo !== 'display') return valor;
                    const texto = valor ? valor.charAt(0).toUpperCase() + valor.slice(1) : '';
                    return insigniasAccion[valor] ?? `<span class="badge bg-secondary-subtle text-secondary border">${escapar(texto)}</span>`;
                },
            },
            { data: 'usuario', render: DataTable.render.text(), className: 'fw-semibold' },
            {
                data: 'detalle',
                render: (valor, tipo) => tipo === 'display'
                    ? `<span class="texto-suave text-truncate d-inline-block" style="max-width: 250px;" title="${escapar(valor)}">${escapar(valor)}</span>`
                    : valor,
            },
            {
                data: null, orderable: false, searchable: false,
                render: (_valor, tipo) => {
                    if (tipo !== 'display') return '';
                    const puedeEliminar = (window.PERMISOS ?? []).includes('cambios-historial.eliminar');
                    return `
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-sm btn-verde btn-ver-detalle-cambio" title="Ver detalle del cambio" aria-label="Ver detalle del cambio"><i class="bi bi-eye"></i></button>
                        ${puedeEliminar ? `<button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-historial" title="Eliminar registro" aria-label="Eliminar registro"><i class="bi bi-trash"></i></button>` : ''}
                    </div>`;
                },
            },
        ],
    });

    formFiltros.addEventListener('submit', (evento) => {
        evento.preventDefault();
        tabla.ajax.reload();
    });

    document.getElementById('btnLimpiarFiltros').addEventListener('click', () => {
        formFiltros.elements.fecha_inicio.value = '';
        formFiltros.elements.fecha_fin.value = '';
        formFiltros.elements.tipo_cambio.value = 'todos';
        tabla.ajax.reload();
    });

    const btnCambioMasivo = document.getElementById('btn-abrir-cambio-masivo');
    if (!(window.PERMISOS ?? []).includes('cambios-historial.crear')) {
        btnCambioMasivo.remove();
    }

    // Catálogos JS desde el servidor
    const catalogoTurnos = @json($turnos);
    const catalogoVehiculos = @json($vehiculos);
    // El nombre completo es un atributo calculado: se envía explícito para que llegue al JS
    const catalogoConductores = @json($conductores->map(fn ($persona) => ['id' => $persona->id, 'nombre_completo' => $persona->nombre_completo, 'dni' => $persona->dni])->values());
    const catalogoAyudantes = @json($ayudantes->map(fn ($persona) => ['id' => $persona->id, 'nombre_completo' => $persona->nombre_completo, 'dni' => $persona->dni])->values());

    // Modales Bootstrap
    const modalDetallesEl = document.getElementById('modalDetallesCambio');
    const modalDetalles = modalDetallesEl ? new bootstrap.Modal(modalDetallesEl) : null;

    const modalMasivoEl = document.getElementById('modalCambioMasivo');
    const modalMasivo = modalMasivoEl ? new bootstrap.Modal(modalMasivoEl) : null;

    const modalResumenEl = document.getElementById('modalResumenCambioMasivo');
    const modalResumen = modalResumenEl ? new bootstrap.Modal(modalResumenEl) : null;

    // Elementos del Modal Cambio Masivo
    const tipoCambioSelect = document.getElementById('cm-tipo-cambio');
    const recursoOrigenSelect = document.getElementById('cm-recurso-origen');
    const recursoDestinoSelect = document.getElementById('cm-recurso-destino');
    const formMasivo = document.getElementById('formCambioMasivo');
    const btnPrevisualizar = document.getElementById('btn-previsualizar-masivo');
    const btnConfirmar = document.getElementById('btn-confirmar-cambio-masivo');
    const btnVolver = document.getElementById('btn-volver-configuracion');

    // Cargar opciones dinámicas de origen y destino según el tipo seleccionado
    function actualizarSelectsRecursos() {
        const tipo = tipoCambioSelect.value;
        recursoOrigenSelect.innerHTML = '<option value="">-- Seleccionar actual --</option>';
        recursoDestinoSelect.innerHTML = '<option value="">-- Seleccionar nuevo --</option>';

        if (tipo === 'turno') {
            catalogoTurnos.forEach(t => {
                const texto = `${t.nombre} (${t.hora_inicio.substr(0, 5)} - ${t.hora_fin ? t.hora_fin.substr(0, 5) : ''})`;
                recursoOrigenSelect.add(new Option(texto, t.id));
                recursoDestinoSelect.add(new Option(texto, t.id));
            });
        } else if (tipo === 'vehiculo') {
            catalogoVehiculos.forEach(v => {
                const modeloNombre = v.modelo ? ` - ${v.modelo.nombre}` : '';
                const texto = `${v.placa}${modeloNombre} (Cap: ${v.capacidad_ocupantes || 3})`;
                recursoOrigenSelect.add(new Option(texto, v.id));
                recursoDestinoSelect.add(new Option(texto, v.id));
            });
        } else if (tipo === 'conductor' || tipo === 'ocupante') {
            // Conductor u ocupante (ayudante): cada uno con su catálogo de personal
            (tipo === 'conductor' ? catalogoConductores : catalogoAyudantes).forEach(c => {
                const dni = c.dni ? ` (DNI: ${c.dni})` : '';
                const texto = `${c.nombre_completo}${dni}`;
                recursoOrigenSelect.add(new Option(texto, c.id));
                recursoDestinoSelect.add(new Option(texto, c.id));
            });
        }
    }

    tipoCambioSelect?.addEventListener('change', actualizarSelectsRecursos);
    actualizarSelectsRecursos();

    // Abrir Modal de Cambio Masivo
    document.getElementById('btn-abrir-cambio-masivo')?.addEventListener('click', function () {
        formMasivo.reset();
        actualizarSelectsRecursos();
        modalMasivo.show();
    });

    // Estado global de la operación masiva
    let payloadMasivo = null;

    // 1. Previsualizar Cambio Masivo (Abre Modal de Resumen)
    formMasivo?.addEventListener('submit', async function (e) {
        e.preventDefault();

        const fechaInicio = document.getElementById('cm-fecha-inicio').value;
        const fechaFin = document.getElementById('cm-fecha-fin').value;
        const zonaId = document.getElementById('cm-zona').value;
        const tipo = tipoCambioSelect.value;
        const origenId = recursoOrigenSelect.value;
        const destinoId = recursoDestinoSelect.value;
        const motivo = document.getElementById('cm-motivo').value;
        const descripcion = document.getElementById('cm-descripcion').value;

        if (origenId === destinoId) {
            Swal.fire({
                icon: 'warning',
                title: 'Recurso Inválido',
                text: 'El nuevo recurso debe ser diferente al recurso a reemplazar.'
            });
            return;
        }

        btnPrevisualizar.disabled = true;
        btnPrevisualizar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Calculando...';

        payloadMasivo = {
            fecha_inicio: fechaInicio,
            fecha_fin: fechaFin,
            zona_id: zonaId || null,
            tipo_cambio: tipo,
            recurso_origen_id: parseInt(origenId),
            recurso_destino_id: parseInt(destinoId),
            motivo: motivo,
            descripcion: descripcion
        };

        try {
            const res = await fetch('/panel/cambios/previsualizar-masivo', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payloadMasivo)
            });

            const data = await res.json();

            btnPrevisualizar.disabled = false;
            btnPrevisualizar.innerHTML = '<i class="bi bi-arrow-right-circle me-1"></i> Siguiente: Resumen de Operación';

            if (!res.ok || !data.success) {
                const msg = data.errores ? data.errores.map(escapar).join('<br>') : escapar(data.message || 'Error al previsualizar la operación.');
                Swal.fire({
                    icon: 'error',
                    title: 'Validación no superada',
                    html: msg
                });
                return;
            }

            if (data.total_afectadas === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin coincidencias',
                    text: 'No hay días pendientes en ese rango y zona que usen el recurso a reemplazar.'
                });
                return;
            }

            // Poblar Modal de Resumen
            document.getElementById('res-rango-fechas').textContent = data.rango_fechas;
            document.getElementById('res-zona').textContent = data.zona_texto;
            document.getElementById('res-tipo-recurso').textContent = data.tipo_cambio;
            document.getElementById('res-total-afectadas').textContent = `${data.total_afectadas} día(s) de ${data.total_programaciones} programación(es)`;
            document.getElementById('res-dias').replaceChildren(...(data.dias || []).map(texto => {
                const badge = document.createElement('span');
                badge.className = 'badge bg-light text-dark border fw-normal';
                badge.textContent = texto;
                return badge;
            }));
            document.getElementById('res-recurso-origen').textContent = data.recurso_origen_texto;
            document.getElementById('res-recurso-destino').textContent = data.recurso_destino_texto;
            document.getElementById('res-motivo').textContent = data.motivo;
            document.getElementById('res-descripcion').textContent = data.descripcion;

            modalMasivo.hide();
            modalResumen.show();

        } catch (err) {
            console.error(err);
            btnPrevisualizar.disabled = false;
            btnPrevisualizar.innerHTML = '<i class="bi bi-arrow-right-circle me-1"></i> Siguiente: Resumen de Operación';
            Swal.fire({
                icon: 'error',
                title: 'Error de Red',
                text: 'No se pudo conectar con el servidor.'
            });
        }
    });

    // Volver a Configuración desde Resumen
    btnVolver?.addEventListener('click', function () {
        modalResumen.hide();
        modalMasivo.show();
    });

    // 2. Confirmar y Ejecutar Cambio Masivo
    btnConfirmar?.addEventListener('click', async function () {
        if (!payloadMasivo) return;

        btnConfirmar.disabled = true;
        btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando cambios...';

        try {
            const res = await fetch('/panel/cambios/masivo', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payloadMasivo)
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                btnConfirmar.disabled = false;
                btnConfirmar.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Aplicar Cambio Masivo';
                const msg = data.errores ? data.errores.map(escapar).join('<br>') : escapar(data.message || 'Error al aplicar el cambio masivo.');
                Swal.fire({
                    icon: 'error',
                    title: 'Error al procesar',
                    html: msg
                });
                return;
            }

            modalResumen.hide();
            btnConfirmar.disabled = false;
            btnConfirmar.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Aplicar Cambio Masivo';
            await Swal.fire({
                icon: 'success',
                title: '¡Cambio Masivo Aplicado!',
                text: data.message,
                confirmButtonColor: '#16A34A'
            });

            tabla.ajax.reload(null, false);

        } catch (err) {
            console.error(err);
            btnConfirmar.disabled = false;
            btnConfirmar.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Aplicar Cambio Masivo';
            Swal.fire({
                icon: 'error',
                title: 'Error de Conexión',
                text: 'Ocurrió un error inesperado al procesar la operación.'
            });
        }
    });

    // 3 y 4. Botones de cada fila: las filas llegan por AJAX, así que se escucha el clic en la tabla.
    document.getElementById('tablaHistorial').addEventListener('click', async (evento) => {
        const boton = evento.target.closest('.btn-ver-detalle-cambio, .btn-eliminar-historial');
        if (!boton) return;
        const fila = tabla.row(boton.closest('tr')).data();
        if (!fila) return;

        if (boton.classList.contains('btn-ver-detalle-cambio')) {
            await verDetalle(fila);
        } else {
            await eliminarRegistro(fila, boton);
        }
    });

    // 3. Ver Detalle Visual del Cambio (#modalDetallesCambio)
    async function verDetalle(fila) {
        const id = fila.id;
        if (!modalDetalles) return;

        document.getElementById('dtl-id').textContent = id;
        document.getElementById('dtl-fecha').textContent = 'Cargando...';
        document.getElementById('dtl-usuario').textContent = '...';
        document.getElementById('dtl-accion').textContent = '...';
        document.getElementById('dtl-prog').textContent = '...';
        document.getElementById('dtl-motivo').textContent = '...';
        const contenedor = document.getElementById('dtl-contenedor-comparacion');
        contenedor.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm text-success"></span></div>';

        modalDetalles.show();

        try {
            const data = await pedirJson(fila.ver_url);
            const h = data.historial;
            document.getElementById('dtl-fecha').textContent = h.fecha;
            document.getElementById('dtl-usuario').textContent = h.usuario;
            document.getElementById('dtl-accion').textContent = h.accion;
            document.getElementById('dtl-prog').textContent = `Prog. #${h.programacion.id} (${h.programacion.zona} - ${h.programacion.turno}) · ${h.dia ? 'Día ' + h.dia : 'Toda la programación'}`;
            document.getElementById('dtl-motivo').textContent = h.detalle;

            contenedor.innerHTML = '';

            if (h.cambios && h.cambios.length > 0) {
                h.cambios.forEach(c => {
                    const card = document.createElement('div');
                    card.className = 'border rounded p-3 bg-white shadow-sm';

                    card.innerHTML = `
                        <div class="fw-bold small text-dark mb-2 border-bottom pb-1">
                            <i class="bi bi-caret-right-fill text-primary me-1"></i>Campo: ${escapar(c.campo)}
                        </div>
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <div class="p-2 rounded bg-danger-subtle border border-danger text-danger small">
                                    <div class="fw-bold" style="font-size: .7rem; text-transform: uppercase;">Valor Anterior</div>
                                    <div class="fw-semibold text-break">${escapar(c.antes)}</div>
                                </div>
                            </div>
                            <div class="col-md-2 text-center text-muted">
                                <i class="bi bi-arrow-right fs-4"></i>
                            </div>
                            <div class="col-md-5">
                                <div class="p-2 rounded bg-success-subtle border border-success text-success small">
                                    <div class="fw-bold" style="font-size: .7rem; text-transform: uppercase;">Valor Nuevo</div>
                                    <div class="fw-semibold text-break">${escapar(c.despues)}</div>
                                </div>
                            </div>
                        </div>
                    `;
                    contenedor.appendChild(card);
                });
            } else {
                contenedor.innerHTML = `
                    <div class="alert alert-secondary mb-0 small text-center">
                        No se registraron diferencias campo a campo específicas en este registro.
                    </div>
                `;
            }

        } catch (err) {
            console.error(err);
            contenedor.innerHTML = `
                <div class="alert alert-danger mb-0 small">
                    Error al cargar el detalle: ${escapar(err.message)}
                </div>
            `;
        }
    }

    // 4. Eliminar Registro del Historial
    async function eliminarRegistro(fila, boton) {
        const id = fila.id;

        const result = await Swal.fire({
            icon: 'warning',
            title: '¿Eliminar del historial?',
            text: `¿Desea eliminar el registro #${id} del historial de cambios?`,
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748B',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        });

        if (!result.isConfirmed) return;

        boton.disabled = true;
        try {
            const data = await pedirJson(fila.eliminar_url, { method: 'DELETE' });
            tabla.ajax.reload(null, false);
            Swal.fire({ icon: 'success', title: data.message, timer: 2200, showConfirmButton: false });
        } catch (error) {
            avisarError(error);
        } finally {
            boton.disabled = false;
        }
    }
});
</script>
@endpush


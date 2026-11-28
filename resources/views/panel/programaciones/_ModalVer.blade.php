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
                                <span class="text-muted small d-block mb-1" id="ver-periodo-titulo"><i class="bi bi-calendar-range me-1 text-info"></i>Período de Ejecución</span>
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

                    {{-- Detalle día por día (un recorrido por fecha de recolección); no se muestra al ver un solo día --}}
                    <div class="mb-4" id="ver-seccion-dias">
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
                                        <th scope="col">TURNO</th>
                                        <th scope="col">VEHÍCULO</th>
                                        <th scope="col">CONDUCTOR</th>
                                        <th scope="col">AYUDANTES</th>
                                        <th scope="col">ESTADO</th>
                                    </tr>
                                </thead>
                                <tbody id="ver-tabla-dias-cuerpo">
                                    <tr>
                                        <td colspan="7" class="text-center py-3 text-muted">Cargando días...</td>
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
                                        <th scope="col" style="width: 16%;">REGISTRADO</th>
                                        <th scope="col" style="width: 14%;">DÍA MODIFICADO</th>
                                        <th scope="col" style="width: 12%;">TIPO</th>
                                        <th scope="col" style="width: 18%;">ANTERIOR</th>
                                        <th scope="col" style="width: 18%;">NUEVO</th>
                                        <th scope="col" style="width: 22%;">MOTIVO</th>
                                    </tr>
                                </thead>
                                <tbody id="ver-tabla-historial-cuerpo">
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">Cargando historial...</td>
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============ FASE 3: MODAL DE DETALLES DEL GRUPO (PERSONAL E HISTORIAL) ============
        const modalVerEl = document.getElementById('modalProgramacionVer');
        if (modalVerEl) {
            const modalVerInstance = bootstrap.Modal.getOrCreateInstance(modalVerEl);

            /** Escapa un texto para insertarlo en HTML (los motivos los escribe el usuario). */
            const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

            /** "DNI: 12345678", o nada si no hay documento. */
            const conDni = (dni) => (dni && dni !== '—' ? `DNI: ${esc(dni)}` : '');

            // Escucha en el documento: DataTables saca del DOM las filas de otras páginas
            document.addEventListener('click', (evento) => {
                const boton = evento.target.closest('.btn-ver-prog');
                if (boton) abrirDetalle.call(boton);
            });

            async function abrirDetalle() {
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
                document.getElementById('ver-tabla-historial-cuerpo').innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-1"></span> Cargando historial...</td></tr>';
                document.getElementById('ver-tabla-dias-cuerpo').innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-1"></span> Cargando días...</td></tr>';
                document.getElementById('ver-dias-resumen').textContent = '';

                modalVerInstance.show();

                try {
                    const resp = await fetch(url, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!resp.ok) throw new Error('No se pudo cargar la programación.');
                    const data = await resp.json();

                    // Con dia_pedido es el detalle de ese día: su fecha va en el título y en lugar del período
                    const esUnDia = Boolean(data.dia_pedido);
                    document.getElementById('ver-prog-subtitulo').textContent = esUnDia
                        ? `#${data.id} · día ${data.posicion} de ${data.total_dias} · ${data.dia_pedido} - ${data.grupo_nombre}`
                        : `#${data.id} - ${data.grupo_nombre}`;
                    document.getElementById('ver-periodo-titulo').innerHTML = esUnDia
                        ? '<i class="bi bi-calendar-day me-1 text-info"></i>Día'
                        : '<i class="bi bi-calendar-range me-1 text-info"></i>Período de Ejecución';
                    document.getElementById('ver-turno').textContent = data.turno;
                    document.getElementById('ver-vehiculo').textContent = data.vehiculo;
                    document.getElementById('ver-zona').textContent = data.zona;
                    document.getElementById('ver-periodo').textContent = esUnDia ? data.dia_pedido : data.periodo;
                    document.getElementById('ver-dias').textContent = data.dias_semana;
                    document.getElementById('ver-seccion-dias').classList.toggle('d-none', esUnDia);

                    // Estado con badge
                    const textosEstado = { pendiente: 'Pendiente', iniciado: 'Iniciada', reprogramado: 'Reprogramado', finalizada: 'Finalizada', en_curso: 'En curso', completado: 'Completado', cancelado: 'Cancelado' };
                    const estadoEl = document.getElementById('ver-estado');
                    const estadoClase = matchEstadoClase(data.estado);
                    estadoEl.innerHTML = `<span class="badge ${estadoClase}">${esc((textosEstado[data.estado] ?? data.estado).toUpperCase())}</span>`
                        + (data.reprogramado ? ' <span class="badge bg-warning text-dark">REPROGRAMADO</span>' : '')
                        + (data.horas_reales ? `<div class="small texto-suave fw-normal mt-1"><i class="bi bi-clock me-1"></i>Hora real: ${esc(data.horas_reales)}</div>` : '');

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
                                    <span class="small text-muted">${conDni(data.conductor?.dni)}</span>
                                </div>
                                <div class="fw-bold fs-6 text-dark mt-1">${esc(data.conductor?.nombre && data.conductor.nombre !== '—' ? data.conductor.nombre : 'Sin conductor asignado')}</div>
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
                                        <span class="small text-muted">${conDni(ayu.dni)}</span>
                                    </div>
                                    <div class="fw-bold fs-6 text-dark mt-1">${esc(ayu.nombre)}</div>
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
                        ? '<tr><td colspan="7" class="text-center py-3 text-muted fst-italic">Esta programación no tiene días generados.</td></tr>'
                        : dias.map(d => {
                            const [clase, texto] = etiquetasDia[d.estado] || ['etiqueta-gris', d.estado];
                            return `
                                <tr>
                                    <td class="small fw-semibold text-nowrap">${esc(d.fecha)}</td>
                                    <td class="small">${esc(d.dia)}</td>
                                    <td class="small text-nowrap">${esc(d.turno)}</td>
                                    <td class="small text-nowrap">${esc(d.vehiculo)}</td>
                                    <td class="small">${esc(d.conductor)}</td>
                                    <td class="small">${esc(d.ayudantes)}</td>
                                    <td class="text-nowrap">
                                        <span class="etiqueta ${clase}">${texto}</span>
                                        ${d.reprogramado ? '<span class="etiqueta etiqueta-ambar ms-1">Reprogramado</span>' : ''}
                                    </td>
                                </tr>
                            `;
                        }).join('');

                    // Renderizar Historial de Cambios
                    const tablaHistorial = document.getElementById('ver-tabla-historial-cuerpo');
                    tablaHistorial.innerHTML = '';

                    if (!data.historial || data.historial.length === 0) {
                        tablaHistorial.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted fst-italic">No hay cambios registrados en el historial de esta programación.</td></tr>';
                    } else {
                        data.historial.forEach(h => {
                            const tr = document.createElement('tr');
                            const badgeTipo = matchHistorialBadge(h.tipo);
                            tr.innerHTML = `
                                <td class="small fw-semibold text-nowrap">
                                    <i class="bi bi-calendar-event me-1 text-muted"></i>${esc(h.fecha)}
                                    <div class="texto-suave" style="font-size: 0.72rem;">${esc(h.usuario)}</div>
                                </td>
                                <td class="small text-nowrap ${h.dia === 'Toda la programación' ? 'texto-suave' : 'fw-semibold text-primary'}">${esc(h.dia)}</td>
                                <td><span class="badge ${badgeTipo}">${esc(h.tipo)}</span></td>
                                <td class="small text-muted"><span class="text-decoration-line-through">${esc(h.anterior)}</span></td>
                                <td class="small fw-bold text-dark">${esc(h.nuevo)}</td>
                                <td class="small">${esc(h.motivo)}</td>
                            `;
                            tablaHistorial.appendChild(tr);
                        });
                    }
                } catch (e) {
                    // Ningún campo se queda en "Cargando...": se limpian todos y se muestra el error
                    ['ver-turno', 'ver-vehiculo', 'ver-zona', 'ver-periodo', 'ver-dias', 'ver-estado'].forEach((id) => {
                        document.getElementById(id).textContent = '—';
                    });
                    document.getElementById('ver-dias-resumen').textContent = '';
                    document.getElementById('ver-contenedor-personal').innerHTML = `<div class="col-12 text-danger small py-2">${esc(e.message)}</div>`;
                    document.getElementById('ver-tabla-dias-cuerpo').innerHTML = `<tr><td colspan="7" class="text-center text-danger small py-3">${esc(e.message)}</td></tr>`;
                    document.getElementById('ver-tabla-historial-cuerpo').innerHTML = `<tr><td colspan="6" class="text-center text-danger small py-3">${esc(e.message)}</td></tr>`;
                }
            }

            function matchEstadoClase(estado) {
                switch (estado) {
                    case 'finalizada':
                    case 'completado': return 'bg-success';
                    case 'cancelado': return 'bg-danger';
                    case 'iniciado':
                    case 'en_curso': return 'bg-primary';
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

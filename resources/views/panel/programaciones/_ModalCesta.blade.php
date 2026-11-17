    {{-- ============ FASE 2: MODAL MODIFICAR PROGRAMACIÓN ('CESTA DE CAMBIOS') ============ --}}
    <div class="modal fade" id="modalModificarProgramacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Modificar un día de la Programación
                        </h5>
                        <span class="small text-muted" id="mod-prog-subtitulo">El cambio se aplica solo a este día; los demás días quedan igual</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    {{-- Barra resumen superior --}}
                    <div class="alert alert-light border py-2 px-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                        <div>
                            <span class="text-muted">Día a modificar:</span> <strong id="mod-resumen-fecha" class="text-primary">—</strong> |
                            <span class="text-muted">Zona:</span> <strong id="mod-resumen-zona">—</strong>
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============ FASE 2: MODIFICAR PROGRAMACIÓN INDIVIDUAL ('CESTA DE CAMBIOS') ============
        const modalModificarEl = document.getElementById('modalModificarProgramacion');
        if (modalModificarEl) {
            const modalModificarInstance = bootstrap.Modal.getOrCreateInstance(modalModificarEl);

            /** Escapa un texto para insertarlo en HTML (el motivo del cambio lo escribe el usuario). */
            const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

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
                        recorridoId: this.dataset.recorridoId,
                        fecha: this.dataset.fecha,
                        estado: this.dataset.estado,
                    };

                    // Rellenar cabecera y resumen: se modifica solo el día de la fila elegida
                    document.getElementById('mod-prog-subtitulo').textContent = `Programación #${programacionActiva.id}: el cambio se aplica solo al ${programacionActiva.fecha}; los demás días quedan igual`;
                    document.getElementById('mod-resumen-fecha').textContent = programacionActiva.fecha;
                    document.getElementById('mod-resumen-zona').textContent = programacionActiva.zona;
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
                        <td><span class="badge ${badgeTipo}">${esc(item.tipo_texto)}</span></td>
                        <td class="small text-muted"><span class="text-decoration-line-through">${esc(item.valor_anterior_texto)}</span></td>
                        <td class="small fw-bold text-dark">${esc(item.valor_nuevo_texto)}</td>
                        <td class="small">
                            <span class="badge bg-light text-dark border me-1">${esc(item.motivo_predefinido)}</span>
                            <span class="texto-suave">${item.motivo_detalle ? `(${esc(item.motivo_detalle)})` : ''}</span>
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
                    text: `Se aplicarán ${cestaCambios.length} cambio(s) solo al ${programacionActiva.fecha}. Los demás días quedan igual y la programación pasará a Reprogramado.`,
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
                        body: JSON.stringify({ recorrido_id: programacionActiva.recorridoId, cambios: cestaCambios }),
                    });

                    const datos = await resp.json();

                    if (!resp.ok) {
                        const lista = (datos.errores || [datos.message || 'Error al guardar']).map(e => `<li>${esc(e)}</li>`).join('');
                        Swal.fire({
                            icon: 'error',
                            title: 'Conflictos en la reprogramación',
                            html: `<div class="text-start small text-danger"><ul class="ps-3 mb-0">${lista}</ul></div>`,
                        });
                        return;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '¡Día Reprogramado!',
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
    });
</script>
@endpush

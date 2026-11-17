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
                                <input type="date" name="fecha_inicio" id="masiva_fecha_inicio" class="form-control form-control-sm" min="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label for="masiva_fecha_termino" class="form-label small fw-semibold">Fecha de Fin <span class="text-danger">*</span></label>
                                <input type="date" name="fecha_termino" id="masiva_fecha_termino" class="form-control form-control-sm" min="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <span class="form-label small fw-semibold d-block">
                                    Días Feriados en el Rango Seleccionado <span id="masiva_feriados_total" class="texto-suave fw-normal"></span>
                                </span>
                                <div id="masiva_feriados_rango" class="d-flex flex-wrap gap-1 small" aria-live="polite">
                                    <span class="texto-suave fst-italic">Elija fechas para consultar feriados...</span>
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============ FASE 1: PROGRAMACIÓN MASIVA (CREACIÓN EN LOTE) ============
        const formMasiva = document.getElementById('formProgramacionMasiva');
        if (formMasiva) {
            /** Escapa un texto para insertarlo en HTML (errores y sugerencias traen nombres del personal). */
            const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

            const inputMasivaInicio = document.getElementById('masiva_fecha_inicio');
            const inputMasivaFin = document.getElementById('masiva_fecha_termino');
            const cajaMasivaFeriados = document.getElementById('masiva_feriados_rango');
            const totalMasivaFeriados = document.getElementById('masiva_feriados_total');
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

            /** Deja en la caja de feriados un solo mensaje en gris (o en rojo si es un error). */
            function mensajeFeriados(texto, clase = 'texto-suave fst-italic') {
                const span = document.createElement('span');
                span.className = clase;
                span.textContent = texto;
                cajaMasivaFeriados.replaceChildren(span);
                totalMasivaFeriados.textContent = '';
            }

            // Consulta Asíncrona de Feriados en el Rango Seleccionado: un badge por feriado
            async function consultarFeriadosRango() {
                const inicio = inputMasivaInicio.value;
                const fin = inputMasivaFin.value;

                if (!inicio || !fin) {
                    mensajeFeriados('Elija fechas para consultar feriados...');
                    return;
                }

                mensajeFeriados('Consultando feriados...');

                try {
                    const url = `{{ route('panel.programaciones.feriados-rango') }}?inicio=${encodeURIComponent(inicio)}&fin=${encodeURIComponent(fin)}`;
                    const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('Error al consultar feriados');
                    const datos = await res.json();
                    const feriados = datos.feriados || [];

                    if (feriados.length === 0) {
                        mensajeFeriados('Sin feriados en el rango');
                        return;
                    }

                    cajaMasivaFeriados.replaceChildren(...feriados.map(feriado => {
                        const badge = document.createElement('span');
                        badge.className = 'badge bg-warning-subtle text-dark border fw-normal';
                        badge.title = feriado.fecha_texto;
                        badge.textContent = `🚩 ${feriado.fecha_texto.slice(0, 5)} · ${feriado.descripcion}`;
                        return badge;
                    }));
                    totalMasivaFeriados.textContent = `(${feriados.length})`;
                } catch (e) {
                    mensajeFeriados('No se pudo verificar feriados', 'text-danger');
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
                                    ${(datos.errores || []).map(e => `<li>${esc(e)}</li>`).join('')}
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
                                        <span>${esc(sug.texto)}</span>
                                        ${sug.por_id ? `
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-aplicar-sug-masiva ms-2"
                                                    data-grupo-id="${esc(sug.grupo_id)}" data-rol="${esc(sug.rol)}" data-reemplazo-id="${esc(sug.por_id)}" data-reemplazar-id="${esc(sug.reemplazar_id)}">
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
                                    Se verificaron <strong>${esc(datos.total_grupos)}</strong> grupos de personal sin inconsistencias. Ya puedes presionar <strong>Guardar</strong>.
                                </div>
                            </div>
                        `;

                        if (datos.feriados_excluidos && datos.feriados_excluidos.length > 0) {
                            const listaFeriados = datos.feriados_excluidos.map(f => `<li>${esc(f.fecha_texto)} — ${esc(f.descripcion)}</li>`).join('');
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
                            <i class="bi bi-exclamation-triangle me-1"></i> ${esc(err.message || 'Error al validar disponibilidad masiva.')}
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
    });
</script>
@endpush

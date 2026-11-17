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
                    {{-- Un grupo inactivo solo está para editar la programación que ya salió de él: al crear no se ofrece --}}
                    @foreach ($grupos as $grupo)
                        @if ($grupo->activo)
                            <option value="{{ $grupo->id }}">{{ $grupo->nombre }}</option>
                        @else
                            <option value="{{ $grupo->id }}" hidden disabled>{{ $grupo->nombre }} (inactivo)</option>
                        @endif
                    @endforeach
                </select>
                @error('grupo_personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">
                    Al elegir un grupo, la zona, el turno y el vehículo vienen fijos del grupo.
                    El conductor, los ayudantes y los días se precargan y puedes cambiarlos antes de validar.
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
                <div class="form-text small texto-suave" id="ayudaZona">Al cambiar la zona se precargan los recursos operativos.</div>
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
                <div class="form-text small texto-suave" id="ayudaTurno"></div>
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
                <div class="form-text small texto-suave" id="ayudaVehiculo"></div>
            </div>

            {{-- Conductor (Solo nombre, sin DNI visible) --}}
            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required>
                    <option value="">Seleccione un conductor</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}">
                            {{ $conductor->nombre_completo }}@isset($avisosVacaciones[$conductor->id]) — ⚠ {{ $avisosVacaciones[$conductor->id] }}@endisset
                        </option>
                    @endforeach
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Personal con contrato vigente. ⚠ = tiene vacaciones aprobadas: no se puede programar en esos días.</div>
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
                                <option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}@isset($avisosVacaciones[$ayudante->id]) — ⚠ {{ $avisosVacaciones[$ayudante->id] }}@endisset</option>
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
                <input type="date" name="fecha_inicio" id="fecha_inicio" min="{{ today()->toDateString() }}"
                       class="form-control @error('fecha_inicio') is-invalid @enderror" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Fecha Término --}}
            <div class="col-12 col-md-6">
                <label for="fecha_termino" class="form-label">Fecha de Término <span class="text-danger">*</span></label>
                <input type="date" name="fecha_termino" id="fecha_termino" min="{{ today()->toDateString() }}"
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Catálogo de opciones de ayudantes disponibles
        const opcionesAyudantesHtml = `@foreach ($ayudantes as $ayudante)<option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}@isset($avisosVacaciones[$ayudante->id]) — ⚠ {{ $avisosVacaciones[$ayudante->id] }}@endisset</option>@endforeach`;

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
                                opt.textContent = c.vacaciones ? `${c.nombre} — ⚠ ${c.vacaciones}` : c.nombre;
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

        /**
         * Con un grupo elegido, la zona, el turno y el vehículo son los del grupo y no se pueden cambiar. No se usa
         * "disabled" porque un select deshabilitado no se envía: se bloquea el clic y el teclado, y se ve en gris.
         */
        const camposDelGrupo = [
            { select: selectZona, ayuda: document.getElementById('ayudaZona'), aviso: 'La zona viene del grupo y no se puede cambiar. Para otra zona, elige "Sin grupo".' },
            { select: document.getElementById('turno_id'), ayuda: document.getElementById('ayudaTurno'), aviso: 'El turno viene del grupo y no se puede cambiar. Para otro turno, elige "Sin grupo".' },
            { select: document.getElementById('vehiculo_id'), ayuda: document.getElementById('ayudaVehiculo'), aviso: 'El vehículo viene del grupo y no se puede cambiar. Para otro vehículo, elige "Sin grupo".' },
        ];
        camposDelGrupo.forEach(campo => { campo.textoNormal = campo.ayuda.textContent; });

        function bloquearCamposDelGrupo() {
            const conGrupo = document.getElementById('grupo_personal_id').value !== '';

            camposDelGrupo.forEach(({ select, ayuda, aviso, textoNormal }) => {
                select.style.pointerEvents = conGrupo ? 'none' : '';
                select.tabIndex = conGrupo ? -1 : 0;
                select.classList.toggle('bg-light', conGrupo);
                select.setAttribute('aria-readonly', conGrupo ? 'true' : 'false');
                ayuda.textContent = conGrupo ? aviso : textoNormal;
            });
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
        formProg.addEventListener('change', bloquearCamposDelGrupo);
        modalProg.addEventListener('show.bs.modal', reiniciarValidacion);
        modalProg.addEventListener('show.bs.modal', bloquearCamposDelGrupo);
        contenedorAyudantes.addEventListener('click', evento => {
            if (evento.target.closest('.btn-eliminar-ayudante')) invalidarValidacion();
        });
        btnAgregarAyudante.addEventListener('click', () => invalidarValidacion());
        reiniciarValidacion();
    });
</script>
@endpush

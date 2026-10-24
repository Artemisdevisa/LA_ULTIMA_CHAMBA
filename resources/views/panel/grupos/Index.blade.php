@extends('layouts.panel')

@section('title', 'Grupos de Personal - RECOLECTA')
@section('greeting', 'Grupos de Personal')
@section('role', 'Plantillas para crear programaciones más rápido')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.grupos-personal.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por grupo, zona, placa o conductor">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Programación
                </a>
                <button type="button" class="btn btn-verde" data-crear="modalGrupo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Grupo
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE GRUPOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Grupo</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Días</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Creado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grupos as $grupo)
                        <tr>
                            <td class="fw-bold">{{ $grupo->nombre }}</td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    {{ $grupo->turno->nombre }}
                                    <small>({{ substr($grupo->turno->hora_inicio, 0, 5) }}-{{ substr($grupo->turno->hora_fin, 0, 5) }})</small>
                                </span>
                            </td>
                            <td>{{ $grupo->zona->nombre }}</td>
                            <td>{{ $grupo->vehiculo->placa }}</td>
                            <td>
                                @foreach ($grupo->dias_semana as $dia)
                                    <span class="badge bg-light text-dark border">{{ mb_substr($dia, 0, 3) }}</span>
                                @endforeach
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fs-6 fw-semibold text-start text-wrap">
                                    <i class="bi bi-person-badge me-1"></i>{{ $grupo->conductor->nombre_legible }}
                                </span>
                            </td>
                            <td>
                                <div class="small texto-suave mb-1">
                                    {{ $grupo->ayudantes->count() }} {{ $grupo->ayudantes->count() === 1 ? 'ayudante' : 'ayudantes' }}
                                </div>
                                <div class="d-flex flex-column align-items-start gap-1">
                                    @foreach ($grupo->ayudantes as $ayudante)
                                        <span class="badge bg-light text-dark border fw-normal text-start text-wrap">
                                            <i class="bi bi-person me-1"></i>{{ $ayudante->nombre_legible }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <x-badge-estado :ruta="route('panel.grupos-personal.estado', $grupo)" :activo="$grupo->activo" />
                            </td>
                            <td class="small">
                                {{ $grupo->created_at?->format('d/m/Y') ?? '—' }}
                                <div class="texto-suave">{{ $grupo->created_at?->format('H:i') }}</div>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-editar modal="modalGrupo" :registro="[
                                        'id' => $grupo->id,
                                        'nombre' => $grupo->nombre,
                                        'turno_id' => $grupo->turno_id,
                                        'zona_id' => $grupo->zona_id,
                                        'vehiculo_id' => $grupo->vehiculo_id,
                                        'conductor_id' => $grupo->conductor_id,
                                        'dias_semana' => $grupo->dias_semana,
                                        'ayudantes' => $grupo->ayudantes->pluck('id'),
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.grupos-personal.destroy', $grupo)"
                                                      :nombre="$grupo->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center texto-suave py-4">No hay grupos de personal registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($grupos->hasPages())
        <div class="mt-4">
            {{ $grupos->links() }}
        </div>
    @endif

    {{-- Modal para crear y editar grupo: primero turno, vehículo y días; el personal se elige después, entre los disponibles --}}
    <x-modal-crear-editar id="modalGrupo" titulo="Nuevo Grupo de Personal" titulo-editar="Editar Grupo de Personal"
                          tamano="modal-lg"
                          :accion="route('panel.grupos-personal.store')"
                          :base="route('panel.grupos-personal.index')">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="nombre" class="form-label">Nombre del Grupo <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                       id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}"
                       placeholder="Ej. Grupo Norte - Mañana" required>
                @error('nombre')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="turno_id" class="form-label">Turno <span class="text-danger">*</span></label>
                <select name="turno_id" id="turno_id" class="form-select @error('turno_id') is-invalid @enderror" required>
                    <option value="">Seleccione un turno</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected(old('turno_id') == $turno->id)>
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})
                        </option>
                    @endforeach
                </select>
                @error('turno_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="zona_id" class="form-label">Zona <span class="text-danger">*</span></label>
                <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                    <option value="">Seleccione una zona</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected(old('zona_id') == $zona->id)>
                            {{ $zona->nombre }}{{ $zona->estado ? '' : ' (inactiva)' }}
                        </option>
                    @endforeach
                </select>
                @error('zona_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vehiculo_id" class="form-label">Vehículo <span class="text-danger">*</span></label>
                <select name="vehiculo_id" id="vehiculo_id" class="form-select @error('vehiculo_id') is-invalid @enderror" required>
                    <option value="">Seleccione un vehículo</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}" data-capacidad="{{ $vehiculo->capacidad_ocupantes }}"
                                @selected(old('vehiculo_id') == $vehiculo->id)>
                            {{ $vehiculo->placa }}@if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }}@endif
                            (Capacidad: {{ $vehiculo->capacidad_ocupantes }}){{ $vehiculo->estado ? '' : ' (inactivo)' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text fw-semibold text-primary" id="capacidadVehiculo"></div>
                @error('vehiculo_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label d-block fw-semibold">Días de trabajo <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                    @foreach ($dias as $dia)
                        <div class="form-check">
                            <input class="form-check-input check-dia" type="checkbox" name="dias_semana[]"
                                   value="{{ $dia }}" id="grupo_dia_{{ $dia }}"
                                   @checked(in_array($dia, (array) old('dias_semana', [])))>
                            <label class="form-check-label fw-semibold small" for="grupo_dia_{{ $dia }}">{{ $dia }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="form-text">Selecciona los días de trabajo del grupo: con eso se muestra el personal disponible.</div>
                @error('dias_semana')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('dias_semana.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-12">
                <div class="small texto-suave" id="avisoPersonal">Elige el turno y al menos un día para ver el personal disponible.</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required disabled>
                    <option value="">Seleccione un conductor</option>
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label d-block fw-semibold">Ayudantes <span class="text-danger">*</span></label>
                <div class="border rounded p-2 bg-light overflow-auto" style="max-height: 170px;" id="listaAyudantes">
                    <span class="small texto-suave">Se mostrarán al elegir el turno y los días.</span>
                </div>
                <div class="form-text" id="resumenCapacidad">Selecciona al menos un ayudante.</div>
                @error('ayudantes')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('ayudantes.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('modalGrupo');
            const formulario = modal.querySelector('form');
            const selectTurno = modal.querySelector('#turno_id');
            const selectVehiculo = modal.querySelector('#vehiculo_id');
            const selectConductor = modal.querySelector('#conductor_id');
            const cajaAyudantes = modal.querySelector('#listaAyudantes');
            const aviso = modal.querySelector('#avisoPersonal');
            const resumen = modal.querySelector('#resumenCapacidad');
            const capacidadVehiculo = modal.querySelector('#capacidadVehiculo');
            const rutaDisponibles = @json(route('panel.grupos-personal.disponibles'));

            const ayudantes = () => modal.querySelectorAll('.check-ayudante');
            const diasElegidos = () => [...modal.querySelectorAll('.check-dia:checked')].map((c) => c.value);

            // Lo que se debe dejar marcado cuando llegue la lista: al editar, lo del grupo; al volver por un error, lo que se había escrito
            let seleccion = {
                conductor: @json(old('conductor_id')),
                ayudantes: @json(array_map('intval', (array) old('ayudantes', []))),
            };
            let version = 0;
            let espera = null;

            function texto(elemento, mensaje, clase = 'texto-suave') {
                elemento.textContent = mensaje;
                elemento.className = `small ${clase}`;
            }

            /** Debajo del vehículo: cuántas personas lleva y cómo se reparten. */
            function mostrarCapacidadDelVehiculo() {
                const capacidad = Number(selectVehiculo.selectedOptions[0]?.dataset.capacidad || 0);

                if (!capacidad) {
                    capacidadVehiculo.textContent = '';
                    return;
                }

                const personas = capacidad === 1 ? 'persona' : 'personas';
                capacidadVehiculo.textContent = capacidad === 1
                    ? 'Capacidad: 1 persona (solo el conductor: no admite ayudantes)'
                    : `Capacidad: ${capacidad} ${personas} (1 conductor + ${capacidad - 1} ${capacidad - 1 === 1 ? 'ayudante' : 'ayudantes'})`;
            }

            /** Cuenta conductor + ayudantes marcados y lo compara con la capacidad del vehículo. */
            function actualizarResumen() {
                const marcados = [...ayudantes()].filter((c) => c.checked).length;
                const capacidad = Number(selectVehiculo.selectedOptions[0]?.dataset.capacidad || 0);
                const personas = marcados + 1;

                resumen.classList.remove('text-danger');
                if (marcados === 0) {
                    resumen.textContent = 'Selecciona al menos un ayudante.';
                } else if (capacidad && personas > capacidad) {
                    resumen.textContent = `${personas} personas con el conductor: el vehículo solo admite ${capacidad}.`;
                    resumen.classList.add('text-danger');
                } else {
                    resumen.textContent = capacidad
                        ? `${personas} de ${capacidad} personas con el conductor.`
                        : `${marcados} ayudante(s) seleccionado(s).`;
                }
            }

            function vaciarPersonal(mensaje) {
                selectConductor.replaceChildren(new Option('Seleccione un conductor', ''));
                selectConductor.disabled = true;
                const vacio = document.createElement('span');
                vacio.className = 'small texto-suave';
                vacio.textContent = 'Se mostrarán al elegir el turno y los días.';
                cajaAyudantes.replaceChildren(vacio);
                texto(aviso, mensaje);
                actualizarResumen();
            }

            /** Pinta las listas con el personal disponible y conserva lo que estaba elegido si sigue disponible. */
            function pintarPersonal(datos) {
                const conductorAnterior = String(selectConductor.value || seleccion.conductor || '');
                const ayudantesAnteriores = new Set([...[...ayudantes()].filter((c) => c.checked).map((c) => Number(c.value)), ...seleccion.ayudantes]);
                const nombresAnteriores = new Map([
                    ...[...selectConductor.options].filter((o) => o.value).map((o) => [Number(o.value), o.textContent]),
                    ...[...ayudantes()].map((c) => [Number(c.value), c.nextElementSibling.textContent]),
                ]);

                selectConductor.replaceChildren(new Option('Seleccione un conductor', ''));
                datos.conductores.forEach((c) => selectConductor.add(new Option(`${c.nombre} (DNI ${c.dni})`, c.id)));
                selectConductor.disabled = false;
                selectConductor.value = datos.conductores.some((c) => String(c.id) === conductorAnterior) ? conductorAnterior : '';

                cajaAyudantes.replaceChildren();
                datos.ayudantes.forEach((a) => {
                    const fila = document.createElement('div');
                    fila.className = 'form-check';

                    const casilla = document.createElement('input');
                    casilla.type = 'checkbox';
                    casilla.className = 'form-check-input check-ayudante';
                    casilla.name = 'ayudantes[]';
                    casilla.value = a.id;
                    casilla.id = `ayudante_${a.id}`;
                    casilla.checked = ayudantesAnteriores.has(a.id);

                    const etiqueta = document.createElement('label');
                    etiqueta.className = 'form-check-label small';
                    etiqueta.htmlFor = casilla.id;
                    etiqueta.textContent = `${a.nombre} (DNI ${a.dni})`;

                    fila.append(casilla, etiqueta);
                    cajaAyudantes.appendChild(fila);
                });

                if (datos.ayudantes.length === 0) {
                    const vacio = document.createElement('span');
                    vacio.className = 'small text-danger';
                    vacio.textContent = 'No hay ayudantes disponibles para ese turno y esos días.';
                    cajaAyudantes.appendChild(vacio);
                }

                // Quienes estaban elegidos y ya no están disponibles se avisan, no se quitan en silencio
                const quitados = [];
                if (conductorAnterior && selectConductor.value === '') {
                    quitados.push(nombresAnteriores.get(Number(conductorAnterior)) ?? 'el conductor');
                }
                ayudantesAnteriores.forEach((id) => {
                    if (!datos.ayudantes.some((a) => a.id === id)) quitados.push(nombresAnteriores.get(id) ?? 'un ayudante');
                });

                seleccion = { conductor: null, ayudantes: [] };

                if (quitados.length > 0) {
                    texto(aviso, `Se quitó a ${quitados.join(', ')} porque no está disponible para ese turno y esos días.`, 'text-warning-emphasis');
                } else {
                    texto(aviso, `Disponibles para esos días y ese turno: ${datos.conductores.length} ${datos.conductores.length === 1 ? 'conductor' : 'conductores'} y ${datos.ayudantes.length} ${datos.ayudantes.length === 1 ? 'ayudante' : 'ayudantes'}.`, 'text-success');
                }

                actualizarResumen();
            }

            /** Pide al servidor el personal disponible para el turno y los días elegidos. */
            async function cargarDisponibles() {
                const dias = diasElegidos();

                if (!selectTurno.value || dias.length === 0) {
                    vaciarPersonal('Elige el turno y al menos un día para ver el personal disponible.');
                    return;
                }

                const miVersion = ++version;
                texto(aviso, 'Buscando personal disponible…');

                const consulta = new URLSearchParams({ turno_id: selectTurno.value });
                dias.forEach((dia) => consulta.append('dias[]', dia));
                const grupoId = formulario.elements['registro_id']?.value;
                if (grupoId) consulta.set('grupo_id', grupoId);

                try {
                    const respuesta = await fetch(`${rutaDisponibles}?${consulta}`, { headers: { Accept: 'application/json' } });
                    if (!respuesta.ok) throw new Error();
                    const datos = await respuesta.json();
                    if (miVersion === version) pintarPersonal(datos);
                } catch (error) {
                    if (miVersion === version) texto(aviso, 'No se pudo consultar la disponibilidad. Inténtalo de nuevo.', 'text-danger');
                }
            }

            function programarCarga() {
                clearTimeout(espera);
                espera = setTimeout(cargarDisponibles, 200);
            }

            modal.addEventListener('change', (evento) => {
                if (evento.target.matches('.check-ayudante') || evento.target === selectVehiculo) {
                    actualizarResumen();
                }
                if (evento.target === selectVehiculo) {
                    mostrarCapacidadDelVehiculo();
                }
                if (evento.target === selectTurno || evento.target.matches('.check-dia')) {
                    programarCarga();
                }
            });

            // El modal genérico no rellena grupos de casillas: los días se marcan aquí, ya sea al crear (vacíos) o al
            // editar (los del registro), y con ellos se carga el personal disponible. El setTimeout deja que el modal termine antes.
            document.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-crear="modalGrupo"], [data-editar="modalGrupo"]');
                if (!boton) return;

                const registro = boton.dataset.registro ? JSON.parse(boton.dataset.registro) : {};
                setTimeout(() => {
                    modal.querySelectorAll('.check-dia').forEach((c) => { c.checked = (registro.dias_semana ?? []).includes(c.value); });
                    seleccion = { conductor: registro.conductor_id ?? null, ayudantes: (registro.ayudantes ?? []).map(Number) };
                    mostrarCapacidadDelVehiculo();
                    cargarDisponibles();
                }, 0);
            });

            mostrarCapacidadDelVehiculo();

            // Si el formulario volvió con errores, se repite la consulta con lo que ya estaba escrito
            if (modal.dataset.reabrir === '1') {
                cargarDisponibles();
            } else {
                vaciarPersonal('Elige el turno y al menos un día para ver el personal disponible.');
            }
        })();
    </script>
@endpush

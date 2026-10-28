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
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-historial"
                                            title="Ver historial de cambios"
                                            data-url="{{ route('panel.grupos-personal.historial', $grupo) }}"
                                            data-titulo="{{ $grupo->nombre }}">
                                        <i class="bi bi-clock-history"></i>
                                    </button>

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

            <div class="col-12">
                <label class="form-label fw-semibold">Conductor <span class="text-danger">*</span></label>
                <div id="zonaConductor"></div>
                @error('conductor_id')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Ayudantes <span class="text-danger">*</span></label>
                <div id="zonaAyudantes"></div>
                <div class="form-text" id="resumenCapacidad">Selecciona al menos un ayudante.</div>
                @error('ayudantes')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('ayudantes.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Solo al editar: por qué se cambia el grupo (queda en su historial) --}}
            <div class="col-12 d-none" id="seccionMotivo">
                <div class="p-3 rounded border bg-light">
                    <div class="fw-semibold mb-2"><i class="bi bi-chat-left-text me-1"></i>Motivo del cambio</div>
                    <div class="row g-2">
                        <div class="col-12 col-md-5">
                            <label for="motivo" class="form-label small mb-1">Motivo <span class="text-danger">*</span></label>
                            <select class="form-select @error('motivo') is-invalid @enderror" id="motivo" name="motivo">
                                <option value="">-- Elige el motivo --</option>
                                @foreach (\App\Models\GrupoPersonal::MOTIVOS_DE_CAMBIO as $motivoDeCambio)
                                    <option value="{{ $motivoDeCambio }}" @selected(old('motivo') === $motivoDeCambio)>{{ $motivoDeCambio }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="motivo_detalle" class="form-label small mb-1">Detalle <span class="texto-suave">(obligatorio si eliges «Otro»)</span></label>
                            <input type="text" class="form-control @error('motivo_detalle') is-invalid @enderror" id="motivo_detalle"
                                   name="motivo_detalle" maxlength="200" value="{{ old('motivo_detalle') }}"
                                   placeholder="Ej.: el vehículo entra a mantenimiento por dos semanas">
                        </div>
                    </div>
                    <div class="form-text">Obligatorio si cambias algo del grupo (turno, vehículo, zona, días o personal). Queda en el historial.</div>
                    @error('motivo')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @error('motivo_detalle')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

    </x-modal-crear-editar>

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

@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('modalGrupo');
            const formulario = modal.querySelector('form');
            const selectTurno = modal.querySelector('#turno_id');
            const selectVehiculo = modal.querySelector('#vehiculo_id');
            const zonaConductor = modal.querySelector('#zonaConductor');
            const zonaAyudantes = modal.querySelector('#zonaAyudantes');
            const aviso = modal.querySelector('#avisoPersonal');
            const resumen = modal.querySelector('#resumenCapacidad');
            const capacidadVehiculo = modal.querySelector('#capacidadVehiculo');
            const rutaDisponibles = @json(route('panel.grupos-personal.disponibles'));

            const diasElegidos = () => [...modal.querySelectorAll('.check-dia:checked')].map((c) => c.value);
            const hayTurnoYDias = () => Boolean(selectTurno.value) && diasElegidos().length > 0;
            const capacidad = () => Number(selectVehiculo.selectedOptions[0]?.dataset.capacidad || 0);
            const sinTildes = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

            // Lo que debe quedar elegido cuando llegue la lista: al editar, lo del grupo; al volver por un error, lo que se había escrito
            let seleccion = {
                conductor: @json(old('conductor_id')),
                ayudantes: @json(array_map('intval', (array) old('ayudantes', []))),
            };
            let disponibles = { conductores: [], ayudantes: [] };
            let selectorConductor;
            let selectoresAyudantes = [];
            let version = 0;
            let espera = null;

            function texto(elemento, mensaje, clase = 'texto-suave') {
                elemento.textContent = mensaje;
                elemento.className = `small ${clase}`;
            }

            /**
             * Campo con buscador: se escribe nombre, apellido o DNI, se elige de la lista y queda una tarjeta verde con la
             * persona. El campo oculto (con el name del formulario) solo se envía si hay alguien elegido.
             */
            function crearSelector({ titulo, campo, placeholder, rol, opciones }) {
                const raiz = document.createElement('div');
                raiz.className = 'mb-2';

                if (titulo) {
                    const etiqueta = document.createElement('label');
                    etiqueta.className = 'form-label small mb-1';
                    etiqueta.textContent = titulo;
                    raiz.appendChild(etiqueta);
                }

                const buscador = document.createElement('div');
                buscador.className = 'position-relative';
                const entrada = document.createElement('input');
                entrada.type = 'text';
                entrada.className = 'form-control';
                entrada.placeholder = placeholder;
                entrada.autocomplete = 'off';
                const lista = document.createElement('div');
                lista.className = 'lista-sugerencias d-none';
                buscador.append(entrada, lista);

                const oculto = document.createElement('input');
                oculto.type = 'hidden';
                oculto.name = campo;
                oculto.disabled = true;

                const tarjeta = document.createElement('div');
                tarjeta.className = 'alert alert-success py-2 px-3 mb-0 d-none';

                raiz.append(buscador, oculto, tarjeta);

                let elegido = null;

                function ocultarLista() {
                    lista.classList.add('d-none');
                    lista.replaceChildren();
                }

                function mostrarLista() {
                    const buscado = sinTildes(entrada.value.trim());
                    const coincidencias = opciones()
                        .filter((opcion) => buscado === '' || sinTildes(`${opcion.nombre} ${opcion.dni}`).includes(buscado))
                        .slice(0, 8);

                    lista.replaceChildren();

                    if (coincidencias.length === 0) {
                        const vacia = document.createElement('div');
                        vacia.className = 'px-3 py-2 small texto-suave';
                        vacia.textContent = 'Sin coincidencias disponibles.';
                        lista.appendChild(vacia);
                    }

                    coincidencias.forEach((opcion) => {
                        const boton = document.createElement('button');
                        boton.type = 'button';
                        boton.textContent = `${opcion.nombre} (DNI ${opcion.dni})`;
                        boton.addEventListener('mousedown', (evento) => {
                            evento.preventDefault();
                            poner(opcion);
                        });
                        lista.appendChild(boton);
                    });

                    lista.classList.remove('d-none');
                }

                function poner(opcion) {
                    elegido = opcion;
                    oculto.value = opcion ? opcion.id : '';
                    oculto.disabled = !opcion;
                    entrada.value = '';
                    ocultarLista();
                    buscador.classList.toggle('d-none', Boolean(opcion));
                    tarjeta.classList.toggle('d-none', !opcion);
                    tarjeta.replaceChildren();

                    if (opcion) {
                        const cuerpo = document.createElement('div');
                        cuerpo.className = 'd-flex justify-content-between align-items-start gap-2';

                        const datos = document.createElement('div');
                        const nombre = document.createElement('div');
                        nombre.className = 'fw-semibold';
                        nombre.textContent = `✔ ${opcion.nombre}`;
                        const detalle = document.createElement('div');
                        detalle.className = 'small';
                        detalle.textContent = `DNI: ${opcion.dni} | ${rol}`;
                        const disponible = document.createElement('div');
                        disponible.className = 'small';
                        disponible.textContent = '✓ Disponible para los días seleccionados';
                        datos.append(nombre, detalle, disponible);

                        const quitar = document.createElement('button');
                        quitar.type = 'button';
                        quitar.className = 'btn-close';
                        quitar.title = 'Quitar y elegir a otra persona';
                        quitar.addEventListener('click', () => {
                            poner(null);
                            entrada.focus();
                        });

                        cuerpo.append(datos, quitar);
                        tarjeta.appendChild(cuerpo);
                    }

                    oculto.dispatchEvent(new Event('change', { bubbles: true }));
                }

                entrada.addEventListener('focus', mostrarLista);
                entrada.addEventListener('input', mostrarLista);
                entrada.addEventListener('blur', ocultarLista);

                return {
                    raiz,
                    poner,
                    elegido: () => (oculto.value ? elegido : null),
                    valor: () => (oculto.value ? Number(oculto.value) : null),
                    bloquear: (bloqueado) => {
                        entrada.disabled = bloqueado;
                        if (bloqueado) ocultarLista();
                    },
                };
            }

            const ayudantesElegidos = () => selectoresAyudantes.map((selector) => selector.elegido()).filter(Boolean);

            /** Debajo del vehículo: cuántas personas lleva y cómo se reparten. */
            function mostrarCapacidadDelVehiculo() {
                const cupo = capacidad();

                if (!cupo) {
                    capacidadVehiculo.textContent = '';
                    return;
                }

                capacidadVehiculo.textContent = cupo === 1
                    ? 'Capacidad: 1 persona (solo el conductor: no admite ayudantes)'
                    : `Capacidad: ${cupo} personas (1 conductor + ${cupo - 1} ${cupo - 1 === 1 ? 'ayudante' : 'ayudantes'})`;
            }

            /** Cuenta conductor + ayudantes elegidos y lo compara con la capacidad del vehículo. */
            function actualizarResumen() {
                const marcados = ayudantesElegidos().length;
                const cupo = capacidad();
                const personas = marcados + 1;

                resumen.classList.remove('text-danger');
                if (marcados === 0) {
                    resumen.textContent = 'Selecciona al menos un ayudante.';
                } else if (cupo && personas > cupo) {
                    resumen.textContent = `${personas} personas con el conductor: el vehículo solo admite ${cupo}.`;
                    resumen.classList.add('text-danger');
                } else {
                    resumen.textContent = cupo
                        ? `${personas} de ${cupo} personas con el conductor.`
                        : `${marcados} ayudante(s) seleccionado(s).`;
                }
            }

            /**
             * Un campo por ayudante: tantos como caben en el vehículo (capacidad menos el conductor). Se vuelven a
             * llenar con los ya elegidos; los que no quepan se devuelven para avisar.
             */
            function reconstruirCamposDeAyudantes(elegidos) {
                zonaAyudantes.replaceChildren();
                selectoresAyudantes = [];

                const cupo = capacidad();

                if (!cupo) {
                    zonaAyudantes.appendChild(Object.assign(document.createElement('div'), {
                        className: 'small texto-suave',
                        textContent: 'Elige el vehículo para saber cuántos ayudantes caben.',
                    }));
                    return elegidos;
                }

                if (cupo === 1) {
                    zonaAyudantes.appendChild(Object.assign(document.createElement('div'), {
                        className: 'small text-danger',
                        textContent: 'Este vehículo solo lleva al conductor: no admite ayudantes. Elige otro vehículo.',
                    }));
                    return elegidos;
                }

                for (let numero = 1; numero <= cupo - 1; numero++) {
                    const selector = crearSelector({
                        titulo: `Ayudante ${numero}${numero === 1 ? ' *' : ''}`,
                        campo: 'ayudantes[]',
                        placeholder: 'Buscar ayudante por nombre, apellido o DNI...',
                        rol: 'Ayudante',
                        // No se ofrece a quien ya está en otro campo de ayudante
                        opciones: () => disponibles.ayudantes.filter((ayudante) => !ayudantesElegidos().some((elegido) => elegido.id === ayudante.id)),
                    });
                    selector.bloquear(!hayTurnoYDias());
                    selectoresAyudantes.push(selector);
                    zonaAyudantes.appendChild(selector.raiz);
                }

                elegidos.slice(0, cupo - 1).forEach((ayudante, indice) => selectoresAyudantes[indice].poner(ayudante));

                return elegidos.slice(cupo - 1);
            }

            function vaciarPersonal(mensaje) {
                disponibles = { conductores: [], ayudantes: [] };
                selectorConductor.poner(null);
                selectorConductor.bloquear(true);
                reconstruirCamposDeAyudantes([]);
                texto(aviso, mensaje);
                actualizarResumen();
            }

            /** Carga las listas con el personal disponible y conserva lo que estaba elegido si sigue disponible. */
            function pintarPersonal(datos) {
                const conductorAnterior = selectorConductor.valor() ?? (seleccion.conductor ? Number(seleccion.conductor) : null);
                const ayudantesAnteriores = [...new Set([...ayudantesElegidos().map((a) => a.id), ...seleccion.ayudantes])];
                const nombres = new Map([
                    ...disponibles.conductores.map((c) => [c.id, c.nombre]),
                    ...disponibles.ayudantes.map((a) => [a.id, a.nombre]),
                    ...ayudantesElegidos().map((a) => [a.id, a.nombre]),
                    ...(selectorConductor.elegido() ? [[selectorConductor.elegido().id, selectorConductor.elegido().nombre]] : []),
                ]);

                disponibles = datos;
                selectorConductor.bloquear(false);

                const conductor = datos.conductores.find((c) => c.id === conductorAnterior) ?? null;
                selectorConductor.poner(conductor);

                const vigentes = ayudantesAnteriores.map((id) => datos.ayudantes.find((a) => a.id === id)).filter(Boolean);
                const sobrantes = reconstruirCamposDeAyudantes(vigentes);

                // Quienes estaban elegidos y ya no pueden quedar se avisan, no se quitan en silencio
                const quitados = [];
                if (conductorAnterior && !conductor) quitados.push(nombres.get(conductorAnterior) ?? 'el conductor');
                ayudantesAnteriores.filter((id) => !datos.ayudantes.some((a) => a.id === id)).forEach((id) => quitados.push(nombres.get(id) ?? 'un ayudante'));

                seleccion = { conductor: null, ayudantes: [] };

                if (quitados.length > 0) {
                    texto(aviso, `Se quitó a ${quitados.join(', ')} porque no está disponible para ese turno y esos días.`, 'text-warning-emphasis');
                } else if (sobrantes.length > 0) {
                    texto(aviso, `Se quitó a ${sobrantes.map((a) => a.nombre).join(', ')} porque no caben en el vehículo.`, 'text-warning-emphasis');
                } else {
                    texto(aviso, `Disponibles para esos días y ese turno: ${datos.conductores.length} ${datos.conductores.length === 1 ? 'conductor' : 'conductores'} y ${datos.ayudantes.length} ${datos.ayudantes.length === 1 ? 'ayudante' : 'ayudantes'}.`, 'text-success');
                }

                actualizarResumen();
            }

            /** Pide al servidor el personal disponible para el turno y los días elegidos. */
            async function cargarDisponibles() {
                if (!hayTurnoYDias()) {
                    vaciarPersonal('Elige el turno y al menos un día para ver el personal disponible.');
                    return;
                }

                const miVersion = ++version;
                texto(aviso, 'Buscando personal disponible…');

                const consulta = new URLSearchParams({ turno_id: selectTurno.value });
                diasElegidos().forEach((dia) => consulta.append('dias[]', dia));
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

            selectorConductor = crearSelector({
                titulo: null,
                campo: 'conductor_id',
                placeholder: 'Escriba nombre, apellido o DNI para buscar conductores...',
                rol: 'Conductor',
                opciones: () => disponibles.conductores,
            });
            zonaConductor.appendChild(selectorConductor.raiz);

            modal.addEventListener('change', (evento) => {
                if (evento.target.name === 'ayudantes[]' || evento.target === selectVehiculo) {
                    actualizarResumen();
                }
                if (evento.target === selectVehiculo) {
                    mostrarCapacidadDelVehiculo();
                    const sobrantes = reconstruirCamposDeAyudantes(ayudantesElegidos());
                    if (sobrantes.length > 0) {
                        texto(aviso, `Se quitó a ${sobrantes.map((a) => a.nombre).join(', ')} porque no caben en el vehículo.`, 'text-warning-emphasis');
                    }
                    actualizarResumen();
                }
                if (evento.target === selectTurno || evento.target.matches('.check-dia')) {
                    programarCarga();
                }
            });

            // El modal genérico no rellena grupos de casillas ni estos buscadores: los días se marcan aquí, ya sea al crear
            // (vacíos) o al editar (los del registro), y con ellos se carga el personal disponible. El setTimeout deja que el modal termine antes.
            document.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-crear="modalGrupo"], [data-editar="modalGrupo"]');
                if (!boton) return;

                const registro = boton.dataset.registro ? JSON.parse(boton.dataset.registro) : {};
                setTimeout(() => {
                    modal.querySelectorAll('.check-dia').forEach((c) => { c.checked = (registro.dias_semana ?? []).includes(c.value); });
                    selectorConductor.poner(null);
                    reconstruirCamposDeAyudantes([]);
                    seleccion = { conductor: registro.conductor_id ?? null, ayudantes: (registro.ayudantes ?? []).map(Number) };
                    mostrarCapacidadDelVehiculo();
                    cargarDisponibles();
                }, 0);
            });

            // Sin conductor o sin ayudantes no se envía el formulario
            formulario.addEventListener('submit', (evento) => {
                if (selectorConductor.valor() === null) {
                    evento.preventDefault();
                    texto(aviso, 'Elige un conductor.', 'text-danger');
                } else if (ayudantesElegidos().length === 0) {
                    evento.preventDefault();
                    texto(aviso, 'Elige al menos un ayudante.', 'text-danger');
                }
            });

            mostrarCapacidadDelVehiculo();

            // El motivo del cambio solo se pide al editar un grupo (al crearlo no hay nada que justificar)
            function mostrarSeccionMotivo() {
                const editando = (formulario.elements['registro_id']?.value ?? '') !== '';
                document.getElementById('seccionMotivo').classList.toggle('d-none', !editando);
            }
            modal.addEventListener('show.bs.modal', mostrarSeccionMotivo);
            // Si el modal se reabrió por errores, ya se mostró antes de este script
            mostrarSeccionMotivo();

            // Si el formulario volvió con errores, se repite la consulta con lo que ya estaba escrito
            if (modal.dataset.reabrir === '1') {
                reconstruirCamposDeAyudantes([]);
                cargarDisponibles();
            } else {
                vaciarPersonal('Elige el turno y al menos un día para ver el personal disponible.');
            }
        })();
    </script>

    <script>
        (() => {
            const ETIQUETAS = { creado: 'Creado', modificado: 'Modificado', activado: 'Activado', desactivado: 'Desactivado' };
            const COLORES = { creado: 'success', modificado: 'primary', activado: 'info', desactivado: 'secondary' };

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
                        : [linea('Este grupo aún no tiene cambios registrados.', 'texto-suave')]));
                } catch (error) {
                    contenido.replaceChildren(linea('No se pudo cargar el historial.', 'text-danger'));
                }
            });
        })();
    </script>
@endpush

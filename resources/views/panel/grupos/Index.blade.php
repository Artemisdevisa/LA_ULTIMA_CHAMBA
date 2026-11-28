@extends('layouts.panel')

@section('title', 'Grupos de Personal - RECOLECTA')
@section('greeting', 'Grupos de Personal')
@section('role', 'Plantillas para crear programaciones más rápido')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        {{-- Se entra desde Programación o desde la tarjeta del módulo Personal: se vuelve a donde se vino --}}
        @if (url()->previous() === route('panel.personal.index'))
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver a Personal
            </a>
        @else
            <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver a Programación
            </a>
        @endif
        <button type="button" class="btn btn-verde" id="btnNuevoGrupo">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Grupo
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaGrupos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Grupo</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.grupos._Modal')

    {{-- ============ MODAL VER DETALLE (botón del ojo) ============ --}}
    <x-modal-detalle id="modalGrupoVer" titulo="Detalle del grupo de personal" tamano="modal-lg">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Grupo" campo="nombre" />
            <x-detalle-campo etiqueta="Estado" campo="estado_texto" />
            <x-detalle-campo etiqueta="Turno" campo="turno_texto" />
            <x-detalle-campo etiqueta="Días de trabajo" campo="dias_detalle" />
            <x-detalle-campo etiqueta="Zona" campo="zona" />
            <x-detalle-campo etiqueta="Vehículo" campo="vehiculo" />
            <x-detalle-campo etiqueta="Conductor" campo="conductor" />
            <x-detalle-campo etiqueta="DNI del conductor" campo="conductor_dni" />
            <div class="col-12">
                <div class="text-uppercase texto-suave fw-semibold mb-1" style="font-size: .7rem; letter-spacing: .04em;">Ayudantes</div>
                <ul class="list-unstyled mb-0" data-lista="ayudantes_lista">
                    <template>
                        <li class="fw-semibold"><i class="bi bi-person me-1"></i><span data-campo="nombre"></span> <span class="texto-suave fw-normal small">· DNI <span data-campo="dni"></span></span></li>
                    </template>
                </ul>
                <div class="texto-suave small d-none" data-vacio="ayudantes_lista">Sin ayudantes.</div>
            </div>
            <x-detalle-campo etiqueta="Creado" campo="creado_texto" />
        </div>
    </x-modal-detalle>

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
            const formulario = document.getElementById('formularioGrupo');
            const selectTurno = modal.querySelector('#turno_id');
            const selectVehiculo = modal.querySelector('#vehiculo_id');
            const selectZona = modal.querySelector('#zona_id');
            const avisoZona = modal.querySelector('#avisoZona');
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
            let ocupados = { vehiculos: {}, zonas: {} };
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
                        boton.textContent = `${opcion.nombre} (DNI ${opcion.dni})${opcion.vacaciones ? ` · ⚠ ${opcion.vacaciones}` : ''}`;
                        // De vacaciones hoy: se ve en la lista, pero no se puede elegir
                        if (opcion.bloqueado) {
                            boton.disabled = true;
                            boton.classList.add('text-muted');
                            boton.style.cursor = 'not-allowed';
                            boton.title = 'Está de vacaciones: no se puede agregar al grupo hasta que vuelva.';
                        }
                        boton.addEventListener('mousedown', (evento) => {
                            evento.preventDefault();
                            if (!opcion.bloqueado) poner(opcion);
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
                        // Con vacaciones aprobadas se avisa: esos días habrá que reemplazarlo en la programación
                        const disponible = document.createElement('div');
                        disponible.className = opcion.vacaciones ? 'small fw-semibold text-warning-emphasis' : 'small';
                        disponible.textContent = opcion.vacaciones
                            ? `⚠ ${opcion.vacaciones}: esos días no podrá programarse.`
                            : '✓ Disponible para los días seleccionados';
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
                const inactivo = selectVehiculo.selectedOptions[0]?.dataset.inactivo === '1';
                capacidadVehiculo.classList.toggle('text-danger', inactivo);

                if (inactivo) {
                    capacidadVehiculo.textContent = 'Este vehículo está inactivo: con él el grupo no se puede programar. Elige otro.';
                    return;
                }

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

            /** Deshabilita las opciones que ya usa otro grupo y dice en cuál (la elegida se deja, para poder avisar). */
            function marcarOpciones(select, ocupadosPor) {
                [...select.options].forEach((opcion) => {
                    if (!opcion.value) return;
                    opcion.dataset.texto ??= opcion.textContent.trim();
                    const grupo = ocupadosPor[opcion.value];
                    opcion.disabled = Boolean(grupo) && !opcion.selected;
                    opcion.textContent = grupo ? `${opcion.dataset.texto} — en «${grupo}»` : opcion.dataset.texto;
                });
            }

            /**
             * Vehículos y zonas que ya usa otro grupo del mismo turno con algún día en común. Si el elegido quedó
             * ocupado, se avisa debajo del campo (el servidor tampoco dejará guardarlo).
             */
            function marcarOcupados() {
                marcarOpciones(selectVehiculo, ocupados.vehiculos);
                marcarOpciones(selectZona, ocupados.zonas);

                const grupoDelVehiculo = ocupados.vehiculos[selectVehiculo.value];
                capacidadVehiculo.classList.toggle('text-danger', Boolean(grupoDelVehiculo));
                if (grupoDelVehiculo) {
                    capacidadVehiculo.textContent = `Este vehículo ya está en el grupo «${grupoDelVehiculo}» en ese turno y esos días. Elige otro.`;
                } else {
                    mostrarCapacidadDelVehiculo();
                }

                const grupoDeLaZona = ocupados.zonas[selectZona.value];
                avisoZona.textContent = grupoDeLaZona ? `Esta zona ya la atiende el grupo «${grupoDeLaZona}» en ese turno y esos días. Elige otra.` : '';
            }

            function vaciarPersonal(mensaje) {
                ocupados = { vehiculos: {}, zonas: {} };
                marcarOcupados();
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
                ocupados = { vehiculos: datos.vehiculos_ocupados ?? {}, zonas: datos.zonas_ocupadas ?? {} };
                marcarOcupados();
                selectorConductor.bloquear(false);

                const conductor = datos.conductores.find((c) => c.id === conductorAnterior && !c.bloqueado) ?? null;
                selectorConductor.poner(conductor);

                const vigentes = ayudantesAnteriores.map((id) => datos.ayudantes.find((a) => a.id === id && !a.bloqueado)).filter(Boolean);
                const sobrantes = reconstruirCamposDeAyudantes(vigentes);

                // Quienes estaban elegidos y ya no pueden quedar se avisan, no se quitan en silencio
                const quitados = [];
                if (conductorAnterior && !conductor) quitados.push(nombres.get(conductorAnterior) ?? 'el conductor');
                ayudantesAnteriores.filter((id) => !datos.ayudantes.some((a) => a.id === id && !a.bloqueado)).forEach((id) => quitados.push(nombres.get(id) ?? 'un ayudante'));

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
                    marcarOcupados();
                    const sobrantes = reconstruirCamposDeAyudantes(ayudantesElegidos());
                    if (sobrantes.length > 0) {
                        texto(aviso, `Se quitó a ${sobrantes.map((a) => a.nombre).join(', ')} porque no caben en el vehículo.`, 'text-warning-emphasis');
                    }
                    actualizarResumen();
                }
                if (evento.target === selectZona) {
                    marcarOcupados();
                }
                if (evento.target === selectTurno || evento.target.matches('.check-dia')) {
                    programarCarga();
                }
            });

            // Al abrir el modal (nuevo o editar) se marcan los días del grupo, se limpian los buscadores y se carga el personal disponible.
            function alAbrirGrupo(fila) {
                const registro = fila ?? {};
                modal.querySelectorAll('.check-dia').forEach((c) => { c.checked = (registro.dias_semana ?? []).includes(c.value); });
                selectorConductor.poner(null);
                reconstruirCamposDeAyudantes([]);
                seleccion = { conductor: registro.conductor_id ?? null, ayudantes: (registro.ayudantes ?? []).map(Number) };
                ocupados = { vehiculos: {}, zonas: {} };
                marcarOcupados();
                mostrarSeccionMotivo();
                cargarDisponibles();
            }

            // Sin conductor o sin ayudantes no se envía el formulario
            formulario.addEventListener('submit', (evento) => {
                if (selectorConductor.valor() === null) {
                    evento.preventDefault();
                    evento.stopImmediatePropagation();
                    texto(aviso, 'Elige un conductor.', 'text-danger');
                } else if (ayudantesElegidos().length === 0) {
                    evento.preventDefault();
                    evento.stopImmediatePropagation();
                    texto(aviso, 'Elige al menos un ayudante.', 'text-danger');
                }
            });

            mostrarCapacidadDelVehiculo();

            // El motivo del cambio solo se pide al editar un grupo (al crearlo no hay nada que justificar)
            function mostrarSeccionMotivo() {
                const editando = (formulario.elements['registro_id']?.value ?? '') !== '';
                document.getElementById('seccionMotivo').classList.toggle('d-none', !editando);
            }
            // Si el modal se reabrió por errores, ya se mostró antes de este script
            mostrarSeccionMotivo();

            // Si el formulario volvió con errores, se repite la consulta con lo que ya estaba escrito
            if (@json($errors->any())) {
                reconstruirCamposDeAyudantes([]);
                cargarDisponibles();
            } else {
                vaciarPersonal('Elige el turno y al menos un día para ver el personal disponible.');
            }

            const T = TablasPanel;
            const texto2 = DataTable.render.text();
            const acciones = (_valor, tipo) => tipo === 'display' ? `<div class="d-flex gap-2 justify-content-end">
                ${T.botonAccion('ver', 'bi-eye', 'Ver detalle', 'btn-outline-oscuro', true)}
                <button type="button" data-accion="historial" class="btn btn-sm btn-outline-oscuro" title="Ver historial de cambios" aria-label="Ver historial"><i class="bi bi-clock-history"></i></button>
                ${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', T.tienePermiso('grupos-personal', 'editar'))}
                ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', T.tienePermiso('grupos-personal', 'eliminar'))}
            </div>` : '';

            T.iniciar({
                tabla: '#tablaGrupos', formulario: '#formularioGrupo', modal: '#modalGrupo',
                botonNuevo: '#btnNuevoGrupo', campoId: 'registro_id', modulo: 'grupos-personal',
                ruta: @json(route('panel.grupos-personal.index')),
                tituloNuevo: 'Nuevo Grupo de Personal', tituloEditar: 'Editar Grupo de Personal', tituloEliminar: '¿Eliminar grupo?',
                erroresIniciales: @json($errors->all()),
                // Sin orden de columna: queda el del servidor, del grupo más nuevo al más antiguo
                orden: [],
                columnas: [
                    { data: 'nombre', render: texto2, className: 'fw-bold text-nowrap' },
                    // Etiqueta con el nombre del turno y, debajo, el horario: sin partirse en dos líneas
                    { data: 'turno', className: 'text-nowrap', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul"><i class="bi bi-clock me-1"></i>${texto2.display(valor)}</span>
                           <div class="small texto-suave mt-1">${texto2.display(fila.turno_horario.replace('-', ' - '))}</div>` : valor },
                    { data: 'zona', render: texto2, className: 'text-nowrap' },
                    // Vehículo inactivo en rojo: el grupo no se podrá programar hasta cambiarlo
                    { data: 'vehiculo', render: (valor, tipo, fila) => tipo === 'display' && fila.vehiculo_inactivo
                        ? `<span class="text-danger fw-semibold text-nowrap" title="Vehículo inactivo: cámbialo para poder programar este grupo"><i class="bi bi-exclamation-triangle-fill me-1"></i>${texto2.display(valor)}</span>`
                        : texto2.display(valor) },
                    { data: 'conductor', render: (valor, tipo) => tipo === 'display'
                        ? `<i class="bi bi-person-badge text-success me-1"></i>${texto2.display(valor)}` : valor },
                    // Solo cuántos son; los nombres, al pasar el mouse o en el detalle (ojo)
                    { data: 'ayudantes_nombres', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="badge bg-light text-dark border fw-normal" title="${texto2.display(valor.join(', '))}"><i class="bi bi-people me-1"></i>${valor.length} ${valor.length === 1 ? 'ayudante' : 'ayudantes'}</span>`
                        : valor.join(' ') },
                    { data: 'estado', render: T.estado },
                    { data: null, render: acciones, orderable: false, searchable: false },
                ],
                alAbrir: (fila) => alAbrirGrupo(fila),
                alRestaurar: () => mostrarSeccionMotivo(),
                alAccion: (accion, fila) => {
                    if (accion === 'ver') {
                        const ventana = document.getElementById('modalGrupoVer');
                        llenarCampos(ventana, fila);
                        llenarListas(ventana, fila);
                        bootstrap.Modal.getOrCreateInstance(ventana).show();
                    }
                    if (accion === 'historial') window.mostrarHistorialGrupo(fila);
                },
            });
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

            /** Abre el historial de cambios de un grupo (lo llama el botón del reloj de la tabla). */
            window.mostrarHistorialGrupo = async (fila) => {
                const contenido = document.getElementById('historial-contenido');
                document.getElementById('historial-titulo').textContent = `· ${fila.nombre}`;
                contenido.replaceChildren(linea('Cargando…', 'texto-suave'));
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();

                try {
                    const respuesta = await fetch(fila.historial_url, { headers: { Accept: 'application/json' } });
                    if (!respuesta.ok) throw new Error();
                    const registros = await respuesta.json();

                    contenido.replaceChildren(...(registros.length
                        ? registros.map(tarjeta)
                        : [linea('Este grupo aún no tiene cambios registrados.', 'texto-suave')]));
                } catch (error) {
                    contenido.replaceChildren(linea('No se pudo cargar el historial.', 'text-danger'));
                }
            };
        })();
    </script>
@endpush

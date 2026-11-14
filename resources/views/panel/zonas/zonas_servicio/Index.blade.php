@extends('layouts.panel')

@section('title', 'Zonas - RECOLECTA')
@section('greeting', 'Zonas')
@section('role', 'Gestión de zonas de servicio')

@push('estilos')
    @include('panel.zonas._estilos')
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        .mapa-zona {
            height: 420px;
            z-index: 0;
        }

        /* Modal de registrar/editar zona: casi todo el ancho de la pantalla y un mapa alto para dibujar con comodidad */
        .modal-zona {
            max-width: min(96vw, 1600px);
        }

        #mapaZona {
            height: calc(100vh - 360px);
            min-height: 440px;
        }

        .mapa-zona.agregando,
        .mapa-zona.agregando .leaflet-grab {
            cursor: crosshair;
        }

        .punto-perimetro {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background-color: var(--color-white);
            border: 2px solid var(--color-dark);
            font-size: .7rem;
            font-weight: 700;
            color: var(--color-dark);
        }
    </style>
@endpush

@include('panel._datatables')

@section('content')

    {{-- ============ BARRA DE ACCIONES (igual en todos los listados) ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
            {{-- "N zonas registradas": lo escribe el JS al cargar la tabla --}}
            <span class="small texto-suave" id="totalZonas">&nbsp;</span>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('panel.zonas.mapa') }}" class="btn btn-outline-neutro">
                <i class="bi bi-map me-1"></i> Ver Mapa de Zonas
            </a>
            <button type="button" class="btn btn-verde" id="btnNuevaZona">
                <i class="bi bi-plus-lg me-1"></i> Nueva Zona
            </button>
        </div>
    </div>

    {{-- ============ FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-6 col-lg-3">
                <select class="form-select" id="filtroDepartamento" aria-label="Departamento">
                    <option value="">Departamento</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" id="filtroProvincia" aria-label="Provincia">
                    <option value="">Provincia</option>
                    @foreach ($provincias as $provincia)
                        <option value="{{ $provincia->id }}">{{ $provincia->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" id="filtroDistrito" aria-label="Distrito">
                    <option value="">Distrito</option>
                    @foreach ($distritosUbicacion as $distrito)
                        <option value="{{ $distrito->id }}">{{ $distrito->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" id="filtroEstado" aria-label="Estado">
                    <option value="">Estado</option>
                    <option value="1">Activa</option>
                    <option value="0">Inactiva</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE ZONAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaZonas" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Provincia</th>
                        <th scope="col">Distrito</th>
                        <th scope="col" class="text-center">Cant. Coordenadas</th>
                        <th scope="col">Área</th>
                        <th scope="col" class="text-center">Estado</th>
                        <th scope="col">Fecha de creación</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.zonas_servicio._Modal')

    {{-- ============ MODAL: DETALLE DE ZONA (Polígono y Datos) ============ --}}
    <div class="modal fade" id="modalDetalleZona" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="detalleZonaTitulo">Detalle de la Zona</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12 col-lg-5">
                            <div class="tarjeta p-3 shadow-none border bg-light mb-3">
                                <dl class="row mb-0">
                                    <dt class="col-sm-4 texto-suave">Zona:</dt>
                                    <dd class="col-sm-8 fw-bold" id="detZonaNombre">—</dd>

                                    <dt class="col-sm-4 texto-suave">Ubicación:</dt>
                                    <dd class="col-sm-8" id="detZonaUbicacion">—</dd>

                                    <dt class="col-sm-4 texto-suave">Área:</dt>
                                    <dd class="col-sm-8 fw-bold text-success" id="detZonaArea">—</dd>

                                    <dt class="col-sm-4 texto-suave">Residuos prom.:</dt>
                                    <dd class="col-sm-8" id="detZonaResiduos">—</dd>

                                    <dt class="col-sm-4 texto-suave">Estado:</dt>
                                    <dd class="col-sm-8" id="detZonaEstado">—</dd>

                                    <dt class="col-sm-4 texto-suave">Coordenadas:</dt>
                                    <dd class="col-sm-8" id="detZonaCantidadPuntos">—</dd>

                                    <dt class="col-sm-4 texto-suave">Descripción:</dt>
                                    <dd class="col-sm-8" id="detZonaDescripcion">—</dd>
                                </dl>
                            </div>

                            <div class="border rounded p-2">
                                <h6 class="small fw-bold text-dark mb-2">Vértices del Polígono</h6>
                                <div class="table-responsive" style="max-height: 180px; overflow-y: auto;">
                                    <table class="table table-sm table-striped mb-0 text-center" style="font-size: .75rem;">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Latitud</th>
                                                <th>Longitud</th>
                                            </tr>
                                        </thead>
                                        <tbody id="detZonaTablaPuntos"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-7">
                            <div id="mapaDetalleZona" class="mapa-zona rounded border" style="height: 420px;"></div>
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
        <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            // Perímetros de todas las zonas: llegan con la tabla y se vuelven a pedir después de cada cambio
            let perimetrosExistentes = [];
        </script>
        <script>
            (() => {
                const modal = document.getElementById('modalZona');
                const formulario = document.getElementById('formularioZona');
                const elementoMapa = document.getElementById('mapaZona');
                const contenedorCoordenadas = document.getElementById('zonaCoordenadas');
                const campoArea = document.getElementById('zona_area');
                const selectDepartamento = document.getElementById('zona_departamento_id');
                const selectProvincia = document.getElementById('zona_provincia_id');
                const selectDistrito = document.getElementById('zona_distrito_id');
                const aviso = document.getElementById('zonaAviso');
                const botonEditar = document.getElementById('zonaBtnEditar');
                const botonAgregar = document.getElementById('zonaBtnAgregar');
                const botonDeshacer = document.getElementById('zonaBtnDeshacer');
                const botonLimpiar = document.getElementById('zonaBtnLimpiar');
                const tablaPuntosTbody = document.getElementById('zonaTablaPuntos');
                const contadorPuntos = document.getElementById('zonaContadorPuntos');

                const CENTRO_JLO = [-6.7600, -79.8360];
                const MINIMO_PUNTOS = 3;

                // Puntos que el usuario había enviado si la validación del servidor falló.
                const puntosAnteriores = @json(old('coordenadas', []));
                const distritoAnterior = @json(old('distrito_id'));
                const distritoPredeterminado = @json($distritoPredeterminado);
                const rutaVerificarPerimetro = @json(route('panel.zonas.zonas-servicio.verificar-perimetro'));
                const provincias = @json($provincias);
                const distritosUbicacion = @json($distritosUbicacion);
                let reabiertoPorError = @json($errors->any());
                let registroPendiente = null;

                let mapa = null;
                const capaPerimetro = L.layerGroup();
                const capaExistentes = L.layerGroup();
                let zonaEditadaId = null;
                let puntosGuardados = []; // [[lat, lng], ...] confirmados con «Guardar perímetro»
                let puntos = [];          // puntos en pantalla mientras se edita
                let editando = false;
                let agregando = false;

                /** Mismo cálculo del servidor (plano local + fórmula de Gauss); solo para mostrarlo. */
                function calcularAreaKm2(lista) {
                    if (lista.length < MINIMO_PUNTOS) {
                        return null;
                    }
                    const latitudPromedio = lista.reduce((suma, p) => suma + p[0], 0) / lista.length * Math.PI / 180;
                    const plano = lista.map(([lat, lng]) => [
                        lng * 111320 * Math.cos(latitudPromedio),
                        lat * 111320,
                    ]);
                    let area = 0;
                    plano.forEach((actual, i) => {
                        const siguiente = plano[(i + 1) % plano.length];
                        area += actual[0] * siguiente[1] - siguiente[0] * actual[1];
                    });
                    return Math.abs(area) / 2 / 1e6;
                }

                function mostrarAviso(texto) {
                    aviso.textContent = texto ?? '';
                    aviso.classList.toggle('d-none', !texto);
                }

                function actualizarTablaCoordenadas() {
                    if (!tablaPuntosTbody || !contadorPuntos) {
                        return;
                    }

                    contadorPuntos.textContent = `${puntos.length} ${puntos.length === 1 ? 'punto' : 'puntos'}`;
                    tablaPuntosTbody.replaceChildren();

                    if (puntos.length === 0) {
                        const filaVacia = document.createElement('tr');
                        filaVacia.innerHTML = '<td colspan="4" class="text-muted py-2 small">Aún no hay puntos trazados.</td>';
                        tablaPuntosTbody.appendChild(filaVacia);
                        return;
                    }

                    puntos.forEach(([lat, lng], indice) => {
                        const fila = document.createElement('tr');

                        const celdaNum = document.createElement('td');
                        celdaNum.className = 'fw-bold text-dark';
                        celdaNum.textContent = indice + 1;

                        const celdaLat = document.createElement('td');
                        celdaLat.textContent = Number(lat).toFixed(6);

                        const celdaLng = document.createElement('td');
                        celdaLng.textContent = Number(lng).toFixed(6);

                        const celdaAccion = document.createElement('td');
                        const btnQuitar = document.createElement('button');
                        btnQuitar.type = 'button';
                        btnQuitar.className = 'btn btn-outline-danger btn-sm py-0 px-1';
                        btnQuitar.title = 'Quitar este punto';
                        btnQuitar.innerHTML = '<i class="bi bi-trash"></i>';
                        btnQuitar.addEventListener('click', () => {
                            puntos.splice(indice, 1);
                            puntosGuardados = puntos.map((p) => [...p]);
                            dibujar();
                            escribirCoordenadas();
                            mostrarArea();
                            actualizarControles();
                            actualizarTablaCoordenadas();

                            if (puntos.length < MINIMO_PUNTOS && puntos.length > 0) {
                                mostrarAviso(`Marca al menos ${MINIMO_PUNTOS} puntos para formar un perímetro.`);
                            } else {
                                mostrarAviso('');
                            }
                        });
                        celdaAccion.appendChild(btnQuitar);

                        fila.append(celdaNum, celdaLat, celdaLng, celdaAccion);
                        tablaPuntosTbody.appendChild(fila);
                    });
                }

                /** Figura (polígono o línea) que se está dibujando: se actualiza en vivo al arrastrar un punto. */
                let figuraPerimetro = null;

                /** Dibuja el perímetro; mientras se edita, cada punto numerado se puede arrastrar para ajustarlo. */
                function dibujar() {
                    capaPerimetro.clearLayers();
                    figuraPerimetro = null;

                    if (puntos.length >= MINIMO_PUNTOS) {
                        figuraPerimetro = L.polygon(puntos, { color: '#16A34A', weight: 3, fillOpacity: .2 });
                    } else if (puntos.length === 2) {
                        figuraPerimetro = L.polyline(puntos, { color: '#16A34A', weight: 3 });
                    }
                    figuraPerimetro?.addTo(capaPerimetro);

                    puntos.forEach((punto, indice) => {
                        const marcador = L.marker(punto, {
                            interactive: editando,
                            draggable: editando,
                            keyboard: false,
                            title: editando ? 'Arrastra para mover el punto' : '',
                            icon: L.divIcon({
                                className: '',
                                html: `<div class="punto-perimetro">${indice + 1}</div>`,
                                iconSize: [24, 24],
                            }),
                        }).addTo(capaPerimetro);

                        if (editando) {
                            // Mientras se arrastra solo se mueve la figura (no se recrean los marcadores, o se perdería el arrastre)
                            marcador.on('drag', (evento) => {
                                const { lat, lng } = evento.target.getLatLng();
                                puntos[indice] = [lat, lng];
                                figuraPerimetro?.setLatLngs(puntos);
                            });

                            // Al soltar se actualiza la tabla y se descarta el aviso de choque anterior (ya no aplica)
                            marcador.on('dragend', () => {
                                resaltarSuperpuestas([]);
                                mostrarAviso('');
                                actualizarTablaCoordenadas();
                            });
                        }
                    });
                }

                function llenarOpciones(select, elementos) {
                    select.replaceChildren(new Option('Seleccione...', ''));
                    elementos.forEach((elemento) => select.add(new Option(elemento.nombre, elemento.id)));
                }

                // Cascada: al elegir un departamento se habilita Provincia; al elegir provincia, Distrito.
                selectDepartamento.addEventListener('change', () => {
                    const departamentoId = Number(selectDepartamento.value);
                    llenarOpciones(selectProvincia, provincias.filter((p) => Number(p.departamento_id) === departamentoId));
                    selectProvincia.disabled = !departamentoId;
                    selectProvincia.dispatchEvent(new Event('change'));
                });

                selectProvincia.addEventListener('change', () => {
                    const provinciaId = Number(selectProvincia.value);
                    llenarOpciones(selectDistrito, distritosUbicacion.filter((d) => Number(d.provincia_id) === provinciaId));
                    selectDistrito.disabled = !provinciaId;
                });

                /** Al editar (o reabrir por error) deduce departamento y provincia a partir del distrito. */
                function seleccionarUbicacion(distritoId) {
                    const distrito = distritosUbicacion.find((d) => Number(d.id) === Number(distritoId));
                    const provincia = distrito && provincias.find((p) => Number(p.id) === Number(distrito.provincia_id));
                    if (!provincia) {
                        return;
                    }
                    selectDepartamento.value = provincia.departamento_id;
                    selectDepartamento.dispatchEvent(new Event('change'));
                    selectProvincia.value = provincia.id;
                    selectProvincia.dispatchEvent(new Event('change'));
                    selectDistrito.value = distrito.id;
                }

                const poligonosExistentes = {};
                const ESTILO_GRIS = { color: '#6B7280', weight: 2, dashArray: '6 4', fillOpacity: .15 };
                const ESTILO_CHOQUE = { color: '#DC2626', weight: 3, dashArray: null, fillOpacity: .35 };

                /** Pinta en gris las demás zonas como referencia; no intercepta los clics del mapa. */
                function dibujarExistentes() {
                    capaExistentes.clearLayers();
                    Object.keys(poligonosExistentes).forEach((id) => delete poligonosExistentes[id]);

                    perimetrosExistentes
                        .filter((zona) => zona.id !== zonaEditadaId && zona.puntos.length >= MINIMO_PUNTOS)
                        .forEach((zona) => {
                            poligonosExistentes[zona.id] = L.polygon(zona.puntos, { ...ESTILO_GRIS, interactive: false })
                                .bindTooltip(Object.assign(document.createElement('span'), { textContent: zona.nombre }), { sticky: true })
                                .addTo(capaExistentes);
                        });
                }

                /** Marca en rojo las zonas con las que choca el perímetro; el resto vuelve a gris. */
                function resaltarSuperpuestas(ids = []) {
                    Object.entries(poligonosExistentes).forEach(([id, poligono]) => {
                        poligono.setStyle(ids.includes(Number(id)) ? ESTILO_CHOQUE : ESTILO_GRIS);
                    });
                }

                /** Pregunta al servidor si el perímetro se superpone con otras zonas; si falla la consulta, se deja pasar (el guardado vuelve a validar). */
                async function verificarSuperposicion(lista) {
                    botonEditar.disabled = true;
                    try {
                        const respuesta = await fetch(rutaVerificarPerimetro, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': formulario.querySelector('[name="_token"]').value,
                            },
                            body: JSON.stringify({
                                zona_id: zonaEditadaId,
                                coordenadas: lista.map(([lat, lng]) => ({ lat, lng })),
                            }),
                        });
                        if (!respuesta.ok) return null;
                        const resultado = await respuesta.json();
                        return resultado.valido ? null : resultado;
                    } catch (error) {
                        return null;
                    } finally {
                        botonEditar.disabled = false;
                    }
                }

                function actualizarControles() {
                    botonEditar.querySelector('span').textContent = editando ? 'Guardar perímetro' : 'Editar perímetro';
                    botonEditar.querySelector('i').className = editando ? 'bi bi-check-lg me-1' : 'bi bi-pencil me-1';

                    botonAgregar.disabled = !editando;
                    botonDeshacer.disabled = !editando || puntos.length === 0;
                    botonLimpiar.disabled = !editando || puntos.length === 0;

                    botonAgregar.classList.toggle('btn-verde', editando && agregando);
                    botonAgregar.classList.toggle('btn-outline-neutro', !(editando && agregando));
                    elementoMapa.classList.toggle('agregando', editando && agregando);
                }

                function mostrarArea() {
                    const area = calcularAreaKm2(puntosGuardados);
                    campoArea.value = area === null ? '—' : `${area.toFixed(2)} km²`;
                }

                /** Escribe los puntos guardados como coordenadas[i][lat|lng], tal como los valida el servidor. */
                function escribirCoordenadas() {
                    contenedorCoordenadas.replaceChildren();
                    puntosGuardados.forEach(([lat, lng], indice) => {
                        for (const [clave, valor] of [['lat', lat], ['lng', lng]]) {
                            const campo = document.createElement('input');
                            campo.type = 'hidden';
                            campo.name = `coordenadas[${indice}][${clave}]`;
                            campo.value = valor;
                            contenedorCoordenadas.appendChild(campo);
                        }
                    });
                }

                async function alternarEdicion() {
                    if (!editando) {
                        editando = true;
                        agregando = true;
                        puntos = puntosGuardados.map((p) => [...p]);
                        mostrarAviso('');
                    } else {
                        if (puntos.length < MINIMO_PUNTOS) {
                            mostrarAviso(`Marca al menos ${MINIMO_PUNTOS} puntos para formar un perímetro.`);
                            return;
                        }

                        const choque = await verificarSuperposicion(puntos);
                        if (choque) {
                            mostrarAviso(choque.mensaje);
                            resaltarSuperpuestas(choque.zonas);
                            return;
                        }

                        resaltarSuperpuestas([]);
                        puntosGuardados = puntos.map((p) => [...p]);
                        editando = false;
                        agregando = false;
                        escribirCoordenadas();
                        mostrarArea();
                        mostrarAviso('');
                    }
                    dibujar();
                    actualizarControles();
                    actualizarTablaCoordenadas();
                }

                function iniciarMapa() {
                    if (mapa) {
                        return;
                    }
                    mapa = L.map(elementoMapa).setView(CENTRO_JLO, 14);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap',
                    }).addTo(mapa);
                    capaExistentes.addTo(mapa);
                    capaPerimetro.addTo(mapa);

                    mapa.on('click', (evento) => {
                        if (!editando || !agregando) {
                            return;
                        }
                        puntos.push([evento.latlng.lat, evento.latlng.lng]);
                        resaltarSuperpuestas([]);
                        mostrarAviso('');
                        dibujar();
                        actualizarControles();
                        actualizarTablaCoordenadas();
                    });
                }

                botonEditar.addEventListener('click', alternarEdicion);

                botonAgregar.addEventListener('click', () => {
                    agregando = !agregando;
                    actualizarControles();
                });

                botonDeshacer.addEventListener('click', () => {
                    puntos.pop();
                    dibujar();
                    actualizarControles();
                    actualizarTablaCoordenadas();
                });

                botonLimpiar.addEventListener('click', () => {
                    puntos = [];
                    dibujar();
                    actualizarControles();
                    actualizarTablaCoordenadas();
                });

                formulario.addEventListener('submit', (evento) => {
                    if (editando) {
                        evento.preventDefault();
                        evento.stopImmediatePropagation();
                        mostrarAviso('Guarda el perímetro antes de guardar la zona.');
                    } else if (puntosGuardados.length < MINIMO_PUNTOS) {
                        evento.preventDefault();
                        evento.stopImmediatePropagation();
                        mostrarAviso(`Dibuja y guarda un perímetro de al menos ${MINIMO_PUNTOS} puntos.`);
                    }
                });

                // El mapa solo mide bien cuando el modal ya es visible.
                modal.addEventListener('shown.bs.modal', () => {
                    iniciarMapa();
                    mapa.invalidateSize();

                    if (registroPendiente) {
                        puntosGuardados = registroPendiente.coordenadas.map((c) => [c.latitud, c.longitud]);
                    } else if (reabiertoPorError) {
                        puntosGuardados = puntosAnteriores.map((p) => [Number(p.lat), Number(p.lng)]);
                    } else {
                        puntosGuardados = [];
                    }
                    zonaEditadaId = registroPendiente?.id ?? null;
                    seleccionarUbicacion(registroPendiente?.distrito_id ?? (reabiertoPorError ? distritoAnterior : distritoPredeterminado));
                    registroPendiente = null;
                    reabiertoPorError = false;
                    dibujarExistentes();

                    editando = false;
                    agregando = false;
                    puntos = puntosGuardados.map((p) => [...p]);

                    escribirCoordenadas();
                    mostrarArea();
                    dibujar();
                    actualizarControles();
                    actualizarTablaCoordenadas();

                    if (puntos.length > 0) {
                        mapa.fitBounds(L.latLngBounds(puntos), { padding: [30, 30] });
                    } else {
                        mapa.setView(CENTRO_JLO, 14);
                    }
                });

                const T = TablasPanel;
                const clasesEstado = { true: 'estado-activo', false: 'estado-inactivo' };

                const filtroDepartamento = document.getElementById('filtroDepartamento');
                const filtroProvincia = document.getElementById('filtroProvincia');
                const filtroDistrito = document.getElementById('filtroDistrito');
                const filtroEstado = document.getElementById('filtroEstado');
                const totalZonas = document.getElementById('totalZonas');

                const ui = T.iniciar({
                    tabla: '#tablaZonas', formulario: '#formularioZona', modal: '#modalZona',
                    botonNuevo: '#btnNuevaZona', campoId: 'zona_id', modulo: 'zonas-servicio',
                    ruta: @json(route('panel.zonas.zonas-servicio.index')),
                    tituloNuevo: 'Nueva Zona', tituloEditar: 'Editar Zona', tituloEliminar: '¿Eliminar zona?',
                    erroresIniciales: @json($errors->all()),
                    orden: [[0, 'asc']],
                    columnas: [
                        { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                        { data: 'departamento', render: DataTable.render.text() },
                        { data: 'provincia', render: DataTable.render.text() },
                        { data: 'distrito', render: DataTable.render.text() },
                        { data: 'coordenadas_count', className: 'text-center' },
                        { data: 'area', render: (valor, tipo) => tipo === 'display' ? `${Number(valor).toFixed(2)} km²` : valor },
                        { data: 'estado', className: 'text-center', render: (valor, tipo) => tipo === 'display'
                            ? `<button type="button" data-accion="estado" title="Cambiar estado" class="estado ${clasesEstado[valor]}">${valor ? 'Activa' : 'Inactiva'}</button>`
                            : (valor ? 'Activa' : 'Inactiva') },
                        { data: 'creado', render: T.fecha, className: 'text-nowrap' },
                        { data: null, render: T.acciones(false, true, 'zonas-servicio'), orderable: false, searchable: false },
                    ],
                    alCargar: (datos) => {
                        perimetrosExistentes = datos.perimetros ?? [];
                        totalZonas.textContent = `${datos.data.length} ${datos.data.length === 1 ? 'zona registrada' : 'zonas registradas'}`;
                    },
                    // El componente rellena los campos; el mapa y la ubicación se arman al mostrarse el modal
                    alAbrir: (fila) => {
                        registroPendiente = fila;
                    },
                    alRestaurar: () => {
                        registroPendiente = null;
                    },
                    alAccion: (accion, fila) => {
                        if (accion === 'ver') window.mostrarDetalleZona(fila);
                    },
                });

                // Filtros en cascada (Departamento → Provincia → Distrito) y por estado, todo en el navegador
                function llenarFiltro(select, elementos, rotulo) {
                    select.replaceChildren(new Option(rotulo, ''));
                    elementos.forEach((elemento) => select.add(new Option(elemento.nombre, elemento.id)));
                }

                filtroDepartamento.addEventListener('change', () => {
                    llenarFiltro(filtroProvincia, provincias.filter((p) => !filtroDepartamento.value || String(p.departamento_id) === filtroDepartamento.value), 'Provincia');
                    llenarFiltro(filtroDistrito, [], 'Distrito');
                    ui.tabla.draw();
                });
                filtroProvincia.addEventListener('change', () => {
                    llenarFiltro(filtroDistrito, distritosUbicacion.filter((d) => !filtroProvincia.value || String(d.provincia_id) === filtroProvincia.value), 'Distrito');
                    ui.tabla.draw();
                });
                filtroDistrito.addEventListener('change', () => ui.tabla.draw());
                filtroEstado.addEventListener('change', () => ui.tabla.draw());
                ui.tabla.search.fixed('ubicacion', (_texto, fila) =>
                    (!filtroDepartamento.value || String(fila.departamento_id) === filtroDepartamento.value)
                    && (!filtroProvincia.value || String(fila.provincia_id) === filtroProvincia.value)
                    && (!filtroDistrito.value || String(fila.distrito_id) === filtroDistrito.value)
                    && (!filtroEstado.value || String(Number(fila.estado)) === filtroEstado.value));
                ui.tabla.draw();
            })();
        </script>

        <script>
            (() => {
                const modalDetalle = document.getElementById('modalDetalleZona');
                const elementoMapa = document.getElementById('mapaDetalleZona');
                const detNombre = document.getElementById('detZonaNombre');
                const detUbicacion = document.getElementById('detZonaUbicacion');
                const detArea = document.getElementById('detZonaArea');
                const detResiduos = document.getElementById('detZonaResiduos');
                const detEstado = document.getElementById('detZonaEstado');
                const detCantidadPuntos = document.getElementById('detZonaCantidadPuntos');
                const detDescripcion = document.getElementById('detZonaDescripcion');
                const tablaPuntos = document.getElementById('detZonaTablaPuntos');
                const tituloModal = document.getElementById('detalleZonaTitulo');

                const CENTRO_JLO = [-6.7600, -79.8360];
                let mapa = null;
                let capaPoligono = null;
                let zonaActual = null;

                function iniciarMapa() {
                    if (mapa) return;
                    mapa = L.map(elementoMapa).setView(CENTRO_JLO, 13);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap',
                    }).addTo(mapa);
                    capaPoligono = L.featureGroup().addTo(mapa);
                }

                /** Abre el detalle con una fila de la tabla (la llama el botón "ver"). */
                window.mostrarDetalleZona = (fila) => {
                    zonaActual = { ...fila, residuos_promedio_kg: fila.residuos_texto, descripcion: fila.descripcion || 'Sin descripción' };

                    tituloModal.textContent = `Detalle de Zona: ${zonaActual.nombre}`;
                    detNombre.textContent = zonaActual.nombre;
                    detUbicacion.textContent = `${zonaActual.departamento} / ${zonaActual.provincia} / ${zonaActual.distrito}`;
                    detArea.textContent = `${Number(zonaActual.area).toFixed(2)} km²`;
                    detResiduos.textContent = zonaActual.residuos_promedio_kg !== '—' ? `${zonaActual.residuos_promedio_kg} kg` : 'No especificado';
                    detEstado.innerHTML = zonaActual.estado
                        ? '<span class="badge bg-success">Activa</span>'
                        : '<span class="badge bg-secondary">Inactiva</span>';
                    detCantidadPuntos.textContent = `${zonaActual.puntos.length} puntos registrados`;
                    detDescripcion.textContent = zonaActual.descripcion || 'Sin descripción';

                    // Llenar tabla de vértices
                    tablaPuntos.replaceChildren();
                    if (zonaActual.puntos.length === 0) {
                        const tr = document.createElement('tr');
                        tr.innerHTML = '<td colspan="3" class="text-muted py-2">Sin coordenadas</td>';
                        tablaPuntos.appendChild(tr);
                    } else {
                        zonaActual.puntos.forEach((p, idx) => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `<td class="fw-bold">${idx + 1}</td><td>${Number(p[0]).toFixed(6)}</td><td>${Number(p[1]).toFixed(6)}</td>`;
                            tablaPuntos.appendChild(tr);
                        });
                    }

                    bootstrap.Modal.getOrCreateInstance(modalDetalle).show();
                };

                modalDetalle.addEventListener('shown.bs.modal', () => {
                    iniciarMapa();
                    mapa.invalidateSize();
                    capaPoligono.clearLayers();

                    if (zonaActual && zonaActual.puntos && zonaActual.puntos.length >= 3) {
                        const poligono = L.polygon(zonaActual.puntos, {
                            color: zonaActual.estado ? '#16A34A' : '#6B7280',
                            weight: 3,
                            fillOpacity: 0.3,
                        }).addTo(capaPoligono);

                        zonaActual.puntos.forEach((p, idx) => {
                            L.marker(p, {
                                interactive: false,
                                icon: L.divIcon({
                                    className: '',
                                    html: `<div class="punto-perimetro">${idx + 1}</div>`,
                                    iconSize: [24, 24],
                                }),
                            }).addTo(capaPoligono);
                        });

                        mapa.fitBounds(poligono.getBounds(), { padding: [30, 30] });
                    } else {
                        mapa.setView(CENTRO_JLO, 13);
                    }
                });
            })();
        </script>
    @endpush

@endsection

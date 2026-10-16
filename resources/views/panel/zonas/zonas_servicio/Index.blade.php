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

@section('content')

    @include('panel.zonas._alertas')

    {{-- ============ ENCABEZADO ============ --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div>
                <h3 class="fw-bold mb-0">Zonas</h3>
                <p class="texto-suave mb-0">
                    {{ $zonas->total() }} {{ $zonas->total() === 1 ? 'zona registrada' : 'zonas registradas' }}
                </p>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde" data-crear="modalZona">
                <i class="bi bi-plus-lg me-1"></i> Nueva Zona
            </button>
        </div>
    </div>

    {{-- ============ FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.zonas.zonas-servicio.index') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="q"
                           value="{{ $busqueda }}" placeholder="Buscar zona por nombre" onchange="this.form.submit()">
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" name="distrito_id" onchange="this.form.submit()">
                    <option value="">Todos los distritos</option>
                    @foreach ($distritos as $distrito)
                        <option value="{{ $distrito->id }}" @selected(request('distrito_id') == $distrito->id)>
                            {{ $distrito->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <select class="form-select" name="estado" onchange="this.form.submit()">
                    <option value="">Estado</option>
                    <option value="1" @selected(request('estado') === '1')>Activa</option>
                    <option value="0" @selected(request('estado') === '0')>Inactiva</option>
                </select>
            </div>

            @if ($busqueda !== '' || request('distrito_id') || request()->filled('estado'))
                <div class="col-auto">
                    <a href="{{ route('panel.zonas.zonas-servicio.index') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

        </form>
    </div>

    {{-- ============ TABLA DE ZONAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Distrito</th>
                        <th scope="col">Área</th>
                        <th scope="col" class="text-center">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($zonas as $zona)
                        <tr>
                            <td class="fw-bold">{{ $zona->nombre }}</td>

                            <td>{{ $zona->distrito->nombre }}</td>

                            <td>{{ number_format($zona->area, 2) }} km²</td>

                            <td class="text-center">
                                <x-badge-estado :ruta="route('panel.zonas.zonas-servicio.estado', $zona)"
                                                :activo="$zona->estado"
                                                texto-activo="Activa" texto-inactivo="Inactiva" />
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-editar modal="modalZona" :registro="$zona" />

                                    <x-boton-eliminar :ruta="route('panel.zonas.zonas-servicio.destroy', $zona)" :nombre="$zona->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                @if ($busqueda !== '' || request('distrito_id') || request()->filled('estado'))
                                    Ninguna zona coincide con el filtro.
                                @else
                                    Aún no hay zonas registradas.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ PAGINACIÓN ============ --}}
    <div class="mt-4 d-flex justify-content-center">
        {{ $zonas->links('pagination::bootstrap-5') }}
    </div>

    {{-- ============ MODAL: CREAR / EDITAR ZONA (con dibujo de perímetro) ============ --}}
    <x-modal-crear-editar id="modalZona" titulo="Nueva Zona" titulo-editar="Editar Zona" tamano="modal-xl"
                :accion="route('panel.zonas.zonas-servicio.store')"
                :base="route('panel.zonas.zonas-servicio.index')">

        <div class="row g-4">

            {{-- Columna del formulario --}}
            <div class="col-12 col-lg-5">
                <div class="mb-3">
                    <label for="zona_nombre" class="form-label">Nombre de la zona <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                           id="zona_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                    @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Ubicación en cascada: Departamento → Provincia → Distrito (cada uno se habilita al elegir el anterior). --}}
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="zona_departamento_id" class="form-label">Departamento <span class="text-danger">*</span></label>
                        <select class="form-select" id="zona_departamento_id" name="departamento_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($departamentos as $departamento)
                                <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="zona_provincia_id" class="form-label">Provincia <span class="text-danger">*</span></label>
                        <select class="form-select" id="zona_provincia_id" name="provincia_id" required disabled>
                            <option value="">Seleccione...</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="zona_distrito_id" class="form-label">Distrito <span class="text-danger">*</span></label>
                        <select class="form-select @error('distrito_id') is-invalid @enderror"
                                id="zona_distrito_id" name="distrito_id" required disabled>
                            <option value="">Seleccione...</option>
                        </select>
                        @error('distrito_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="zona_descripcion" class="form-label">
                        Descripción <span class="texto-suave fw-normal">(opcional)</span>
                    </label>
                    <textarea class="form-control @error('descripcion') is-invalid @enderror"
                              id="zona_descripcion" name="descripcion" rows="4" maxlength="255">{{ old('descripcion') }}</textarea>
                    @error('descripcion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="zona_residuos_promedio_kg" class="form-label">
                            Residuos prom. (kg) <span class="texto-suave fw-normal">(opcional)</span>
                        </label>
                        <input type="number" class="form-control @error('residuos_promedio_kg') is-invalid @enderror"
                               id="zona_residuos_promedio_kg" name="residuos_promedio_kg"
                               min="0" max="999999.99" step="0.01" value="{{ old('residuos_promedio_kg') }}">
                        @error('residuos_promedio_kg')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="zona_area" class="form-label">Área calculada</label>
                        <input type="text" class="form-control" id="zona_area" value="—" readonly tabindex="-1">
                        <div class="form-text">Se calcula al guardar el perímetro.</div>
                    </div>
                </div>
            </div>

            {{-- Columna del mapa --}}
            <div class="col-12 col-lg-7">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <button type="button" class="btn btn-sm btn-verde" id="zonaBtnEditar">
                        <i class="bi bi-pencil me-1"></i> <span>Editar perímetro</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnAgregar" disabled>
                        <i class="bi bi-geo-alt me-1"></i> Agregar punto
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnDeshacer" disabled>
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Deshacer último punto
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnLimpiar" disabled>
                        <i class="bi bi-eraser me-1"></i> Limpiar perímetro
                    </button>
                </div>

                <div id="mapaZona" class="mapa-zona rounded border"></div>

                <p class="small texto-suave mt-2 mb-0">
                    Pulsa «Editar perímetro» y haz clic en el mapa para marcar cada punto (mínimo 3).
                    Al terminar, pulsa «Guardar perímetro» para calcular el área.
                </p>
                <p class="small text-danger mb-0 @if (! $errors->has('coordenadas') && ! $errors->has('coordenadas.*')) d-none @endif" id="zonaAviso">
                    @if ($errors->has('coordenadas') || $errors->has('coordenadas.*'))
                        Dibuja y guarda un perímetro de al menos 3 puntos.
                    @endif
                </p>

                {{-- Puntos del perímetro ya guardados: son los que se envían al servidor. --}}
                <div id="zonaCoordenadas"></div>
            </div>

        </div>

    </x-modal-crear-editar>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            (() => {
                const modal = document.getElementById('modalZona');
                const formulario = modal.querySelector('form');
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

                const CENTRO_CHICLAYO = [-6.7714, -79.8409];
                const MINIMO_PUNTOS = 3;

                // Puntos que el usuario había enviado si la validación del servidor falló.
                const puntosAnteriores = @json(old('coordenadas', []));
                const distritoAnterior = @json(old('distrito_id'));
                const provincias = @json($provincias);
                const distritosUbicacion = @json($distritosUbicacion);
                let reabiertoPorError = modal.dataset.reabrir === '1';
                let registroPendiente = null;

                let mapa = null;
                const capaPerimetro = L.layerGroup();
                const capaExistentes = L.layerGroup();
                const perimetrosExistentes = @json($perimetrosExistentes);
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

                function dibujar() {
                    capaPerimetro.clearLayers();

                    if (puntos.length >= MINIMO_PUNTOS) {
                        L.polygon(puntos, { color: '#16A34A', weight: 3, fillOpacity: .2 }).addTo(capaPerimetro);
                    } else if (puntos.length === 2) {
                        L.polyline(puntos, { color: '#16A34A', weight: 3 }).addTo(capaPerimetro);
                    }

                    puntos.forEach((punto, indice) => {
                        L.marker(punto, {
                            interactive: false,
                            icon: L.divIcon({
                                className: '',
                                html: `<div class="punto-perimetro">${indice + 1}</div>`,
                                iconSize: [24, 24],
                            }),
                        }).addTo(capaPerimetro);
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

                /** Pinta en gris las demás zonas como referencia; no intercepta los clics del mapa. */
                function dibujarExistentes() {
                    capaExistentes.clearLayers();
                    perimetrosExistentes
                        .filter((zona) => zona.id !== zonaEditadaId && zona.puntos.length >= MINIMO_PUNTOS)
                        .forEach((zona) => {
                            L.polygon(zona.puntos, {
                                color: '#6B7280',
                                weight: 2,
                                dashArray: '6 4',
                                fillOpacity: .15,
                                interactive: false,
                            }).bindTooltip(zona.nombre, { sticky: true }).addTo(capaExistentes);
                        });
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

                function alternarEdicion() {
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
                        puntosGuardados = puntos.map((p) => [...p]);
                        editando = false;
                        agregando = false;
                        escribirCoordenadas();
                        mostrarArea();
                        mostrarAviso('');
                    }
                    actualizarControles();
                }

                function iniciarMapa() {
                    if (mapa) {
                        return;
                    }
                    mapa = L.map(elementoMapa).setView(CENTRO_CHICLAYO, 13);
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
                        mostrarAviso('');
                        dibujar();
                        actualizarControles();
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
                });

                botonLimpiar.addEventListener('click', () => {
                    puntos = [];
                    dibujar();
                    actualizarControles();
                });

                formulario.addEventListener('submit', (evento) => {
                    if (editando) {
                        evento.preventDefault();
                        mostrarAviso('Guarda el perímetro antes de guardar la zona.');
                    } else if (puntosGuardados.length < MINIMO_PUNTOS) {
                        evento.preventDefault();
                        mostrarAviso(`Dibuja y guarda un perímetro de al menos ${MINIMO_PUNTOS} puntos.`);
                    }
                });

                // Guarda la fila a editar (o null al crear) antes de que el componente abra el modal.
                document.addEventListener('click', (evento) => {
                    const boton = evento.target.closest('[data-crear="modalZona"], [data-editar="modalZona"]');
                    if (boton) {
                        registroPendiente = boton.dataset.registro ? JSON.parse(boton.dataset.registro) : null;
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
                    seleccionarUbicacion(registroPendiente?.distrito_id ?? (reabiertoPorError ? distritoAnterior : null));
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

                    if (puntos.length > 0) {
                        mapa.fitBounds(L.latLngBounds(puntos), { padding: [30, 30] });
                    } else {
                        mapa.setView(CENTRO_CHICLAYO, 13);
                    }
                });
            })();
        </script>
    @endpush

@endsection

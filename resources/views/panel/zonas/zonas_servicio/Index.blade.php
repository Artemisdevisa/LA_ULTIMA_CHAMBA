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

            <button type="button" class="btn btn-outline-neutro" data-bs-toggle="modal" data-bs-target="#modalMapaZonas">
                <i class="bi bi-map me-1"></i> Ver Mapa
            </button>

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

            <div class="col-6 col-lg-2">
                <select class="form-select" name="departamento_id"
                        onchange="this.form.provincia_id.value = ''; this.form.distrito_id.value = ''; this.form.submit()">
                    <option value="" disabled @selected(! request('departamento_id'))>Departamento</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}" @selected(request('departamento_id') == $departamento->id)>
                            {{ $departamento->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <select class="form-select" name="provincia_id"
                        onchange="this.form.distrito_id.value = ''; this.form.submit()">
                    <option value="" disabled @selected(! request('provincia_id'))>Provincia</option>
                    @foreach ($provincias->when(request('departamento_id'), fn ($lista, $id) => $lista->where('departamento_id', (int) $id)) as $provincia)
                        <option value="{{ $provincia->id }}" @selected(request('provincia_id') == $provincia->id)>
                            {{ $provincia->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <select class="form-select" name="distrito_id" onchange="this.form.submit()">
                    <option value="" disabled @selected(! request('distrito_id'))>Distrito</option>
                    @foreach ($distritos as $distrito)
                        <option value="{{ $distrito->id }}" @selected(request('distrito_id') == $distrito->id)>
                            {{ $distrito->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <select class="form-select" name="estado" onchange="this.form.submit()">
                    <option value="" disabled @selected(! request()->filled('estado'))>Estado</option>
                    <option value="1" @selected(request('estado') === '1')>Activa</option>
                    <option value="0" @selected(request('estado') === '0')>Inactiva</option>
                </select>
            </div>

            <div class="col-auto">
                <a href="{{ route('panel.zonas.zonas-servicio.index') }}" class="btn btn-outline-neutro">
                    Limpiar
                </a>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE ZONAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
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
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($zonas as $zona)
                        <tr>
                            <td class="fw-bold">{{ $zona->nombre }}</td>

                            <td>{{ $zona->distrito->provincia->departamento->nombre ?? '—' }}</td>

                            <td>{{ $zona->distrito->provincia->nombre ?? '—' }}</td>

                            <td>{{ $zona->distrito->nombre }}</td>

                            <td class="text-center">{{ $zona->coordenadas_count }}</td>

                            <td>{{ number_format($zona->area, 2) }} km²</td>

                            <td class="text-center">
                                <x-badge-estado :ruta="route('panel.zonas.zonas-servicio.estado', $zona)"
                                                :activo="$zona->estado"
                                                texto-activo="Activa" texto-inactivo="Inactiva" />
                            </td>

                            <td>{{ $zona->creado_en?->format('d/m/Y') ?? '—' }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end align-items-center">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-ver-detalle-zona"
                                            title="Ver detalle de zona"
                                            data-zona="{{ json_encode([
                                                'id' => $zona->id,
                                                'nombre' => $zona->nombre,
                                                'departamento' => $zona->distrito->provincia->departamento->nombre ?? '—',
                                                'provincia' => $zona->distrito->provincia->nombre ?? '—',
                                                'distrito' => $zona->distrito->nombre ?? '—',
                                                'area' => (float) $zona->area,
                                                'descripcion' => $zona->descripcion ?? 'Sin descripción',
                                                'residuos_promedio_kg' => $zona->residuos_promedio_kg !== null ? number_format($zona->residuos_promedio_kg, 2) : '—',
                                                'coordenadas_count' => $zona->coordenadas_count,
                                                'estado' => (bool) $zona->estado,
                                                'creado_en' => $zona->creado_en?->format('d/m/Y') ?? '—',
                                                'puntos' => $zona->coordenadas->map(fn ($c) => [(float) $c->latitud, (float) $c->longitud])->all(),
                                            ]) }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    <x-boton-editar modal="modalZona" :registro="$zona" />

                                    <x-boton-eliminar :ruta="route('panel.zonas.zonas-servicio.destroy', $zona)" :nombre="$zona->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center texto-suave py-4">
                                @if ($busqueda !== '' || request('departamento_id') || request('provincia_id') || request('distrito_id') || request()->filled('estado'))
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
    <x-modal-crear-editar id="modalZona" titulo="Nueva Zona" titulo-editar="Editar Zona" tamano="modal-xl modal-zona modal-dialog-scrollable"
                :accion="route('panel.zonas.zonas-servicio.store')"
                :base="route('panel.zonas.zonas-servicio.index')">

        <div class="row g-4">

            {{-- Columna del formulario --}}
            <div class="col-12 col-lg-4">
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
            <div class="col-12 col-lg-8">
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
                    Pulsa «Editar perímetro» y haz clic en el mapa para marcar cada punto (mínimo 3);
                    arrastra un punto numerado para ajustarlo. Al terminar, pulsa «Guardar perímetro» para calcular el área.
                </p>
                <p class="small text-danger mb-0 @if (! $errors->has('coordenadas') && ! $errors->has('coordenadas.*')) d-none @endif" id="zonaAviso">
                    @if ($errors->has('coordenadas') || $errors->has('coordenadas.*'))
                        {{ $errors->first('coordenadas') ?: ($errors->first('coordenadas.*') ?: 'Dibuja y guarda un perímetro de al menos 3 puntos.') }}
                    @endif
                </p>

                {{-- Tabla temporal editable de coordenadas sincronizada con el mapa --}}
                <div class="mt-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="small fw-bold text-dark">
                            <i class="bi bi-geo-alt-fill text-success me-1"></i> Coordenadas del perímetro
                        </span>
                        <span class="badge bg-light text-dark border small" id="zonaContadorPuntos">0 puntos</span>
                    </div>
                    <div class="table-responsive border rounded" style="max-height: 200px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: .8rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 45px;">#</th>
                                    <th>Latitud</th>
                                    <th>Longitud</th>
                                    <th style="width: 55px;">Quitar</th>
                                </tr>
                            </thead>
                            <tbody id="zonaTablaPuntos">
                                <tr>
                                    <td colspan="4" class="text-muted py-2 small">Aún no hay puntos trazados.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text small">Puedes quitar puntos específicos de la lista antes de guardar la zona.</div>
                </div>

                {{-- Puntos del perímetro ya guardados: son los que se envían al servidor. --}}
                <div id="zonaCoordenadas"></div>
            </div>

        </div>

    </x-modal-crear-editar>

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

    {{-- ============ MODAL: MAPA GENERAL DE ZONAS ============ --}}
    <div class="modal fade" id="modalMapaZonas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Mapa de zonas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-lg-9">
                            <div id="mapaGeneralZonas" class="mapa-zona rounded border"></div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <p class="small texto-suave mb-2">
                                {{ count($perimetrosExistentes) }} {{ count($perimetrosExistentes) === 1 ? 'zona' : 'zonas' }}.
                                Selecciona una para ubicarla; las inactivas se ven en gris.
                            </p>
                            <div class="list-group overflow-auto" id="listaZonasMapa" style="max-height: 370px;"></div>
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
            const perimetrosExistentes = @json($perimetrosExistentes);
        </script>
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
                let reabiertoPorError = modal.dataset.reabrir === '1';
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
            })();
        </script>

        {{-- Modal de detalle de una zona individual (polígono cerrado y datos) --}}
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

                document.addEventListener('click', (evento) => {
                    const boton = evento.target.closest('.btn-ver-detalle-zona');
                    if (!boton) return;

                    zonaActual = boton.dataset.zona ? JSON.parse(boton.dataset.zona) : null;
                    if (!zonaActual) return;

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

                    const bsModal = new bootstrap.Modal(modalDetalle);
                    bsModal.show();
                });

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

        {{-- Mapa general: todas las zonas, con una lista lateral para ubicarlas. --}}
        <script>
            (() => {
                const modalMapa = document.getElementById('modalMapaZonas');
                const elementoMapa = document.getElementById('mapaGeneralZonas');
                const lista = document.getElementById('listaZonasMapa');

                const CENTRO_JLO = [-6.7600, -79.8360];
                const COLORES = ['#16A34A', '#2563EB', '#D97706', '#9333EA', '#DC2626', '#0891B2', '#DB2777', '#65A30D'];

                let mapa = null;
                const limites = L.featureGroup();

                function texto(etiqueta, valor) {
                    const linea = document.createElement('div');
                    const negrita = document.createElement('strong');
                    negrita.textContent = `${etiqueta}: `;
                    linea.append(negrita, valor);
                    return linea;
                }

                function crearPopup(zona) {
                    const contenido = document.createElement('div');
                    const titulo = document.createElement('div');
                    titulo.className = 'fw-bold mb-1';
                    titulo.textContent = zona.nombre;
                    contenido.append(
                        titulo,
                        texto('Distrito', zona.distrito ?? '—'),
                        texto('Área', `${zona.area.toFixed(2)} km²`),
                        texto('Estado', zona.estado ? 'Activa' : 'Inactiva'),
                    );
                    return contenido;
                }

                function iniciarMapa() {
                    mapa = L.map(elementoMapa).setView(CENTRO_JLO, 12);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap',
                    }).addTo(mapa);
                    limites.addTo(mapa);

                    const zonasConPerimetro = perimetrosExistentes.filter((zona) => zona.puntos.length >= 3);

                    if (zonasConPerimetro.length === 0) {
                        lista.textContent = 'Aún no hay zonas con perímetro.';
                        return;
                    }

                    zonasConPerimetro.forEach((zona, indice) => {
                        const color = zona.estado ? COLORES[indice % COLORES.length] : '#6B7280';
                        const poligono = L.polygon(zona.puntos, {
                            color,
                            weight: 2,
                            fillOpacity: .25,
                            dashArray: zona.estado ? null : '6 4',
                        })
                            .bindTooltip(Object.assign(document.createElement('span'), { textContent: zona.nombre }), { sticky: true })
                            .bindPopup(crearPopup(zona))
                            .addTo(limites);

                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2';

                        const muestra = document.createElement('span');
                        muestra.className = 'rounded-circle flex-shrink-0';
                        muestra.style.cssText = `width: 12px; height: 12px; background-color: ${color};`;

                        const nombre = document.createElement('span');
                        nombre.className = 'small';
                        nombre.textContent = zona.nombre;

                        item.append(muestra, nombre);
                        item.addEventListener('click', () => {
                            mapa.fitBounds(poligono.getBounds(), { padding: [30, 30] });
                            poligono.openPopup();
                        });
                        lista.appendChild(item);
                    });
                }

                // El mapa solo mide bien cuando el modal ya es visible.
                modalMapa.addEventListener('shown.bs.modal', () => {
                    if (!mapa) {
                        iniciarMapa();
                    }
                    mapa.invalidateSize();

                    if (limites.getLayers().length > 0) {
                        mapa.fitBounds(limites.getBounds(), { padding: [30, 30] });
                    }
                });
            })();
        </script>

        @if (session('exito'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success',
                        title: @json(session('exito')),
                        timer: 2000,
                        showConfirmButton: false,
                    });
                });
            </script>
        @endif
        @if (session('error'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error',
                        title: @json(session('error')),
                    });
                });
            </script>
        @endif
    @endpush

@endsection

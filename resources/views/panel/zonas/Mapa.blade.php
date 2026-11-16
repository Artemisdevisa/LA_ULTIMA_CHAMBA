@extends('layouts.panel')

@section('title', 'Explorador de Zonas Geográficas - Mapa de Zonas - RECOLECTA')
@section('greeting', 'Explorador de Zonas Geográficas')
@section('role', 'Mapa de Zonas y cobertura del servicio · ' . $totalZonas . ' ' . ($totalZonas === 1 ? 'zona registrada' : 'zonas registradas'))

@push('estilos')
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        .mapa-zona {
            height: 72vh;
            min-height: 480px;
            z-index: 0;
        }

        /* Sin el recuadro negro que Chrome dibuja al hacer clic en un polígono */
        .mapa-zona .leaflet-interactive:focus {
            outline: none;
        }
    </style>
@endpush

@section('content')

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('panel.zonas.zonas-servicio.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver a Zonas
        </a>
    </div>

    <div class="row g-3">
        {{-- ============ COLUMNA IZQUIERDA: FILTROS Y ESTADÍSTICAS ============ --}}
        <div class="col-12 col-lg-4 col-xl-3">
            {{-- Tarjeta Filtros en Cascada --}}
            <div class="tarjeta shadow-sm p-3 mb-3">
                <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-funnel text-primary"></i> Filtros de Ubicación
                </h6>

                <div class="mb-2">
                    <label for="filtroDepartamento" class="form-label small mb-1 fw-semibold">Departamento</label>
                    <select id="filtroDepartamento" class="form-select form-select-sm">
                        <option value="">Todos los departamentos</option>
                        @foreach ($departamentos as $dep)
                            <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <label for="filtroProvincia" class="form-label small mb-1 fw-semibold">Provincia</label>
                    <select id="filtroProvincia" class="form-select form-select-sm">
                        <option value="">Todas las provincias</option>
                        @foreach ($provincias as $prov)
                            <option value="{{ $prov->id }}" data-departamento="{{ $prov->departamento_id }}">{{ $prov->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="filtroDistrito" class="form-label small mb-1 fw-semibold">Distrito</label>
                    <select id="filtroDistrito" class="form-select form-select-sm">
                        <option value="">Todos los distritos</option>
                        @foreach ($distritos as $dist)
                            <option value="{{ $dist->id }}" data-provincia="{{ $dist->provincia_id }}">{{ $dist->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" id="btnLimpiarFiltros" class="btn btn-sm btn-outline-neutro w-100">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Limpiar Filtros
                </button>
            </div>

            {{-- Tarjeta Cuadro de Estadísticas --}}
            <div class="tarjeta shadow-sm p-3">
                <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line text-success"></i> Estadísticas
                </h6>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="border rounded p-2 text-center bg-light">
                            <div class="small texto-suave">Total Zonas</div>
                            <div class="fs-4 fw-bold text-primary" id="statTotalZonas">{{ count($perimetros) }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center bg-light">
                            <div class="small texto-suave">Área Total</div>
                            <div class="fs-5 fw-bold text-dark"><span id="statAreaTotal">{{ round(collect($perimetros)->sum('area'), 2) }}</span> <small class="fs-6">km²</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center bg-light">
                            <div class="small text-success">Activas</div>
                            <div class="fs-5 fw-bold text-success" id="statActivas">{{ collect($perimetros)->where('estado', true)->count() }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center bg-light">
                            <div class="small text-muted">Inactivas</div>
                            <div class="fs-5 fw-bold text-secondary" id="statInactivas">{{ collect($perimetros)->where('estado', false)->count() }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="small fw-semibold mb-2">Zonas Encontradas:</div>
                    <div class="list-group overflow-auto" id="listaZonasMapa" style="max-height: 25vh;"></div>
                </div>
            </div>
        </div>

        {{-- ============ COLUMNA DERECHA: MAPA LEAFLET ============ --}}
        <div class="col-12 col-lg-8 col-xl-9">
            <div class="tarjeta shadow-sm p-2">
                <div id="mapaGeneralZonas" class="mapa-zona rounded border"></div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            let perimetros = @json($perimetros);
            const elementoMapa = document.getElementById('mapaGeneralZonas');
            const lista = document.getElementById('listaZonasMapa');

            const selectDep = document.getElementById('filtroDepartamento');
            const selectProv = document.getElementById('filtroProvincia');
            const selectDist = document.getElementById('filtroDistrito');
            const btnLimpiar = document.getElementById('btnLimpiarFiltros');

            const statTotal = document.getElementById('statTotalZonas');
            const statArea = document.getElementById('statAreaTotal');
            const statActivas = document.getElementById('statActivas');
            const statInactivas = document.getElementById('statInactivas');

            // Guardar opciones completas para filtrado en cascada
            const opcionesProvincias = Array.from(selectProv.options).map(o => ({
                value: o.value,
                text: o.text,
                departamento: o.dataset.departamento || ''
            }));

            const opcionesDistritos = Array.from(selectDist.options).map(o => ({
                value: o.value,
                text: o.text,
                provincia: o.dataset.provincia || ''
            }));

            const CENTRO_JLO = [-6.7600, -79.8360];
            const COLORES = ['#16A34A', '#2563EB', '#D97706', '#9333EA', '#DC2626', '#0891B2', '#DB2777', '#65A30D'];

            const mapa = L.map(elementoMapa).setView(CENTRO_JLO, 12);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(mapa);

            const limites = L.featureGroup().addTo(mapa);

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
                    texto('Área', `${Number(zona.area).toFixed(2)} km²`),
                    texto('Estado', zona.estado ? 'Activa' : 'Inactiva'),
                );
                return contenido;
            }

            function renderizarPoligonos(zonas) {
                limites.clearLayers();
                lista.replaceChildren();

                const conPerimetro = zonas.filter(z => Array.isArray(z.puntos) && z.puntos.length >= 3);

                if (conPerimetro.length === 0) {
                    const vacio = document.createElement('div');
                    vacio.className = 'p-3 text-center small texto-suave';
                    vacio.textContent = 'No hay zonas con perímetro para la ubicación seleccionada.';
                    lista.appendChild(vacio);
                    mapa.setView(CENTRO_JLO, 12);
                    return;
                }

                conPerimetro.forEach((zona, indice) => {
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

                    // Con el popup abierto el tooltip sobra: dice lo mismo y lo tapa
                    poligono.on('popupopen', () => poligono.getTooltip().setOpacity(0));
                    poligono.on('popupclose', () => poligono.getTooltip().setOpacity(0.9));

                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2 py-1 px-2';

                    const muestra = document.createElement('span');
                    muestra.className = 'rounded-circle flex-shrink-0';
                    muestra.style.cssText = `width: 10px; height: 10px; background-color: ${color};`;

                    const nombre = document.createElement('span');
                    nombre.className = 'small text-truncate';
                    nombre.textContent = zona.nombre;

                    item.append(muestra, nombre);
                    item.addEventListener('click', () => {
                        mapa.fitBounds(poligono.getBounds(), { padding: [30, 30] });
                        poligono.openPopup();
                    });
                    lista.appendChild(item);
                });

                if (limites.getLayers().length > 0) {
                    mapa.fitBounds(limites.getBounds(), { padding: [30, 30] });
                }
            }

            function actualizarEstadisticas(datos) {
                statTotal.textContent = datos.total;
                statActivas.textContent = datos.activas;
                statInactivas.textContent = datos.inactivas;
                statArea.textContent = datos.area_total.toFixed(2);
            }

            async function filtrarZonas() {
                const params = new URLSearchParams();
                if (selectDep.value) params.set('departamento_id', selectDep.value);
                if (selectProv.value) params.set('provincia_id', selectProv.value);
                if (selectDist.value) params.set('distrito_id', selectDist.value);

                try {
                    const url = @json(route('panel.zonas.mapa')) + '?' + params.toString();
                    const resp = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        }
                    });

                    if (!resp.ok) throw new Error('Error al filtrar zonas.');

                    const data = await resp.json();
                    renderizarPoligonos(data.perimetros);
                    actualizarEstadisticas(data);
                } catch (err) {
                    Swal.fire({ icon: 'error', title: 'No se pudo completar la operación', text: 'No se pudieron cargar las zonas. Inténtalo de nuevo.' });
                }
            }

            // Cascada Departamento -> Provincia
            selectDep.addEventListener('change', () => {
                llenarProvincias();

                // Resetear distritos
                actualizarDistritos();
                filtrarZonas();
            });

            function llenarProvincias() {
                const depId = selectDep.value;
                selectProv.innerHTML = '<option value="">Todas las provincias</option>';
                const provFiltradas = depId
                    ? opcionesProvincias.filter(p => !p.value || p.departamento === depId)
                    : opcionesProvincias;

                provFiltradas.forEach(p => {
                    if (p.value) {
                        const opt = new Option(p.text, p.value);
                        opt.dataset.departamento = p.departamento;
                        selectProv.add(opt);
                    }
                });
            }

            // Cascada Provincia -> Distrito
            selectProv.addEventListener('change', () => {
                actualizarDistritos();
                filtrarZonas();
            });

            selectDist.addEventListener('change', () => {
                filtrarZonas();
            });

            function actualizarDistritos() {
                const provId = selectProv.value;
                selectDist.innerHTML = '<option value="">Todos los distritos</option>';

                const distFiltrados = provId
                    ? opcionesDistritos.filter(d => !d.value || d.provincia === provId)
                    : (selectDep.value
                        ? opcionesDistritos.filter(d => {
                            const prov = opcionesProvincias.find(p => p.value === d.provincia);
                            return prov && prov.departamento === selectDep.value;
                        })
                        : opcionesDistritos);

                distFiltrados.forEach(d => {
                    if (d.value) {
                        const opt = new Option(d.text, d.value);
                        opt.dataset.provincia = d.provincia;
                        selectDist.add(opt);
                    }
                });
            }

            btnLimpiar.addEventListener('click', () => {
                selectDep.value = '';
                selectProv.innerHTML = '<option value="">Todas las provincias</option>';
                opcionesProvincias.forEach(p => {
                    if (p.value) selectProv.add(new Option(p.text, p.value));
                });
                selectDist.innerHTML = '<option value="">Todos los distritos</option>';
                opcionesDistritos.forEach(d => {
                    if (d.value) selectDist.add(new Option(d.text, d.value));
                });
                filtrarZonas();
            });

            // Los filtros muestran la ubicación con la que el servidor cargó las zonas (José Leonardo Ortiz)
            const ubicacionPorDefecto = @json($ubicacionPorDefecto);

            if (ubicacionPorDefecto) {
                selectDep.value = String(ubicacionPorDefecto.departamento_id);
                llenarProvincias();
                selectProv.value = String(ubicacionPorDefecto.provincia_id);
                actualizarDistritos();
                selectDist.value = String(ubicacionPorDefecto.distrito_id);
            }

            // Inicialización con datos cargados del servidor
            renderizarPoligonos(perimetros);
        })();
    </script>
@endpush

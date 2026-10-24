@extends('layouts.panel')

@section('title', 'Mapa de Zonas - RECOLECTA')
@section('greeting', 'Mapa de Zonas')
@section('role', 'Todas las zonas registradas en el mapa')

@push('estilos')
    @include('panel.zonas._estilos')
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        .mapa-zona {
            height: 65vh;
            min-height: 380px;
            z-index: 0;
        }
    </style>
@endpush

@section('content')

    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <span class="small texto-suave">
            {{ count($perimetros) }} {{ count($perimetros) === 1 ? 'zona' : 'zonas' }} registradas.
            Selecciona una de la lista para ubicarla; las inactivas se ven en gris.
        </span>
        <div class="d-flex gap-2">
            <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver a Programación
            </a>
            <a href="{{ route('panel.zonas.zonas-servicio.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-geo-alt me-1"></i> Gestionar Zonas
            </a>
        </div>
    </div>

    <div class="tarjeta shadow-sm p-3">
        <div class="row g-3">
            <div class="col-12 col-lg-9">
                <div id="mapaGeneralZonas" class="mapa-zona rounded border"></div>
            </div>

            <div class="col-12 col-lg-3">
                <div class="list-group overflow-auto" id="listaZonasMapa" style="max-height: 65vh;"></div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            const perimetros = @json($perimetros);
            const elementoMapa = document.getElementById('mapaGeneralZonas');
            const lista = document.getElementById('listaZonasMapa');

            const CENTRO_CHICLAYO = [-6.7714, -79.8409];
            const COLORES = ['#16A34A', '#2563EB', '#D97706', '#9333EA', '#DC2626', '#0891B2', '#DB2777', '#65A30D'];

            const mapa = L.map(elementoMapa).setView(CENTRO_CHICLAYO, 12);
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
                    texto('Área', `${zona.area.toFixed(2)} km²`),
                    texto('Estado', zona.estado ? 'Activa' : 'Inactiva'),
                );
                return contenido;
            }

            const conPerimetro = perimetros.filter((zona) => zona.puntos.length >= 3);

            if (conPerimetro.length === 0) {
                lista.textContent = 'Aún no hay zonas con perímetro.';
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

            if (limites.getLayers().length > 0) {
                mapa.fitBounds(limites.getBounds(), { padding: [30, 30] });
            }
        })();
    </script>
@endpush

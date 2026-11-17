@extends('layouts.panel')

@section('title', 'Recorridos realizados - RECOLECTA')
@section('greeting', 'Gestión de Recorridos')
@section('role', 'Historial de recorridos ejecutados y su trayecto GPS')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

{{-- Tabla con DataTables (buscador, orden y paginación en el navegador) --}}
@include('panel._datatables')

@section('content')

    @include('panel.personal._alertas')
    @include('panel.recorridos._pestanas')

    {{-- ============ FILTROS ============ --}}
    <form method="GET" action="{{ route('panel.recorridos.historial') }}" id="filtrosHistorial" class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-lg-2">
                <label for="desde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" name="desde" id="desde" class="form-control" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="hasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-12 col-md-4 col-lg-2">
                <label for="conductor_id" class="form-label small fw-semibold mb-1">Conductor</label>
                <select name="conductor_id" id="conductor_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}" @selected((int) ($filtros['conductor_id'] ?? 0) === $conductor->id)>
                            {{ $conductor->nombre_completo }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label for="zona_id" class="form-label small fw-semibold mb-1">Zona</label>
                <select name="zona_id" id="zona_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected((int) ($filtros['zona_id'] ?? 0) === $zona->id)>{{ $zona->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label for="estado" class="form-label small fw-semibold mb-1">Estado</label>
                <select name="estado" id="estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="completado" @selected(($filtros['estado'] ?? '') === 'completado')>Completado</option>
                    <option value="en_curso" @selected(($filtros['estado'] ?? '') === 'en_curso')>En curso</option>
                    <option value="cancelado" @selected(($filtros['estado'] ?? '') === 'cancelado')>Cancelado</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-verde flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('panel.recorridos.historial') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </div>
    </form>

    {{-- ============ RESUMEN DEL RANGO (x-tarjeta-metrica) ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-tarjeta-metrica titulo="En el rango" :valor="$conteos->sum()" icono="bi-signpost-2" clave="total">
                Recorridos realizados
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-md-3">
            <x-tarjeta-metrica titulo="Completados" :valor="$conteos['completado'] ?? 0" icono="bi-check2-circle" color="verde" clave="completado" />
        </div>
        <div class="col-6 col-md-3">
            <x-tarjeta-metrica titulo="En curso" :valor="$conteos['en_curso'] ?? 0" icono="bi-broadcast" color="azul" clave="en_curso" />
        </div>
        <div class="col-6 col-md-3">
            <x-tarjeta-metrica titulo="Cancelados" :valor="$conteos['cancelado'] ?? 0" icono="bi-x-circle" color="rojo" clave="cancelado" />
        </div>
    </div>

    {{-- ============ TABLA DE RECORRIDOS REALIZADOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Recorridos realizados</h5>
                <p class="texto-suave small mb-0">
                    Del <span id="rangoDesde">{{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }}</span>
                    al <span id="rangoHasta">{{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</span>.
                    Abre un recorrido para ver su trayecto en el mapa y la observación del conductor.
                </p>
            </div>
            <span class="etiqueta etiqueta-verde fs-6 px-3 py-2"><span id="totalRegistros">{{ $recorridos->count() }}</span> registros</span>
        </div>

        <div class="table-responsive">
            <table id="tablaHistorialRecorridos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Horario real</th>
                        <th scope="col">Puntos GPS</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const texto = DataTable.render.text();
            const esc = (valor) => texto.display(valor ?? '');
            const RUTA = @json(route('panel.recorridos.historial'));
            const formulario = document.getElementById('filtrosHistorial');
            const clasesEstado = { en_curso: 'etiqueta-azul', completado: 'etiqueta-verde', cancelado: 'etiqueta-roja' };

            const tabla = new DataTable('#tablaHistorialRecorridos', {
                data: [],
                order: [[1, 'desc']],
                pageLength: 20,
                lengthMenu: [20, 50, 100],
                language: { ...T.idioma, emptyTable: 'No hay recorridos realizados con estos filtros.' },
                columns: [
                    { data: 'codigo', render: (valor, tipo) => tipo === 'display' ? `<span class="fw-bold font-monospace text-primary">${esc(valor)}</span>` : valor },
                    { data: 'fecha', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<div class="fw-semibold">${esc(valor.mostrar)}</div><div class="small texto-suave">${esc(fila.turno)}</div>`
                        : (tipo === 'filter' ? `${valor.mostrar} ${fila.turno}` : valor.ordenar) },
                    { data: 'zona', render: (valor, tipo) => tipo === 'display' ? `<span class="etiqueta etiqueta-azul">${esc(valor)}</span>` : valor },
                    { data: 'placa', render: (valor, tipo) => tipo === 'display' ? `<span class="fw-bold text-dark">${esc(valor)}</span>` : valor },
                    { data: 'conductor', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<div class="fw-semibold">${esc(valor)}</div><div class="small texto-suave">${esc(fila.ayudantes_texto)}</div>`
                        : valor },
                    { data: 'horario', render: (valor, tipo) => tipo === 'display' ? `<span class="small fw-semibold text-nowrap">${esc(valor)}</span>` : valor },
                    { data: 'puntos_gps', render: (valor, tipo) => tipo === 'display'
                        ? (valor > 0 ? `<span class="small fw-semibold"><i class="bi bi-geo-alt text-success me-1"></i>${valor}</span>` : '<span class="small texto-suave">Sin GPS</span>')
                        : valor },
                    { data: 'estado', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<span class="etiqueta ${clasesEstado[valor] ?? 'etiqueta-gris'}">${esc(fila.estado_texto)}</span>` : fila.estado_texto },
                    { data: null, orderable: false, searchable: false, className: 'text-end', render: (_valor, tipo, fila) => tipo === 'display'
                        ? `<a href="${esc(fila.ver_url)}" class="btn btn-sm btn-outline-verde text-nowrap" title="Ver detalle y trayecto"><i class="bi bi-map me-1"></i> Ver</a>` : '' },
                ],
            });

            async function cargar() {
                const filtros = new URLSearchParams(new FormData(formulario));
                // Los filtros vacíos no se mandan: así el servidor usa el rango por defecto
                [...filtros.keys()].forEach((clave) => { if (filtros.get(clave) === '') filtros.delete(clave); });
                try {
                    const datos = await T.pedirJson(`${RUTA}?${filtros}`);
                    tabla.clear().rows.add(datos.data).draw();
                    for (const [clave, valor] of Object.entries(datos.conteos)) {
                        document.querySelectorAll(`[data-tarjeta="${clave}"]`).forEach((e) => { e.textContent = valor; });
                    }
                    document.getElementById('totalRegistros').textContent = datos.data.length;
                    document.getElementById('rangoDesde').textContent = datos.desde;
                    document.getElementById('rangoHasta').textContent = datos.hasta;
                    history.replaceState(null, '', filtros.size ? `${RUTA}?${filtros}` : RUTA);
                } catch (error) {
                    T.avisarError(error);
                }
            }

            formulario.addEventListener('submit', (evento) => {
                evento.preventDefault();
                cargar();
            });

            cargar();
        })();
    </script>
@endpush

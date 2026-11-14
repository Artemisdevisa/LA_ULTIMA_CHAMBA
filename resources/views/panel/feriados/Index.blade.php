@extends('layouts.panel')

@section('title', 'Feriados - RECOLECTA')
@section('greeting', 'Feriados')
@section('role', 'Días feriados que afectan la programación de rutas')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')

    {{-- ============ TARJETAS DE RESUMEN (x-tarjeta-metrica; el JS las repinta por data-tarjeta) ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Total Feriados" :valor="$resumen['total']" icono="bi-flag" clave="total">
                De todos los años
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Feriados Activos" :valor="$resumen['activos']" icono="bi-check2-circle" color="verde" clave="activos">
                Los que cuentan al programar
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Próximos Feriados" :valor="$resumen['proximos']" icono="bi-hourglass-split" color="ambar" clave="proximos">
                <span data-tarjeta="siguiente">
                    @if ($resumen['siguiente'])
                        Siguiente: {{ $resumen['siguiente']->fecha->format('d/m/Y') }} · {{ $resumen['siguiente']->descripcion }}
                    @else
                        No hay feriados activos por venir
                    @endif
                </span>
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Año Actual" :valor="$resumen['anio_actual']" icono="bi-calendar3" color="azul" clave="anio">
                <span data-tarjeta="del-anio">{{ $resumen['del_anio'] }} {{ $resumen['del_anio'] === 1 ? 'feriado cargado' : 'feriados cargados' }}</span>
            </x-tarjeta-metrica>
        </div>
    </div>

    {{-- ============ FILTROS Y ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="alert alert-warning py-2 d-none" role="alert" id="alertaFiltros">
            <div class="fw-semibold">Se ignoró un filtro:</div>
            <ul class="mb-0 small" id="listaErroresFiltro"></ul>
        </div>

        <form method="GET" action="{{ route('panel.feriados.index') }}" id="formularioFiltros" class="row g-2 align-items-end">
            <div class="col-6 col-lg-2">
                <label for="filtro_anio" class="form-label small mb-1">Año</label>
                <select class="form-select" id="filtro_anio" name="anio">
                    <option value="0" @selected($anio === 0)>Todos los años</option>
                    @foreach ($anios as $opcion)
                        <option value="{{ $opcion }}" @selected($anio === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_desde" class="form-label small mb-1">Fecha inicio</label>
                <input type="date" class="form-control" id="filtro_desde" name="desde" value="{{ $desde }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_hasta" class="form-label small mb-1">Fecha fin</label>
                <input type="date" class="form-control" id="filtro_hasta" name="hasta" value="{{ $hasta }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="filtro_estado" name="estado">
                    <option value="">Todos</option>
                    <option value="activo" @selected($estado === 'activo')>Activo</option>
                    <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
                </select>
            </div>

            <div class="col-12 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-outline-oscuro flex-grow-1"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                <button type="button" class="btn btn-outline-neutro" id="botonQuitarFiltros" title="Quitar filtros"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="col-12 d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-outline-neutro" id="botonCargarFeriados">
                    <i class="bi bi-cloud-arrow-down me-1"></i> Cargar Feriados
                </button>
                <button type="button" class="btn btn-verde" id="btnNuevoFeriado">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Feriado
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('panel.feriados.cargar') }}" id="formularioCargarFeriados" class="d-none">
            @csrf
            <input type="hidden" name="anio" id="anioParaCargar">
        </form>
    </div>

    {{-- ============ TABLA DE FERIADOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaFeriados" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Día</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.feriados._Modal')

@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const formularioFiltros = document.getElementById('formularioFiltros');
            const filtroAnio = document.getElementById('filtro_anio');
            const anioActual = {{ now()->year }};

            const alertaFiltros = document.getElementById('alertaFiltros');
            const listaErroresFiltro = document.getElementById('listaErroresFiltro');

            /** Repinta las tarjetas con las cifras que manda el servidor (no dependen de los filtros). */
            function pintarTarjetas(resumen) {
                const poner = (nombre, valor) => { document.querySelector(`[data-tarjeta="${nombre}"]`).textContent = valor; };
                poner('total', resumen.total);
                poner('activos', resumen.activos);
                poner('proximos', resumen.proximos);
                poner('siguiente', resumen.siguiente ? `Siguiente: ${resumen.siguiente}` : 'No hay feriados activos por venir');
                poner('anio', resumen.anio_actual);
                poner('del-anio', `${resumen.del_anio} ${resumen.del_anio === 1 ? 'feriado cargado' : 'feriados cargados'}`);
            }

            const ui = T.iniciar({
                filtroEstado: false, // el estado ya se filtra en la barra de filtros (servidor)
                tabla: '#tablaFeriados', formulario: '#formularioFeriado', modal: '#modalFeriado',
                botonNuevo: '#btnNuevoFeriado', campoId: 'feriado_id', modulo: 'feriados',
                ruta: @json(route('panel.feriados.index')),
                parametros: () => `?${new URLSearchParams(new FormData(formularioFiltros))}`,
                tituloNuevo: 'Nuevo Feriado', tituloEditar: 'Editar Feriado', tituloEliminar: '¿Eliminar feriado?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'fecha_texto', render: (valor, tipo) => tipo === 'display' ? `<span class="fw-bold">${valor.mostrar}</span>` : (tipo === 'filter' ? valor.mostrar : valor.ordenar) },
                    { data: 'dia', className: 'text-capitalize', render: DataTable.render.text() },
                    { data: 'descripcion', render: DataTable.render.text() },
                    { data: 'estado', render: T.estado },
                    { data: 'creacion', render: T.fecha, className: 'small text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'feriados'), orderable: false, searchable: false },
                ],
                alCargar: (datos) => {
                    pintarTarjetas(datos.resumen);
                    // Con un rango de fechas el filtro por año no aplica: el rango manda
                    if (datos.anio === 0) filtroAnio.value = '0';

                    listaErroresFiltro.replaceChildren(...(datos.erroresDeFiltro ?? []).map((mensaje) => Object.assign(document.createElement('li'), { textContent: mensaje })));
                    alertaFiltros.classList.toggle('d-none', (datos.erroresDeFiltro ?? []).length === 0);
                },
            });

            formularioFiltros.addEventListener('submit', (evento) => {
                evento.preventDefault();
                ui.tabla.ajax.reload();
            });
            filtroAnio.addEventListener('change', () => ui.tabla.ajax.reload());

            document.getElementById('botonQuitarFiltros').addEventListener('click', () => {
                filtroAnio.value = String(anioActual);
                formularioFiltros.elements.desde.value = '';
                formularioFiltros.elements.hasta.value = '';
                formularioFiltros.elements.estado.value = '';
                ui.tabla.ajax.reload();
            });

            // Se puede cargar cualquier año: desde el pasado hasta 10 años adelante. Por defecto, el año que se está viendo
            // (o el actual, si ese ya pasó).
            document.getElementById('botonCargarFeriados').addEventListener('click', () => {
                const anioEnPantalla = Number(filtroAnio.value);
                const opciones = {};
                for (let anio = anioActual - 1; anio <= anioActual + 10; anio++) {
                    opciones[anio] = String(anio);
                }

                Swal.fire({
                    title: 'Cargar feriados',
                    text: 'Elige el año. Se agregarán los feriados nacionales; los que ya existan no se modifican.',
                    icon: 'question',
                    input: 'select',
                    inputOptions: opciones,
                    inputValue: String(anioEnPantalla >= anioActual - 1 && anioEnPantalla <= anioActual + 10 ? anioEnPantalla : anioActual),
                    showCancelButton: true,
                    confirmButtonText: 'Cargar',
                    cancelButtonText: 'Cancelar',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        document.getElementById('anioParaCargar').value = resultado.value;
                        document.getElementById('formularioCargarFeriados').submit();
                    }
                });
            });
        })();
    </script>
@endpush

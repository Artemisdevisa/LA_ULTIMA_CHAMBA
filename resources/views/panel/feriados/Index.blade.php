@extends('layouts.panel')

@section('title', 'Feriados - RECOLECTA')
@section('greeting', 'Feriados')
@section('role', 'Días feriados que afectan la programación de rutas')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        /* Tarjetas de resumen: fondo blanco como el resto del panel, con un acento de la paleta (verde, azul marino, ámbar, gris) */
        .tarjeta-resumen {
            border-left: 4px solid var(--acento);
            height: 100%;
        }
        .tarjeta-resumen .icono {
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            background-color: var(--acento-suave);
            color: var(--acento);
            flex-shrink: 0;
        }
        .tarjeta-resumen .cifra {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.1;
            color: var(--color-dark);
        }
        .acento-marino { --acento: var(--color-dark); --acento-suave: #E2E8F0; }
        .acento-verde { --acento: var(--color-primary); --acento-suave: var(--color-primary-soft); }
        .acento-ambar { --acento: #B45309; --acento-suave: #FEF3C7; }
        .acento-gris { --acento: var(--color-muted); --acento-suave: #F1F5F9; }
    </style>
@endpush

@include('panel.vehiculos._DataTables')

@section('content')

    {{-- ============ TARJETAS DE RESUMEN ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-marino shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="total">{{ $resumen['total'] }}</div>
                    <div class="fw-semibold">Total Feriados</div>
                    <div class="small texto-suave">de todos los años</div>
                </div>
                <span class="icono"><i class="bi bi-flag"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-verde shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="activos">{{ $resumen['activos'] }}</div>
                    <div class="fw-semibold">Feriados Activos</div>
                    <div class="small texto-suave">los que cuentan al programar</div>
                </div>
                <span class="icono"><i class="bi bi-check-circle"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-ambar shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="proximos">{{ $resumen['proximos'] }}</div>
                    <div class="fw-semibold">Próximos Feriados</div>
                    <div class="small texto-suave">en los próximos 90 días</div>
                    <div class="small" data-tarjeta="siguiente">
                        @if ($resumen['siguiente'])
                            Siguiente: {{ $resumen['siguiente']->fecha->format('d/m/Y') }} · {{ $resumen['siguiente']->descripcion }}
                        @else
                            No hay feriados activos por venir
                        @endif
                    </div>
                </div>
                <span class="icono"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-gris shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="anio">{{ $resumen['anio_actual'] }}</div>
                    <div class="fw-semibold">Año Actual</div>
                    <div class="small texto-suave">{{ $resumen['del_anio'] }} {{ $resumen['del_anio'] === 1 ? 'feriado cargado' : 'feriados cargados' }}</div>
                </div>
                <span class="icono"><i class="bi bi-calendar3"></i></span>
            </div>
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
            <table id="tablaFeriados" class="table table-hover tabla-vehiculos align-middle w-100">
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
            const T = TablasVehiculos;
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
                document.querySelector('[data-tarjeta="anio"]').nextElementSibling.nextElementSibling.textContent =
                    `${resumen.del_anio} ${resumen.del_anio === 1 ? 'feriado cargado' : 'feriados cargados'}`;
            }

            const ui = T.iniciar({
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
                alAbrir: (fila, formulario) => {
                    formulario.elements.activo.checked = fila ? Boolean(fila.activo) : true;
                },
                alRestaurar: (formulario) => {
                    formulario.elements.activo.checked = {{ old('_modal') === 'modalFeriado' && ! old('activo') ? 'false' : 'true' }};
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

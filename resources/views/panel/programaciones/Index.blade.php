@extends('layouts.panel')

@section('title', 'Programación - RECOLECTA')
@section('greeting', 'Programación')
@section('role', 'Gestión de rutas y asignación operativa')

{{-- Recursos y textos comunes de DataTables (window.TablasPanel) --}}
@include('panel._datatables')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        .badge-dia {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-dark);
            border-radius: 0.25rem;
        }
        .fila-ayudante .btn-eliminar-ayudante {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
    </style>
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        @if ($erroresDeFiltro->any())
            <div class="alert alert-warning py-2" role="alert">
                <div class="fw-semibold">Se ignoró un filtro:</div>
                <ul class="mb-0 small">
                    @foreach ($erroresDeFiltro->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('panel.programaciones.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-lg-3">
                <label for="filtro_q" class="form-label small mb-1">Búsqueda</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                    <input type="text" id="filtro_q" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                           placeholder="Conductor, placa o turno">
                </div>
            </div>
            <div class="col-6 col-lg">
                <label for="filtro_desde" class="form-label small mb-1">Fecha inicio</label>
                <input type="date" class="form-control" id="filtro_desde" name="desde" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-lg">
                <label for="filtro_hasta" class="form-label small mb-1">Fecha fin</label>
                <input type="date" class="form-control" id="filtro_hasta" name="hasta" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-6 col-lg">
                <label for="filtro_zona" class="form-label small mb-1">Zona</label>
                <select class="form-select" id="filtro_zona" name="zona_id">
                    <option value="">Todas</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected((string) $zona->id === $filtros['zona_id'])>{{ $zona->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg">
                <label for="filtro_turno" class="form-label small mb-1">Turno</label>
                <select class="form-select" id="filtro_turno" name="turno_id">
                    <option value="">Todos</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected((string) $turno->id === $filtros['turno_id'])>{{ $turno->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg">
                <label for="filtro_estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="filtro_estado" name="estado">
                    <option value="">Todos</option>
                    {{-- Estado del día (recorrido) --}}
                    <option value="pendiente" @selected($filtros['estado'] === 'pendiente')>Pendiente</option>
                    <option value="en_curso" @selected($filtros['estado'] === 'en_curso')>En curso</option>
                    <option value="completado" @selected($filtros['estado'] === 'completado')>Completado</option>
                    <option value="cancelado" @selected($filtros['estado'] === 'cancelado')>Cancelado</option>
                    <option value="reprogramado" @selected($filtros['estado'] === 'reprogramado')>Reprogramado</option>
                </select>
            </div>
            <div class="col-12 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-oscuro flex-grow-1" title="Filtrar"><i class="bi bi-funnel"></i></button>
                @if ($hayFiltros)
                    <a href="{{ route('panel.programaciones.index') }}" class="btn btn-outline-neutro" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            {{-- Consultar y sacar la información: plantillas, Excel e impresión --}}
            <div class="d-flex flex-wrap gap-2">
                {{-- Plantillas de personal para crear programaciones más rápido --}}
                <a href="{{ route('panel.grupos-personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-people me-1"></i> Grupos de Personal
                </a>
                <a href="{{ route('panel.zonas.mapa') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-map me-1"></i> Ver Mapa de Zonas
                </a>

                {{-- Exportan lo que cumple los filtros actuales, no solo la página visible --}}
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-neutro dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-download me-1"></i> Exportar
                    </button>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="{{ route('panel.programaciones.exportar', request()->query()) }}" class="dropdown-item">
                                <i class="bi bi-file-earmark-excel me-2"></i> Excel
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('panel.programaciones.imprimir', request()->query()) }}" target="_blank" class="dropdown-item">
                                <i class="bi bi-printer me-2"></i> Imprimir / PDF
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Crear y modificar programaciones; la acción principal va al final --}}
            <div class="d-flex flex-wrap gap-2">
                {{-- Botón Programación Masiva --}}
                <button type="button" class="btn btn-outline-verde" id="btn-programacion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalProgramacionMasiva">
                    <i class="bi bi-calendar-plus me-1"></i> Programación Masiva
                </button>

                {{-- Botón Nueva Programación --}}
                <button type="button" class="btn btn-verde" data-crear="modalProgramacion" id="btn-abrir-crear">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Programación
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE PROGRAMACIONES: UNA FILA POR CADA DÍA (LÍNEA DEL DETALLE) ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        {{-- Eliminar varios días a la vez: se marcan con la casilla de cada fila --}}
        <form method="POST" action="{{ route('panel.programaciones.eliminar-dias') }}" id="formEliminarDias" class="d-flex flex-wrap align-items-center gap-2 mb-3">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-rojo" id="btnEliminarDias" disabled>
                <i class="bi bi-calendar-x me-1"></i> Eliminar días marcados (<span id="contadorDias">0</span>)
            </button>
            <button type="button" class="btn btn-outline-neutro d-none" id="btnDesmarcarDias">Desmarcar</button>
        </form>

        <div class="table-responsive">
            <table id="tablaProgramaciones" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col" class="text-center" style="width: 2.5rem;">
                            <input type="checkbox" class="form-check-input" id="marcarTodosDias" title="Marcar todos los días de esta página que se pueden eliminar" aria-label="Marcar todos">
                        </th>
                        <th scope="col">Programación</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Estado del día</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Cada fila viene lista desde el controlador (ProgramacionController::filaDeLaTabla) --}}
                    @foreach ($filas as $fila)
                        <tr @class(['table-primary' => $fila->es_hoy]) @style(['border-top: 2px solid #94a3b8' => $fila->separar])>
                            {{-- Casilla para eliminar varios días: solo en los que se pueden eliminar --}}
                            <td class="text-center">
                                @if ($fila->dia_editable)
                                    <input type="checkbox" class="form-check-input check-dia" value="{{ $fila->recorrido_id }}"
                                           data-fecha="{{ $fila->fecha }}" data-programacion="{{ $fila->programacion_id }}"
                                           aria-label="Marcar el día {{ $fila->fecha }}">
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-bold">#{{ $fila->programacion_id }} <span class="texto-suave fw-normal">· día {{ $fila->posicion }} de {{ $fila->total_dias }}</span></div>
                            </td>
                            <td class="text-nowrap" data-order="{{ $fila->fecha_orden }}">
                                <div class="fw-semibold">{{ $fila->fecha }}</div>
                                <div class="small texto-suave">{{ $fila->dia_semana }}</div>
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-semibold">{{ $fila->turno }}</span>
                                <div class="small texto-suave">{{ $fila->horario }}</div>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border fw-bold"><i class="bi bi-truck me-1"></i>{{ $fila->placa }}</span>
                            </td>
                            <td class="small fw-semibold">{{ $fila->conductor }}</td>
                            <td class="small">
                                @forelse ($fila->ayudantes as $ayudante)
                                    <div class="text-nowrap"><i class="bi bi-person me-1 texto-suave"></i>{{ $ayudante['nombre'] }}</div>
                                @empty
                                    <span class="texto-suave fst-italic">Sin ayudantes</span>
                                @endforelse
                            </td>
                            <td><span class="etiqueta etiqueta-azul text-nowrap">{{ $fila->zona }}</span></td>
                            {{-- El único estado: el del recorrido de este día. "Reprogramado" solo marca que tuvo cambios --}}
                            <td class="text-nowrap">
                                <span class="etiqueta {{ $fila->color_estado_dia }}">{{ $fila->estado_dia }}</span>
                                @if ($fila->reprogramado)
                                    <span class="etiqueta etiqueta-ambar" style="font-size: 0.7rem;" title="Este día tuvo un cambio de turno, vehículo o personal">Reprogramado</span>
                                @endif
                                <div class="small texto-suave">{{ $fila->horas_reales }}</div>
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    {{-- Ver detalle --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-ver-prog" title="Ver detalle del día {{ $fila->fecha }}"
                                            data-id="{{ $fila->programacion_id }}" data-url="{{ $fila->url_ver }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    {{-- Historial de cambios de este día --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-historial" title="Ver historial de cambios del día {{ $fila->fecha }}"
                                            data-url="{{ $fila->url_historial }}" data-titulo="Programación #{{ $fila->programacion_id }} · día {{ $fila->fecha }}">
                                        <i class="bi bi-clock-history"></i>
                                    </button>

                                    {{-- ===== Acciones de ESTE DÍA (los demás días no cambian) ===== --}}
                                    @if ($fila->dia_editable)
                                        {{-- Cambio individual: modifica solo este día --}}
                                        <button type="button" class="btn btn-sm btn-outline-oscuro btn-modificar-prog" title="Modificar solo el día {{ $fila->fecha }}"
                                                data-id="{{ $fila->programacion_id }}"
                                                data-url="{{ $fila->url_modificar_dia }}"
                                                data-recorrido-id="{{ $fila->recorrido_id }}"
                                                data-fecha="{{ $fila->fecha }} - {{ $fila->dia_semana }}"
                                                data-turno-id="{{ $fila->turno_id }}"
                                                data-turno-nombre="{{ $fila->turno }} ({{ $fila->horario }})"
                                                data-vehiculo-id="{{ $fila->vehiculo_id }}"
                                                data-vehiculo-placa="{{ $fila->vehiculo }}"
                                                data-conductor-id="{{ $fila->conductor_id }}"
                                                data-conductor-nombre="{{ $fila->conductor }}"
                                                data-ayudantes="{{ json_encode($fila->ayudantes) }}"
                                                data-zona="{{ $fila->zona }}"
                                                data-estado="{{ $fila->estado_dia }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif

                                    {{-- Finalizar solo este día (queda Completado): se ve en todos, se usa desde ese día --}}
                                    @if ($fila->dia_finalizable)
                                        <form method="POST" action="{{ $fila->url_finalizar_dia }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-verde" title="Finalizar solo el día {{ $fila->fecha }}"
                                                    data-finalizar-dia data-fecha="{{ $fila->fecha }} ({{ $fila->dia_semana }})"
                                                    data-programacion="{{ $fila->programacion_id }}">
                                                <i class="bi bi-flag"></i>
                                            </button>
                                        </form>
                                    @elseif ($fila->dia_con_finalizar)
                                        <span class="d-inline-block" tabindex="0" title="Se podrá finalizar desde el {{ $fila->fecha }}">
                                            <button type="button" class="btn btn-sm btn-outline-verde" disabled style="pointer-events: none;">
                                                <i class="bi bi-flag"></i>
                                            </button>
                                        </span>
                                    @endif

                                    @if ($fila->dia_editable)
                                        {{-- Eliminar solo este día --}}
                                        <form method="POST" action="{{ $fila->url_eliminar_dia }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-rojo" title="Eliminar solo el día {{ $fila->fecha }}"
                                                    data-eliminar-dia data-fecha="{{ $fila->fecha }} ({{ $fila->dia_semana }})"
                                                    data-programacion="{{ $fila->programacion_id }}" data-unico-dia="{{ $fila->total_dias === 1 ? 'si' : 'no' }}">
                                                <i class="bi bi-calendar-x"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if (! $fila->dia_editable && ! $fila->dia_con_finalizar)
                                        <span class="btn btn-sm btn-light border disabled" title="{{ $fila->motivo_bloqueo }}"><i class="bi bi-lock"></i></span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.programaciones._Modal')
    @include('panel.programaciones._ModalMasiva')
    @include('panel.programaciones._ModalCesta')
    @include('panel.programaciones._ModalHistorial')
    @include('panel.programaciones._ModalVer')

@endsection

@push('scripts')
<script>
    (() => {
        // Búsqueda rápida, orden y paginación en el navegador (como el historial de cambios).
        // Sin orden inicial: se respeta el del servidor (programaciones recientes primero, días por fecha).
        const tabla = new DataTable('#tablaProgramaciones', {
            order: [],
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100],
            language: { ...TablasPanel.idioma, emptyTable: 'No hay programaciones registradas.', zeroRecords: 'Ninguna programación coincide con la búsqueda.' },
            // La casilla y las acciones no se ordenan ni se buscan
            columnDefs: [{ targets: [0, -1], orderable: false, searchable: false }],
        });

        // ============ ELIMINAR VARIOS DÍAS MARCADOS ============
        const formEliminarDias = document.getElementById('formEliminarDias');
        const btnEliminarDias = document.getElementById('btnEliminarDias');
        const btnDesmarcarDias = document.getElementById('btnDesmarcarDias');
        const marcarTodos = document.getElementById('marcarTodosDias');

        /** Casillas de las filas: todas (también las de otras páginas) o solo las de la página que se ve. */
        const casillas = (soloPaginaActual = false) => (soloPaginaActual ? tabla.rows({ page: 'current', search: 'applied' }) : tabla.rows())
            .nodes().toArray()
            .flatMap((fila) => [...fila.querySelectorAll('.check-dia')]);

        function actualizarSeleccion() {
            const marcadas = casillas().filter((casilla) => casilla.checked).length;
            const enPagina = casillas(true);

            document.getElementById('contadorDias').textContent = marcadas;
            btnEliminarDias.disabled = marcadas === 0;
            btnDesmarcarDias.classList.toggle('d-none', marcadas === 0);
            marcarTodos.checked = enPagina.length > 0 && enPagina.every((casilla) => casilla.checked);
            marcarTodos.indeterminate = !marcarTodos.checked && enPagina.some((casilla) => casilla.checked);
            marcarTodos.disabled = enPagina.length === 0;
        }

        document.getElementById('tablaProgramaciones').addEventListener('change', (evento) => {
            if (evento.target.classList.contains('check-dia')) actualizarSeleccion();
        });

        marcarTodos.addEventListener('change', () => {
            casillas(true).forEach((casilla) => { casilla.checked = marcarTodos.checked; });
            actualizarSeleccion();
        });

        btnDesmarcarDias.addEventListener('click', () => {
            casillas().forEach((casilla) => { casilla.checked = false; });
            actualizarSeleccion();
        });

        // Al cambiar de página, buscar u ordenar, la casilla de arriba refleja la página que se ve
        tabla.on('draw', actualizarSeleccion);
        actualizarSeleccion();

        formEliminarDias.addEventListener('submit', (evento) => {
            evento.preventDefault();
            const marcadas = casillas().filter((casilla) => casilla.checked);
            if (marcadas.length === 0) return;

            const lista = marcadas.slice(0, 10)
                .map((casilla) => `<li>${esc(casilla.dataset.fecha)} · programación #${esc(casilla.dataset.programacion)}</li>`)
                .join('');
            const resto = marcadas.length > 10 ? `<li>y ${marcadas.length - 10} más…</li>` : '';

            Swal.fire({
                icon: 'warning',
                title: `¿Eliminar ${marcadas.length} día(s)?`,
                html: `Se eliminan solo estos días; los demás no cambian.
                    <ul class="text-start small mt-2 mb-0">${lista}${resto}</ul>
                    <div class="small texto-suave mt-2">Si una programación se queda sin días, también se elimina.</div>`,
                showCancelButton: true,
                cancelButtonText: 'Cancelar',
                focusCancel: true,
                confirmButtonText: `Sí, eliminar ${marcadas.length} día(s)`,
                confirmButtonColor: '#DC2626',
            }).then((resultado) => {
                if (!resultado.isConfirmed) return;

                // Las casillas de otras páginas no están en el formulario: se envían como campos ocultos
                marcadas.forEach((casilla) => {
                    const campo = document.createElement('input');
                    campo.type = 'hidden';
                    campo.name = 'recorrido_ids[]';
                    campo.value = casilla.value;
                    formEliminarDias.appendChild(campo);
                });
                formEliminarDias.submit();
            });
        });

        /** Escapa un texto para mostrarlo dentro del HTML de la confirmación. */
        const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

        /** Pide confirmación y, si se acepta, envía el formulario del botón. */
        function confirmarYEnviar(boton, opciones) {
            Swal.fire({ showCancelButton: true, cancelButtonText: 'Cancelar', focusCancel: true, ...opciones })
                .then((resultado) => {
                    if (resultado.isConfirmed) {
                        boton.closest('form').submit();
                    }
                });
        }

        document.addEventListener('click', (evento) => {
            // Eliminar SOLO este día
            const botonDia = evento.target.closest('[data-eliminar-dia]');
            if (botonDia) {
                evento.preventDefault();
                confirmarYEnviar(botonDia, {
                    icon: 'warning',
                    title: `¿Eliminar el día ${esc(botonDia.dataset.fecha)}?`,
                    html: botonDia.dataset.unicoDia === 'si'
                        ? `Es el <strong>único día</strong> de la programación #${esc(botonDia.dataset.programacion)}: al eliminarlo se elimina también la programación.`
                        : `Solo se elimina <strong>este día</strong> de la programación #${esc(botonDia.dataset.programacion)}. Los demás días no cambian.`,
                    confirmButtonText: 'Sí, eliminar este día',
                    confirmButtonColor: '#DC2626',
                });

                return;
            }

            // Finalizar SOLO este día
            const botonFinalizar = evento.target.closest('[data-finalizar-dia]');
            if (botonFinalizar) {
                evento.preventDefault();
                confirmarYEnviar(botonFinalizar, {
                    icon: 'question',
                    title: `¿Finalizar el día ${esc(botonFinalizar.dataset.fecha)}?`,
                    html: `Solo <strong>este día</strong> de la programación #${esc(botonFinalizar.dataset.programacion)} queda como
                        <strong>Completado</strong>. Los demás días no cambian.`,
                    confirmButtonText: 'Sí, finalizar este día',
                    confirmButtonColor: '#16A34A',
                });

                return;
            }
        });
    })();
</script>
@endpush

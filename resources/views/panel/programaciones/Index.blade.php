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
            <div class="col-6 col-lg-2">
                <label for="filtro_desde" class="form-label small mb-1">Fecha inicio</label>
                <input type="date" class="form-control" id="filtro_desde" name="desde" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="filtro_hasta" class="form-label small mb-1">Fecha fin</label>
                <input type="date" class="form-control" id="filtro_hasta" name="hasta" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="filtro_zona" class="form-label small mb-1">Zona</label>
                <select class="form-select" id="filtro_zona" name="zona_id">
                    <option value="">Todas</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected((string) $zona->id === $filtros['zona_id'])>{{ $zona->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label for="filtro_turno" class="form-label small mb-1">Turno</label>
                <select class="form-select" id="filtro_turno" name="turno_id">
                    <option value="">Todos</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected((string) $turno->id === $filtros['turno_id'])>{{ $turno->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label for="filtro_estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="filtro_estado" name="estado">
                    <option value="">Todos</option>
                    <option value="pendiente" @selected($filtros['estado'] === 'pendiente')>Pendiente</option>
                    <option value="iniciado" @selected($filtros['estado'] === 'iniciado')>Iniciada</option>
                    <option value="reprogramado" @selected($filtros['estado'] === 'reprogramado')>Reprogramado</option>
                    <option value="finalizada" @selected($filtros['estado'] === 'finalizada')>Finalizada</option>
                </select>
            </div>
            <div class="col-6 col-lg-1 d-flex gap-2">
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
                <a href="{{ route('panel.programaciones.exportar', request()->query()) }}" class="btn btn-outline-neutro">
                    <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
                </a>
                <a href="{{ route('panel.programaciones.imprimir', request()->query()) }}" target="_blank" class="btn btn-outline-neutro">
                    <i class="bi bi-printer me-1"></i> Imprimir / PDF
                </a>
            </div>

            {{-- Crear y modificar programaciones; la acción principal va al final --}}
            <div class="d-flex flex-wrap gap-2">
                {{-- Botón Programación Masiva --}}
                <button type="button" class="btn btn-outline-primary" id="btn-programacion-masiva"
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
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <span class="small texto-suave">
                <i class="bi bi-info-circle me-1"></i>Cada fila es un día de recolección. Las programaciones más recientes van primero y sus días en orden de fecha.
            </span>
            <span class="small texto-suave">
                Solo este día: <i class="bi bi-pencil"></i> modificar · <i class="bi bi-flag text-success"></i> finalizar · <i class="bi bi-calendar-x text-danger"></i> eliminar
                &nbsp;|&nbsp; Toda la programación: <i class="bi bi-trash3 text-danger"></i> eliminar
            </span>
        </div>
        <div class="table-responsive">
            <table id="tablaProgramaciones" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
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
                            <td class="text-nowrap">
                                <div class="fw-bold">#{{ $fila->programacion_id }} <span class="texto-suave fw-normal">· día {{ $fila->posicion }} de {{ $fila->total_dias }}</span></div>
                                <span class="etiqueta {{ $fila->color_estado_programacion }}" style="font-size: 0.7rem;">{{ $fila->estado_programacion }}</span>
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
                            <td class="text-nowrap">
                                <span class="etiqueta {{ $fila->color_estado_dia }}">{{ $fila->estado_dia }}</span>
                                <div class="small texto-suave">{{ $fila->horas_reales }}</div>
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    {{-- Ver detalle --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-ver-prog" title="Ver detalle de la programación #{{ $fila->programacion_id }}"
                                            data-id="{{ $fila->programacion_id }}" data-url="{{ $fila->url_ver }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    {{-- Historial de cambios --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-historial" title="Ver historial de cambios"
                                            data-url="{{ $fila->url_historial }}" data-titulo="Programación #{{ $fila->programacion_id }}">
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
                                                data-estado="{{ $fila->estado_programacion }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif

                                    @if ($fila->dia_finalizable)
                                        {{-- Finalizar solo este día (queda Completado) --}}
                                        <form method="POST" action="{{ $fila->url_finalizar_dia }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-verde" title="Finalizar solo el día {{ $fila->fecha }}"
                                                    data-finalizar-dia data-fecha="{{ $fila->fecha }} ({{ $fila->dia_semana }})"
                                                    data-programacion="{{ $fila->programacion_id }}">
                                                <i class="bi bi-flag"></i>
                                            </button>
                                        </form>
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

                                    @if (! $fila->dia_editable && ! $fila->dia_finalizable)
                                        <span class="btn btn-sm btn-light border disabled" title="{{ $fila->motivo_bloqueo }}"><i class="bi bi-lock"></i></span>
                                    @endif

                                    {{-- ===== Acción de TODA LA PROGRAMACIÓN (borra todos sus días) ===== --}}
                                    @if ($fila->se_puede_eliminar_programacion)
                                        <span class="vr mx-1" title="A la derecha: acción de toda la programación"></span>
                                        <form method="POST" action="{{ $fila->url_eliminar_programacion }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar TODA la programación #{{ $fila->programacion_id }} ({{ $fila->total_dias }} días)"
                                                    data-eliminar-programacion data-nombre="{{ $fila->nombre }}" data-programacion="{{ $fila->programacion_id }}"
                                                    data-dias="{{ $fila->total_dias }}">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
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
        new DataTable('#tablaProgramaciones', {
            order: [],
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100],
            language: { ...TablasPanel.idioma, emptyTable: 'No hay programaciones registradas.', zeroRecords: 'Ninguna programación coincide con la búsqueda.' },
            columnDefs: [{ targets: -1, orderable: false, searchable: false }],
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

            // Eliminar TODA la programación: se pide escribir su número para no hacerlo por error
            const botonProgramacion = evento.target.closest('[data-eliminar-programacion]');
            if (botonProgramacion) {
                evento.preventDefault();
                const numero = botonProgramacion.dataset.programacion;
                confirmarYEnviar(botonProgramacion, {
                    icon: 'error',
                    title: `¿Eliminar TODA la programación #${esc(numero)}?`,
                    html: `No es solo este día: se eliminarán los <strong>${esc(botonProgramacion.dataset.dias)} días</strong>
                        de <strong>${esc(botonProgramacion.dataset.nombre)}</strong> y su historial. No se puede deshacer.
                        <br><br>Para eliminar solo un día usa el botón <i class="bi bi-calendar-x"></i> de esa fila.
                        <br><br>Escribe <strong>${esc(numero)}</strong> para confirmar:`,
                    input: 'text',
                    inputValidator: (valor) => (valor.trim() === numero ? undefined : `Escribe ${numero} para confirmar.`),
                    confirmButtonText: `Sí, eliminar los ${esc(botonProgramacion.dataset.dias)} días`,
                    confirmButtonColor: '#DC2626',
                });
            }
        });
    })();
</script>
@endpush

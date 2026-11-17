@extends('layouts.panel')

@section('title', 'Programación - RECOLECTA')
@section('greeting', 'Programación')
@section('role', 'Gestión de rutas y asignación operativa')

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

    @if ($errors->has('edicion_masiva'))
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold"><i class="bi bi-x-circle me-1"></i> No se aplicó la edición masiva:</div>
            <ul class="mb-0 small">
                @foreach ($errors->get('edicion_masiva') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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

        @php
            $hayFiltros = collect($filtros)->filter()->isNotEmpty();
        @endphp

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
                Mostrando {{ $lineas->firstItem() ?? 0 }}–{{ $lineas->lastItem() ?? 0 }} de {{ $lineas->total() }} registros
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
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
                    @forelse ($lineas as $linea)
                        @php
                            $prog = $linea->programacion;
                            $posicion = $prog->recorridos->search(fn ($dia) => $dia->id === $linea->id) + 1;
                            $iniciaProgramacion = $loop->first || $lineas[$loop->index - 1]->programacion_id !== $linea->programacion_id;
                            $estadoProg = match ($prog->estado) {
                                'finalizada' => ['etiqueta-verde', 'Finalizada'],
                                'iniciado' => ['etiqueta-azul', 'Iniciada'],
                                'reprogramado' => ['etiqueta-ambar', 'Reprogramado'],
                                default => ['etiqueta-gris', 'Pendiente'],
                            };
                            $estadoDia = match ($linea->estado) {
                                'en_curso' => ['etiqueta-azul', 'En curso'],
                                'completado' => ['etiqueta-verde', 'Completado'],
                                'cancelado' => ['etiqueta-roja', 'Cancelado'],
                                default => $linea->fecha_ejecucion->isBefore(today())
                                    ? ['etiqueta-ambar', 'No realizado']
                                    : ['etiqueta-gris', 'Pendiente'],
                            };
                            // Un día ya iniciado o terminado, o una programación finalizada, ya no se modifica
                            $bloqueada = $prog->estado === 'finalizada' || $linea->estado !== 'pendiente';
                            // Eliminar borra todos los días: solo si ninguno se inició (igual que en el servidor)
                            $sePuedeEliminar = $prog->recorridos->every(fn ($dia) => $dia->estado === 'pendiente');
                        @endphp
                        {{-- Una línea gruesa separa una programación de la siguiente --}}
                        <tr @class(['table-primary' => $linea->fecha_ejecucion->isToday()])
                            @style(['border-top: 2px solid #94a3b8' => $iniciaProgramacion && ! $loop->first])>
                            <td class="text-nowrap">
                                <div class="fw-bold">#{{ $prog->id }} <span class="texto-suave fw-normal">· día {{ $posicion }} de {{ $prog->recorridos->count() }}</span></div>
                                <span class="etiqueta {{ $estadoProg[0] }}" style="font-size: 0.7rem;">{{ $estadoProg[1] }}</span>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $linea->fecha_ejecucion->format('d/m/Y') }}</div>
                                <div class="small texto-suave">{{ ucfirst($linea->fecha_ejecucion->locale('es')->dayName) }}</div>
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-semibold">{{ $prog->turno->nombre ?? '—' }}</span>
                                @if ($prog->turno)
                                    <div class="small texto-suave">{{ substr($prog->turno->hora_inicio, 0, 5) }} - {{ substr($prog->turno->hora_fin, 0, 5) }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border fw-bold">
                                    <i class="bi bi-truck me-1"></i>{{ $prog->vehiculo->placa ?? '—' }}
                                </span>
                            </td>
                            <td class="small fw-semibold">{{ $linea->conductor?->nombre_completo ?? '—' }}</td>
                            <td class="small">
                                @forelse ($linea->ayudantes as $ayu)
                                    <div class="text-nowrap"><i class="bi bi-person me-1 texto-suave"></i>{{ $ayu->nombre_completo }}</div>
                                @empty
                                    <span class="texto-suave fst-italic">Sin ayudantes</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul text-nowrap">{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}</span>
                            </td>
                            <td class="text-nowrap">
                                <span class="etiqueta {{ $estadoDia[0] }}">{{ $estadoDia[1] }}</span>
                                @if ($linea->hora_inicio_real)
                                    <div class="small texto-suave">{{ $linea->hora_inicio_real->format('H:i') }} – {{ $linea->hora_fin_real?->format('H:i') ?? '…' }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-ver-prog"
                                            title="Ver detalle de la programación #{{ $prog->id }}"
                                            data-id="{{ $prog->id }}"
                                            data-url="{{ route('panel.programaciones.show', $prog) }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-historial"
                                            title="Ver historial de cambios"
                                            data-url="{{ route('panel.programaciones.historial', $prog) }}"
                                            data-titulo="Programación #{{ $prog->id }}">
                                        <i class="bi bi-clock-history"></i>
                                    </button>

                                    @if ($bloqueada)
                                    <span class="btn btn-sm btn-light border disabled" title="{{ $prog->estado === 'finalizada' ? 'Programación finalizada: no se puede modificar ni eliminar' : 'Este día ya se inició o terminó: no se puede modificar ni eliminar' }}">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    @else
                                    <form method="POST" action="{{ route('panel.programaciones.finalizar', $prog) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-verde" title="Finalizar programación"
                                                data-finalizar data-nombre="Programación #{{ $prog->id }} ({{ $prog->vehiculo->placa ?? '' }} - {{ $prog->turno->nombre ?? '' }})">
                                            <i class="bi bi-check2-circle"></i>
                                        </button>
                                    </form>

                                    {{-- Botón Modificar Programación (Cesta de Cambios) --}}
                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-modificar-prog"
                                            title="Modificar programación (Cesta de Cambios)"
                                            data-id="{{ $prog->id }}"
                                            data-url="{{ route('panel.programaciones.modificar-cesta', $prog) }}"
                                            data-turno-id="{{ $prog->turno_id }}"
                                            data-turno-nombre="{{ $prog->turno ? ($prog->turno->nombre . ' (' . substr($prog->turno->hora_inicio, 0, 5) . ' - ' . substr($prog->turno->hora_fin, 0, 5) . ')') : '—' }}"
                                            data-vehiculo-id="{{ $prog->vehiculo_id }}"
                                            data-vehiculo-placa="{{ $prog->vehiculo->placa ?? '—' }}@if ($prog->vehiculo?->modelo) - {{ $prog->vehiculo->modelo->nombre }}@endif"
                                            data-conductor-id="{{ $prog->conductor_id }}"
                                            data-conductor-nombre="{{ $prog->conductor->nombre_completo ?? '—' }}"
                                            data-ayudantes="{{ json_encode($prog->ayudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo])->values()) }}"
                                            data-zona="{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}"
                                            data-dias="{{ is_array($prog->dias_semana) ? implode(', ', $prog->dias_semana) : $prog->dias_semana }}"
                                            data-periodo="{{ $prog->fecha_inicio->format('d/m/Y') . ' al ' . $prog->fecha_termino->format('d/m/Y') }}"
                                            data-estado="{{ $estadoProg[1] }}"
                                            data-prog="{{ json_encode([
                                                'id' => $prog->id,
                                                'turno_id' => $prog->turno_id,
                                                'vehiculo_id' => $prog->vehiculo_id,
                                                'conductor_id' => $prog->conductor_id,
                                                'zona_id' => $prog->zona_id,
                                                'grupo_personal_id' => $prog->grupo_personal_id,
                                                'dias_semana' => $prog->dias_semana,
                                                'fecha_inicio' => $prog->fecha_inicio->format('Y-m-d'),
                                                'fecha_termino' => $prog->fecha_termino->format('Y-m-d'),
                                                'ayudantes' => $prog->ayudantes->pluck('id')->all(),
                                            ]) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    @if ($sePuedeEliminar)
                                    <x-boton-eliminar :ruta="route('panel.programaciones.destroy', $prog)"
                                                      :nombre="'Programación #' . $prog->id . ' (' . ($prog->vehiculo->placa ?? '') . ' - ' . ($prog->turno->nombre ?? '') . ') y todos sus días'" />
                                    @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center texto-suave py-4">No hay programaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($lineas->hasPages())
        <div class="mt-4">
            {{ $lineas->links() }}
        </div>
    @endif

    @include('panel.programaciones._Modal')
    @include('panel.programaciones._ModalMasiva')
    @include('panel.programaciones._ModalCesta')
    @include('panel.programaciones._ModalHistorial')
    @include('panel.programaciones._ModalVer')

@endsection

@push('scripts')
<script>
    (() => {
        document.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-finalizar]');
            if (!boton) return;

            evento.preventDefault();

            Swal.fire({
                title: '¿Finalizar programación?',
                text: `${boton.dataset.nombre} ya no admitirá cambios ni recorridos.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, finalizar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#16A34A',
            }).then((resultado) => {
                if (resultado.isConfirmed) {
                    boton.closest('form').submit();
                }
            });
        });
    })();
</script>
@endpush

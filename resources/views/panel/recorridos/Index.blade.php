@extends('layouts.panel')

@section('title', 'Gestión de Recorridos - RECOLECTA')
@section('greeting', 'Gestión de Recorridos')
@section('role', 'Control de ejecución diaria y validación de asistencias')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        .selector-vista .btn {
            border: 1px solid #E2E8F0;
            background: #fff;
            color: #0F172A;
            font-weight: 600;
        }

        .selector-vista .btn:hover {
            color: #16A34A;
        }

        .selector-vista .btn.active {
            background: #16A34A;
            border-color: #16A34A;
            color: #fff;
        }

        .selector-vista .contador-vista {
            background: #F1F5F9;
            color: #0F172A;
        }

        .selector-vista .btn.active .contador-vista {
            background: rgba(255, 255, 255, .25);
            color: #fff;
        }

        @media (max-width: 575.98px) {
            .selector-vista { width: 100%; }
            .selector-vista .btn { flex: 1 1 0; font-size: .85rem; }
        }

        .alerta-reten-caja {
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
        }
    </style>
@endpush

{{-- Tablas con DataTables (window.TablasPanel) --}}
@include('panel._datatables')

@section('content')

    @include('panel.personal._alertas')
    @include('panel.recorridos._pestanas')

    @if ($feriadoHoy)
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <i class="bi bi-calendar-event fs-5"></i>
            <div>
                El {{ \Carbon\Carbon::parse($fechaHoy)->format('d/m/Y') }} es feriado ({{ $feriadoHoy->descripcion }}):
                no hay rutas por iniciar este día.
            </div>
        </div>
    @endif

    {{-- ============ BARRA DE ACCIONES (CABECERA ESTÁNDAR) ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" id="buscador-recorridos" class="form-control border-start-0 ps-0"
                           placeholder="Buscar por conductor, vehículo, zona o código...">
                </div>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-verde" id="btnNuevoRecorrido"
                        data-crear="modalNuevoRecorridoManual">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Recorrido
                </button>
            </div>
        </div>
    </div>

    {{-- ============ RESUMEN OPERATIVO DE HOY (x-tarjeta-metrica) ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <x-tarjeta-metrica titulo="Rutas pendientes hoy" :valor="$programacionesPendientes->count()" icono="bi-hourglass-split" color="ambar" clave="pendientes">
                Programaciones que aún no inician su recorrido
            </x-tarjeta-metrica>
        </div>
        <div class="col-12 col-md-4">
            <x-tarjeta-metrica titulo="Recorridos de hoy" :valor="$recorridosHoy->count()" icono="bi-truck" color="verde" clave="recorridos">
                En curso o completados
            </x-tarjeta-metrica>
        </div>
        <div class="col-12 col-md-4">
            <x-tarjeta-metrica titulo="Fecha operativa" :valor="\Carbon\Carbon::parse($fechaHoy)->format('d/m/Y')" icono="bi-calendar-check">
                {{ ucfirst(\Carbon\Carbon::parse($fechaHoy)->locale('es')->dayName) }}
            </x-tarjeta-metrica>
        </div>
    </div>

    {{-- ============ OPERACIÓN DE HOY: UNA TARJETA CON DOS VISTAS ============ --}}
    @php
        $totalRecorridosHoy = $recorridosHoy->count();
        // Al paginar los recorridos (o si ya no queda nada pendiente) se abre directo esa vista
        $vistaInicial = ($programacionesPendientes->isEmpty() && $totalRecorridosHoy > 0)
            ? 'recorridos' : 'pendientes';
    @endphp
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Rutas de Hoy</h5>
                <p class="texto-suave small mb-0" id="descripcion-vista">
                    {{ $vistaInicial === 'pendientes'
                        ? 'Programaciones vigentes para la fecha actual que aún no han iniciado su recorrido.'
                        : 'Rutas iniciadas durante el día actual en monitoreo operativo.' }}
                </p>
            </div>

            <div class="btn-group selector-vista" role="tablist" aria-label="Vista de las rutas de hoy">
                <button type="button" class="btn {{ $vistaInicial === 'pendientes' ? 'active' : '' }}"
                        data-bs-toggle="tab" data-bs-target="#vista-pendientes" role="tab"
                        data-descripcion="Programaciones vigentes para la fecha actual que aún no han iniciado su recorrido.">
                    <i class="bi bi-hourglass-split me-1"></i> Rutas Pendientes de Hoy
                    <span class="badge rounded-pill ms-1 contador-vista" data-contador="pendientes">{{ $programacionesPendientes->count() }}</span>
                </button>
                <button type="button" class="btn {{ $vistaInicial === 'recorridos' ? 'active' : '' }}"
                        data-bs-toggle="tab" data-bs-target="#vista-recorridos" role="tab"
                        data-descripcion="Rutas iniciadas durante el día actual en monitoreo operativo.">
                    <i class="bi bi-broadcast me-1"></i> Recorridos en Curso (Hoy)
                    <span class="badge rounded-pill ms-1 contador-vista" data-contador="recorridos">{{ $totalRecorridosHoy }}</span>
                </button>
            </div>
        </div>

        <div class="tab-content">
        {{-- Vista 1: rutas pendientes de iniciar --}}
        <div class="tab-pane fade {{ $vistaInicial === 'pendientes' ? 'show active' : '' }}" id="vista-pendientes" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle w-100" id="tabla-rutas-pendientes">
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Conductor Titular</th>
                        <th scope="col">Ayudantes Titulares</th>
                        <th scope="col">Estado Asistencia</th>
                        <th scope="col" class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        </div>

        {{-- Vista 2: recorridos ya iniciados hoy (en curso o completados) --}}
        <div class="tab-pane fade {{ $vistaInicial === 'recorridos' ? 'show active' : '' }}" id="vista-recorridos" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle w-100" id="tabla-recorridos-hoy">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Conductor en Ruta</th>
                        <th scope="col">Ayudantes en Ruta</th>
                        <th scope="col">Inicio Real</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        </div>
        </div>
    </div>

    {{-- ============ MODAL 1: INICIAR RECORRIDO DESDE FILA (ASISTENCIA Y RETÉN) ============ --}}
    <x-modal-crear-editar
        id="modalIniciarRecorrido"
        titulo="Iniciar Recorrido Operativo"
        titulo-editar="Modificar Recorrido"
        :accion="route('panel.recorridos.store')"
        :base="route('panel.recorridos.index')"
        tamano="modal-lg">

        <input type="hidden" name="programacion_id" id="input_programacion_id" value="{{ old('programacion_id') }}">

        @error('programacion_id')
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>{{ $message }}</div>
            </div>
        @enderror

        {{-- Resumen de la ruta --}}
        <div class="p-3 bg-light rounded-3 border mb-3">
            <div class="row g-2 text-center text-sm-start">
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Turno</span>
                    <strong id="resumen_turno" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Vehículo</span>
                    <strong id="resumen_vehiculo" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Zona</span>
                    <strong id="resumen_zona" class="text-dark">—</strong>
                </div>
            </div>
        </div>

        {{-- SECCIÓN CONDUCTOR --}}
        <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3" style="border-left: 4px solid var(--color-primary) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-badge me-1"></i> Conductor Titular
                </h6>
                <span id="nombre_conductor_titular" class="fw-bold text-dark">—</span>
            </div>

            {{-- Alerta Conductor Presente --}}
            <div id="alerta_conductor_ok" class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                <div>
                    <strong>Asistencia Confirmada:</strong> El conductor titular asistió hoy y está listo para iniciar la ruta.
                </div>
            </div>

            {{-- Alerta Conductor Ausente --}}
            <div id="alerta_conductor_falta" class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                <div>
                    <strong>¡Atención Operativa!</strong> El conductor titular <u>no marcó asistencia hoy</u>.
                    Para iniciar el recorrido, es <strong>obligatorio</strong> asignar a un conductor de retén disponible.
                </div>
            </div>

            {{-- Selector de Retén Conductor --}}
            <div id="grupo_conductor_reten" class="mt-2">
                <label for="select_conductor_reten" class="form-label fw-semibold">
                    Asignar Conductor de Retén (Sustituto) <span class="text-danger">*</span>
                </label>
                <select name="conductor_sustituto_id" id="select_conductor_reten"
                        class="form-select @error('conductor_sustituto_id') is-invalid @enderror">
                    <option value="">-- Seleccione un Conductor de Retén --</option>
                    @foreach ($retenesConductores as $retCon)
                        <option value="{{ $retCon->id }}" {{ (string) old('conductor_sustituto_id') === (string) $retCon->id ? 'selected' : '' }}>
                            {{ $retCon->nombre_completo }} {{ $retCon->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                        </option>
                    @endforeach
                </select>
                @error('conductor_sustituto_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @error('conductor_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Solo se muestran los trabajadores registrados con función de Conductor.</div>
            </div>
        </div>

        {{-- SECCIÓN AYUDANTES: una tarjeta por cada ayudante de la programación --}}
        <div id="contenedor_ayudantes"></div>

        {{-- Plantilla de una tarjeta de ayudante (JS la clona por cada uno) --}}
        <template id="plantilla_ayudante">
            <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3 tarjeta-ayudante" style="border-left: 4px solid var(--color-warning) !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-people me-1"></i> Ayudante
                    </h6>
                    <span class="fw-bold text-dark nombre-ayudante">—</span>
                </div>

                <div class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 alerta-ayudante-ok d-none">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><strong>Asistencia Confirmada:</strong> este ayudante asistió hoy y está listo para la ruta.</div>
                </div>

                <div class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 alerta-ayudante-falta d-none">
                    <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                    <div>
                        <strong>¡Atención Operativa!</strong> Este ayudante <u>no marcó asistencia hoy</u>.
                        Para iniciar el recorrido, es <strong>obligatorio</strong> asignarle un retén disponible.
                    </div>
                </div>

                <div class="grupo-ayudante-reten mt-2 d-none">
                    <label class="form-label fw-semibold">
                        Asignar Ayudante de Retén (Sustituto) <span class="text-danger">*</span>
                    </label>
                    <select class="form-select select-ayudante-reten">
                        <option value="">-- Seleccione un Ayudante de Retén --</option>
                        @foreach ($retenesAyudantes as $retAyu)
                            <option value="{{ $retAyu->id }}">
                                {{ $retAyu->nombre_completo }} {{ $retAyu->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback d-block error-ayudante-reten d-none"></div>
                    <div class="form-text small texto-suave">Solo se muestran los trabajadores registrados con función de Ayudante.</div>
                </div>
            </div>
        </template>

    </x-modal-crear-editar>

    {{-- ============ MODAL 2: NUEVO RECORRIDO MANUAL / CONTINGENCIA (BOTÓN CABECERA) ============ --}}
    <x-modal-crear-editar
        id="modalNuevoRecorridoManual"
        titulo="Registrar Nuevo Recorrido (Manual / Contingencia)"
        titulo-editar="Modificar Recorrido"
        :accion="route('panel.recorridos.store')"
        :base="route('panel.recorridos.index')"
        tamano="modal-lg">

        <div class="mb-3">
            <label for="manual_programacion_id" class="form-label fw-semibold">
                Seleccionar Programación / Ruta Pendiente <span class="text-danger">*</span>
            </label>
            <select name="programacion_id" id="manual_programacion_id"
                    class="form-select @error('programacion_id') is-invalid @enderror" required>
                <option value="">-- Seleccionar programación de hoy --</option>
                @foreach ($programacionesPendientes as $progPend)
                    <option value="{{ $progPend->id }}"
                            data-turno="{{ $progPend->turno->nombre ?? 'Turno' }}"
                            data-vehiculo="{{ $progPend->vehiculo->placa ?? 'Vehículo' }} ({{ $progPend->vehiculo->modelo?->nombre ?? '' }})"
                            data-zona="{{ $progPend->zona->nombre ?? 'Zona' }}"
                            data-conductor="{{ $progPend->conductor?->nombre_completo ?? '—' }}"
                            data-conductor-asistio="{{ $progPend->conductor_asistio ? '1' : '0' }}"
                            data-ayudantes="{{ $progPend->ayudantes->map(fn ($a) => ['id' => $a->id, 'nombre' => $a->nombre_completo, 'asistio' => $a->asistio_hoy])->toJson() }}"
                            {{ old('programacion_id') == $progPend->id ? 'selected' : '' }}>
                        #{{ $progPend->id }} — {{ $progPend->turno->nombre ?? 'Turno' }} | {{ $progPend->vehiculo->placa ?? 'Vehículo' }} | Conductor: {{ $progPend->conductor?->nombre_completo ?? 'Sin conductor' }} ({{ $progPend->zona->nombre ?? 'Zona' }})
                    </option>
                @endforeach
            </select>
            @error('programacion_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text small texto-suave">Seleccione la programación programada para hoy que se iniciará de forma manual o contingente.</div>
        </div>

        {{-- Resumen dinámico de la ruta seleccionada --}}
        <div id="manual_resumen_contenedor" class="p-3 bg-light rounded-3 border mb-3 d-none">
            <div class="row g-2 text-center text-sm-start">
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Turno</span>
                    <strong id="manual_resumen_turno" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Vehículo</span>
                    <strong id="manual_resumen_vehiculo" class="text-dark">—</strong>
                </div>
                <div class="col-12 col-sm-4">
                    <span class="texto-suave small d-block">Zona</span>
                    <strong id="manual_resumen_zona" class="text-dark">—</strong>
                </div>
            </div>
        </div>

        {{-- Conductor Titular y Retén --}}
        <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3" style="border-left: 4px solid var(--color-primary) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-badge me-1"></i> Conductor
                </h6>
                <span id="manual_nombre_conductor" class="fw-bold text-dark">—</span>
            </div>

            <div id="manual_alerta_conductor_ok" class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                <div><strong>Asistencia Confirmada:</strong> El conductor titular asistió hoy y está disponible.</div>
            </div>

            <div id="manual_alerta_conductor_falta" class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 d-none">
                <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                <div><strong>¡Atención Operativa!</strong> El conductor titular <u>no marcó asistencia hoy</u>. Asigne un retén obligatorio.</div>
            </div>

            <div class="mt-2">
                <label for="manual_select_conductor_reten" class="form-label fw-semibold">
                    Conductor de Retén (Sustituto / Contingencia)
                </label>
                <select name="conductor_sustituto_id" id="manual_select_conductor_reten" class="form-select">
                    <option value="">-- Usar Conductor Titular (o seleccionar retén sustituto) --</option>
                    @foreach ($retenesConductores as $retCon)
                        <option value="{{ $retCon->id }}">
                            {{ $retCon->nombre_completo }} {{ $retCon->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text small texto-suave">Seleccione únicamente si requiere cambiar al conductor o sustituir una falta.</div>
            </div>
        </div>

        {{-- Ayudantes dinámicos para modal manual --}}
        <div id="manual_contenedor_ayudantes"></div>

        <template id="plantilla_ayudante_manual">
            <div class="card mb-3 border-0 bg-light-subtle p-3 rounded-3 tarjeta-ayudante-manual" style="border-left: 4px solid var(--color-warning) !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-people me-1"></i> Ayudante
                    </h6>
                    <span class="fw-bold text-dark nombre-ayudante-manual">—</span>
                </div>

                <div class="alerta-reten-caja alert alert-success d-flex align-items-center gap-2 mb-2 alerta-ayudante-manual-ok d-none">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><strong>Asistencia Confirmada:</strong> Este ayudante asistió hoy.</div>
                </div>

                <div class="alerta-reten-caja alert alert-danger d-flex align-items-center gap-2 mb-2 alerta-ayudante-manual-falta d-none">
                    <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
                    <div><strong>¡Atención Operativa!</strong> Este ayudante <u>no marcó asistencia hoy</u>. Debe asignar un retén.</div>
                </div>

                <div class="grupo-ayudante-manual-reten mt-2">
                    <label class="form-label fw-semibold">
                        Ayudante de Retén (Sustituto / Contingencia)
                    </label>
                    <select class="form-select select-ayudante-manual-reten">
                        <option value="">-- Usar Ayudante Titular (o seleccionar retén) --</option>
                        @foreach ($retenesAyudantes as $retAyu)
                            <option value="{{ $retAyu->id }}">
                                {{ $retAyu->nombre_completo }} {{ $retAyu->asistio_hoy ? '— (Presente hoy)' : '— (Disponible)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </template>

        <div class="row g-2">
            <div class="col-12 col-md-6">
                <label for="manual_fecha_ejecucion" class="form-label fw-semibold">Fecha de Operación</label>
                <input type="date" name="fecha_ejecucion" id="manual_fecha_ejecucion" class="form-control" value="{{ $fechaHoy }}" readonly>
            </div>
            <div class="col-12 col-md-6">
                <label for="manual_hora_inicio" class="form-label fw-semibold">Hora de Inicio Real</label>
                <input type="time" name="hora_inicio_real" id="manual_hora_inicio" class="form-control" value="{{ now()->format('H:i') }}">
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- ============ MODAL 3: DETALLE DEL RECORRIDO ============ --}}
    <x-modal-detalle id="modalRecorridoDetalle" titulo="Detalle del Recorrido" tamano="modal-lg">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Código de Recorrido</span>
                <strong class="fs-5 text-primary" data-campo="codigo">—</strong>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Estado</span>
                <span class="badge bg-light text-dark border fs-6" data-campo="estado">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Turno</span>
                <span class="fw-bold" data-campo="turno">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Vehículo</span>
                <span class="fw-bold" data-campo="vehiculo">—</span>
            </div>
            <div class="col-12 col-md-4">
                <span class="texto-suave small d-block">Zona Operativa</span>
                <span class="fw-bold" data-campo="zona">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Conductor en Ruta</span>
                <span class="fw-bold" data-campo="conductor">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Ayudante en Ruta</span>
                <span class="fw-bold" data-campo="ayudante">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Hora Inicio Real</span>
                <span class="fw-semibold" data-campo="hora_inicio">—</span>
            </div>
            <div class="col-12 col-md-6">
                <span class="texto-suave small d-block">Hora Fin Real</span>
                <span class="fw-semibold" data-campo="hora_fin">—</span>
            </div>
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
<script>
    (() => {
        const T = TablasPanel;
        const texto = DataTable.render.text();
        const esc = (valor) => texto.display(valor ?? '');
        const RUTA = @json(route('panel.recorridos.index'));

        /** Una celda: el HTML solo se arma para mostrar; para buscar y ordenar va el texto plano. */
        const celda = (html, plano) => (_valor, tipo, fila) => tipo === 'display' ? html(fila) : plano(fila);
        const etiqueta = (clase, contenido) => `<span class="etiqueta ${clase}">${contenido}</span>`;
        const asistio = (si) => si ? etiqueta('etiqueta-verde mt-1', 'Asistió Hoy') : etiqueta('etiqueta-roja mt-1', 'No Asistió');

        const opciones = (vacio) => ({
            autoWidth: false, pageLength: 10, lengthMenu: [10, 25, 50], data: [],
            layout: { topStart: 'pageLength', topEnd: null },
            language: { ...T.idioma, emptyTable: vacio },
        });

        const tablaPendientes = new DataTable('#tabla-rutas-pendientes', {
            ...opciones('No hay programaciones pendientes para iniciar hoy.'),
            columns: [
                { data: 'turno', render: celda(
                    (f) => `<span class="fw-bold text-dark">${esc(f.turno)}</span>${f.horario ? `<div class="small texto-suave">${esc(f.horario)}</div>` : ''}`,
                    (f) => `${f.turno} ${f.horario}`) },
                { data: 'placa', render: celda(
                    (f) => f.modelo ? `<span class="fw-bold text-dark">${esc(f.placa)}</span><div class="small texto-suave">${esc(f.modelo)}</div>` : '<span class="texto-suave">—</span>',
                    (f) => `${f.placa} ${f.modelo}`) },
                { data: 'zona', render: celda((f) => etiqueta('etiqueta-azul', esc(f.zona)), (f) => f.zona) },
                { data: 'conductor', render: celda(
                    (f) => f.conductor ? `<div><span class="fw-semibold">${esc(f.conductor)}</span></div>${asistio(f.conductor_asistio)}` : '<span class="texto-suave">Sin conductor</span>',
                    (f) => f.conductor ?? 'Sin conductor') },
                { data: 'ayudantes', render: celda(
                    (f) => f.ayudantes.length
                        ? f.ayudantes.map((a) => `<div class="mb-1"><span class="fw-semibold">${esc(a.nombre)}</span><div>${asistio(a.asistio).replace(' mt-1', '')}</div></div>`).join('')
                        : '<span class="texto-suave">No asignado</span>',
                    (f) => f.ayudantes.map((a) => a.nombre).join(' ')) },
                { data: 'requiere_reten', render: celda(
                    (f) => f.requiere_reten ? etiqueta('etiqueta-roja px-2 py-1', 'Requiere Retén') : etiqueta('etiqueta-verde px-2 py-1', 'Personal Completo'),
                    (f) => f.requiere_reten ? 'Requiere Retén' : 'Personal Completo') },
                { data: null, orderable: false, searchable: false, className: 'text-end', render: celda(
                    (f) => `<button type="button" data-accion="iniciar" class="btn btn-sm ${f.requiere_reten ? 'btn-outline-rojo' : 'btn-verde'}"><i class="bi bi-play-circle me-1"></i> Iniciar Recorrido</button>`,
                    () => '') },
            ],
        });

        const puedeEliminar = T.tienePermiso('recorridos', 'eliminar');
        const puedeEditar = T.tienePermiso('recorridos', 'editar');

        const tablaHoy = new DataTable('#tabla-recorridos-hoy', {
            ...opciones('Aún no se han iniciado recorridos hoy.'),
            columns: [
                { data: 'codigo', render: celda((f) => `<span class="fw-bold font-monospace text-primary text-nowrap">${esc(f.codigo)}</span>`, (f) => f.codigo) },
                { data: 'turno', render: celda((f) => `<span class="fw-semibold">${esc(f.turno)}</span>`, (f) => f.turno) },
                { data: 'placa', render: celda((f) => `<span class="fw-bold text-dark text-nowrap">${esc(f.placa)}</span>`, (f) => f.placa) },
                { data: 'zona', render: celda((f) => etiqueta('etiqueta-azul', esc(f.zona)), (f) => f.zona) },
                { data: 'conductor', render: celda(
                    (f) => `<div><span class="fw-semibold">${esc(f.conductor)}</span></div>${f.conductor_titular ? etiqueta('etiqueta-gris', 'Titular') : etiqueta('etiqueta-ambar', 'Retén')}`,
                    (f) => f.conductor) },
                { data: 'ayudantes', render: celda(
                    (f) => f.ayudantes.length
                        ? f.ayudantes.map((a) => `<div class="mb-1"><span class="fw-semibold">${esc(a.nombre)}</span> ${a.titular ? etiqueta('etiqueta-gris', 'Titular') : etiqueta('etiqueta-ambar', 'Retén')}</div>`).join('')
                        : '<span class="texto-suave">Sin ayudante</span>',
                    (f) => f.ayudantes.map((a) => a.nombre).join(' ')) },
                { data: 'inicio', render: celda((f) => `<div class="small fw-semibold">${esc(f.inicio)}</div>`, (f) => f.inicio) },
                { data: 'estado', render: celda(
                    (f) => etiqueta({ en_curso: 'etiqueta-azul', completado: 'etiqueta-verde' }[f.estado] ?? 'etiqueta-gris', esc(f.estado_texto)),
                    (f) => f.estado_texto) },
                { data: null, orderable: false, searchable: false, className: 'text-end', render: celda(
                    (f) => `<div class="d-flex gap-2 justify-content-end align-items-center">
                        ${T.botonAccion('ver', 'bi-eye', 'Ver detalle', 'btn-outline-oscuro', true)}
                        <a href="${esc(f.ver_url)}" class="btn btn-sm btn-outline-primary" title="Ver trayecto en el mapa"><i class="bi bi-map"></i></a>
                        ${f.puede_finalizar ? T.botonAccion('finalizar', 'bi-flag-fill', 'Finalizar Recorrido', 'btn-outline-verde', puedeEditar) : ''}
                        ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', puedeEliminar)}
                    </div>`,
                    () => '') },
            ],
        });

        // El buscador de arriba busca en las dos tablas a la vez
        const buscador = document.getElementById('buscador-recorridos');
        buscador?.addEventListener('input', () => [tablaPendientes, tablaHoy].forEach((tabla) => tabla.search(buscador.value).draw()));

        // Selector de vista: pendientes / en curso
        document.querySelectorAll('.selector-vista [data-bs-toggle="tab"]').forEach((boton) => {
            boton.addEventListener('shown.bs.tab', () => {
                document.getElementById('descripcion-vista').textContent = boton.dataset.descripcion;
                [tablaPendientes, tablaHoy].forEach((tabla) => tabla.columns.adjust());
            });
        });

        // ============ CARGA DE LOS DATOS DEL DÍA ============
        const selectConductor = document.getElementById('select_conductor_reten');
        const selectConductorManual = document.getElementById('manual_select_conductor_reten');
        const selectProgramacionManual = document.getElementById('manual_programacion_id');
        const plantillaAyudante = document.getElementById('plantilla_ayudante');
        const plantillaAyudanteManual = document.getElementById('plantilla_ayudante_manual');

        /** Deja la primera opción (el texto "Seleccione...") y vuelve a poner los retenes con su asistencia de hoy. */
        function llenarRetenes(select, personas) {
            const valor = select.value;
            [...select.options].slice(1).forEach((opcion) => opcion.remove());
            personas.forEach((persona) => {
                select.add(new Option(`${persona.nombre} ${persona.presente ? '— (Presente hoy)' : '— (Disponible)'}`, persona.id));
            });
            select.value = valor;
        }

        function llenarProgramacionesManual(pendientes) {
            const valor = selectProgramacionManual.value;
            [...selectProgramacionManual.options].slice(1).forEach((opcion) => opcion.remove());
            pendientes.forEach((f) => {
                const opcion = new Option(`#${f.id} — ${f.turno} | ${f.placa} | Conductor: ${f.conductor ?? 'Sin conductor'} (${f.zona})`, f.id);
                opcion.dataset.turno = f.turno;
                opcion.dataset.vehiculo = f.vehiculo;
                opcion.dataset.zona = f.zona;
                opcion.dataset.conductor = f.conductor ?? '—';
                opcion.dataset.conductorAsistio = f.conductor_asistio ? '1' : '0';
                opcion.dataset.ayudantes = JSON.stringify(f.ayudantes);
                selectProgramacionManual.add(opcion);
            });
            selectProgramacionManual.value = valor;
        }

        let retenes = { conductores: [], ayudantes: [] };

        async function cargar() {
            try {
                const datos = await T.pedirJson(RUTA);
                tablaPendientes.clear().rows.add(datos.pendientes).draw(false);
                tablaHoy.clear().rows.add(datos.recorridos).draw(false);
                document.querySelectorAll('[data-contador="pendientes"], [data-tarjeta="pendientes"]').forEach((e) => { e.textContent = datos.pendientes.length; });
                document.querySelectorAll('[data-contador="recorridos"], [data-tarjeta="recorridos"]').forEach((e) => { e.textContent = datos.recorridos.length; });

                retenes = datos.retenes;
                llenarRetenes(selectConductor, retenes.conductores);
                llenarRetenes(selectConductorManual, retenes.conductores);
                llenarRetenes(plantillaAyudante.content.querySelector('.select-ayudante-reten'), retenes.ayudantes);
                llenarRetenes(plantillaAyudanteManual.content.querySelector('.select-ayudante-manual-reten'), retenes.ayudantes);
                llenarProgramacionesManual(datos.pendientes);
            } catch (error) {
                T.avisarError(error);
            }
        }

        // ============ MODAL 1: INICIAR RUTA DESDE LA FILA ============
        const modalIniciar = document.getElementById('modalIniciarRecorrido');
        const formularioIniciar = modalIniciar.querySelector('form');

        function abrirIniciar(fila) {
            formularioIniciar.reset();
            avisos.get(formularioIniciar).limpiar();
            document.getElementById('input_programacion_id').value = fila.id;
            document.getElementById('resumen_turno').textContent = fila.turno;
            document.getElementById('resumen_vehiculo').textContent = fila.vehiculo;
            document.getElementById('resumen_zona').textContent = fila.zona;
            document.getElementById('nombre_conductor_titular').textContent = fila.conductor ?? '—';

            const alertaOk = document.getElementById('alerta_conductor_ok');
            const alertaFalta = document.getElementById('alerta_conductor_falta');
            const grupo = document.getElementById('grupo_conductor_reten');
            alertaOk.classList.toggle('d-none', !fila.conductor_asistio);
            alertaFalta.classList.toggle('d-none', fila.conductor_asistio);
            grupo.classList.toggle('d-none', fila.conductor_asistio);
            selectConductor.required = !fila.conductor_asistio;
            selectConductor.value = '';

            const contenedor = document.getElementById('contenedor_ayudantes');
            contenedor.innerHTML = '';
            fila.ayudantes.forEach((ayudante) => {
                const tarjeta = plantillaAyudante.content.cloneNode(true);
                tarjeta.querySelector('.nombre-ayudante').textContent = ayudante.nombre;
                const select = tarjeta.querySelector('.select-ayudante-reten');
                select.name = `ayudantes_retenes[${ayudante.id}]`;
                select.required = !ayudante.asistio;
                tarjeta.querySelector('.alerta-ayudante-ok').classList.toggle('d-none', !ayudante.asistio);
                tarjeta.querySelector('.alerta-ayudante-falta').classList.toggle('d-none', ayudante.asistio);
                tarjeta.querySelector('.grupo-ayudante-reten').classList.toggle('d-none', ayudante.asistio);
                contenedor.appendChild(tarjeta);
            });

            bootstrap.Modal.getOrCreateInstance(modalIniciar).show();
        }

        // ============ MODAL 2: RECORRIDO MANUAL / CONTINGENCIA ============
        const modalManual = document.getElementById('modalNuevoRecorridoManual');
        const formularioManual = modalManual.querySelector('form');

        selectProgramacionManual.addEventListener('change', function () {
            const opcion = this.options[this.selectedIndex];
            const resumen = document.getElementById('manual_resumen_contenedor');
            const contenedor = document.getElementById('manual_contenedor_ayudantes');
            const alertaOk = document.getElementById('manual_alerta_conductor_ok');
            const alertaFalta = document.getElementById('manual_alerta_conductor_falta');

            contenedor.innerHTML = '';
            if (!opcion?.value) {
                resumen.classList.add('d-none');
                document.getElementById('manual_nombre_conductor').textContent = '—';
                alertaOk.classList.add('d-none');
                alertaFalta.classList.add('d-none');
                selectConductorManual.required = false;
                return;
            }

            resumen.classList.remove('d-none');
            document.getElementById('manual_resumen_turno').textContent = opcion.dataset.turno || '—';
            document.getElementById('manual_resumen_vehiculo').textContent = opcion.dataset.vehiculo || '—';
            document.getElementById('manual_resumen_zona').textContent = opcion.dataset.zona || '—';
            document.getElementById('manual_nombre_conductor').textContent = opcion.dataset.conductor || '—';

            const conductorAsistio = opcion.dataset.conductorAsistio === '1';
            alertaOk.classList.toggle('d-none', !conductorAsistio);
            alertaFalta.classList.toggle('d-none', conductorAsistio);
            selectConductorManual.required = !conductorAsistio;

            JSON.parse(opcion.dataset.ayudantes || '[]').forEach((ayudante) => {
                const tarjeta = plantillaAyudanteManual.content.cloneNode(true);
                tarjeta.querySelector('.nombre-ayudante-manual').textContent = ayudante.nombre;
                const select = tarjeta.querySelector('.select-ayudante-manual-reten');
                select.name = `ayudantes_retenes[${ayudante.id}]`;
                select.required = !ayudante.asistio;
                tarjeta.querySelector('.alerta-ayudante-manual-ok').classList.toggle('d-none', !ayudante.asistio);
                tarjeta.querySelector('.alerta-ayudante-manual-falta').classList.toggle('d-none', ayudante.asistio);
                contenedor.appendChild(tarjeta);
            });
        });

        // ============ ENVÍO POR AJAX DE LOS DOS FORMULARIOS (sin recargar la página) ============
        /** Un cuadro rojo arriba del formulario con los errores del servidor. */
        const avisos = new Map();
        [formularioIniciar, formularioManual].forEach((formulario) => {
            const caja = document.createElement('div');
            caja.className = 'alert alert-danger d-none';
            caja.setAttribute('role', 'alert');
            formulario.querySelector('.modal-body').prepend(caja);
            avisos.set(formulario, {
                mostrar: (mensaje) => { caja.textContent = mensaje; caja.classList.remove('d-none'); },
                limpiar: () => { caja.textContent = ''; caja.classList.add('d-none'); },
            });

            formulario.addEventListener('submit', async (evento) => {
                evento.preventDefault();
                const boton = formulario.querySelector('[type="submit"]');
                if (boton.disabled) return;
                avisos.get(formulario).limpiar();
                boton.disabled = true;
                try {
                    const datos = await T.pedirJson(formulario.action, { method: 'POST', body: new FormData(formulario) });
                    bootstrap.Modal.getOrCreateInstance(formulario.closest('.modal')).hide();
                    await cargar();
                    T.exito(datos.message);
                } catch (error) {
                    avisos.get(formulario).mostrar(error.errores ? Object.values(error.errores).flat().join(' ') : error.message);
                } finally {
                    boton.disabled = false;
                }
            });
        });

        // ============ ACCIONES DE LAS FILAS ============
        document.querySelector('#tabla-rutas-pendientes').addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-accion="iniciar"]');
            if (!boton) return;
            abrirIniciar(tablaPendientes.row(boton.closest('tr')).data());
        });

        document.querySelector('#tabla-recorridos-hoy').addEventListener('click', async (evento) => {
            const boton = evento.target.closest('[data-accion]');
            if (!boton || boton.disabled) return;
            const fila = tablaHoy.row(boton.closest('tr')).data();
            if (!fila) return;

            if (boton.dataset.accion === 'ver') {
                const ventana = document.getElementById('modalRecorridoDetalle');
                llenarCampos(ventana, fila.detalle);
                bootstrap.Modal.getOrCreateInstance(ventana).show();
                return;
            }

            const finalizar = boton.dataset.accion === 'finalizar';
            const confirmar = await Swal.fire(finalizar ? {
                title: '¿Finalizar recorrido?', text: `${fila.codigo} pasará a Completado.`, icon: 'question',
                showCancelButton: true, confirmButtonText: 'Sí, finalizar', cancelButtonText: 'Cancelar', confirmButtonColor: '#16A34A',
            } : {
                title: '¿Eliminar recorrido?', text: `Se eliminará ${fila.codigo}. Esta acción no se puede deshacer.`, icon: 'warning',
                showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#DC2626',
            });
            if (!confirmar.isConfirmed) return;

            boton.disabled = true;
            try {
                let datos;
                if (finalizar) {
                    const cuerpo = new FormData();
                    cuerpo.append('_method', 'PUT');
                    cuerpo.append('estado', 'completado');
                    datos = await T.pedirJson(fila.actualizar_url, { method: 'POST', body: cuerpo });
                } else {
                    datos = await T.pedirJson(fila.eliminar_url, { method: 'DELETE' });
                }
                await cargar();
                T.exito(datos.message);
            } catch (error) {
                T.avisarError(error);
            } finally {
                boton.disabled = false;
            }
        });

        cargar();
    })();
</script>
@endpush

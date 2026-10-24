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

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.programaciones.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por conductor, placa o turno">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex flex-wrap gap-2 justify-content-lg-end">
                {{-- Plantillas de personal para crear programaciones más rápido --}}
                <a href="{{ route('panel.grupos-personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-people me-1"></i> Grupos de Personal
                </a>

                {{-- Mapa con todas las zonas registradas --}}
                <a href="{{ route('panel.zonas.mapa') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-map me-1"></i> Ver Mapa de Zonas
                </a>

                {{-- Botón de Edición Masiva --}}
                <button type="button" class="btn btn-outline-oscuro" id="btn-edicion-masiva"
                        data-bs-toggle="modal" data-bs-target="#modalEdicionMasiva" disabled>
                    <i class="bi bi-pencil-square me-1"></i> Edición Masiva
                    <span class="badge bg-secondary ms-1" id="contador-seleccionados">0</span>
                </button>

                {{-- Botón Nueva Programación --}}
                <button type="button" class="btn btn-verde" data-crear="modalProgramacion" id="btn-abrir-crear">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Programación
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE PROGRAMACIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col" style="width: 40px;">
                            <input type="checkbox" id="check-todos" class="form-check-input" title="Seleccionar todas">
                        </th>
                        <th scope="col">Turno</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Ayudantes</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Días y Período</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programaciones as $prog)
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input check-fila" value="{{ $prog->id }}">
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-primary" style="width: 32px; height: 32px;">
                                        <i class="bi bi-clock"></i>
                                    </span>
                                    <div>
                                        <span class="fw-bold">{{ $prog->turno->nombre ?? '—' }}</span>
                                        @if ($prog->turno)
                                            <div class="small texto-suave">
                                                {{ substr($prog->turno->hora_inicio, 0, 5) }} - {{ substr($prog->turno->hora_fin, 0, 5) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <span class="badge bg-light text-dark border fw-bold fs-6">
                                        <i class="bi bi-truck me-1"></i>{{ $prog->vehiculo->placa ?? '—' }}
                                    </span>
                                    @if ($prog->vehiculo?->modelo)
                                        <div class="small texto-suave mt-1">
                                            {{ $prog->vehiculo->modelo->nombre }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $prog->conductor->nombre_completo ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse ($prog->ayudantes as $ayu)
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person me-1"></i>{{ $ayu->nombre_completo }}
                                        </span>
                                    @empty
                                        <span class="texto-suave fst-italic">Sin ayudantes</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $prog->zona->nombre ?? ('Zona #' . $prog->zona_id) }}
                                </span>
                            </td>
                            <td>
                                <div class="mb-1">
                                    @if (is_array($prog->dias_semana))
                                        @foreach ($prog->dias_semana as $dia)
                                            <span class="badge-dia me-1">{{ substr($dia, 0, 2) }}</span>
                                        @endforeach
                                    @else
                                        <span class="small fw-semibold">{{ $prog->dias_semana }}</span>
                                    @endif
                                </div>
                                <div class="small texto-suave">
                                    {{ $prog->fecha_inicio->format('d/m/Y') }} al {{ $prog->fecha_termino->format('d/m/Y') }}
                                </div>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalProgramacionVer" :registro="[
                                        'turno' => $prog->turno ? ($prog->turno->nombre . ' (' . substr($prog->turno->hora_inicio, 0, 5) . ' - ' . substr($prog->turno->hora_fin, 0, 5) . ')') : '—',
                                        'vehiculo' => ($prog->vehiculo->placa ?? '—') . ($prog->vehiculo?->modelo ? ' - ' . $prog->vehiculo->modelo->nombre : ''),
                                        'conductor' => $prog->conductor->nombre_completo ?? '—',
                                        'ayudantes' => $prog->ayudantes->pluck('nombre_completo')->implode(', ') ?: 'Sin ayudantes',
                                        'zona' => $prog->zona->nombre ?? ('Zona #' . $prog->zona_id),
                                        'dias_semana' => is_array($prog->dias_semana) ? implode(', ', $prog->dias_semana) : $prog->dias_semana,
                                        'periodo' => $prog->fecha_inicio->format('d/m/Y') . ' al ' . $prog->fecha_termino->format('d/m/Y'),
                                        'creado_en' => optional($prog->creado_en)->format('d/m/Y H:i') ?? '—',
                                        'actualizado_en' => optional($prog->actualizado_en)->format('d/m/Y H:i') ?? '—',
                                    ]" />

                                    <button type="button" class="btn btn-sm btn-outline-oscuro btn-editar-prog"
                                            title="Editar programación"
                                            data-editar="modalProgramacion"
                                            data-prog="{{ json_encode([
                                                'id' => $prog->id,
                                                'turno_id' => $prog->turno_id,
                                                'vehiculo_id' => $prog->vehiculo_id,
                                                'conductor_id' => $prog->conductor_id,
                                                'zona_id' => $prog->zona_id,
                                                'dias_semana' => $prog->dias_semana,
                                                'fecha_inicio' => $prog->fecha_inicio->format('Y-m-d'),
                                                'fecha_termino' => $prog->fecha_termino->format('Y-m-d'),
                                                'ayudantes' => $prog->ayudantes->pluck('id')->all(),
                                            ]) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <x-boton-eliminar :ruta="route('panel.programaciones.destroy', $prog)"
                                                      :nombre="'Programación #' . $prog->id . ' (' . ($prog->vehiculo->placa ?? '') . ' - ' . ($prog->turno->nombre ?? '') . ')'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center texto-suave py-4">No hay programaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($programaciones->hasPages())
        <div class="mt-4">
            {{ $programaciones->links() }}
        </div>
    @endif

    {{-- ============ MODAL CREAR / EDITAR PROGRAMACIÓN ============ --}}
    <x-modal-crear-editar id="modalProgramacion" titulo="Nueva Programación" titulo-editar="Editar Programación"
                          tamano="modal-lg"
                          :accion="route('panel.programaciones.store')"
                          :base="route('panel.programaciones.index')">

        <div class="row g-3">
            {{-- Zona / Distrito (Precarga por Zona) --}}
            <div class="col-12 col-md-6">
                <label for="zona_id" class="form-label">Zona / Distrito <span class="text-danger">*</span></label>
                <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                    <option value="">Seleccione una zona</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                    @endforeach
                </select>
                @error('zona_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Al cambiar la zona se precargan los recursos operativos.</div>
            </div>

            {{-- Turno --}}
            <div class="col-12 col-md-6">
                <label for="turno_id" class="form-label">Turno <span class="text-danger">*</span></label>
                <select name="turno_id" id="turno_id" class="form-select @error('turno_id') is-invalid @enderror" required>
                    <option value="">Seleccione un turno</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}">
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})
                        </option>
                    @endforeach
                </select>
                @error('turno_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Vehículo --}}
            <div class="col-12 col-md-6">
                <label for="vehiculo_id" class="form-label">Vehículo <span class="text-danger">*</span></label>
                <select name="vehiculo_id" id="vehiculo_id" class="form-select @error('vehiculo_id') is-invalid @enderror" required>
                    <option value="">Seleccione un vehículo activo</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}">
                            {{ $vehiculo->placa }} @if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }} @endif
                        </option>
                    @endforeach
                </select>
                @error('vehiculo_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Conductor (Solo nombre, sin DNI visible) --}}
            <div class="col-12 col-md-6">
                <label for="conductor_id" class="form-label">Conductor <span class="text-danger">*</span></label>
                <select name="conductor_id" id="conductor_id" class="form-select @error('conductor_id') is-invalid @enderror" required>
                    <option value="">Seleccione un conductor</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}">
                            {{ $conductor->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                @error('conductor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small texto-suave">Solo personal con contrato vigente (no nombrado) y sin vacaciones.</div>
            </div>

            {{-- Ayudantes Dinámicos --}}
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0 fw-semibold">
                        Ayudantes de Recolección <span class="text-danger">*</span>
                    </label>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-agregar-ayudante">
                        <i class="bi bi-plus-circle me-1"></i> Añadir Ayudante
                    </button>
                </div>
                <div class="form-text small texto-suave mb-2">Debe asignar al menos 1 ayudante obligatorio. Puede agregar más con el botón.</div>

                <div id="contenedor-ayudantes">
                    {{-- Fila inicial por defecto --}}
                    <div class="input-group mb-2 fila-ayudante">
                        <select name="ayudantes[]" class="form-select select-ayudante @error('ayudantes') is-invalid @enderror" required>
                            <option value="">Seleccione un ayudante</option>
                            @foreach ($ayudantes as $ayudante)
                                <option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>

                @error('ayudantes')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('ayudantes.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Días de la Semana (Checkboxes Lunes a Domingo) --}}
            <div class="col-12">
                <label class="form-label d-block fw-semibold">Días de Semana <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                    @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $dia)
                        <div class="form-check">
                            <input class="form-check-input check-dia-semana" type="checkbox" name="dias_semana[]"
                                   value="{{ $dia }}" id="dia_{{ $dia }}">
                            <label class="form-check-label fw-semibold small" for="dia_{{ $dia }}">
                                {{ $dia }}
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('dias_semana')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Fecha Inicio --}}
            <div class="col-12 col-md-6">
                <label for="fecha_inicio" class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
                <input type="date" name="fecha_inicio" id="fecha_inicio"
                       class="form-control @error('fecha_inicio') is-invalid @enderror" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Fecha Término --}}
            <div class="col-12 col-md-6">
                <label for="fecha_termino" class="form-label">Fecha de Término <span class="text-danger">*</span></label>
                <input type="date" name="fecha_termino" id="fecha_termino"
                       class="form-control @error('fecha_termino') is-invalid @enderror" required>
                @error('fecha_termino')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- ============ MODAL EDICIÓN MASIVA ============ --}}
    <div class="modal fade" id="modalEdicionMasiva" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('panel.programaciones.actualizacion-masiva') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edición Masiva de Programaciones</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Se actualizarán las <strong><span id="cantidad-modal-masivo">0</span> programaciones</strong> seleccionadas.
                    </div>

                    {{-- Contenedor dinámico de IDs seleccionados --}}
                    <div id="contenedor-ids-masivos"></div>

                    <div class="mb-3">
                        <label for="masivo_turno_id" class="form-label">Cambiar Turno (Opcional)</label>
                        <select name="turno_id" id="masivo_turno_id" class="form-select">
                            <option value="">-- Conservar turno actual --</option>
                            @foreach ($turnos as $turno)
                                <option value="{{ $turno->id }}">{{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="masivo_vehiculo_id" class="form-label">Cambiar Vehículo (Opcional)</label>
                        <select name="vehiculo_id" id="masivo_vehiculo_id" class="form-select">
                            <option value="">-- Conservar vehículo actual --</option>
                            @foreach ($vehiculos as $vehiculo)
                                <option value="{{ $vehiculo->id }}">{{ $vehiculo->placa }} @if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }} @endif</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-verde">Guardar Cambios Masivos</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ MODAL VER DETALLE ============ --}}
    <x-modal-detalle id="modalProgramacionVer" titulo="Detalle de Programación" tamano="modal-lg">
        <dl class="row mb-0">
            <dt class="col-sm-4 texto-suave">Turno:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="turno"></dd>

            <dt class="col-sm-4 texto-suave">Vehículo Asignado:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="vehiculo"></dd>

            <dt class="col-sm-4 texto-suave">Conductor:</dt>
            <dd class="col-sm-8" data-campo="conductor"></dd>

            <dt class="col-sm-4 texto-suave">Ayudantes:</dt>
            <dd class="col-sm-8" data-campo="ayudantes"></dd>

            <dt class="col-sm-4 texto-suave">Zona / Cobertura:</dt>
            <dd class="col-sm-8" data-campo="zona"></dd>

            <dt class="col-sm-4 texto-suave">Días de Semana:</dt>
            <dd class="col-sm-8" data-campo="dias_semana"></dd>

            <dt class="col-sm-4 texto-suave">Período de Ejecución:</dt>
            <dd class="col-sm-8" data-campo="periodo"></dd>

            <dt class="col-sm-4 texto-suave">Registrado el:</dt>
            <dd class="col-sm-8" data-campo="creado_en"></dd>

            <dt class="col-sm-4 texto-suave">Última Actualización:</dt>
            <dd class="col-sm-8" data-campo="actualizado_en"></dd>
        </dl>
    </x-modal-detalle>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Catálogo de opciones de ayudantes disponibles
        const opcionesAyudantesHtml = `@foreach ($ayudantes as $ayudante)<option value="{{ $ayudante->id }}">{{ $ayudante->nombre_completo }}</option>@endforeach`;

        const contenedorAyudantes = document.getElementById('contenedor-ayudantes');
        const btnAgregarAyudante = document.getElementById('btn-agregar-ayudante');

        function actualizarBotonesEliminar() {
            const filas = contenedorAyudantes.querySelectorAll('.fila-ayudante');
            filas.forEach(fila => {
                const btn = fila.querySelector('.btn-eliminar-ayudante');
                if (btn) {
                    btn.disabled = filas.length <= 1;
                }
            });
        }

        // Agregar fila de ayudante dinámico
        btnAgregarAyudante.addEventListener('click', function () {
            const div = document.createElement('div');
            div.className = 'input-group mb-2 fila-ayudante';
            div.innerHTML = `
                <select name="ayudantes[]" class="form-select select-ayudante" required>
                    <option value="">Seleccione un ayudante</option>
                    ${opcionesAyudantesHtml}
                </select>
                <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante">
                    <i class="bi bi-trash"></i>
                </button>
            `;
            contenedorAyudantes.appendChild(div);
            actualizarBotonesEliminar();
        });

        // Quitar fila de ayudante
        contenedorAyudantes.addEventListener('click', function (e) {
            if (e.target.closest('.btn-eliminar-ayudante')) {
                const filas = contenedorAyudantes.querySelectorAll('.fila-ayudante');
                if (filas.length > 1) {
                    e.target.closest('.fila-ayudante').remove();
                    actualizarBotonesEliminar();
                }
            }
        });

        actualizarBotonesEliminar();

        // Limpiar ayudantes y checkboxes al abrir crear
        const btnAbrirCrear = document.getElementById('btn-abrir-crear');
        if (btnAbrirCrear) {
            btnAbrirCrear.addEventListener('click', function () {
                // Dejar solo 1 select de ayudante
                contenedorAyudantes.innerHTML = `
                    <div class="input-group mb-2 fila-ayudante">
                        <select name="ayudantes[]" class="form-select select-ayudante" required>
                            <option value="">Seleccione un ayudante</option>
                            ${opcionesAyudantesHtml}
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;
                actualizarBotonesEliminar();

                // Desmarcar todos los días
                document.querySelectorAll('.check-dia-semana').forEach(chk => chk.checked = false);
            });
        }

        // Cargar datos en edición (ayudantes dinámicos y checkboxes de días)
        document.querySelectorAll('.btn-editar-prog').forEach(btn => {
            btn.addEventListener('click', function () {
                const datos = JSON.parse(btn.dataset.prog);
                const modalEl = document.getElementById('modalProgramacion');

                // Rellenar checkboxes de días
                const dias = Array.isArray(datos.dias_semana) ? datos.dias_semana : [];
                document.querySelectorAll('.check-dia-semana').forEach(chk => {
                    chk.checked = dias.includes(chk.value);
                });

                // Rellenar ayudantes dinámicos
                const ayudanteIds = Array.isArray(datos.ayudantes) ? datos.ayudantes : [];
                contenedorAyudantes.innerHTML = '';

                if (ayudanteIds.length === 0) {
                    ayudanteIds.push('');
                }

                ayudanteIds.forEach((id, idx) => {
                    const div = document.createElement('div');
                    div.className = 'input-group mb-2 fila-ayudante';
                    div.innerHTML = `
                        <select name="ayudantes[]" class="form-select select-ayudante" required>
                            <option value="">Seleccione un ayudante</option>
                            ${opcionesAyudantesHtml}
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-eliminar-ayudante" title="Quitar ayudante" ${ayudanteIds.length <= 1 ? 'disabled' : ''}>
                            <i class="bi bi-trash"></i>
                        </button>
                    `;
                    const select = div.querySelector('select');
                    select.value = id;
                    contenedorAyudantes.appendChild(div);
                });

                actualizarBotonesEliminar();

                // Rellenar demás campos con modal-crear-editar
                if (typeof abrirModal === 'function') {
                    abrirModal(modalEl, datos);
                }
            });
        });

        // ============ PRECARGA POR ZONA ============
        const selectZona = document.getElementById('zona_id');
        if (selectZona) {
            selectZona.addEventListener('change', function () {
                const zonaId = this.value;
                if (!zonaId) return;

                const fechaInicio = document.getElementById('fecha_inicio').value || '';
                const fechaTermino = document.getElementById('fecha_termino').value || '';

                fetch(`/panel/programaciones/datos-zona/${zonaId}?fecha_inicio=${fechaInicio}&fecha_termino=${fechaTermino}`)
                    .then(res => res.json())
                    .then(data => {
                        // Actualizar conductores si vienen del servidor
                        if (data.conductores && data.conductores.length > 0) {
                            const selConductor = document.getElementById('conductor_id');
                            const actualConductor = selConductor.value;
                            selConductor.innerHTML = '<option value="">Seleccione un conductor</option>';
                            data.conductores.forEach(c => {
                                const opt = document.createElement('option');
                                opt.value = c.id;
                                opt.textContent = c.nombre;
                                if (String(c.id) === String(actualConductor)) opt.selected = true;
                                selConductor.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error('Error precargando datos de zona:', err));
            });
        }

        // ============ EDICIÓN MASIVA ============
        const checkTodos = document.getElementById('check-todos');
        const checksFila = document.querySelectorAll('.check-fila');
        const btnEdicionMasiva = document.getElementById('btn-edicion-masiva');
        const contadorSeleccionados = document.getElementById('contador-seleccionados');
        const cantidadModalMasivo = document.getElementById('cantidad-modal-masivo');
        const contenedorIdsMasivos = document.getElementById('contenedor-ids-masivos');

        function actualizarSeleccionMasiva() {
            const seleccionados = Array.from(checksFila).filter(c => c.checked).map(c => c.value);
            const total = seleccionados.length;

            contadorSeleccionados.textContent = total;
            cantidadModalMasivo.textContent = total;
            btnEdicionMasiva.disabled = total === 0;

            contenedorIdsMasivos.innerHTML = '';
            seleccionados.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'programacion_ids[]';
                input.value = id;
                contenedorIdsMasivos.appendChild(input);
            });
        }

        if (checkTodos) {
            checkTodos.addEventListener('change', function () {
                checksFila.forEach(c => c.checked = checkTodos.checked);
                actualizarSeleccionMasiva();
            });
        }

        checksFila.forEach(c => {
            c.addEventListener('change', function () {
                if (!c.checked && checkTodos) checkTodos.checked = false;
                actualizarSeleccionMasiva();
            });
        });
    });
</script>
@endpush

@extends('layouts.panel')

@section('title', 'Asistencias - RECOLECTA')
@section('greeting', 'Asistencias')
@section('role', 'Asistencia diaria del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro text-nowrap">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde text-nowrap" data-crear="modalAsistencia">
                <i class="bi bi-plus-lg me-1"></i> Nueva Asistencia
            </button>
        </div>
    </div>

    {{-- ============ FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.personal.asistencias.index') }}" id="formulario_filtros_asistencia" class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                @php($opcionesPersonalFiltro = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all())
                <x-selector-personal prefijo="filtro" :opciones="$opcionesPersonalFiltro" etiqueta="Personal" :requerido="false"
                                      :valor-inicial="$filtros['personal_id'] ?? null" />
            </div>

            <div class="col-6 col-lg-2">
                <label for="desde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" name="desde" id="desde" class="form-control @error('desde') is-invalid @enderror" value="{{ $filtros['desde'] ?? '' }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="hasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" name="hasta" id="hasta" class="form-control @error('hasta') is-invalid @enderror" value="{{ $filtros['hasta'] ?? '' }}">
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-outline-oscuro text-nowrap">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <button type="button" class="btn btn-outline-neutro text-nowrap" id="boton_limpiar_filtros_asistencia">Limpiar</button>
            </div>

            @if ($errors->has('desde') || $errors->has('hasta') || $errors->has('personal_id'))
                <div class="col-12 text-danger small">
                    {{ $errors->first('personal_id') ?: ($errors->first('desde') ?: $errors->first('hasta')) }}
                </div>
            @endif
        </form>
    </div>

    <div id="tabla-asistencias">
        @include('panel.personal.asistencias._tabla')
    </div>

    {{-- Modal para crear y editar una asistencia --}}
    <x-modal-crear-editar id="modalAsistencia" titulo="Nueva asistencia" titulo-editar="Editar asistencia" tamano="modal-lg"
                :accion="route('panel.personal.asistencias.store')"
                :base="route('panel.personal.asistencias.index')">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                @php($opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all())
                <x-selector-personal prefijo="asistencia" :opciones="$opcionesPersonal" />
            </div>

            <div class="col-12 col-md-4">
                <label for="asistencia_fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                       id="asistencia_fecha" name="fecha" data-defecto="{{ now()->toDateString() }}"
                       value="{{ old('fecha', now()->toDateString()) }}" required>
                @error('fecha')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="asistencia_hora_marcado" class="form-label">Hora <span class="text-danger">*</span></label>
                <input type="time" class="form-control @error('hora_marcado') is-invalid @enderror"
                       id="asistencia_hora_marcado" name="hora_marcado" value="{{ old('hora_marcado') }}">
                @error('hora_marcado')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="asistencia_turno_visible" class="form-label">Turno</label>
                <input type="text" class="form-control" id="asistencia_turno_visible" value="—" disabled>
                <div class="form-text">Se asigna según la hora.</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="asistencia_tipo_visible" class="form-label">Tipo</label>
                <input type="text" class="form-control" id="asistencia_tipo_visible" value="—" disabled>
                <div class="form-text">Se asigna solo: la primera marca del turno es entrada y la siguiente salida.</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="asistencia_estado" class="form-label">Estado <span class="text-danger">*</span></label>
                <select class="form-select @error('estado') is-invalid @enderror"
                        id="asistencia_estado" name="estado" required>
                    <option value="">Seleccione...</option>
                    @foreach (\App\Models\Asistencia::ESTADOS_MANUALES as $estado)
                        <option value="{{ $estado }}" @selected(old('estado') === $estado)>{{ ucfirst($estado) }}</option>
                    @endforeach
                    <option value="tardanza" disabled>Tardanza (automática)</option>
                </select>
                <div class="form-text">Si está ausente, la hora se deja vacía. La tardanza se marca sola si llega más de 10 minutos tarde.</div>
                @error('estado')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="asistencia_notas" class="form-label">Notas <span class="texto-suave fw-normal">(opcional)</span></label>
                <textarea class="form-control @error('notas') is-invalid @enderror" id="asistencia_notas" name="notas"
                          rows="2" maxlength="500">{{ old('notas') }}</textarea>
                @error('notas')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12" id="resumen_asistencia">
                <div class="rounded-3 border p-3" style="background-color: #F0F9FF; border-color: #BAE6FD !important;">
                    <div class="row g-2 small mb-2">
                        <div class="col-md-6"><strong>Nombre completo:</strong> <span data-resumen="nombre"></span></div>
                        <div class="col-md-6"><strong>DNI:</strong> <span data-resumen="dni"></span></div>
                        <div class="col-md-6"><strong>Email:</strong> <span data-resumen="email"></span></div>
                        <div class="col-md-6"><strong>Teléfono:</strong> <span data-resumen="telefono"></span></div>
                    </div>
                    <div class="small fw-semibold mb-1">Registros del día:</div>
                    <ul class="small mb-2 ps-3" data-resumen="registros"></ul>
                    <div class="alert alert-warning py-1 px-2 small mb-0" data-resumen="aviso"></div>
                </div>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de una asistencia --}}
    <x-modal-detalle id="modalAsistenciaVer" titulo="Detalle de la asistencia">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Personal" campo="personal" ancho="col-12" />
            <x-detalle-campo etiqueta="DNI" campo="dni" />
            <x-detalle-campo etiqueta="Fecha" campo="fecha" />
            <x-detalle-campo etiqueta="Hora de marcado" campo="hora" />
            <x-detalle-campo etiqueta="Tipo" campo="tipo" />
            <x-detalle-campo etiqueta="Turno" campo="turno" />
            <x-detalle-campo etiqueta="Estado" campo="estado" />
            <x-detalle-campo etiqueta="Notas" campo="notas" ancho="col-12" />
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        const RUTA_RESUMEN_ASISTENCIA = "{{ route('panel.personal.asistencias.resumen') }}";
        const selectorPersonalAsistencia = document.getElementById('asistencia_personal_id');
        const inputFechaAsistencia = document.getElementById('asistencia_fecha');
        const inputHoraAsistencia = document.getElementById('asistencia_hora_marcado');
        const tarjetaResumen = document.getElementById('resumen_asistencia');
        const campoTurnoVisible = document.getElementById('asistencia_turno_visible');
        const campoTipoVisible = document.getElementById('asistencia_tipo_visible');
        let solicitudResumen = 0;

        function pintarResumen(datos) {
            tarjetaResumen.querySelector('[data-resumen="nombre"]').textContent = datos.nombre;
            tarjetaResumen.querySelector('[data-resumen="dni"]').textContent = datos.dni;
            tarjetaResumen.querySelector('[data-resumen="email"]').textContent = datos.email;
            tarjetaResumen.querySelector('[data-resumen="telefono"]').textContent = datos.telefono;
            tarjetaResumen.querySelector('[data-resumen="aviso"]').textContent = datos.aviso;

            const lista = tarjetaResumen.querySelector('[data-resumen="registros"]');
            lista.replaceChildren();
            if (datos.registros.length === 0) {
                const vacio = document.createElement('li');
                vacio.textContent = 'No hay registros para este día.';
                lista.appendChild(vacio);
            }
            datos.registros.forEach((registro) => {
                const item = document.createElement('li');
                item.textContent = `${registro.hora} · ${registro.tipo} · ${registro.estado}`;
                lista.appendChild(item);
            });

            campoTurnoVisible.value = datos.turno;
            campoTipoVisible.value = datos.tipo;
            tarjetaResumen.classList.remove('d-none');
        }

        async function actualizarResumen() {
            const solicitud = ++solicitudResumen;

            if (!selectorPersonalAsistencia.value || !inputFechaAsistencia.value) {
                tarjetaResumen.classList.add('d-none');
                campoTurnoVisible.value = '—';
                campoTipoVisible.value = '—';
                return;
            }

            const parametros = new URLSearchParams({ personal_id: selectorPersonalAsistencia.value, fecha: inputFechaAsistencia.value });
            if (inputHoraAsistencia.value) {
                parametros.set('hora_marcado', inputHoraAsistencia.value);
            }

            const respuesta = await fetch(`${RUTA_RESUMEN_ASISTENCIA}?${parametros}`, { headers: { Accept: 'application/json' } });
            if (solicitud === solicitudResumen && respuesta.ok) {
                pintarResumen(await respuesta.json());
            }
        }

        selectorPersonalAsistencia.addEventListener('change', actualizarResumen);
        inputFechaAsistencia.addEventListener('change', actualizarResumen);
        inputHoraAsistencia.addEventListener('change', actualizarResumen);

        /** Filtros de la tabla: se mandan por fetch, sin recargar la página. */
        const formularioFiltros = document.getElementById('formulario_filtros_asistencia');
        const tablaAsistencias = document.getElementById('tabla-asistencias');

        function recargarAsistencias(url) {
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((respuesta) => respuesta.text())
                .then((html) => {
                    tablaAsistencias.innerHTML = html;
                    window.history.replaceState(null, '', url);
                });
        }

        formularioFiltros.addEventListener('submit', (evento) => {
            evento.preventDefault();
            recargarAsistencias(new URL(formularioFiltros.action + '?' + new URLSearchParams(new FormData(formularioFiltros)), window.location.origin));
        });

        document.getElementById('boton_limpiar_filtros_asistencia').addEventListener('click', () => {
            formularioFiltros.reset();
            document.getElementById('filtro_personal_id').value = '';
            document.getElementById('filtro_personal_nombre').value = '';
            recargarAsistencias(formularioFiltros.action);
        });
    </script>
@endpush

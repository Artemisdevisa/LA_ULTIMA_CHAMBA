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
                <x-selector-personal prefijo="filtro" :opciones="$opcionesPersonalFiltro" etiqueta="Personal" :requerido="false" :ayuda="false"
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
                <label for="asistencia_turno_id" class="form-label">Turno</label>
                <select class="form-select" id="asistencia_turno_id" name="turno_id">
                    <option value="">Automático</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" @selected(old('turno_id') == $turno->id)>{{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} a {{ substr($turno->hora_fin, 0, 5) }})</option>
                    @endforeach
                </select>
                <div class="form-text" id="ayuda_turno">Automático: se toma de la hora o de la entrada abierta.</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="asistencia_tipo" class="form-label">Tipo</label>
                <select class="form-select" id="asistencia_tipo" name="tipo">
                    <option value="">Automático</option>
                    <option value="entrada" @selected(old('tipo') === 'entrada')>Entrada</option>
                    <option value="salida" @selected(old('tipo') === 'salida')>Salida</option>
                </select>
                <div class="form-text" id="ayuda_tipo">Automático: la primera marca del día es entrada y la siguiente salida.</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="asistencia_estado_visible" class="form-label">Estado <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="asistencia_estado_visible" value="—" disabled>
                <input type="hidden" name="estado" id="asistencia_estado" value="presente" data-defecto="presente">
                <div class="form-text" id="texto_estado_calculado">Escribe la hora para ver cómo se registrará.</div>
                @error('estado')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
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

@php($turnosParaJs = $turnos->map(fn ($turno) => ['id' => $turno->id, 'nombre' => $turno->nombre, 'inicio' => substr($turno->hora_inicio, 0, 5), 'fin' => substr($turno->hora_fin, 0, 5)])->values()->all())

@push('scripts')
    <script>
        const RUTA_RESUMEN_ASISTENCIA = "{{ route('panel.personal.asistencias.resumen') }}";
        const selectorPersonalAsistencia = document.getElementById('asistencia_personal_id');
        const inputFechaAsistencia = document.getElementById('asistencia_fecha');
        const inputHoraAsistencia = document.getElementById('asistencia_hora_marcado');
        const tarjetaResumen = document.getElementById('resumen_asistencia');
        const selectTurnoAsistencia = document.getElementById('asistencia_turno_id');
        const selectTipoAsistencia = document.getElementById('asistencia_tipo');
        const ayudaTurno = document.getElementById('ayuda_turno');
        const ayudaTipo = document.getElementById('ayuda_tipo');
        let solicitudResumen = 0;
        let tipoCalculado = null;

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

            tipoCalculado = datos.tipo;
            ayudaTurno.textContent = selectTurnoAsistencia.value ? 'Turno elegido a mano.' : `Automático: ${datos.turno}.`;
            ayudaTipo.textContent = selectTipoAsistencia.value ? 'Tipo elegido a mano.' : `Automático: ${datos.tipo}.`;
            tarjetaResumen.classList.remove('d-none');
            actualizarTurnoYEstado();
        }

        async function actualizarResumen() {
            const solicitud = ++solicitudResumen;

            if (!selectorPersonalAsistencia.value || !inputFechaAsistencia.value) {
                tarjetaResumen.classList.add('d-none');
                tipoCalculado = null;
                actualizarTurnoYEstado();
                return;
            }

            const parametros = new URLSearchParams({ personal_id: selectorPersonalAsistencia.value, fecha: inputFechaAsistencia.value });
            if (inputHoraAsistencia.value) {
                parametros.set('hora_marcado', inputHoraAsistencia.value);
            }
            if (selectTurnoAsistencia.value) {
                parametros.set('turno_id', selectTurnoAsistencia.value);
            }
            if (selectTipoAsistencia.value) {
                parametros.set('tipo', selectTipoAsistencia.value);
            }

            const respuesta = await fetch(`${RUTA_RESUMEN_ASISTENCIA}?${parametros}`, { headers: { Accept: 'application/json' } });
            if (solicitud === solicitudResumen && respuesta.ok) {
                pintarResumen(await respuesta.json());
            }
        }

        selectorPersonalAsistencia.addEventListener('change', actualizarResumen);
        inputFechaAsistencia.addEventListener('change', actualizarResumen);
        inputHoraAsistencia.addEventListener('change', actualizarResumen);
        selectTurnoAsistencia.addEventListener('change', actualizarResumen);
        selectTipoAsistencia.addEventListener('change', actualizarResumen);

        /** Turnos y tolerancia que usa el servidor, para mostrar en vivo el turno y el estado. */
        const turnosAsistencia = @json($turnosParaJs);
        const toleranciaAsistencia = {{ $toleranciaTardanza }};
        const selectEstadoAsistencia = document.getElementById('asistencia_estado');
        const textoEstadoCalculado = document.getElementById('texto_estado_calculado');

        function aMinutos(hora) {
            const [horas, minutos] = hora.split(':').map(Number);
            return horas * 60 + minutos;
        }

        function turnoDeLaHora(hora) {
            const minutos = aMinutos(hora);

            return turnosAsistencia.find((turno) => {
                const inicio = aMinutos(turno.inicio);
                const fin = aMinutos(turno.fin);

                return inicio <= fin ? minutos >= inicio && minutos < fin : minutos >= inicio || minutos < fin;
            });
        }

        const campoEstadoVisible = document.getElementById('asistencia_estado_visible');

        function actualizarTurnoYEstado() {
            // Al editar, el modal puede traer "tardanza": el estado lo calcula el servidor, aquí solo se muestra.
            selectEstadoAsistencia.value = 'presente';

            const hora = inputHoraAsistencia.value;
            const turnoElegido = turnosAsistencia.find((turno) => String(turno.id) === selectTurnoAsistencia.value);
            const turno = turnoElegido ?? (hora ? turnoDeLaHora(hora) : null);

            if (!turno || !hora || !tipoCalculado) {
                campoEstadoVisible.value = '—';
                textoEstadoCalculado.textContent = 'Escribe la hora para ver cómo se registrará.';
                return;
            }

            if (tipoCalculado !== 'Entrada') {
                campoEstadoVisible.value = 'Presente';
                textoEstadoCalculado.textContent = 'Es una salida: se registrará como Presente.';
                return;
            }

            const minutosTarde = (aMinutos(hora) - aMinutos(turno.inicio) + 1440) % 1440;
            const tarde = minutosTarde > toleranciaAsistencia;
            campoEstadoVisible.value = tarde ? 'Tardanza' : 'Presente';
            textoEstadoCalculado.textContent = tarde
                ? `Llega ${minutosTarde} min después del inicio del turno (la tolerancia es de ${toleranciaAsistencia} min).`
                : 'Llega dentro de la tolerancia.';
        }

        inputHoraAsistencia.addEventListener('input', actualizarTurnoYEstado);
        inputHoraAsistencia.addEventListener('change', actualizarTurnoYEstado);
        selectEstadoAsistencia.addEventListener('change', actualizarTurnoYEstado);
        document.getElementById('modalAsistencia').addEventListener('show.bs.modal', actualizarTurnoYEstado);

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
            document.getElementById('desde').value = '';
            document.getElementById('hasta').value = '';
            // Se envían las fechas vacías para que se vean todas (sin ellas, el listado volvería a mostrar hoy).
            recargarAsistencias(`${formularioFiltros.action}?${new URLSearchParams(new FormData(formularioFiltros))}`);
        });
    </script>
@endpush

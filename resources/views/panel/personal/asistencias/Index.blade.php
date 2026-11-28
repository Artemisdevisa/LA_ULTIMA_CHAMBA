@extends('layouts.panel')

@section('title', 'Asistencias - RECOLECTA')
@section('greeting', 'Asistencias')
@section('role', 'Asistencia diaria del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro text-nowrap"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde text-nowrap" id="btnNuevaAsistencia"><i class="bi bi-plus-lg me-1"></i> Nueva Asistencia</button>
    </div>

    {{-- ============ FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.personal.asistencias.index') }}" id="formulario_filtros_asistencia" class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                @php
                    $opcionesPersonalFiltro = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all();
                @endphp
                <x-selector-personal prefijo="filtro" :opciones="$opcionesPersonalFiltro" etiqueta="Personal" :requerido="false" :ayuda="false"
                                      :valor-inicial="$filtros['personal_id'] ?? null" />
            </div>

            <div class="col-6 col-lg-2">
                <label for="desde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" name="desde" id="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="hasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-outline-oscuro text-nowrap"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                <button type="button" class="btn btn-outline-neutro text-nowrap" id="boton_limpiar_filtros_asistencia">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaAsistencias" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Hora</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Turno</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.personal.asistencias._Modal')

    <x-modal-detalle id="modalAsistenciaVer" titulo="Detalle de la asistencia">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Personal" campo="personal" ancho="col-12" />
            <x-detalle-campo etiqueta="DNI" campo="dni" />
            <x-detalle-campo etiqueta="Fecha" campo="fecha_texto" />
            <x-detalle-campo etiqueta="Hora de marcado" campo="hora" />
            <x-detalle-campo etiqueta="Tipo" campo="tipo_texto" />
            <x-detalle-campo etiqueta="Turno" campo="turno_nombre" />
            <x-detalle-campo etiqueta="Estado" campo="estado_texto" />
            <x-detalle-campo etiqueta="Notas" campo="notas_texto" ancho="col-12" />
        </div>
    </x-modal-detalle>
@endsection

@php
    $turnosParaJs = $turnos->map(fn ($turno) => ['id' => $turno->id, 'nombre' => $turno->nombre, 'inicio' => substr($turno->hora_inicio, 0, 5), 'fin' => substr($turno->hora_fin, 0, 5)])->values()->all();
@endphp

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const RUTA_RESUMEN_ASISTENCIA = @json(route('panel.personal.asistencias.resumen'));
            const selectorPersonalAsistencia = document.getElementById('asistencia_personal_id');
            const nombrePersonalAsistencia = document.getElementById('asistencia_personal_nombre');
            const inputFechaAsistencia = document.getElementById('asistencia_fecha');
            const inputHoraAsistencia = document.getElementById('asistencia_hora_marcado');
            const tarjetaResumen = document.getElementById('resumen_asistencia');
            const selectTurnoAsistencia = document.getElementById('asistencia_turno_id');
            const selectTipoAsistencia = document.getElementById('asistencia_tipo');
            const ayudaTurno = document.getElementById('ayuda_turno');
            const ayudaTipo = document.getElementById('ayuda_tipo');
            const campoEstadoVisible = document.getElementById('asistencia_estado_visible');
            const selectEstadoAsistencia = document.getElementById('asistencia_estado');
            const textoEstadoCalculado = document.getElementById('texto_estado_calculado');
            const campoId = document.getElementById('asistencia_id');
            let solicitudResumen = 0;
            let tipoCalculado = null;

            const clasesEstado = { presente: 'estado-activo', tardanza: 'estado-ambar', ausente: 'estado-rojo' };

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
                    // Sin persona elegida no hay "automático" que calcular: se vuelve al texto de ayuda original.
                    ayudaTurno.textContent = 'Automático: se toma de la hora o de la entrada abierta.';
                    ayudaTipo.textContent = 'Automático: la primera marca del día es entrada y la siguiente salida.';
                    actualizarTurnoYEstado();
                    return;
                }

                const parametros = new URLSearchParams({ personal_id: selectorPersonalAsistencia.value, fecha: inputFechaAsistencia.value });
                if (inputHoraAsistencia.value) parametros.set('hora_marcado', inputHoraAsistencia.value);
                if (selectTurnoAsistencia.value) parametros.set('turno_id', selectTurnoAsistencia.value);
                if (selectTipoAsistencia.value) parametros.set('tipo', selectTipoAsistencia.value);

                const respuesta = await fetch(`${RUTA_RESUMEN_ASISTENCIA}?${parametros}`, { headers: { Accept: 'application/json' } });
                if (solicitud === solicitudResumen && respuesta.ok) pintarResumen(await respuesta.json());
            }

            [selectorPersonalAsistencia, inputFechaAsistencia, inputHoraAsistencia, selectTurnoAsistencia, selectTipoAsistencia]
                .forEach((campo) => campo.addEventListener('change', actualizarResumen));

            /** Turnos y tolerancia que usa el servidor, para mostrar en vivo el turno y el estado. */
            const turnosAsistencia = @json($turnosParaJs);
            const toleranciaAsistencia = {{ $toleranciaTardanza }};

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

            /** Filtros de la tabla: se piden al servidor sin recargar la página. */
            const formularioFiltros = document.getElementById('formulario_filtros_asistencia');

            const ui = T.iniciar({
                tabla: '#tablaAsistencias', formulario: '#formularioAsistencia', modal: '#modalAsistencia',
                botonNuevo: '#btnNuevaAsistencia', campoId: 'asistencia_id', modulo: 'personal-asistencias',
                ruta: @json(route('panel.personal.asistencias.index')),
                parametros: () => `?${new URLSearchParams(new FormData(formularioFiltros))}`,
                tituloNuevo: 'Nueva asistencia', tituloEditar: 'Editar asistencia', tituloEliminar: '¿Eliminar asistencia?',
                erroresIniciales: @json($errors->all()),
                orden: [[2, 'desc']],
                columnas: [
                    { data: 'personal', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'dni', render: DataTable.render.text(), className: 'texto-suave' },
                    { data: 'fecha_orden', render: (valor, tipo, fila) => tipo === 'display' ? fila.fecha_texto : (tipo === 'filter' ? `${fila.fecha_texto} ${valor}` : valor), className: 'text-nowrap' },
                    { data: 'hora' },
                    { data: 'tipo_texto' },
                    { data: 'turno_nombre', render: DataTable.render.text() },
                    { data: 'estado', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<span class="estado ${clasesEstado[valor] ?? 'estado-gris'}">${fila.estado_texto}</span>` : fila.estado_texto },
                    { data: null, render: T.acciones(false, true, 'personal-asistencias'), orderable: false, searchable: false },
                ],
                alAbrir: (fila) => {
                    const editando = Boolean(fila);
                    // La persona solo se elige al crear: una asistencia editada conserva la suya
                    selectorPersonalAsistencia.disabled = editando;
                    nombrePersonalAsistencia.disabled = editando;
                    if (!editando) {
                        // Nueva asistencia: formulario.reset() no garantiza vaciar este campo si una
                        // apertura anterior quedó con errores (old() lo deja como valor "por defecto").
                        selectorPersonalAsistencia.value = '';
                    }
                    selectorPersonalAsistencia.dispatchEvent(new Event('change'));
                    if (!editando) {
                        // Nueva asistencia: la hora por defecto es la de ahora, no la de cuando cargó la página.
                        inputHoraAsistencia.value = new Date().toTimeString().slice(0, 5);
                    }
                    tipoCalculado = null;
                    actualizarTurnoYEstado();
                },
                alRestaurar: () => {
                    selectorPersonalAsistencia.disabled = campoId.value !== '';
                    nombrePersonalAsistencia.disabled = campoId.value !== '';
                    selectorPersonalAsistencia.dispatchEvent(new Event('change'));
                },
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalAsistenciaVer');
                    llenarCampos(ventana, fila);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });

            function recargarAsistencias() {
                window.history.replaceState(null, '', `${formularioFiltros.action}?${new URLSearchParams(new FormData(formularioFiltros))}`);
                ui.tabla.ajax.reload();
            }

            formularioFiltros.addEventListener('submit', (evento) => {
                evento.preventDefault();
                recargarAsistencias();
            });

            document.getElementById('boton_limpiar_filtros_asistencia').addEventListener('click', () => {
                document.getElementById('filtro_personal_id').value = '';
                document.getElementById('filtro_personal_nombre').value = '';
                document.getElementById('desde').value = '';
                document.getElementById('hasta').value = '';
                // Se envían las fechas vacías para que se vean todas (sin ellas, el listado volvería a mostrar hoy).
                recargarAsistencias();
            });
        })();
    </script>
@endpush

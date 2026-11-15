@extends('layouts.panel')

@section('title', 'Dashboard de Programaciones - RECOLECTA')
@section('greeting', 'Dashboard de Programaciones')
@section('role', 'Recorridos de hoy, '.ucfirst(now()->locale('es')->dayName).' '.now()->format('d/m/Y').': asistencia del personal e intercambios del día')

@section('content')

    {{-- Resumen del día + accesos rápidos --}}
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <h2 class="h6 fw-semibold texto-suave text-uppercase mb-0" style="letter-spacing: .05em;">Resumen de hoy</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('panel.programaciones.index') }}" class="btn btn-sm btn-outline-neutro">
                <i class="bi bi-calendar3 me-1"></i> Programaciones
            </a>
            <a href="{{ route('panel.cambios.historial.index') }}" class="btn btn-sm btn-outline-verde">
                <i class="bi bi-arrow-left-right me-1"></i> Gestión de Cambios
            </a>
        </div>
    </div>

    {{-- Contadores del día (componente compartido x-tarjeta-metrica) --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Recorridos de Hoy" :valor="$totalDias" icono="bi-calendar-check">
                <i class="bi bi-layers me-1"></i> Registros en detalle del día
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Completos" :valor="$completos" icono="bi-check2-circle" color="verde">
                <span class="text-success fw-semibold">{{ $totalDias > 0 ? round(($completos / $totalDias) * 100, 1) : 0 }}%</span>
                con todo el personal presente
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Incompletos" :valor="$incompletos" icono="bi-clock-history" color="ambar">
                <i class="bi bi-exclamation-circle me-1"></i> Les falta personal presente
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Personal Faltante" :valor="$personalFaltante" icono="bi-person-x" color="rojo">
                <i class="bi bi-shield-exclamation me-1"></i> Personas que faltan hoy
            </x-tarjeta-metrica>
        </div>
    </div>

    {{-- Filtros de Búsqueda --}}
    <div class="tarjeta p-3 mb-4">
        <form method="GET" action="{{ route('panel.dashboard') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-4">
                <label for="filtro-turno" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-clock me-1 text-muted"></i> Turno:
                </label>
                <select name="turno_id" id="filtro-turno" class="form-select form-select-sm">
                    <option value="">Todos los turnos</option>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->id }}" {{ (string) $turnoId === (string) $turno->id ? 'selected' : '' }}>
                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin ?? $turno->hora_termino, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-4">
                <label for="filtro-estado" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-funnel me-1 text-muted"></i> Visualización:
                </label>
                <select name="estado" id="filtro-estado" class="form-select form-select-sm">
                    <option value="" {{ ! in_array($filtroEstado, ['atencion', 'completos'], true) ? 'selected' : '' }}>Todos los de hoy</option>
                    <option value="atencion" {{ $filtroEstado === 'atencion' ? 'selected' : '' }}>Requieren atención (falta personal)</option>
                    <option value="completos" {{ $filtroEstado === 'completos' ? 'selected' : '' }}>Solo completos</option>
                </select>
            </div>

            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-verde btn-sm flex-grow-1">
                    <i class="bi bi-search me-1"></i> Buscar
                </button>
                <a href="{{ route('panel.dashboard') }}" class="btn btn-outline-neutro btn-sm" title="Limpiar filtros">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Tarjetas de Programaciones que Requieren Atención --}}
    <div class="tarjeta p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-0">
                    @if ($filtroEstado === 'atencion')
                        <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Recorridos de Hoy que Requieren Atención
                    @elseif ($filtroEstado === 'completos')
                        <i class="bi bi-check-circle-fill text-success me-2"></i>Recorridos de Hoy Completos
                    @else
                        <i class="bi bi-truck me-2 text-success"></i>Recorridos de Hoy
                    @endif
                </h5>
                <p class="small texto-suave mb-0">
                    Una tarjeta por cada recorrido de hoy. Presentes según la asistencia marcada hoy.
                </p>
            </div>
            <span class="estado estado-inactivo flex-shrink-0">
                {{ $diasAtencion->count() }} {{ $diasAtencion->count() === 1 ? 'recorrido' : 'recorridos' }}
            </span>
        </div>

        @if ($diasAtencion->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                <h6 class="fw-bold mb-1">¡Todo en orden!</h6>
                <p class="small texto-suave mb-0">
                    No hay recorridos de hoy para los filtros seleccionados.
                </p>
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                @foreach ($diasAtencion as $dia)
                    @php
                        $prog = $dia->programacion;
                        $completo = $dia->faltantes === 0;
                    @endphp
                    <div class="col">
                        <div class="tarjeta h-100 d-flex flex-column">
                            {{-- Zona y si tiene todo el personal --}}
                            <div class="d-flex justify-content-between align-items-start gap-2 p-3 border-bottom">
                                <div class="overflow-hidden">
                                    <div class="fw-semibold text-truncate" title="{{ $prog->zona?->nombre }}">
                                        <i class="bi bi-geo-alt text-success me-1"></i>{{ $prog->zona?->nombre ?? 'Zona #'.$prog->zona_id }}
                                    </div>
                                    <div class="small texto-suave">
                                        Programación #{{ $prog->id }}
                                        @if ($dia->estado !== 'pendiente')
                                            &middot; {{ ucfirst(str_replace('_', ' ', $dia->estado)) }}
                                        @endif
                                    </div>
                                </div>
                                <span class="estado {{ $completo ? 'estado-activo' : 'estado-alerta' }} flex-shrink-0">
                                    {{ $completo ? 'Completo' : 'Incompleto' }}
                                </span>
                            </div>

                            <div class="p-3 d-flex flex-column gap-3 flex-grow-1">
                                <div class="row g-2">
                                    <div class="col-4">
                                        <div class="dato-recorrido">
                                            <div class="etiqueta">Turno</div>
                                            <div class="fw-semibold small text-truncate">{{ $prog->turno?->nombre ?? '—' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="dato-recorrido">
                                            <div class="etiqueta">Grupo</div>
                                            <div class="fw-semibold small text-truncate" title="{{ $prog->grupo?->nombre }}">{{ $prog->grupo?->nombre ?? 'Sin grupo' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="dato-recorrido">
                                            <div class="etiqueta">Vehículo</div>
                                            <div class="fw-semibold small text-truncate">{{ $prog->vehiculo?->placa ?? '—' }}</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="avatar-iniciales d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: .9rem;">
                                        <i class="bi bi-person-badge"></i>
                                    </span>
                                    <div class="overflow-hidden">
                                        <div class="fw-semibold text-truncate">{{ $dia->conductor?->nombre_completo ?? 'Sin conductor' }}</div>
                                        <div class="texto-suave">Conductor &middot; {{ $dia->ayudantes->count() }} {{ $dia->ayudantes->count() === 1 ? 'ayudante' : 'ayudantes' }}</div>
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="conteo-personal {{ $dia->cantidad_presentes > 0 ? 'conteo-presentes' : 'conteo-cero' }}">
                                            <i class="bi bi-person-check"></i>{{ $dia->cantidad_presentes }} presentes
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="conteo-personal {{ $dia->faltantes > 0 ? 'conteo-faltantes' : 'conteo-cero' }}">
                                            <i class="bi bi-person-x"></i>{{ $dia->faltantes }} {{ $dia->faltantes === 1 ? 'falta' : 'faltan' }}
                                        </div>
                                    </div>
                                </div>

                                <button type="button" class="btn btn-sm {{ $dia->estado === 'pendiente' ? 'btn-verde' : 'btn-outline-neutro' }} w-100 mt-auto btn-asignar-personal" data-id="{{ $dia->id }}">
                                    <i class="bi {{ $dia->estado === 'pendiente' ? 'bi-arrow-left-right' : 'bi-eye' }} me-1"></i>
                                    {{ $dia->estado === 'pendiente' ? 'Intercambiar personal' : 'Ver personal' }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        @endif
    </div>

    {{-- Modal Intercambiar Personal del Día --}}
    <div class="modal fade" id="modalAsignarPersonal" tabindex="-1" aria-labelledby="modalAsignarPersonalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalAsignarPersonalLabel">
                        <i class="bi bi-arrow-left-right text-success me-2"></i>Personal del Día - Programación #<span id="txt-prog-id"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Loader --}}
                    <div id="modal-asignar-loading" class="text-center py-5">
                        <div class="spinner-border text-success" role="status">
                            <span class="visually-hidden">Cargando personal...</span>
                        </div>
                        <p class="small texto-suave mt-2">Buscando personal con asistencia marcada hoy...</p>
                    </div>

                    {{-- Contenido del Modal --}}
                    <div id="modal-asignar-contenido" style="display: none;">
                        <div class="alert alert-light border d-flex flex-wrap gap-3 align-items-center mb-4 py-2 px-3">
                            <div>
                                <span class="texto-suave small d-block">Zona:</span>
                                <strong id="txt-prog-zona">—</strong>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <span class="texto-suave small d-block">Turno:</span>
                                <strong id="txt-prog-turno">—</strong>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <span class="texto-suave small d-block">Fecha:</span>
                                <strong id="txt-prog-fecha">—</strong>
                            </div>
                        </div>

                        <div id="aviso-iniciado" class="alert alert-warning py-2 px-3 small d-none">
                            <i class="bi bi-lock me-1"></i> Este recorrido ya se inició: su personal ya no se puede cambiar.
                        </div>

                        <form id="formAsignarPersonal">
                            {{-- Conductor: solo se cambia por otro Conductor --}}
                            <div class="card p-3 mb-3 border">
                                <label for="select-conductor" class="form-label fw-bold small text-uppercase mb-1">
                                    <i class="bi bi-person-badge text-success me-1"></i> Conductor
                                </label>
                                <select id="select-conductor" class="form-select form-select-sm">
                                    <option value="">-- Sin conductor --</option>
                                </select>
                            </div>

                            {{-- Ayudantes: solo se cambian por otros Ayudantes --}}
                            <div class="card p-3 mb-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold small text-uppercase mb-0">
                                        <i class="bi bi-people-fill text-success me-1"></i> Ayudantes
                                    </label>
                                    <span class="small badge bg-light text-muted border" id="badge-max-ayudantes"></span>
                                </div>
                                <div id="contenedor-selects-ayudantes" class="d-flex flex-column gap-2"></div>
                            </div>

                            <div class="alert alert-info py-2 px-3 small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Solo aparece personal de la misma función (Conductor o Ayudante) que marcó asistencia hoy y no está en otro recorrido de este turno.
                                El cambio es solo para este día; la programación general no cambia.
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-neutro btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-verde btn-sm" id="btn-guardar-asignacion">
                        <i class="bi bi-check-lg me-1"></i> Guardar Intercambio
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const modal = new bootstrap.Modal('#modalAsignarPersonal');
    const loadingEl = document.getElementById('modal-asignar-loading');
    const contenidoEl = document.getElementById('modal-asignar-contenido');
    const selectConductor = document.getElementById('select-conductor');
    const contenedorAyudantes = document.getElementById('contenedor-selects-ayudantes');
    const avisoIniciado = document.getElementById('aviso-iniciado');
    const btnGuardar = document.getElementById('btn-guardar-asignacion');
    const textoGuardar = btnGuardar.innerHTML;
    const urlDisponibles = @json(route('panel.dashboard.personal-disponible', ['recorrido' => '__ID__']));
    const urlAsignar = @json(route('panel.dashboard.asignar-personal', ['recorrido' => '__ID__']));
    let recorridoActualId = null;

    // Arma un <select>: primero quien está ahora (marcado si no vino hoy), luego los disponibles de su misma función
    function llenarSelect(select, actual, disponibles, textoVacio) {
        select.innerHTML = '';
        select.add(new Option(textoVacio, ''));
        if (actual && !disponibles.some((p) => p.id === actual.id)) {
            select.add(new Option(`${actual.nombre} (actual — ${actual.presente ? 'presente' : 'sin asistencia hoy'})`, actual.id));
        }
        disponibles.forEach((p) => select.add(new Option(`${p.nombre_completo} (DNI: ${p.dni}) — presente`, p.id)));
        select.value = actual ? actual.id : '';
    }

    document.querySelectorAll('.btn-asignar-personal').forEach((boton) => {
        boton.addEventListener('click', async function () {
            recorridoActualId = this.dataset.id;
            loadingEl.style.display = 'block';
            contenidoEl.style.display = 'none';
            btnGuardar.disabled = true;
            modal.show();

            try {
                const respuesta = await fetch(urlDisponibles.replace('__ID__', recorridoActualId), { headers: { 'Accept': 'application/json' } });
                if (!respuesta.ok) {
                    throw new Error('No se pudo cargar el personal del día.');
                }
                const datos = await respuesta.json();
                const dia = datos.recorrido;

                document.getElementById('txt-prog-id').textContent = dia.programacion_id;
                document.getElementById('txt-prog-zona').textContent = dia.zona;
                document.getElementById('txt-prog-turno').textContent = dia.turno;
                document.getElementById('txt-prog-fecha').textContent = dia.fecha;
                document.getElementById('badge-max-ayudantes').textContent = `Capacidad: hasta ${dia.max_ayudantes} ayudantes`;

                llenarSelect(selectConductor, dia.conductor_actual, datos.conductores_disponibles, '-- Sin conductor --');

                contenedorAyudantes.innerHTML = '';
                for (let i = 0; i < dia.max_ayudantes; i++) {
                    const grupo = document.createElement('div');
                    grupo.className = 'input-group input-group-sm';
                    const etiqueta = document.createElement('span');
                    etiqueta.className = 'input-group-text';
                    etiqueta.textContent = `Ayudante #${i + 1}:`;
                    const select = document.createElement('select');
                    select.className = 'form-select select-ayudante-item';
                    llenarSelect(select, dia.ayudantes_actuales[i] ?? null, datos.ayudantes_disponibles, '-- Sin ayudante --');
                    grupo.append(etiqueta, select);
                    contenedorAyudantes.appendChild(grupo);
                }

                // Un recorrido ya iniciado solo se puede ver
                const editable = dia.estado === 'pendiente';
                avisoIniciado.classList.toggle('d-none', editable);
                contenidoEl.querySelectorAll('select').forEach((s) => { s.disabled = !editable; });
                btnGuardar.classList.toggle('d-none', !editable);

                loadingEl.style.display = 'none';
                contenidoEl.style.display = 'block';
                btnGuardar.disabled = !editable;
            } catch (error) {
                loadingEl.style.display = 'none';
                modal.hide();
                Swal.fire({ icon: 'error', title: 'No se pudo completar la operación', text: error.message });
            }
        });
    });

    btnGuardar.addEventListener('click', async function () {
        if (!recorridoActualId) return;

        const conductorId = selectConductor.value ? parseInt(selectConductor.value) : null;
        const ayudantes = [...document.querySelectorAll('.select-ayudante-item')]
            .filter((s) => s.value)
            .map((s) => parseInt(s.value));

        if (conductorId && ayudantes.includes(conductorId)) {
            Swal.fire({ icon: 'warning', title: 'Personal duplicado', text: 'El conductor no puede ser también ayudante.' });
            return;
        }
        if (new Set(ayudantes).size !== ayudantes.length) {
            Swal.fire({ icon: 'warning', title: 'Ayudantes duplicados', text: 'Elegiste al mismo ayudante en más de una casilla.' });
            return;
        }

        btnGuardar.disabled = true;
        btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

        try {
            const respuesta = await fetch(urlAsignar.replace('__ID__', recorridoActualId), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ conductor_id: conductorId, ayudantes: ayudantes }),
            });
            const datos = await respuesta.json().catch(() => ({}));

            if (!respuesta.ok || !datos.success) {
                const errores = datos.errores ?? Object.values(datos.errors ?? {}).flat();
                Swal.fire({ icon: 'error', title: 'No se pudo guardar', text: errores.join(' ') || datos.message || 'No se pudo guardar el intercambio.' });
                return;
            }

            modal.hide();
            await Swal.fire({ icon: 'success', title: datos.message, timer: 1600, showConfirmButton: false });
            window.location.reload();
        } catch (error) {
            Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo conectar con el servidor.' });
        } finally {
            btnGuardar.disabled = false;
            btnGuardar.innerHTML = textoGuardar;
        }
    });
});
</script>
@endpush

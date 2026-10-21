@extends('layouts.panel')

@section('title', 'Vacaciones - RECOLECTA')
@section('greeting', 'Vacaciones')
@section('role', 'Vacaciones del personal nombrado y permanente')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <x-buscador-en-vivo contenedor="tabla-vacaciones" :accion="route('panel.personal.vacaciones.index')"
                                    :valor="$busqueda" placeholder="Buscar por nombre o DNI" />
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" data-crear="modalVacacion">
                    <i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones
                </button>
            </div>
        </div>
    </div>

    <div id="tabla-vacaciones">
        @include('panel.personal.vacaciones._tabla')
    </div>

    {{-- Modal para crear y editar vacaciones --}}
    <x-modal-crear-editar id="modalVacacion" titulo="Nuevas vacaciones" titulo-editar="Editar vacaciones" tamano="modal-lg"
                :accion="route('panel.personal.vacaciones.store')"
                :base="route('panel.personal.vacaciones.index')">

        <div class="row g-3">
            <div class="col-12 col-md-8">
                @php($opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all())
                <x-selector-personal prefijo="vacacion" :opciones="$opcionesPersonal" />
                <div class="form-text">Solo el personal nombrado o con contrato permanente.</div>
            </div>

            <div class="col-12 col-md-4">
                <label for="vacacion_anio" class="form-label">Año <span class="text-danger">*</span></label>
                <input type="number" class="form-control @error('anio') is-invalid @enderror"
                       id="vacacion_anio" name="anio" data-defecto="{{ now()->year }}"
                       value="{{ old('anio', now()->year) }}" required>
                @error('anio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vacacion_dias_solicitados" class="form-label">Días solicitados <span class="text-danger">*</span></label>
                <input type="number" min="1" max="{{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }}"
                       class="form-control @error('dias_solicitados') is-invalid @enderror"
                       id="vacacion_dias_solicitados" name="dias_solicitados" value="{{ old('dias_solicitados') }}" required>
                @error('dias_solicitados')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vacacion_fecha_inicio" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                       id="vacacion_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vacacion_fecha_fin" class="form-label">Fecha de fin</label>
                <input type="date" class="form-control" id="vacacion_fecha_fin" value="" disabled>
                <div class="form-text">Se calcula sola: inicio + días solicitados.</div>
            </div>

            <div class="col-12 col-md-6">
                <div class="alert alert-light border mb-0 py-2 h-100 d-flex align-items-center" id="resumen_dias">
                    Elige los días y el inicio: el fin y el saldo se calculan solos (máximo 30 por año).
                </div>
            </div>

            <div class="col-12">
                <label for="vacacion_notas" class="form-label">Notas <span class="texto-suave fw-normal">(opcional)</span></label>
                <textarea class="form-control @error('notas') is-invalid @enderror"
                          id="vacacion_notas" name="notas" rows="3" maxlength="500"
                          placeholder="Observaciones o comentarios sobre la solicitud...">{{ old('notas') }}</textarea>
                @error('notas')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="alert alert-warning py-2 mb-0">
                    <strong>Importante:</strong>
                    <ul class="mb-0 ps-3">
                        <li>Solo personal <strong>nombrado</strong> y con <strong>contrato permanente</strong> puede solicitar vacaciones.</li>
                        <li>No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes.</li>
                        <li>Las solicitudes pendientes pueden ser editadas o eliminadas; las ya aprobadas o rechazadas quedan como constancia.</li>
                    </ul>
                </div>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de las vacaciones --}}
    <x-modal-detalle id="modalVacacionVer" titulo="Detalle de las vacaciones">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Personal" campo="personal" ancho="col-12" />
            <x-detalle-campo etiqueta="Año" campo="anio" />
            <x-detalle-campo etiqueta="Estado" campo="estado" />
            <x-detalle-campo etiqueta="Fecha de solicitud" campo="solicitud" />
            <x-detalle-campo etiqueta="Periodo" campo="periodo" />
            <x-detalle-campo etiqueta="Días solicitados" campo="programados" />
            <x-detalle-campo etiqueta="Saldo del año tras esta solicitud" campo="pendientes" />
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        const MAXIMO_DIAS = {{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }};
        const USO_ANUAL = @json($usoAnual);
        const inputInicio = document.getElementById('vacacion_fecha_inicio');
        const inputFin = document.getElementById('vacacion_fecha_fin');
        const inputDias = document.getElementById('vacacion_dias_solicitados');
        const selectPersonal = document.getElementById('vacacion_personal_id');
        const inputAnio = document.getElementById('vacacion_anio');
        const resumenDias = document.getElementById('resumen_dias');
        const textoInicial = resumenDias.textContent;

        /** Solo aplica al crear: al editar no sabemos cuántos de esos días ya aprobados son del propio registro. */
        function diasYaUsados() {
            const formulario = inputInicio.form;
            const editando = formulario.elements['registro_id'].value !== '';

            if (editando || !selectPersonal.value || !inputAnio.value) {
                return null;
            }

            return (USO_ANUAL[selectPersonal.value] ?? {})[inputAnio.value] ?? 0;
        }

        function calcularResumenDeDias() {
            const dias = parseInt(inputDias.value, 10);

            if (!inputInicio.value || !dias || dias < 1) {
                inputFin.value = '';
                resumenDias.textContent = textoInicial;
                return;
            }

            const fin = new Date(`${inputInicio.value}T00:00:00`);
            fin.setDate(fin.getDate() + dias - 1);
            inputFin.value = fin.toISOString().slice(0, 10);

            const usados = diasYaUsados();

            if (usados !== null && usados + dias > MAXIMO_DIAS) {
                resumenDias.textContent = `Esta persona ya tiene ${usados} de ${MAXIMO_DIAS} días aprobados ese año; esta solicitud de ${dias} días se pasaría del máximo.`;
            } else if (usados === null) {
                resumenDias.textContent = `Termina el ${inputFin.value}.`;
            } else {
                resumenDias.textContent = `Termina el ${inputFin.value} · Quedarían ${MAXIMO_DIAS - usados - dias} días si se aprueba.`;
            }
        }

        inputInicio.addEventListener('change', calcularResumenDeDias);
        inputDias.addEventListener('input', calcularResumenDeDias);
        inputDias.addEventListener('change', calcularResumenDeDias);
        selectPersonal.addEventListener('change', calcularResumenDeDias);
        inputAnio.addEventListener('change', calcularResumenDeDias);
        calcularResumenDeDias();

        // Confirmaciones SweetAlert2 para Aprobar y Rechazar vacaciones
        document.addEventListener('click', (evento) => {
            const btnAprobar = evento.target.closest('[data-aprobar-vacacion]');
            if (btnAprobar) {
                evento.preventDefault();
                const form = btnAprobar.closest('form');
                const persona = btnAprobar.dataset.persona || 'el empleado';
                const dias = btnAprobar.dataset.dias || '';

                Swal.fire({
                    title: '¿Aprobar vacaciones?',
                    text: `Se aprobará la solicitud de ${dias} días para ${persona} y se descontarán de su saldo disponible.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, aprobar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#16A34A',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        form.submit();
                    }
                });
                return;
            }

            const btnRechazar = evento.target.closest('[data-rechazar-vacacion]');
            if (btnRechazar) {
                evento.preventDefault();
                const form = btnRechazar.closest('form');
                const persona = btnRechazar.dataset.persona || 'el empleado';

                Swal.fire({
                    title: '¿Rechazar vacaciones?',
                    text: `La solicitud de ${persona} pasará a estado Rechazada sin descontar días.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, rechazar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#DC2626',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        form.submit();
                    }
                });
                return;
            }
        });
    </script>
@endpush

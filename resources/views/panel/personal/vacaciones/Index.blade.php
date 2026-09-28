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
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde" data-crear="modalVacacion">
                <i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones
            </button>
        </div>
    </div>

    {{-- ============ TABLA DE VACACIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">Año</th>
                        <th scope="col">Días programados</th>
                        <th scope="col">Días pendientes</th>
                        <th scope="col">Periodo</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vacaciones as $vacacion)
                        <tr>
                            <td class="fw-bold">{{ $vacacion->personal->nombre_completo }}</td>
                            <td>{{ $vacacion->anio }}</td>
                            <td>{{ $vacacion->dias_programados }}</td>
                            <td>{{ $vacacion->dias_pendientes }}</td>
                            <td>
                                @if ($vacacion->fecha_inicio)
                                    {{ $vacacion->fecha_inicio->format('d/m/Y') }} - {{ $vacacion->fecha_fin->format('d/m/Y') }}
                                @else
                                    <span class="texto-suave">Sin fechas</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalVacacionVer" :registro="[
                                        'personal' => $vacacion->personal->nombre_completo,
                                        'anio' => $vacacion->anio,
                                        'programados' => $vacacion->dias_programados,
                                        'pendientes' => $vacacion->dias_pendientes,
                                        'periodo' => $vacacion->fecha_inicio
                                            ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
                                            : 'Sin fechas',
                                    ]" />

                                    <x-boton-editar modal="modalVacacion" :registro="$vacacion" />

                                    <x-boton-eliminar :ruta="route('panel.personal.vacaciones.destroy', $vacacion)"
                                                      :nombre="'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center texto-suave py-4">No hay vacaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $vacaciones->links() }}
    </div>

    {{-- Modal para crear y editar vacaciones --}}
    <x-modal-crear-editar id="modalVacacion" titulo="Nuevas vacaciones" titulo-editar="Editar vacaciones" tamano="modal-lg"
                :accion="route('panel.personal.vacaciones.store')"
                :base="route('panel.personal.vacaciones.index')">

        <div class="row g-3">
            <div class="col-12 col-md-8">
                <label for="vacacion_personal_id" class="form-label">Personal</label>
                <select class="form-select @error('personal_id') is-invalid @enderror"
                        id="vacacion_personal_id" name="personal_id" data-bloquear-al-editar required>
                    <option value="">Seleccione...</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                            {{ $persona->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Solo el personal nombrado o con contrato permanente.</div>
                @error('personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="vacacion_anio" class="form-label">Año</label>
                <input type="number" class="form-control @error('anio') is-invalid @enderror"
                       id="vacacion_anio" name="anio" data-defecto="{{ now()->year }}"
                       value="{{ old('anio', now()->year) }}" required>
                @error('anio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vacacion_fecha_inicio" class="form-label">Inicio</label>
                <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                       id="vacacion_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="vacacion_fecha_fin" class="form-label">Fin</label>
                <input type="date" class="form-control @error('fecha_fin') is-invalid @enderror"
                       id="vacacion_fecha_fin" name="fecha_fin" value="{{ old('fecha_fin') }}" required>
                @error('fecha_fin')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="alert alert-light border mb-0 py-2" id="resumen_dias">
                    Elige el inicio y el fin: los días programados y pendientes se calculan solos (máximo 30 por año).
                </div>
                <p class="small texto-suave mt-2 mb-0">Durante ese periodo la persona no se podrá programar en Programación.</p>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de las vacaciones --}}
    <x-modal-detalle id="modalVacacionVer" titulo="Detalle de las vacaciones">
        <dl class="row mb-0">
            <dt class="col-sm-5">Personal</dt>
            <dd class="col-sm-7" data-campo="personal"></dd>

            <dt class="col-sm-5">Año</dt>
            <dd class="col-sm-7" data-campo="anio"></dd>

            <dt class="col-sm-5">Días programados</dt>
            <dd class="col-sm-7" data-campo="programados"></dd>

            <dt class="col-sm-5">Días pendientes</dt>
            <dd class="col-sm-7" data-campo="pendientes"></dd>

            <dt class="col-sm-5">Periodo</dt>
            <dd class="col-sm-7" data-campo="periodo"></dd>
        </dl>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        const MAXIMO_DIAS = {{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }};
        const USO_ANUAL = @json($usoAnual);
        const inputInicio = document.getElementById('vacacion_fecha_inicio');
        const inputFin = document.getElementById('vacacion_fecha_fin');
        const selectPersonal = document.getElementById('vacacion_personal_id');
        const inputAnio = document.getElementById('vacacion_anio');
        const resumenDias = document.getElementById('resumen_dias');
        const textoInicial = resumenDias.textContent;

        /** Solo aplica al crear: al editar no sabemos cuántos de esos días ya usados son del propio registro. */
        function diasYaUsados() {
            const formulario = inputInicio.form;
            const editando = formulario.elements['registro_id'].value !== '';

            if (editando || !selectPersonal.value || !inputAnio.value) {
                return null;
            }

            return (USO_ANUAL[selectPersonal.value] ?? {})[inputAnio.value] ?? 0;
        }

        function calcularResumenDeDias() {
            if (!inputInicio.value || !inputFin.value) {
                resumenDias.textContent = textoInicial;
                return;
            }

            const dias = Math.round((new Date(inputFin.value) - new Date(inputInicio.value)) / 86400000) + 1;
            const usados = diasYaUsados();

            if (dias < 1) {
                resumenDias.textContent = 'El fin no puede ser anterior al inicio.';
            } else if (usados !== null && usados + dias > MAXIMO_DIAS) {
                resumenDias.textContent = `Esta persona ya tiene ${usados} de ${MAXIMO_DIAS} días usados ese año; este periodo de ${dias} días se pasaría del máximo.`;
            } else if (usados === null) {
                resumenDias.textContent = `Días de este periodo: ${dias}.`;
            } else {
                resumenDias.textContent = `Días de este periodo: ${dias} · Quedarían ${MAXIMO_DIAS - usados - dias} pendientes ese año.`;
            }
        }

        inputInicio.addEventListener('change', calcularResumenDeDias);
        inputFin.addEventListener('change', calcularResumenDeDias);
        selectPersonal.addEventListener('change', calcularResumenDeDias);
        inputAnio.addEventListener('change', calcularResumenDeDias);
        calcularResumenDeDias();
    </script>
@endpush

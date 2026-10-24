@extends('layouts.panel')

@section('title', 'Contratos - RECOLECTA')
@section('greeting', 'Contratos')
@section('role', 'Contratos del personal')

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

            <button type="button" class="btn btn-verde" data-crear="modalContrato">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Contrato
            </button>
        </div>
    </div>
    {{-- ============ TABLA DE CONTRATOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">DNI</th>
                        <th scope="col">Empleado</th>
                        <th scope="col">Función</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Inicio</th>
                        <th scope="col">Término</th>
                        <th scope="col">Salario</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contratos as $contrato)
                        <tr>
                            <td class="fw-bold">{{ $contrato->personal->dni}}</td>
                            <td class="fw-bold">{{ $contrato->personal->nombre_completo}}</td>
                            <td><span class="etiqueta etiqueta-azul">{{ $contrato->personal->funcion->nombre }}</span></td>
                            <td>{{ \App\Models\Contrato::etiquetaTipo($contrato->tipo) }}</td>
                            <td>{{ $contrato->fecha_inicio->format('d/m/Y') }}</td>
                            <td>{{ $contrato->fecha_termino?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $contrato->salario !== null ? 'S/ '.number_format($contrato->salario, 2) : '—' }}</td>
                            <td>
                                <x-badge-estado :ruta="route('panel.personal.contratos.estado', $contrato)" :activo="$contrato->activo" />
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalContratoVer" :registro="[
                                        'personal' => $contrato->personal->nombre_completo,
                                        'dni' => $contrato->personal->dni,
                                        'funcion' => $contrato->personal->funcion->nombre,
                                        'tipo' => \App\Models\Contrato::etiquetaTipo($contrato->tipo),
                                        'inicio' => $contrato->fecha_inicio->format('d/m/Y'),
                                        'termino' => $contrato->fecha_termino?->format('d/m/Y') ?? '—',
                                        'salario' => $contrato->salario !== null ? 'S/ '.number_format($contrato->salario, 2) : '—',
                                        'periodo' => $contrato->periodo_prueba_meses ? $contrato->periodo_prueba_meses.' meses' : '—',
                                    ]" />

                                    <x-boton-editar modal="modalContrato" :registro="$contrato" />

                                    <x-boton-eliminar :ruta="route('panel.personal.contratos.destroy', $contrato)"
                                                    :nombre="'el contrato de '.$contrato->personal->nombre_completo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center texto-suave py-4">No hay contratos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $contratos->links() }}
    </div>

    <x-modal-crear-editar id="modalContrato" titulo="Nuevo contrato" titulo-editar="Editar contrato" tamano="modal-lg"
                :accion="route('panel.personal.contratos.store')"
                :base="route('panel.personal.contratos.index')">

        <div class="row g-3">

            <div class="col-12 col-md-6">
                @php($opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all())
                <x-selector-personal prefijo="contrato" :opciones="$opcionesPersonal" />
            </div>
            <div class="col-12 col-md-6">
                <label for="contrato_tipo" class="form-label">Tipo de contrato <span class="text-danger">*</span></label>
                <select class="form-select @error('tipo') is-invalid @enderror"
                        id="contrato_tipo" name="tipo" required>
                    <option value="">Seleccione...</option>
                    @foreach (\App\Models\Contrato::TIPOS as $tipo)
                        <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ \App\Models\Contrato::etiquetaTipo($tipo) }}</option>
                    @endforeach
                </select>
                @error('tipo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="contrato_fecha_inicio" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                    id="contrato_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-6" id="grupo_fecha_termino">
                <label for="contrato_fecha_termino" class="form-label">Fecha de término <span class="text-danger" id="asterisco_fecha_termino">*</span></label>
                <input type="date" class="form-control @error('fecha_termino') is-invalid @enderror"
                    id="contrato_fecha_termino" name="fecha_termino" value="{{ old('fecha_termino') }}">
                <div class="form-text">Temporal: obligatoria, máximo 3 meses. Nombrado o permanente: se pone al editar, cuando la persona deja de trabajar.</div>
                <div class="form-text text-warning-emphasis d-none" id="aviso_fecha_termino">
                    <i class="bi bi-info-circle me-1"></i>Se quitó la fecha de término: un contrato nombrado o permanente es indefinido.
                </div>
                @error('fecha_termino')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="contrato_salario" class="form-label">Salario (S/) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" class="form-control @error('salario') is-invalid @enderror"
                    id="contrato_salario" name="salario" value="{{ old('salario') }}" required>
                @error('salario')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="contrato_periodo_prueba_meses" class="form-label">Período de prueba <span class="texto-suave fw-normal">(opcional, en meses)</span></label>
                <input type="number" min="1" max="6" class="form-control @error('periodo_prueba_meses') is-invalid @enderror"
                    id="contrato_periodo_prueba_meses" name="periodo_prueba_meses" value="{{ old('periodo_prueba_meses') }}">
                @error('periodo_prueba_meses')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="contrato_activo"
                           name="activo" value="1" data-defecto="1">
                    <label class="form-check-label" for="contrato_activo">¿Contrato activo?</label>
                </div>
                <div class="form-text">Solo los contratos activos se revisan contra los demás (espera, duración y cruce de fechas). Un contrato inactivo se guarda sin esa revisión.</div>
            </div>
        </div>
    </x-modal-crear-editar>

    <x-modal-detalle id="modalContratoVer" titulo="Detalle del contrato">
            <div class="row g-3">
                <x-detalle-campo etiqueta="Personal" campo="personal" ancho="col-12" />
                <x-detalle-campo etiqueta="DNI" campo="dni" />
                <x-detalle-campo etiqueta="Función" campo="funcion" />
                <x-detalle-campo etiqueta="Tipo" campo="tipo" />
                <x-detalle-campo etiqueta="Inicio" campo="inicio" />
                <x-detalle-campo etiqueta="Término" campo="termino" />
                <x-detalle-campo etiqueta="Salario" campo="salario" />
                <x-detalle-campo etiqueta="Período de prueba" campo="periodo" />
            </div>
        </x-modal-detalle>



@endsection

@push('scripts')
    <script>
        const selectTipoContrato = document.getElementById('contrato_tipo');
        const campoFechaTermino = document.getElementById('contrato_fecha_termino');
        const modalContrato = document.getElementById('modalContrato');

        function mostrarFechaTerminoSiEsTemporal() {
            const esTemporal = selectTipoContrato.value === 'eventual';
            const editando = modalContrato.querySelector('[name="registro_id"]').value !== '';
            const habilitada = esTemporal || editando;

            campoFechaTermino.disabled = !habilitada;
            campoFechaTermino.required = esTemporal;
            document.getElementById('asterisco_fecha_termino').classList.toggle('d-none', !esTemporal);

            if (!habilitada) {
                campoFechaTermino.value = '';
            }
        }

        const avisoFechaTermino = document.getElementById('aviso_fecha_termino');
        let tipoAnterior = selectTipoContrato.value;
        let ultimaFechaTemporal = '';

        // Al cambiar el tipo a mano: de temporal a nombrado/permanente se quita la fecha de término (el contrato pasa a
        // ser indefinido) y se recuerda por si el usuario vuelve a temporal. Los cambios hechos por el propio modal al
        // abrirse (no confiables) solo actualizan el tipo de referencia.
        selectTipoContrato.addEventListener('change', (evento) => {
            const nuevoTipo = selectTipoContrato.value;

            if (evento.isTrusted) {
                if (tipoAnterior === 'eventual' && nuevoTipo !== 'eventual' && nuevoTipo !== '') {
                    ultimaFechaTemporal = campoFechaTermino.value;
                    campoFechaTermino.value = '';
                    avisoFechaTermino.classList.toggle('d-none', ultimaFechaTemporal === '');
                } else if (nuevoTipo === 'eventual') {
                    avisoFechaTermino.classList.add('d-none');
                    if (campoFechaTermino.value === '' && ultimaFechaTemporal !== '') {
                        campoFechaTermino.value = ultimaFechaTemporal;
                    }
                }
            }

            tipoAnterior = nuevoTipo;
            mostrarFechaTerminoSiEsTemporal();
        });

        campoFechaTermino.addEventListener('input', () => avisoFechaTermino.classList.add('d-none'));

        modalContrato.addEventListener('show.bs.modal', () => {
            tipoAnterior = selectTipoContrato.value;
            ultimaFechaTemporal = '';
            avisoFechaTermino.classList.add('d-none');
            mostrarFechaTerminoSiEsTemporal();
        });
        mostrarFechaTerminoSiEsTemporal();
    </script>
@endpush


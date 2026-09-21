@extends('layouts.panel')

@section('title', 'Contratos - RECOLECTA')
@section('greeting', 'Contratos')
@section('role', 'Contratos del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @php
        $etiquetasContrato = [
            'nombrado' => 'etiqueta-verde',
            'permanente' => 'etiqueta-azul',
            'eventual' => 'etiqueta-ambar',
        ];
    @endphp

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
                        <th scope="col">Personal</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Inicio</th>
                        <th scope="col">Término</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contratos as $contrato)
                        <tr>
                            <td class="fw-bold">{{ $contrato->personal->nombre_completo }}</td>
                            <td><span class="etiqueta {{ $etiquetasContrato[$contrato->tipo] ?? 'etiqueta-gris' }}">{{ ucfirst($contrato->tipo) }}</span></td>
                            <td>{{ $contrato->fecha_inicio->format('d/m/Y') }}</td>
                            <td>{{ $contrato->fecha_termino?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalContratoVer" :registro="[
                                        'personal' => $contrato->personal->nombre_completo,
                                        'dni' => $contrato->personal->dni,
                                        'tipo' => ucfirst($contrato->tipo),
                                        'inicio' => $contrato->fecha_inicio->format('d/m/Y'),
                                        'termino' => $contrato->fecha_termino?->format('d/m/Y') ?? '—',
                                    ]" />

                                    <x-boton-editar modal="modalContrato" :registro="$contrato" />

                                    <x-boton-eliminar :ruta="route('panel.personal.contratos.destroy', $contrato)"
                                                      :nombre="'el contrato de '.$contrato->personal->nombre_completo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay contratos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $contratos->links('pagination::bootstrap-5') }}
    </div>

    {{-- Modal para crear y editar un contrato --}}
    <x-modal-crear-editar id="modalContrato" titulo="Nuevo contrato" titulo-editar="Editar contrato" tamano="modal-lg"
                :accion="route('panel.personal.contratos.store')"
                :base="route('panel.personal.contratos.index')">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="contrato_personal_id" class="form-label">Personal</label>
                <select class="form-select @error('personal_id') is-invalid @enderror"
                        id="contrato_personal_id" name="personal_id" data-bloquear-al-editar required>
                    <option value="">Seleccione...</option>
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                            {{ $persona->nombre_completo }} — {{ $persona->dni }}
                        </option>
                    @endforeach
                </select>
                @error('personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="contrato_tipo" class="form-label">Tipo de contrato</label>
                <select class="form-select @error('tipo') is-invalid @enderror"
                        id="contrato_tipo" name="tipo" required>
                    <option value="">Seleccione...</option>
                    @foreach (\App\Models\Contrato::TIPOS as $tipo)
                        <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ ucfirst($tipo) }}</option>
                    @endforeach
                </select>
                @error('tipo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="contrato_fecha_inicio" class="form-label">Fecha de inicio</label>
                <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                       id="contrato_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required>
                @error('fecha_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="contrato_fecha_termino" class="form-label">Fecha de término <span class="texto-suave fw-normal">(obligatoria en eventuales)</span></label>
                <input type="date" class="form-control @error('fecha_termino') is-invalid @enderror"
                       id="contrato_fecha_termino" name="fecha_termino" value="{{ old('fecha_termino') }}">
                @error('fecha_termino')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de un contrato --}}
    <x-modal-detalle id="modalContratoVer" titulo="Detalle del contrato">
        <dl class="row mb-0">
            <dt class="col-sm-4">Personal</dt>
            <dd class="col-sm-8" data-campo="personal"></dd>

            <dt class="col-sm-4">DNI</dt>
            <dd class="col-sm-8" data-campo="dni"></dd>

            <dt class="col-sm-4">Tipo</dt>
            <dd class="col-sm-8" data-campo="tipo"></dd>

            <dt class="col-sm-4">Inicio</dt>
            <dd class="col-sm-8" data-campo="inicio"></dd>

            <dt class="col-sm-4">Término</dt>
            <dd class="col-sm-8" data-campo="termino"></dd>
        </dl>
    </x-modal-detalle>

@endsection

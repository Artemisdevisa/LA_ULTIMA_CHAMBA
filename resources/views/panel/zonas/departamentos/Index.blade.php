@extends('layouts.panel')

@section('title', 'Departamentos - RECOLECTA')
@section('greeting', 'Departamentos')
@section('role', 'Gestión de departamentos')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@section('content')

    @include('panel.zonas._alertas')

    {{-- ============ BARRA DE ACCIONES Y FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.zonas.departamentos.index') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por nombre o código">
                </div>
            </div>

            @if (request('buscar'))
                <div class="col-auto">
                    <a href="{{ route('panel.zonas.departamentos.index') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" data-crear="modalDepartamento">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Departamento
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE DEPARTAMENTOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincias</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($departamentos as $departamento)
                        <tr>
                            <td class="fw-bold">{{ $departamento->nombre }}</td>

                            <td><span class="etiqueta etiqueta-azul">{{ $departamento->codigo }}</span></td>

                            <td>{{ $departamento->provincias_count }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalDepartamentoVer" :registro="[
                                        'nombre' => $departamento->nombre,
                                        'codigo' => $departamento->codigo,
                                        'provincias' => $departamento->provincias_count,
                                        'creado' => $departamento->created_at->format('d/m/Y'),
                                        'actualizado' => $departamento->updated_at->format('d/m/Y'),
                                    ]" />

                                    <x-boton-editar modal="modalDepartamento" :registro="$departamento" />

                                    <x-boton-eliminar :ruta="route('panel.zonas.departamentos.destroy', $departamento)" :nombre="$departamento->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center texto-suave py-4">
                                @if (request('buscar'))
                                    Ningún departamento coincide con la búsqueda.
                                @else
                                    Aún no hay departamentos registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal para crear y editar un departamento --}}
    <x-modal-crear-editar id="modalDepartamento" titulo="Nuevo departamento" titulo-editar="Editar departamento"
                :accion="route('panel.zonas.departamentos.store')"
                :base="route('panel.zonas.departamentos.index')">

        <div class="mb-3">
            <label for="departamento_nombre" class="form-label">Nombre</label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                id="departamento_nombre" name="nombre" maxlength="150" value="{{ old('nombre') }}" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-0">
            <label for="departamento_codigo" class="form-label">Código</label>
            <input type="text" class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                id="departamento_codigo" name="codigo" maxlength="10" value="{{ old('codigo') }}" required>
            @error('codigo')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de un departamento --}}
    <x-modal-detalle id="modalDepartamentoVer" titulo="Detalle del departamento">
        <dl class="row mb-0">
            <dt class="col-sm-4">Nombre</dt>
            <dd class="col-sm-8" data-campo="nombre"></dd>

            <dt class="col-sm-4">Código</dt>
            <dd class="col-sm-8" data-campo="codigo"></dd>

            <dt class="col-sm-4">Provincias</dt>
            <dd class="col-sm-8" data-campo="provincias"></dd>

            <dt class="col-sm-4">Creado el</dt>
            <dd class="col-sm-8" data-campo="creado"></dd>

            <dt class="col-sm-4">Actualizado el</dt>
            <dd class="col-sm-8" data-campo="actualizado"></dd>
        </dl>
    </x-modal-detalle>

@endsection

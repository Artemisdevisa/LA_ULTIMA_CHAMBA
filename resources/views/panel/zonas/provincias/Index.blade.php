@extends('layouts.panel')

@section('title', 'Provincias - RECOLECTA')
@section('greeting', 'Provincias')
@section('role', 'Gestión de provincias')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@section('content')

    @include('panel.zonas._alertas')

    {{-- ============ BARRA DE ACCIONES Y FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.zonas.provincias.index') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por nombre o código">
                </div>
            </div>

            <div class="col-7 col-lg-3">
                <select class="form-select" name="departamento_id" onchange="this.form.submit()">
                    <option value="">Todos los departamentos</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}" @selected(request('departamento_id') == $departamento->id)>
                            {{ $departamento->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if (request('buscar') || request('departamento_id'))
                <div class="col-auto">
                    <a href="{{ route('panel.zonas.provincias.index') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" data-crear="modalProvincia" @disabled($departamentos->isEmpty())>
                    <i class="bi bi-plus-lg me-1"></i> Nueva Provincia
                </button>
            </div>

        </form>

        @if ($departamentos->isEmpty())
            <p class="small texto-suave mb-0 mt-2">
                Registra primero un <a href="{{ route('panel.zonas.departamentos.index') }}">departamento</a> para poder crear provincias.
            </p>
        @endif
    </div>

    {{-- ============ TABLA DE PROVINCIAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Distritos</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($provincias as $provincia)
                        <tr>
                            <td class="fw-bold">{{ $provincia->nombre }}</td>

                            <td><span class="etiqueta etiqueta-azul">{{ $provincia->codigo }}</span></td>

                            <td>{{ $provincia->departamento->nombre }}</td>

                            <td>{{ $provincia->distritos_count }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalProvinciaVer" :registro="[
                                        'nombre' => $provincia->nombre,
                                        'codigo' => $provincia->codigo,
                                        'departamento' => $provincia->departamento->nombre,
                                        'distritos' => $provincia->distritos_count,
                                        'creado' => $provincia->created_at->format('d/m/Y'),
                                        'actualizado' => $provincia->updated_at->format('d/m/Y'),
                                    ]" />

                                    <x-boton-editar modal="modalProvincia" :registro="$provincia" />

                                    <x-boton-eliminar :ruta="route('panel.zonas.provincias.destroy', $provincia)" :nombre="$provincia->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                @if (request('buscar') || request('departamento_id'))
                                    Ninguna provincia coincide con el filtro.
                                @else
                                    Aún no hay provincias registradas.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $provincias->links('pagination::bootstrap-5') }}
    </div>

    {{-- Modal para crear y editar una provincia --}}
    <x-modal-crear-editar id="modalProvincia" titulo="Nueva provincia" titulo-editar="Editar provincia"
                :accion="route('panel.zonas.provincias.store')"
                :base="route('panel.zonas.provincias.index')">

        <div class="mb-3">
            <label for="provincia_departamento_id" class="form-label">Departamento</label>
            <select class="form-select @error('departamento_id') is-invalid @enderror"
                    id="provincia_departamento_id" name="departamento_id" required>
                <option value="">Seleccione...</option>
                @foreach ($departamentos as $departamento)
                    <option value="{{ $departamento->id }}" @selected((string) old('departamento_id') === (string) $departamento->id)>
                        {{ $departamento->nombre }}
                    </option>
                @endforeach
            </select>
            @error('departamento_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="provincia_nombre" class="form-label">Nombre</label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                id="provincia_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-0">
            <label for="provincia_codigo" class="form-label">Código</label>
            <input type="text" class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                id="provincia_codigo" name="codigo" maxlength="10" value="{{ old('codigo') }}" required>
            @error('codigo')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de una provincia --}}
    <x-modal-detalle id="modalProvinciaVer" titulo="Detalle de la provincia">
        <dl class="row mb-0">
            <dt class="col-sm-4">Nombre</dt>
            <dd class="col-sm-8" data-campo="nombre"></dd>

            <dt class="col-sm-4">Código</dt>
            <dd class="col-sm-8" data-campo="codigo"></dd>

            <dt class="col-sm-4">Departamento</dt>
            <dd class="col-sm-8" data-campo="departamento"></dd>

            <dt class="col-sm-4">Distritos</dt>
            <dd class="col-sm-8" data-campo="distritos"></dd>

            <dt class="col-sm-4">Creado el</dt>
            <dd class="col-sm-8" data-campo="creado"></dd>

            <dt class="col-sm-4">Actualizado el</dt>
            <dd class="col-sm-8" data-campo="actualizado"></dd>
        </dl>
    </x-modal-detalle>

@endsection

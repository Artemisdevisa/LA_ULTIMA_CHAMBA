@extends('layouts.panel')

@section('title', 'Distritos - RECOLECTA')
@section('greeting', 'Distritos')
@section('role', 'Gestión de distritos')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@section('content')

    @include('panel.zonas._alertas')

    {{-- ============ BARRA DE ACCIONES Y FILTROS ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.zonas.distritos.index') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-3">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por nombre o código">
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" name="departamento_id"
                        onchange="this.form.elements['provincia_id'].value = ''; this.form.submit()">
                    <option value="">Todos los departamentos</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}" @selected(request('departamento_id') == $departamento->id)>
                            {{ $departamento->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-3">
                <select class="form-select" name="provincia_id" onchange="this.form.submit()">
                    <option value="">Todas las provincias</option>
                    @foreach ($provinciasFiltro as $provincia)
                        <option value="{{ $provincia->id }}" @selected(request('provincia_id') == $provincia->id)>
                            {{ $provincia->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if (request('buscar') || request('departamento_id') || request('provincia_id'))
                <div class="col-auto">
                    <a href="{{ route('panel.zonas.distritos.index') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" data-crear="modalDistrito" @disabled($provincias->isEmpty())>
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Distrito
                </button>
            </div>

        </form>

        @if ($provincias->isEmpty())
            <p class="small texto-suave mb-0 mt-2">
                Registra primero una <a href="{{ route('panel.zonas.provincias.index') }}">provincia</a> para poder crear distritos.
            </p>
        @endif
    </div>

    {{-- ============ TABLA DE DISTRITOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincia</th>
                        <th scope="col">Departamento</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($distritos as $distrito)
                        <tr>
                            <td class="fw-bold">{{ $distrito->nombre }}</td>

                            <td><span class="etiqueta etiqueta-azul">{{ $distrito->codigo }}</span></td>

                            <td>{{ $distrito->provincia->nombre }}</td>

                            <td>{{ $distrito->departamento->nombre }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalDistritoVer" :registro="[
                                        'nombre' => $distrito->nombre,
                                        'codigo' => $distrito->codigo,
                                        'provincia' => $distrito->provincia->nombre,
                                        'departamento' => $distrito->departamento->nombre,
                                        'creado' => $distrito->created_at->format('d/m/Y'),
                                        'actualizado' => $distrito->updated_at->format('d/m/Y'),
                                    ]" />

                                    <x-boton-editar modal="modalDistrito" :registro="$distrito" />

                                    <x-boton-eliminar :ruta="route('panel.zonas.distritos.destroy', $distrito)" :nombre="$distrito->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                @if (request('buscar') || request('departamento_id') || request('provincia_id'))
                                    Ningún distrito coincide con el filtro.
                                @else
                                    Aún no hay distritos registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $distritos->links('pagination::bootstrap-5') }}
    </div>

    {{-- Modal para crear y editar un distrito --}}
    <x-modal-crear-editar id="modalDistrito" titulo="Nuevo distrito" titulo-editar="Editar distrito"
                :accion="route('panel.zonas.distritos.store')"
                :base="route('panel.zonas.distritos.index')">

        <div class="mb-3">
            <label for="distrito_departamento_id" class="form-label">Departamento</label>
            <select class="form-select @error('departamento_id') is-invalid @enderror"
                    id="distrito_departamento_id" name="departamento_id" required>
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
            <label for="distrito_provincia_id" class="form-label">Provincia</label>
            <select class="form-select @error('provincia_id') is-invalid @enderror"
                    id="distrito_provincia_id" name="provincia_id" data-filtro-provincias required>
                <option value="">Seleccione un departamento primero...</option>
                @foreach ($provincias as $provincia)
                    <option value="{{ $provincia->id }}" data-departamento="{{ $provincia->departamento_id }}"
                            @selected((string) old('provincia_id') === (string) $provincia->id)>
                        {{ $provincia->nombre }}
                    </option>
                @endforeach
            </select>
            @error('provincia_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="distrito_nombre" class="form-label">Nombre</label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                id="distrito_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-0">
            <label for="distrito_codigo" class="form-label">Código</label>
            <input type="text" class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                id="distrito_codigo" name="codigo" maxlength="10" value="{{ old('codigo') }}" required>
            @error('codigo')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de un distrito --}}
    <x-modal-detalle id="modalDistritoVer" titulo="Detalle del distrito">
        <dl class="row mb-0">
            <dt class="col-sm-4">Nombre</dt>
            <dd class="col-sm-8" data-campo="nombre"></dd>

            <dt class="col-sm-4">Código</dt>
            <dd class="col-sm-8" data-campo="codigo"></dd>

            <dt class="col-sm-4">Provincia</dt>
            <dd class="col-sm-8" data-campo="provincia"></dd>

            <dt class="col-sm-4">Departamento</dt>
            <dd class="col-sm-8" data-campo="departamento"></dd>

            <dt class="col-sm-4">Creado el</dt>
            <dd class="col-sm-8" data-campo="creado"></dd>

            <dt class="col-sm-4">Actualizado el</dt>
            <dd class="col-sm-8" data-campo="actualizado"></dd>
        </dl>
    </x-modal-detalle>

    @push('scripts')
        <script>
            // Filtra las provincias del modal de distrito según el departamento elegido.
            (() => {
                const selectDepartamento = document.getElementById('distrito_departamento_id');
                const selectProvincia = document.getElementById('distrito_provincia_id');

                if (!selectDepartamento || !selectProvincia) {
                    return;
                }

                function filtrarProvincias() {
                    const departamentoId = selectDepartamento.value;
                    let valorSigueVisible = false;

                    for (const opcion of selectProvincia.options) {
                        if (opcion.value === '') {
                            continue;
                        }
                        opcion.hidden = departamentoId !== opcion.dataset.departamento;
                        if (opcion.value === selectProvincia.value && !opcion.hidden) {
                            valorSigueVisible = true;
                        }
                    }

                    if (!valorSigueVisible) {
                        selectProvincia.value = '';
                    }
                }

                selectDepartamento.addEventListener('change', filtrarProvincias);
                filtrarProvincias();
            })();
        </script>
    @endpush

@endsection

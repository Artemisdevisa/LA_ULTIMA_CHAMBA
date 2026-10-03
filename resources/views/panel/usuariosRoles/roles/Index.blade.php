@extends('layouts.panel')

@section('title', 'Roles - RECOLECTA')
@section('greeting', 'Roles')
@section('role', 'Gestión de roles del sistema')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@section('content')

    @include('panel.usuariosRoles._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.usuarios-roles.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde" data-crear="modalRol">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Rol
            </button>
        </div>
    </div>

    {{-- ============ TABLA DE ROLES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Usuarios</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $rol)
                        <tr>
                            <td class="fw-bold">{{ $rol->nombre }}</td>

                            <td>{{ $rol->descripcion ?? '—' }}</td>

                            <td>{{ $rol->usuarios_count }}</td>

                            <td>
                                <x-badge-estado :ruta="route('panel.usuarios-roles.roles.estado', $rol)" :activo="$rol->activo" />
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalRolVer" :registro="[
                                        'nombre' => $rol->nombre,
                                        'descripcion' => $rol->descripcion ?? '—',
                                        'usuarios' => $rol->usuarios_count,
                                        'creado' => $rol->created_at->format('d/m/Y'),
                                        'actualizado' => $rol->updated_at->format('d/m/Y'),
                                    ]" />

                                    <x-boton-editar modal="modalRol" :registro="$rol" />

                                    <x-boton-eliminar :ruta="route('panel.usuarios-roles.roles.destroy', $rol)" :nombre="$rol->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                Aún no hay roles registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal para crear y editar un rol --}}
    <x-modal-crear-editar id="modalRol" titulo="Nuevo rol" titulo-editar="Editar rol"
                :accion="route('panel.usuarios-roles.roles.store')"
                :base="route('panel.usuarios-roles.roles.index')">

        <div class="mb-3">
            <label for="rol_nombre" class="form-label">Nombre</label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                id="rol_nombre" name="nombre" maxlength="50" value="{{ old('nombre') }}" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-0">
            <label for="rol_descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
            <textarea class="form-control @error('descripcion') is-invalid @enderror"
                    id="rol_descripcion" name="descripcion" rows="3" maxlength="255">{{ old('descripcion') }}</textarea>
            @error('descripcion')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de un rol --}}
    <x-modal-detalle id="modalRolVer" titulo="Detalle del rol">
        <dl class="row mb-0">
            <dt class="col-sm-4">Nombre</dt>
            <dd class="col-sm-8" data-campo="nombre"></dd>

            <dt class="col-sm-4">Descripción</dt>
            <dd class="col-sm-8" data-campo="descripcion"></dd>

            <dt class="col-sm-4">Usuarios</dt>
            <dd class="col-sm-8" data-campo="usuarios"></dd>

            <dt class="col-sm-4">Creado el</dt>
            <dd class="col-sm-8" data-campo="creado"></dd>

            <dt class="col-sm-4">Actualizado el</dt>
            <dd class="col-sm-8" data-campo="actualizado"></dd>
        </dl>
    </x-modal-detalle>

@endsection

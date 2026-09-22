@extends('layouts.panel')

@section('title', 'Usuarios - RECOLECTA')
@section('greeting', 'Usuarios')
@section('role', 'Roles asignados a cada usuario')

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

            <a href="{{ route('panel.usuarios-roles.roles.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-shield-lock me-1"></i> Gestionar roles
            </a>
        </div>
    </div>

    {{-- ============ TABLA DE USUARIOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Usuario</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Roles</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td class="fw-bold">{{ $usuario->name }}</td>

                            <td class="texto-suave">{{ $usuario->email }}</td>

                            <td>
                                @forelse ($usuario->roles as $rol)
                                    <span class="etiqueta etiqueta-azul">{{ $rol->nombre }}</span>
                                @empty
                                    <span class="etiqueta etiqueta-gris">Sin roles</span>
                                @endforelse
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro" title="Editar roles"
                                            data-bs-toggle="modal" data-bs-target="#modalRoles{{ $usuario->id }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center texto-suave py-4">
                                Aún no hay usuarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{--
        Un modal por usuario, con un checkbox por cada rol disponible. No se usa
        <x-modal-crear-editar> porque ese componente rellena campos de valor único
        (texto, select...) y aquí el formulario es una lista de casillas que ya
        vienen marcadas según los roles que el usuario tiene en usuario_roles.
    --}}
    @foreach ($usuarios as $usuario)
        <div class="modal fade" id="modalRoles{{ $usuario->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('panel.usuarios-roles.usuarios.update', $usuario) }}" class="modal-content">
                    @csrf
                    @method('PUT')

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Roles de {{ $usuario->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        @if ($roles->isEmpty())
                            <p class="texto-suave mb-0">
                                Aún no hay roles creados. <a href="{{ route('panel.usuarios-roles.roles.index') }}">Crea uno primero</a>.
                            </p>
                        @else
                            @foreach ($roles as $rol)
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="roles[]" value="{{ $rol->id }}"
                                           id="rol{{ $rol->id }}_usuario{{ $usuario->id }}"
                                           @checked($usuario->roles->contains('id', $rol->id))>
                                    <label class="form-check-label" for="rol{{ $rol->id }}_usuario{{ $usuario->id }}">
                                        {{ $rol->nombre }}
                                        @if ($rol->descripcion)
                                            <span class="texto-suave">— {{ $rol->descripcion }}</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-verde">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

@endsection

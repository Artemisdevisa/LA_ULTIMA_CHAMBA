@extends('layouts.panel')

@section('title', 'Usuarios - RECOLECTA')
@section('greeting', 'Usuarios')
@section('role', 'Cuentas de ciudadanos')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@section('content')

    @include('panel.usuariosRoles._alertas')

    {{--
        Las cuentas del personal (conductores, ayudantes, administrador) se crean y editan
        desde el módulo Personal. Aquí solo se gestionan las cuentas de los ciudadanos.
    --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.usuarios-roles.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
        </div>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Registrado</th>
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ciudadanos as $usuario)
                        <tr>
                            <td class="fw-bold">{{ $usuario->name }}</td>
                            <td class="texto-suave">{{ $usuario->email }}</td>
                            <td>{{ $usuario->created_at->format('d/m/Y') }}</td>
                            <td>
                                <x-badge-estado :ruta="route('panel.usuarios-roles.usuarios.estado', $usuario)"
                                                 :activo="$usuario->activo" texto-activo="Activa" texto-inactivo="Inactiva" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center texto-suave py-4">Aún no hay cuentas de ciudadanos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

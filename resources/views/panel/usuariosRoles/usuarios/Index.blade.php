@extends('layouts.panel')

@section('title', 'Usuarios - RECOLECTA')
@section('greeting', 'Usuarios')
@section('role', 'Cuentas de personal y de ciudadanos')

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
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="tabsUsuarios" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-personal-boton" data-bs-toggle="tab" data-bs-target="#tab-personal"
                    type="button" role="tab" aria-controls="tab-personal" aria-selected="true">
                Personal
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-ciudadanos-boton" data-bs-toggle="tab" data-bs-target="#tab-ciudadanos"
                    type="button" role="tab" aria-controls="tab-ciudadanos" aria-selected="false">
                Ciudadanos
            </button>
        </li>
    </ul>

    <div class="tab-content" id="contenidoTabsUsuarios">

        {{-- ============ PESTAÑA: PERSONAL ============ --}}
        <div class="tab-pane fade show active" id="tab-personal" role="tabpanel" aria-labelledby="tab-personal-boton">
            <div class="tarjeta shadow-sm p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Nombre</th>
                                <th scope="col">Función</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($personal as $usuario)
                                <tr>
                                    <td class="fw-bold">{{ $usuario->name }}</td>

                                    <td>
                                        @if ($usuario->personal)
                                            <span class="etiqueta etiqueta-azul">{{ $usuario->personal->funcion->nombre }}</span>
                                        @endif
                                    </td>

                                    <td class="texto-suave">{{ $usuario->email }}</td>

                                    <td>
                                        <x-badge-estado :ruta="route('panel.usuarios-roles.usuarios.estado', $usuario)"
                                                         :activo="$usuario->activo" texto-activo="Activa" texto-inactivo="Inactiva" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center texto-suave py-4">Aún no hay cuentas de personal.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ============ PESTAÑA: CIUDADANOS ============ --}}
        <div class="tab-pane fade" id="tab-ciudadanos" role="tabpanel" aria-labelledby="tab-ciudadanos-boton">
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
        </div>
    </div>

@endsection

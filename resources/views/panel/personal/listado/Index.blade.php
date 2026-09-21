@extends('layouts.panel')

@section('title', 'Personal - RECOLECTA')
@section('greeting', 'Personal')
@section('role', 'Gestión del personal operativo')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.personal.listado.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por nombre o DNI">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>
                <a href="{{ route('panel.personal.listado.create') }}" class="btn btn-verde">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Personal
                </a>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE PERSONAL ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Función</th>
                        <th scope="col">Correo</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($personal as $persona)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($persona->urlImagen())
                                        <img src="{{ $persona->urlImagen() }}" alt="" class="foto-personal">
                                    @else
                                        <span class="foto-personal foto-vacia"><i class="bi bi-person"></i></span>
                                    @endif
                                    <span class="fw-bold">{{ $persona->nombre }}</span>
                                </div>
                            </td>
                            <td>{{ $persona->dni }}</td>
                            <td><span class="etiqueta etiqueta-azul">{{ $persona->funcion->nombre }}</span></td>
                            <td class="texto-suave">{{ $persona->email }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('panel.personal.listado.show', $persona) }}" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('panel.personal.listado.edit', $persona) }}" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @include('panel.personal._eliminar', [
                                        'ruta' => route('panel.personal.listado.destroy', $persona),
                                        'mensaje' => '¿Estás seguro de que deseas eliminar a este personal?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay personal registrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $personal->links('pagination::bootstrap-5') }}
    </div>

@endsection

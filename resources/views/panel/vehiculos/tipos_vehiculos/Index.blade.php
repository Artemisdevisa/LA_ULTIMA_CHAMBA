@extends('layouts.panel')

@section('title', 'Tipos de vehículo - RECOLECTA')
@section('greeting', 'Tipos de vehículo')
@section('role', 'Gestión de tipos de la flota vehicular')

@push('estilos')
    <style>
        /* ---------- Tabla ---------- */
        .tabla-vehiculos {
            --bs-table-hover-bg: var(--color-light-bg);
            margin-bottom: 0;
        }

        .tabla-vehiculos thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-weight: 700;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--color-border);
        }

        .tabla-vehiculos th,
        .tabla-vehiculos td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .tabla-vehiculos tbody tr:last-child td {
            border-bottom: 0;
        }

        /* ---------- Paginación ---------- */
        .page-link {
            color: var(--color-dark);
            border-color: var(--color-border);
        }

        .page-link:hover {
            color: var(--color-primary);
            background-color: var(--color-primary-soft);
            border-color: var(--color-border);
        }

        .page-item.active .page-link {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-white);
        }

        .page-item.disabled .page-link {
            color: var(--color-muted);
            border-color: var(--color-border);
        }
    </style>
@endpush

@section('content')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.vehiculos.tipos_vehiculos') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por nombre" onchange="this.form.submit()">
                </div>
            </div>
            @if (request('buscar'))
                <div class="col-auto">
                    <a href="{{ route('panel.vehiculos.tipos_vehiculos') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-5 col-lg-auto">
                <div class="input-group">
                    <span class="input-group-text bg-white">Filas</span>
                    <input type="number" class="form-control px-2" name="filas" min="1" max="100"
                           style="width: 3.5rem;" value="{{ request('filas', 10) }}"
                           onchange="this.form.submit()">
                </div>
            </div>

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" id="btnNuevoTipo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Tipo
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE TIPOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-center">Creación</th>
                        <th scope="col" class="text-center">Actualización</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tipos as $tipo)
                        <tr>
                            <td class="fw-bold">{{ $tipo->nombre }}</td>

                            <td>{{ $tipo->descripcion }}</td>

                            <td class="text-center">
                                {{-- Clic en la etiqueta: invierte el estado. --}}
                                <form method="POST" action="{{ route('panel.vehiculos.tipos_vehiculos.estado', $tipo) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Clic para cambiar el estado"
                                            class="estado {{ $tipo->estado ? 'estado-activo' : 'estado-inactivo' }}">
                                        {{ $tipo->estado ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </form>
                            </td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $tipo->created_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $tipo->created_at?->format('H:i') }}</small>
                            </td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $tipo->updated_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $tipo->updated_at?->format('H:i') }}</small>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-tipo"
                                            title="Editar" data-tipo="{{ json_encode($tipo->only([
                                                'id', 'nombre', 'descripcion'
                                            ])) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="{{ route('panel.vehiculos.tipos_vehiculos.destroy', $tipo) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-tipo"
                                                title="Eliminar" data-tipo="{{ $tipo->nombre }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                @if (request('buscar'))
                                    Ningún tipo de vehículo coincide con la búsqueda.
                                @else
                                    Aún no hay tipos de vehículo registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ PAGINACIÓN ============ --}}
    <div class="mt-4">
        {{ $tipos->links() }}
    </div>


    @include('panel.vehiculos.tipos_vehiculos._Modal')

@endsection

@push('scripts')
    <script>
        const modalTipo = new bootstrap.Modal('#modalTipo');
        const formulario = document.getElementById('formularioTipo');
        const rutaListado = @json(route('panel.vehiculos.tipos_vehiculos'));

        /** Prepara el modal: sin datos registra, con datos edita. */
        function abrirModalTipo(tipo = null) {
            formulario.reset();
            formulario.action = tipo ? `${rutaListado}/${tipo.id}` : rutaListado;
            document.getElementById('metodoTipo').value = tipo ? 'PUT' : 'POST';
            document.getElementById('tipoId').value = tipo ? tipo.id : '';
            document.getElementById('tituloModalTipo').textContent = tipo ? 'Editar tipo de vehículo' : 'Nuevo tipo de vehículo';

            if (tipo) {
                for (const [campo, valor] of Object.entries(tipo)) {
                    const control = formulario.elements[campo];
                    if (control) {
                        control.value = valor ?? '';
                    }
                }
            }

            modalTipo.show();
        }

        document.getElementById('btnNuevoTipo')
            .addEventListener('click', () => abrirModalTipo());

        document.querySelectorAll('.btn-editar-tipo').forEach((boton) => {
            boton.addEventListener('click', () => abrirModalTipo(JSON.parse(boton.dataset.tipo)));
        });

        document.querySelectorAll('.btn-eliminar-tipo').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar tipo de vehículo?',
                    text: `Se eliminará el tipo ${boton.dataset.tipo}. Esta acción no se puede deshacer.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#DC2626',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        boton.closest('form').submit();
                    }
                });
            });
        });

        @if (session('exito'))
            Swal.fire({
                icon: 'success',
                title: @json(session('exito')),
                timer: 2200,
                showConfirmButton: false,
            });
        @endif

        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: @json(session('error')),
            });
        @endif

        {{-- Si la validación falló, se vuelve a abrir el modal conservando lo escrito. --}}
        @if ($errors->any())
            const idEnEdicion = document.getElementById('tipoId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : rutaListado;
            document.getElementById('metodoTipo').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalTipo').textContent = idEnEdicion ? 'Editar tipo de vehículo' : 'Nuevo tipo de vehículo';
            modalTipo.show();
        @endif
    </script>
@endpush

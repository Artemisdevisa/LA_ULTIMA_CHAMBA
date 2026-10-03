@extends('layouts.panel')

@section('title', 'Marcas - RECOLECTA')
@section('greeting', 'Marcas')
@section('role', 'Gestión de marcas vehiculares')

@push('estilos')
    <style>
        .imagen-marca {
            width: 56px;
            height: 40px;
            object-fit: contain;
        }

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
        <form method="GET" action="{{ route('panel.vehiculos.marcas') }}" class="row g-2 align-items-center">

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
                    <a href="{{ route('panel.vehiculos.marcas') }}" class="btn btn-outline-neutro">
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

                <button type="button" class="btn btn-verde" id="btnNuevaMarca">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Marca
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE MARCAS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Imagen</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-center">Estado</th>
                        <th scope="col" class="text-center">Creación</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($marcas as $marca)
                        <tr>
                            <td>
                                @if ($marca->imagen)
                                    <img src="{{ asset('storage/'.$marca->imagen) }}" alt="{{ $marca->nombre }}"
                                         class="imagen-marca rounded border">
                                @else
                                    <span class="texto-suave"><i class="bi bi-image fs-4"></i></span>
                                @endif
                            </td>

                            <td class="fw-bold">{{ $marca->nombre }}</td>

                            <td>{{ $marca->descripcion }}</td>

                            <td class="text-center">
                                {{-- Clic en la etiqueta: invierte el estado. --}}
                                <form method="POST" action="{{ route('panel.vehiculos.marcas.estado', $marca) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Clic para cambiar el estado"
                                            class="estado {{ $marca->estado ? 'estado-activo' : 'estado-inactivo' }}">
                                        {{ $marca->estado ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </form>
                            </td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $marca->created_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $marca->created_at?->format('H:i') }}</small>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-marca"
                                            title="Editar" data-marca="{{ json_encode($marca->only([
                                                'id', 'nombre', 'descripcion'
                                            ])) }}"
                                            data-imagen="{{ $marca->imagen ? asset('storage/'.$marca->imagen) : '' }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="{{ route('panel.vehiculos.marcas.destroy', $marca) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-marca"
                                                title="Eliminar" data-nombre="{{ $marca->nombre }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center texto-suave py-4">
                                @if (request('buscar'))
                                    Ninguna marca coincide con la búsqueda.
                                @else
                                    Aún no hay marcas registradas.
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
        {{ $marcas->links() }}
    </div>

    @include('panel.vehiculos.marcas._Modal')

@endsection

@push('scripts')
    <script>
        const modalMarca = new bootstrap.Modal('#modalMarca');
        const formulario = document.getElementById('formularioMarca');
        const rutaListado = @json(route('panel.vehiculos.marcas'));

        /** Prepara el modal: sin datos registra, con datos edita. */
        function abrirModalMarca(marca = null, imagenActual = '') {
            formulario.reset();
            document.getElementById('vistaPrevia').src = imagenActual;
            document.getElementById('vistaPrevia').classList.toggle('d-none', !imagenActual);
            formulario.action = marca ? `${rutaListado}/${marca.id}` : rutaListado;
            document.getElementById('metodoMarca').value = marca ? 'PUT' : 'POST';
            document.getElementById('marcaId').value = marca ? marca.id : '';
            document.getElementById('tituloModalMarca').textContent = marca ? 'Editar marca' : 'Nueva marca';
            document.getElementById('ayudaImagen').classList.toggle('d-none', !marca);

            if (marca) {
                for (const [campo, valor] of Object.entries(marca)) {
                    const control = formulario.elements[campo];
                    if (control) {
                        control.value = typeof valor === 'boolean' ? Number(valor) : valor;
                    }
                }
            }

            modalMarca.show();
        }

        document.getElementById('btnNuevaMarca')
            .addEventListener('click', () => abrirModalMarca());

        document.querySelectorAll('.btn-editar-marca').forEach((boton) => {
            boton.addEventListener('click', () => abrirModalMarca(JSON.parse(boton.dataset.marca), boton.dataset.imagen));
        });

        document.querySelectorAll('.btn-eliminar-marca').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar marca?',
                    text: `Se eliminará la marca ${boton.dataset.nombre}. Esta acción no se puede deshacer.`,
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
            const idEnEdicion = document.getElementById('marcaId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : rutaListado;
            document.getElementById('metodoMarca').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalMarca').textContent = idEnEdicion ? 'Editar marca' : 'Nueva marca';
            document.getElementById('ayudaImagen').classList.toggle('d-none', !idEnEdicion);
            modalMarca.show();
        @endif
    </script>
@endpush

@extends('layouts.panel')

@section('title', 'Modelos - RECOLECTA')
@section('greeting', 'Modelos')
@section('role', 'Gestión de modelos por marca')

@push('estilos')
    <style>
        .etiqueta {
            display: inline-block;
            padding: .2rem .6rem;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 600;
            line-height: 1.4;
        }

        .etiqueta-verde {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .imagen-modelo {
            width: 56px;
            height: 40px;
            object-fit: cover;
        }

        /* ---------- Tabla ---------- */
        .tabla-modelos {
            --bs-table-hover-bg: var(--color-light-bg);
            margin-bottom: 0;
        }

        .tabla-modelos thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-weight: 700;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--color-border);
        }

        .tabla-modelos th,
        .tabla-modelos td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .tabla-modelos tbody tr:last-child td {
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
        <form method="GET" action="{{ route('panel.vehiculos.modelos') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por modelo o marca">
                </div>
            </div>
            @if (request('buscar'))
                <div class="col-auto">
                    <a href="{{ route('panel.vehiculos.modelos') }}" class="btn btn-outline-neutro">
                        Limpiar
                    </a>
                </div>
            @endif

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>

                <button type="button" class="btn btn-verde" id="btnNuevoModelo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Modelo
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE MODELOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-modelos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Imagen</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Marca</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-center">Creación</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($modelos as $modelo)
                        <tr>
                            <td>
                                @if ($modelo->imagen)
                                    <img src="{{ asset('storage/'.$modelo->imagen) }}" alt="{{ $modelo->nombre }}"
                                         class="imagen-modelo rounded border">
                                @else
                                    <span class="texto-suave"><i class="bi bi-image fs-4"></i></span>
                                @endif
                            </td>

                            <td class="fw-bold">{{ $modelo->nombre }}</td>

                            <td>
                                <span class="etiqueta etiqueta-verde">{{ $modelo->marca?->nombre }}</span>
                            </td>

                            <td>{{ $modelo->descripcion }}</td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $modelo->created_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $modelo->created_at?->format('H:i') }}</small>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-modelo"
                                            title="Editar" data-modelo="{{ json_encode($modelo->only([
                                                'id', 'nombre', 'descripcion', 'marca_id'
                                            ])) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="{{ route('panel.vehiculos.modelos.destroy', $modelo) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-modelo"
                                                title="Eliminar" data-nombre="{{ $modelo->nombre }}">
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
                                    Ningún modelo coincide con la búsqueda.
                                @else
                                    Aún no hay modelos registrados.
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
        {{ $modelos->links() }}
    </div>

    @include('panel.vehiculos.modelos._Modal')

@endsection

@push('scripts')
    <script>
        const modalModelo = new bootstrap.Modal('#modalModelo');
        const formulario = document.getElementById('formularioModelo');
        const rutaListado = @json(route('panel.vehiculos.modelos'));

        /** Prepara el modal: sin datos registra, con datos edita. */
        function abrirModalModelo(modelo = null) {
            formulario.reset();
            formulario.action = modelo ? `${rutaListado}/${modelo.id}` : rutaListado;
            document.getElementById('metodoModelo').value = modelo ? 'PUT' : 'POST';
            document.getElementById('modeloId').value = modelo ? modelo.id : '';
            document.getElementById('tituloModalModelo').textContent = modelo ? 'Editar modelo' : 'Nuevo modelo';
            document.getElementById('ayudaImagen').classList.toggle('d-none', !modelo);

            if (modelo) {
                for (const [campo, valor] of Object.entries(modelo)) {
                    const control = formulario.elements[campo];
                    if (control) {
                        control.value = valor ?? '';
                    }
                }
            }

            modalModelo.show();
        }

        document.getElementById('btnNuevoModelo')
            .addEventListener('click', () => abrirModalModelo());

        document.querySelectorAll('.btn-editar-modelo').forEach((boton) => {
            boton.addEventListener('click', () => abrirModalModelo(JSON.parse(boton.dataset.modelo)));
        });

        document.querySelectorAll('.btn-eliminar-modelo').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar modelo?',
                    text: `Se eliminará el modelo ${boton.dataset.nombre}. Esta acción no se puede deshacer.`,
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
            const idEnEdicion = document.getElementById('modeloId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : rutaListado;
            document.getElementById('metodoModelo').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalModelo').textContent = idEnEdicion ? 'Editar modelo' : 'Nuevo modelo';
            document.getElementById('ayudaImagen').classList.toggle('d-none', !idEnEdicion);
            modalModelo.show();
        @endif
    </script>
@endpush

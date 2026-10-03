@extends('layouts.panel')

@section('title', 'Vehículos - RECOLECTA')
@section('greeting', 'Vehículos')
@section('role', 'Gestión de la flota vehicular')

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

        .imagen-vehiculo {
            width: 56px;
            height: 40px;
            object-fit: cover;
        }

        .imagen-galeria {
            width: 100%;
            height: 140px;
            object-fit: cover;
        }

        .imagen-principal {
            outline: 3px solid #15803D;
        }

        .etiqueta-gris {
            background-color: #F1F5F9;
            color: var(--color-muted);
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
        <form method="GET" action="{{ route('panel.vehiculos.listado') }}" class="row g-2 align-items-center">

            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search texto-suave"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" name="buscar"
                           value="{{ request('buscar') }}" placeholder="Buscar por placa o modelo">
                </div>
            </div>

            <div class="col-7 col-lg-2">
                <select class="form-select" name="tipo" onchange="this.form.submit()">
                    <option value="">Todos los tipos</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}" @selected(request('tipo') == $tipo->id)>
                            {{ $tipo->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if (request('buscar') || request('tipo') || request('filas'))
                <div class="col-auto">
                    <a href="{{ route('panel.vehiculos.listado') }}" class="btn btn-outline-neutro">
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

                <button type="button" class="btn btn-verde" id="btnNuevoVehiculo">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo vehículo
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE VEHÍCULOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Imagen</th>
                        <th scope="col">Placa</th>
                        <th scope="col">Marca y modelo</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Color</th>
                        <th scope="col">Año</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehiculos as $vehiculo)
                        <tr>
                            <td>
                                @php($principal = $vehiculo->imagenes->firstWhere('es_perfil', true))
                                @if ($principal)
                                    <img src="{{ asset('storage/'.$principal->imagen) }}"
                                         alt="{{ $vehiculo->placa }}" class="imagen-vehiculo rounded border">
                                @else
                                    <span class="texto-suave"><i class="bi bi-image fs-4"></i></span>
                                @endif
                            </td>

                            <td class="fw-bold">{{ $vehiculo->placa }}</td>

                            <td>{{ $vehiculo->modelo->marca->nombre }} {{ $vehiculo->modelo->nombre }}</td>

                            <td>{{ $vehiculo->tipo->nombre }}</td>

                            <td class="texto-suave">{{ $vehiculo->color->nombre }}</td>

                            <td class="texto-suave">{{ $vehiculo->anio }}</td>

                            <td>
                                <span class="etiqueta {{ $vehiculo->estado ? 'etiqueta-verde' : 'etiqueta-gris' }}">
                                    {{ $vehiculo->estado ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-oscuro" title="Imágenes"
                                            data-bs-toggle="modal" data-bs-target="#modalImagenes{{ $vehiculo->id }}">
                                        <i class="bi bi-images"></i>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-vehiculo"
                                            title="Editar" data-vehiculo="{{ json_encode($vehiculo->only([
                                                'id', 'placa', 'anio', 'capacidad_ocupantes', 'capacidad_carga',
                                                'descripcion', 'estado', 'modelo_id', 'color_id', 'tipo_vehiculo_id',
                                            ])) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="{{ route('panel.vehiculos.listado.destroy', $vehiculo) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-vehiculo"
                                                title="Eliminar" data-placa="{{ $vehiculo->placa }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center texto-suave py-4">
                                @if (request('buscar') || request('tipo'))
                                    Ningún vehículo coincide con la búsqueda.
                                @else
                                    Aún no hay vehículos registrados.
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
        {{ $vehiculos->links() }}
    </div>

    @include('panel.vehiculos.vehiculos._Modal')

    @foreach ($vehiculos as $vehiculo)
        @include('panel.vehiculos.vehiculos._ModalImagenes')
    @endforeach

@endsection

@push('scripts')
    <script>
        const modalVehiculo = new bootstrap.Modal('#modalVehiculo');
        const formulario = document.getElementById('formularioVehiculo');
        const rutaListado = @json(route('panel.vehiculos.listado'));

        /** Prepara el modal: sin datos registra, con datos edita. */
        function abrirModalVehiculo(vehiculo = null) {
            formulario.reset();
            formulario.action = vehiculo ? `${rutaListado}/${vehiculo.id}` : `${rutaListado}`;
            document.getElementById('metodoVehiculo').value = vehiculo ? 'PUT' : 'POST';
            document.getElementById('vehiculoId').value = vehiculo ? vehiculo.id : '';
            document.getElementById('tituloModalVehiculo').textContent = vehiculo ? 'Editar vehículo' : 'Nuevo vehículo';

            if (vehiculo) {
                for (const [campo, valor] of Object.entries(vehiculo)) {
                    const control = formulario.elements[campo];
                    if (control) {
                        control.value = typeof valor === 'boolean' ? Number(valor) : valor;
                    }
                }
            }

            modalVehiculo.show();
        }

        document.getElementById('btnNuevoVehiculo')
            .addEventListener('click', () => abrirModalVehiculo());

        document.querySelectorAll('.btn-editar-vehiculo').forEach((boton) => {
            // data-vehiculo -> dataset.vehiculo
            boton.addEventListener('click', () => abrirModalVehiculo(JSON.parse(boton.dataset.vehiculo)));
        });

        document.querySelectorAll('.btn-eliminar-vehiculo').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar vehículo?',
                    text: `Se eliminará la unidad ${boton.dataset.placa}. Esta acción no se puede deshacer.`,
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

        document.querySelectorAll('.btn-eliminar-imagen').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar imagen?',
                    text: 'Esta acción no se puede deshacer.',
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

        {{-- Tras subir, cambiar o borrar una imagen se vuelve a abrir el modal de ese vehículo. --}}
        @if (session('abrir_imagenes') || old('galeria'))
            bootstrap.Modal.getOrCreateInstance('#modalImagenes{{ (int) (session('abrir_imagenes') ?? old('galeria')) }}').show();
        @endif

        @if (session('exito'))
            Swal.fire({
                icon: 'success',
                title: @json(session('exito')),
                timer: 2200,
                showConfirmButton: false,
            });
        @endif

        {{-- Si la validación falló, se vuelve a abrir el modal conservando lo escrito. --}}
        @if ($errors->any())
            const idEnEdicion = document.getElementById('vehiculoId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : `${rutaListado}`;
            document.getElementById('metodoVehiculo').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalVehiculo').textContent = idEnEdicion ? 'Editar vehículo' : 'Nuevo vehículo';
            modalVehiculo.show();
        @endif
    </script>
@endpush

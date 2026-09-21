@extends('layouts.panel')

@section('title', 'Vehículos - RECOLECTA')
@section('greeting', 'Vehículos')
@section('role', 'Gestión de la flota vehicular')

@push('estilos')
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
    </style>
@endpush

@section('content')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <button type="button" class="btn btn-verde" id="btnNuevoVehiculo">
                <i class="bi bi-plus-lg me-1"></i> Nuevo vehículo
            </button>
        </div>
    </div>

    {{-- ============ TABLA DE VEHÍCULOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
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
                            <td colspan="7" class="text-center texto-suave py-4">
                                Aún no hay vehículos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.vehiculos._Modal')

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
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

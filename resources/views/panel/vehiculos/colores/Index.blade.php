@extends('layouts.panel')

@section('title', 'Color - RECOLECTA')
@section('greeting', 'Colores')
@section('role', 'Gestión de colores de la flota vehicular')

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
        <form method="GET" action="{{ route('panel.vehiculos.colores') }}" class="row g-2 align-items-center">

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
                    <a href="{{ route('panel.vehiculos.colores') }}" class="btn btn-outline-neutro">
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

                <button type="button" class="btn btn-verde" id="btnNuevoColor">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Color
                </button>
            </div>

        </form>
    </div>

    {{-- ============ TABLA DE COLORES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-vehiculos align-middle">
                <thead>
                    <tr>
                        <th scope="col">Color</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código Rgb</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-center">Creación</th>
                        <th scope="col" class="text-center">Actualización</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($colores as $color)
                        <tr>
                            <td>
                                <span class="d-inline-block rounded border"
                                      style="width: 28px; height: 28px; background-color: {{ $color->color_rgb }};"
                                      title="{{ $color->color_rgb }}"></span>
                            </td>

                            <td class="fw-bold">{{ $color->nombre }}</td>

                            <td>{{ $color->color_rgb }}</td>

                            <td>{{ $color->descripcion }}</td>
                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $color->created_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $color->created_at?->format('H:i') }}</small>
                            </td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $color->updated_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $color->updated_at?->format('H:i') }}</small>
                            </td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-neutro btn-editar-color"
                                            title="Editar" data-color="{{ json_encode($color->only([
                                                'id', 'nombre', 'color_rgb', 'descripcion'
                                            ])) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form method="POST" action="{{ route('panel.vehiculos.colores.destroy', $color) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-color"
                                                title="Eliminar" data-color="{{ $color->nombre }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center texto-suave py-4">
                                @if (request('buscar'))
                                    Ningún color coincide con la búsqueda.
                                @else
                                    Aún no hay colores registrados.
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
        {{ $colores->links() }}
    </div>


    @include('panel.vehiculos.colores._Modal')

@endsection

@push('scripts')
    <script>
        const modalColor = new bootstrap.Modal('#modalColor');
        const formulario = document.getElementById('formularioColor');
        const rutaListado = @json(route('panel.vehiculos.colores'));

        /** Prepara el modal: sin datos registra, con datos edita. */
        function abrirModalColor(color = null) {
            formulario.reset();
            formulario.action = color ? `${rutaListado}/${color.id}` : `${rutaListado}`;
            document.getElementById('metodoColor').value = color ? 'PUT' : 'POST';
            document.getElementById('colorId').value = color ? color.id : '';
            document.getElementById('tituloModalColor').textContent = color ? 'Editar color' : 'Nuevo color';

            if (color) {
                for (const [campo, valor] of Object.entries(color)) {
                    const control = formulario.elements[campo];
                    if (control) {
                        control.value = typeof valor === 'boolean' ? Number(valor) : valor;
                    }
                }

                document.getElementById('selectorColor').value = color.color_rgb;
            }

            modalColor.show();
        }

        document.getElementById('btnNuevoColor')
            .addEventListener('click', () => abrirModalColor());

        document.querySelectorAll('.btn-editar-color').forEach((boton) => {
            boton.addEventListener('click', () => abrirModalColor(JSON.parse(boton.dataset.color)));
        });

        document.querySelectorAll('.btn-eliminar-color').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar color?',
                    text: `Se eliminará el color ${boton.dataset.color}. Esta acción no se puede deshacer.`,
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
            const idEnEdicion = document.getElementById('colorId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : `${rutaListado}`;
            document.getElementById('metodoColor').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalColor').textContent = idEnEdicion ? 'Editar color' : 'Nuevo color';
            modalColor.show();
        @endif
    </script>
@endpush

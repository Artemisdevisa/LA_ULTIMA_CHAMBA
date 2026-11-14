@extends('layouts.panel')

@section('title', 'Colores - RECOLECTA')
@section('greeting', 'Colores')
@section('role', 'Gestión de colores de la flota vehicular')

{{-- Tabla con DataTables: la lógica común (cargar, crear, editar, eliminar) está en panel._datatables --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoColor">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Color
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaColores" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Color</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código RGB</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.colores._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            /** Cuadrito con el color, para ver de un vistazo cuál es. */
            function muestraDeColor(valor, tipo) {
                if (tipo !== 'display') return valor;
                const muestra = document.createElement('span');
                muestra.className = 'd-inline-block rounded border';
                muestra.style.width = '28px';
                muestra.style.height = '28px';
                muestra.style.backgroundColor = /^#[0-9A-Fa-f]{6}$/.test(valor) ? valor : 'transparent';
                muestra.title = valor;
                return muestra;
            }

            /** La paleta (input color) sigue al código hex que quedó cargado en el formulario. */
            const sincronizarPaleta = (formulario) => {
                document.getElementById('selectorColor').value = formulario.elements.color_rgb.value || '#FFFFFF';
            };

            T.iniciar({
                tabla: '#tablaColores', formulario: '#formularioColor', modal: '#modalColor',
                botonNuevo: '#btnNuevoColor', campoId: 'color_id', modulo: 'vehiculos-colores',
                ruta: @json(route('panel.vehiculos.colores')),
                tituloNuevo: 'Nuevo color', tituloEditar: 'Editar color', tituloEliminar: '¿Eliminar color?',
                erroresIniciales: @json($errors->all()),
                orden: [[4, 'desc']],
                columnas: [
                    { data: 'color_rgb', render: muestraDeColor, orderable: false, searchable: false },
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'color_rgb', render: DataTable.render.text() },
                    { data: 'descripcion', render: DataTable.render.text() },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'vehiculos-colores'), orderable: false, searchable: false },
                ],
                alAbrir: (_fila, formulario) => sincronizarPaleta(formulario),
                alRestaurar: sincronizarPaleta,
            });
        })();
    </script>
@endpush

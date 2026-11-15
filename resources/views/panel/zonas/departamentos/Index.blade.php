@extends('layouts.panel')

@section('title', 'Departamentos - RECOLECTA')
@section('greeting', 'Departamentos')
@section('role', 'Gestión de departamentos')

{{-- Tabla con DataTables: la lógica común (cargar, crear, editar, eliminar) está en panel._datatables --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoDepartamento">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Departamento
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaDepartamentos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincias</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.departamentos._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            T.iniciar({
                tabla: '#tablaDepartamentos', formulario: '#formularioDepartamento', modal: '#modalDepartamento',
                botonNuevo: '#btnNuevoDepartamento', campoId: 'departamento_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.departamentos.index')),
                tituloNuevo: 'Nuevo departamento', tituloEditar: 'Editar departamento', tituloEliminar: '¿Eliminar departamento?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: DataTable.render.text() },
                    { data: 'provincias_count' },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
            });
        })();
    </script>
@endpush

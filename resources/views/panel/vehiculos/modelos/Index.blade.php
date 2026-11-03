@extends('layouts.panel')

@section('title', 'Modelos - RECOLECTA')
@section('greeting', 'Modelos')
@section('role', 'Gestión de modelos por marca')

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-end">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoModelo"><i class="bi bi-plus-lg me-1"></i> Nuevo modelo</button>
    </div>
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaModelos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Marca</th><th scope="col">Descripción</th><th scope="col">Creación</th><th scope="col">Acciones</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    @include('panel.vehiculos.modelos._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const ui = T.iniciar({
                tabla: '#tablaModelos', formulario: '#formularioModelo', modal: '#modalModelo',
                botonNuevo: '#btnNuevoModelo', campoId: 'modelo_id', modulo: 'vehiculos-modelos',
                ruta: @json(route('panel.vehiculos.modelos')),
                tituloNuevo: 'Nuevo modelo', tituloEditar: 'Editar modelo', tituloEliminar: '¿Eliminar modelo?',
                erroresIniciales: @json($errors->all()),
                busqueda: @json(request('buscar', '')),
                orden: [[3, 'desc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'marca', render: DataTable.render.text() },
                    { data: 'descripcion', render: DataTable.render.text() },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'vehiculos-modelos'), orderable: false, searchable: false },
                ],
            });
        })();
    </script>
@endpush

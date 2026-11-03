@extends('layouts.panel')

@section('title', 'Tipos de vehículo - RECOLECTA')
@section('greeting', 'Tipos de vehículo')
@section('role', 'Gestión de tipos de la flota vehicular')

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-end">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoTipo"><i class="bi bi-plus-lg me-1"></i> Nuevo tipo de vehículo</button>
    </div>
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaTipos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estado</th><th scope="col">Creación</th><th scope="col">Actualización</th><th scope="col">Acciones</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    @include('panel.vehiculos.tipos_vehiculos._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const ui = T.iniciar({
                tabla: '#tablaTipos', formulario: '#formularioTipo', modal: '#modalTipo',
                botonNuevo: '#btnNuevoTipo', campoId: 'tipo_id', modulo: 'vehiculos-tipos',
                ruta: @json(route('panel.vehiculos.tipos_vehiculos')),
                tituloNuevo: 'Nuevo tipo de vehículo', tituloEditar: 'Editar tipo de vehículo', tituloEliminar: '¿Eliminar tipo de vehículo?',
                erroresIniciales: @json($errors->all()),
                busqueda: @json(request('buscar', '')),
                orden: [[3, 'desc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'descripcion', render: DataTable.render.text() },
                    { data: 'estado', render: T.estado },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'vehiculos-tipos'), orderable: false, searchable: false },
                ],
            });
        })();
    </script>
@endpush

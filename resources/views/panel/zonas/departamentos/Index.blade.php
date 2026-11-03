@extends('layouts.panel')

@section('title', 'Departamentos - RECOLECTA')
@section('greeting', 'Departamentos')
@section('role', 'Gestión de departamentos')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-end">
        <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoDepartamento"><i class="bi bi-plus-lg me-1"></i> Nuevo Departamento</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaDepartamentos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincias</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.departamentos._Modal')

    <x-modal-detalle id="modalDepartamentoVer" titulo="Detalle del departamento">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" />
            <x-detalle-campo etiqueta="Código" campo="codigo" />
            <x-detalle-campo etiqueta="Provincias" campo="provincias" />
            <x-detalle-campo etiqueta="Creado el" campo="creado" />
            <x-detalle-campo etiqueta="Actualizado el" campo="actualizado" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;

            T.iniciar({
                tabla: '#tablaDepartamentos', formulario: '#formularioDepartamento', modal: '#modalDepartamento',
                botonNuevo: '#btnNuevoDepartamento', campoId: 'departamento_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.departamentos.index')),
                tituloNuevo: 'Nuevo departamento', tituloEditar: 'Editar departamento', tituloEliminar: '¿Eliminar departamento?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'provincias_count' },
                    { data: null, render: T.acciones(false, true, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalDepartamentoVer');
                    llenarCampos(ventana, fila);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });
        })();
    </script>
@endpush

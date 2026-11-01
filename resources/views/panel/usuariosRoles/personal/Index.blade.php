@extends('layouts.panel')

@section('title', 'Personal - Usuarios - RECOLECTA')
@section('greeting', 'Personal')
@section('role', 'Personal con cuenta de acceso')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')

    @include('panel.usuariosRoles._alertas')

    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.usuarios-roles.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <a href="{{ route('panel.usuarios-roles.funciones.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-wrench-adjustable me-1"></i> Funciones y permisos
        </a>
    </div>

    {{--
        El "rol" de cada persona es su Función, y se elige con un combobox al crearla o editarla
        desde el módulo Personal. Aquí solo se ve quién tiene cuenta.
    --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h6 class="fw-bold mb-1">Personal con cuenta de acceso</h6>
        <p class="small texto-suave">
            Su función se asigna desde el módulo Personal al crear o editar a la persona.
        </p>
        <div class="table-responsive">
            <table id="tablaPersonalConCuenta" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Función</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;

            new DataTable('#tablaPersonalConCuenta', {
                processing: true,
                serverSide: false,
                ajax: (_datos, responder) => {
                    T.pedirJson(@json(route('panel.usuarios-roles.personal.cuentas'))).then(responder).catch((error) => {
                        responder({ data: [] });
                        T.avisarError(error);
                    });
                },
                order: [[0, 'asc']],
                language: {
                    emptyTable: 'Aún no hay registros.', zeroRecords: 'Ningún registro coincide con la búsqueda.',
                    search: 'Buscar:', lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                    infoFiltered: '(filtrados de _MAX_ registros)', loadingRecords: 'Cargando…', processing: 'Procesando…',
                    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                },
                columns: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'dni' },
                    { data: 'email', render: DataTable.render.text() },
                    { data: 'funcion_nombre', render: DataTable.render.text() },
                    { data: 'estado', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estado ${valor ? 'estado-activo' : 'estado-inactivo'}">${valor ? 'Activo' : 'Inactivo'}</span>` : Number(valor) },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (_valor, tipo, fila) => tipo !== 'display' ? '' : `<div class="d-flex justify-content-end">
                            <a href="${fila.permisos_url}" class="btn btn-sm btn-outline-neutro" title="Permisos de su función">
                                <i class="bi bi-wrench-adjustable"></i>
                            </a>
                        </div>`,
                    },
                ],
            });
        })();
    </script>
@endpush

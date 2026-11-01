@extends('layouts.panel')

@section('title', 'Funciones y permisos - RECOLECTA')
@section('greeting', 'Funciones y permisos')
@section('role', 'Qué puede hacer cada función en el panel')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')

    @include('panel.usuariosRoles._alertas')

    <div class="tarjeta shadow-sm p-3 mb-4">
        <a href="{{ route('panel.usuarios-roles.personal.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h6 class="fw-bold mb-1">Funciones y sus permisos</h6>
        <p class="small texto-suave">
            Qué puede ver, crear, editar o eliminar cada función en el panel. Afecta a todo el
            personal que tenga esa función.
        </p>
        <div class="table-responsive">
            <table id="tablaFuncionesPermisos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Función</th>
                        <th scope="col">Personal</th>
                        <th scope="col">Entra al panel</th>
                        <th scope="col">Permisos asignados</th>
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

            new DataTable('#tablaFuncionesPermisos', {
                processing: true,
                serverSide: false,
                ajax: (_datos, responder) => {
                    T.pedirJson(@json(route('panel.usuarios-roles.personal.funciones'))).then(responder).catch((error) => {
                        responder({ data: [] });
                        T.avisarError(error);
                    });
                },
                order: [[0, 'asc']],
                language: {
                    emptyTable: 'Aún no hay funciones registradas.', zeroRecords: 'Ninguna función coincide con la búsqueda.',
                    search: 'Buscar:', lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                    infoFiltered: '(filtrados de _MAX_ registros)', loadingRecords: 'Cargando…', processing: 'Procesando…',
                    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                },
                columns: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'personal_count' },
                    { data: 'entra_al_panel', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estado ${valor ? 'estado-activo' : 'estado-inactivo'}">${valor ? 'Sí' : 'No'}</span>` : Number(valor) },
                    { data: 'permisos_count', render: (valor, tipo, fila) => tipo === 'display' ? `${valor} de ${fila.total_permisos}` : valor },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (_valor, tipo, fila) => tipo !== 'display' ? '' : `<div class="d-flex justify-content-end">
                            <a href="${fila.permisos_url}" class="btn btn-sm btn-outline-neutro" title="Configurar permisos">
                                <i class="bi bi-wrench-adjustable"></i> Permisos
                            </a>
                        </div>`,
                    },
                ],
            });
        })();
    </script>
@endpush

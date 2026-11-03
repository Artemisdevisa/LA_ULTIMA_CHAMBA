@extends('layouts.panel')

@section('title', 'Ciudadanos - RECOLECTA')
@section('greeting', 'Ciudadanos')
@section('role', 'Cuentas de ciudadanos')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')

    @include('panel.usuariosRoles._alertas')

    {{--
        Las cuentas del personal (conductores, ayudantes, administrador) se crean y editan
        desde el módulo Personal. Aquí solo se gestionan las cuentas de los ciudadanos.
    --}}
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.usuarios-roles.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoCiudadano"><i class="bi bi-plus-lg me-1"></i> Nuevo Ciudadano</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaCiudadanos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Distrito</th>
                        <th scope="col">Registrado</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.usuariosRoles.usuarios._Modal')

    <x-modal-detalle id="modalCiudadanoVer" titulo="Detalle de la cuenta">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="name" ancho="col-12" />
            <x-detalle-campo etiqueta="Correo" campo="email" ancho="col-12" />
            <x-detalle-campo etiqueta="Distrito" campo="distrito_nombre" />
            <x-detalle-campo etiqueta="Teléfono" campo="telefono" />
            <x-detalle-campo etiqueta="Dirección" campo="direccion" ancho="col-12" />
            <x-detalle-campo etiqueta="Registrado el" campo="creacion_texto" />
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;

            T.iniciar({
                tabla: '#tablaCiudadanos', formulario: '#formularioCiudadano', modal: '#modalCiudadano',
                botonNuevo: '#btnNuevoCiudadano', campoId: 'usuario_id', modulo: 'usuarios-ciudadanos',
                ruta: @json(route('panel.usuarios-roles.usuarios.index')),
                tituloNuevo: 'Nuevo ciudadano', tituloEditar: 'Editar ciudadano', tituloEliminar: '¿Eliminar cuenta?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'email', render: DataTable.render.text() },
                    { data: 'distrito_nombre', render: DataTable.render.text() },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'estado', render: T.estado },
                    { data: null, render: T.acciones(false, true, 'usuarios-ciudadanos'), orderable: false, searchable: false },
                ],
                alAbrir: (fila, formulario) => {
                    formulario.elements.password.required = !fila;
                    formulario.elements.password.placeholder = fila ? 'Déjalo vacío para conservar la actual' : '';
                },
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalCiudadanoVer');
                    llenarCampos(ventana, {
                        ...fila,
                        creacion_texto: fila.creacion.mostrar,
                        telefono: fila.telefono || '—',
                        direccion: fila.direccion || '—',
                    });
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });
        })();
    </script>
@endpush

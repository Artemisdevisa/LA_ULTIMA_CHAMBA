@extends('layouts.panel')

@section('title', 'Mantenimiento - RECOLECTA')
@section('greeting', 'Mantenimiento')
@section('role', 'Programación de los mantenimientos de los vehículos')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('panel.dashboard') }}"><i class="bi bi-house"></i> Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.index') }}">Gestión de vehículos</a></li>
            <li class="breadcrumb-item active" aria-current="page">Mantenimiento</li>
        </ol>
    </nav>

    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoMantenimiento"><i class="bi bi-plus-lg me-1"></i> Nuevo mantenimiento</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h2 class="h5 fw-bold mb-3"><i class="bi bi-tools me-2"></i>Mantenimientos programados</h2>
        <div class="table-responsive">
            <table id="tablaMantenimientos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Fecha de inicio</th>
                        <th scope="col">Fecha de fin</th>
                        <th scope="col">Horarios</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.mantenimiento._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            function acciones(_valor, tipo, fila) {
                if (tipo !== 'display') return '';
                return `<div class="d-flex gap-2 justify-content-end">
                    <a href="${fila.horarios_url}" class="btn btn-sm btn-outline-oscuro text-nowrap" title="Ver horarios"><i class="bi bi-calendar-week me-1"></i>Ver horarios</a>
                    ${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', true)}
                    ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', true)}
                </div>`;
            }

            T.iniciar({
                tabla: '#tablaMantenimientos', formulario: '#formularioMantenimiento', modal: '#modalMantenimiento',
                botonNuevo: '#btnNuevoMantenimiento', campoId: 'mantenimiento_id',
                ruta: @json(route('panel.vehiculos.mantenimientos.index')),
                tituloNuevo: 'Registrar mantenimiento', tituloEditar: 'Editar mantenimiento', tituloEliminar: '¿Eliminar mantenimiento?',
                orden: [[1, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'inicio_texto', render: (valor, tipo, fila) => tipo === 'sort' ? fila.fecha_inicio : valor, className: 'text-nowrap' },
                    { data: 'fin_texto', render: (valor, tipo, fila) => tipo === 'sort' ? fila.fecha_fin : valor, className: 'text-nowrap' },
                    { data: 'horarios_count', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul">${valor} ${valor === 1 ? 'horario' : 'horarios'}</span>` : valor },
                    { data: null, render: acciones, orderable: false, searchable: false },
                ],
            });
        })();
    </script>
@endpush

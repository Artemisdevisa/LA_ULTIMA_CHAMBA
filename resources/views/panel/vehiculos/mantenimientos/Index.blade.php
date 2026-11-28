@extends('layouts.panel')

@section('title', 'Mantenimiento - RECOLECTA')
@section('greeting', 'Mantenimientos programados')
@section('role', 'Gestión de vehículos / Mantenimiento')

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoMantenimiento">
            <i class="bi bi-plus-lg me-1"></i> Nuevo mantenimiento
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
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

    @include('panel.vehiculos.mantenimientos._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            T.iniciar({
                tabla: '#tablaMantenimientos', formulario: '#formularioMantenimiento', modal: '#modalMantenimiento',
                botonNuevo: '#btnNuevoMantenimiento', campoId: 'mantenimiento_id',
                ruta: @json(route('panel.vehiculos.mantenimientos')),
                tituloNuevo: 'Registrar mantenimiento', tituloEditar: 'Editar mantenimiento', tituloEliminar: '¿Eliminar el mantenimiento con todos sus horarios y días generados?',
                orden: [[1, 'desc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'inicio', render: T.fecha, className: 'text-nowrap' },
                    { data: 'fin', render: T.fecha, className: 'text-nowrap' },
                    {
                        data: 'horarios_count', searchable: false,
                        render: (valor, tipo) => tipo === 'display' ? `<span class="badge rounded-pill text-bg-info">${valor} ${valor === 1 ? 'horario' : 'horarios'}</span>` : valor,
                    },
                    { data: null, render: T.acciones(false, true), orderable: false, searchable: false },
                ],
                alAbrir: (fila, formulario) => {
                    const hoy = @json(today()->toDateString());
                    formulario.elements.fecha_inicio.min = fila && fila.fecha_inicio < hoy ? fila.fecha_inicio : hoy;
                    const bloqueado = Boolean(fila?.inicio_bloqueado);
                    formulario.elements.fecha_inicio.readOnly = bloqueado;
                    document.getElementById('avisoInicioBloqueado').classList.toggle('d-none', !bloqueado);
                    formulario.elements.fecha_fin.min = formulario.elements.fecha_inicio.value;
                },
                alAccion: (accion, fila) => {
                    if (accion === 'ver') window.location.href = fila.horarios_url;
                },
            });
        })();
    </script>
@endpush

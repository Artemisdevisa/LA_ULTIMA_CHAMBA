@extends('layouts.panel')

@section('title', 'Provincias - RECOLECTA')
@section('greeting', 'Provincias')
@section('role', 'Gestión de provincias')

{{-- Tabla con DataTables: la lógica común (cargar, crear, editar, eliminar) está en panel._datatables --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <div class="d-flex flex-wrap gap-2">
            {{-- Filtro en el navegador: solo las provincias del departamento elegido --}}
            <select class="form-select w-auto" id="filtroDepartamento" aria-label="Filtrar por departamento"
                    onchange="window.tablaProvincias.draw()">
                <option value="">Todos los departamentos</option>
                @foreach ($departamentos as $departamento)
                    <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-verde" id="btnNuevaProvincia">
                <i class="bi bi-plus-lg me-1"></i> Nueva Provincia
            </button>
        </div>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaProvincias" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Distritos</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.provincias._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const filtroDepartamento = document.getElementById('filtroDepartamento');

            const { tabla } = T.iniciar({
                tabla: '#tablaProvincias', formulario: '#formularioProvincia', modal: '#modalProvincia',
                botonNuevo: '#btnNuevaProvincia', campoId: 'provincia_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.provincias.index')),
                tituloNuevo: 'Nueva provincia', tituloEditar: 'Editar provincia', tituloEliminar: '¿Eliminar provincia?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: DataTable.render.text() },
                    { data: 'departamento', render: DataTable.render.text() },
                    { data: 'distritos_count' },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
            });

            tabla.search.fixed('departamento', (_texto, fila) =>
                !filtroDepartamento.value || String(fila.departamento_id) === filtroDepartamento.value);
            window.tablaProvincias = tabla;
        })();
    </script>
@endpush

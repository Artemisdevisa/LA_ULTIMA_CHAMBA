@extends('layouts.panel')

@section('title', 'Distritos - RECOLECTA')
@section('greeting', 'Distritos')
@section('role', 'Gestión de distritos')

{{-- Tabla con DataTables: la lógica común (cargar, crear, editar, eliminar) está en panel._datatables --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <div class="d-flex flex-wrap gap-2">
            {{-- Filtros en el navegador: al elegir un departamento, el de provincia solo muestra las suyas --}}
            <select class="form-select w-auto" id="filtroDepartamento" aria-label="Filtrar por departamento"
                    onchange="filtrarProvincias(document.getElementById('filtroProvincia'), this.value); window.tablaDistritos.draw()">
                <option value="">Todos los departamentos</option>
                @foreach ($departamentos as $departamento)
                    <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                @endforeach
            </select>
            <select class="form-select w-auto" id="filtroProvincia" aria-label="Filtrar por provincia"
                    onchange="window.tablaDistritos.draw()">
                <option value="">Todas las provincias</option>
                @foreach ($provincias as $provincia)
                    <option value="{{ $provincia->id }}" data-departamento="{{ $provincia->departamento_id }}">{{ $provincia->nombre }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-verde" id="btnNuevoDistrito">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Distrito
            </button>
        </div>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaDistritos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincia</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.distritos._Modal')
@endsection

@push('scripts')
    <script>
        /**
         * Deja visibles solo las provincias del departamento elegido (en el filtro y en el modal).
         * Si la provincia que estaba elegida ya no es de ese departamento, se limpia.
         */
        function filtrarProvincias(select, departamentoId) {
            for (const opcion of select.options) {
                if (opcion.value === '') continue;
                opcion.hidden = Boolean(departamentoId) && opcion.dataset.departamento !== departamentoId;
            }
            if (select.selectedOptions[0]?.hidden) select.value = '';
        }

        (() => {
            const T = TablasPanel;
            const filtroDepartamento = document.getElementById('filtroDepartamento');
            const filtroProvincia = document.getElementById('filtroProvincia');
            const provinciaDelModal = () => filtrarProvincias(
                document.getElementById('distrito_provincia_id'),
                document.getElementById('distrito_departamento_id').value,
            );

            const { tabla } = T.iniciar({
                tabla: '#tablaDistritos', formulario: '#formularioDistrito', modal: '#modalDistrito',
                botonNuevo: '#btnNuevoDistrito', campoId: 'distrito_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.distritos.index')),
                tituloNuevo: 'Nuevo distrito', tituloEditar: 'Editar distrito', tituloEliminar: '¿Eliminar distrito?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: DataTable.render.text() },
                    { data: 'provincia', render: DataTable.render.text() },
                    { data: 'departamento', render: DataTable.render.text() },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
                alAbrir: provinciaDelModal,
                alRestaurar: provinciaDelModal,
            });

            tabla.search.fixed('ubicacion', (_texto, fila) =>
                (!filtroDepartamento.value || String(fila.departamento_id) === filtroDepartamento.value)
                && (!filtroProvincia.value || String(fila.provincia_id) === filtroProvincia.value));
            window.tablaDistritos = tabla;
        })();
    </script>
@endpush

@extends('layouts.panel')

@section('title', 'Distritos - RECOLECTA')
@section('greeting', 'Distritos')
@section('role', 'Gestión de distritos')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div class="d-flex flex-wrap gap-2">
                <select class="form-select w-auto" id="filtroDepartamento" aria-label="Filtrar por departamento">
                    <option value="">Todos los departamentos</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                    @endforeach
                </select>

                <select class="form-select w-auto" id="filtroProvincia" aria-label="Filtrar por provincia">
                    <option value="">Todas las provincias</option>
                    @foreach ($provincias as $provincia)
                        <option value="{{ $provincia->id }}" data-departamento="{{ $provincia->departamento_id }}">{{ $provincia->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
                <button type="button" class="btn btn-verde" id="btnNuevoDistrito" @disabled($provincias->isEmpty())><i class="bi bi-plus-lg me-1"></i> Nuevo Distrito</button>
            </div>
        </div>

        @if ($provincias->isEmpty())
            <p class="small texto-suave mb-0 mt-2">
                Registra primero una <a href="{{ route('panel.zonas.provincias.index') }}">provincia</a> para poder crear distritos.
            </p>
        @endif
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaDistritos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Provincia</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.distritos._Modal')

    <x-modal-detalle id="modalDistritoVer" titulo="Detalle del distrito">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" />
            <x-detalle-campo etiqueta="Código" campo="codigo" />
            <x-detalle-campo etiqueta="Provincia" campo="provincia" />
            <x-detalle-campo etiqueta="Departamento" campo="departamento" />
            <x-detalle-campo etiqueta="Creado el" campo="creado" />
            <x-detalle-campo etiqueta="Actualizado el" campo="actualizado" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const selectDepartamento = document.getElementById('distrito_departamento_id');
            const selectProvincia = document.getElementById('distrito_provincia_id');
            const filtroDepartamento = document.getElementById('filtroDepartamento');
            const filtroProvincia = document.getElementById('filtroProvincia');

            /** Muestra solo las provincias del departamento elegido (en el modal y en el filtro). */
            function filtrarProvincias(select, departamentoId, conservar = true) {
                let valorSigueVisible = false;
                for (const opcion of select.options) {
                    if (opcion.value === '') continue;
                    opcion.hidden = Boolean(departamentoId) && departamentoId !== opcion.dataset.departamento;
                    opcion.disabled = opcion.hidden;
                    if (opcion.value === select.value && !opcion.hidden) valorSigueVisible = true;
                }
                if (!conservar || !valorSigueVisible) select.value = '';
            }

            const ui = T.iniciar({
                tabla: '#tablaDistritos', formulario: '#formularioDistrito', modal: '#modalDistrito',
                botonNuevo: '#btnNuevoDistrito', campoId: 'distrito_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.distritos.index')),
                tituloNuevo: 'Nuevo distrito', tituloEditar: 'Editar distrito', tituloEliminar: '¿Eliminar distrito?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'provincia', render: DataTable.render.text() },
                    { data: 'departamento', render: DataTable.render.text() },
                    { data: null, render: T.acciones(false, true, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
                // Al abrir, el departamento ya trae su valor: las provincias se filtran dejando la elegida
                alAbrir: () => filtrarProvincias(selectProvincia, selectDepartamento.value),
                alRestaurar: () => filtrarProvincias(selectProvincia, selectDepartamento.value),
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalDistritoVer');
                    llenarCampos(ventana, fila);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });

            selectDepartamento.addEventListener('change', () => filtrarProvincias(selectProvincia, selectDepartamento.value));

            ui.tabla.search.fixed('geografia', (_texto, fila) =>
                (!filtroDepartamento.value || String(fila.departamento_id) === filtroDepartamento.value)
                && (!filtroProvincia.value || String(fila.provincia_id) === filtroProvincia.value));
            filtroDepartamento.addEventListener('change', () => {
                filtrarProvincias(filtroProvincia, filtroDepartamento.value, false);
                ui.tabla.draw();
            });
            filtroProvincia.addEventListener('change', () => ui.tabla.draw());
            ui.tabla.draw();
        })();
    </script>
@endpush

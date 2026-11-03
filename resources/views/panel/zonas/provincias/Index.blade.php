@extends('layouts.panel')

@section('title', 'Provincias - RECOLECTA')
@section('greeting', 'Provincias')
@section('role', 'Gestión de provincias')

@push('estilos')
    @include('panel.zonas._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div class="d-flex gap-2 align-items-center">
                <select class="form-select" id="filtroDepartamento" aria-label="Filtrar por departamento">
                    <option value="">Todos los departamentos</option>
                    @foreach ($departamentos as $departamento)
                        <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('panel.zonas.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
                <button type="button" class="btn btn-verde" id="btnNuevaProvincia" @disabled($departamentos->isEmpty())><i class="bi bi-plus-lg me-1"></i> Nueva Provincia</button>
            </div>
        </div>

        @if ($departamentos->isEmpty())
            <p class="small texto-suave mb-0 mt-2">
                Registra primero un <a href="{{ route('panel.zonas.departamentos.index') }}">departamento</a> para poder crear provincias.
            </p>
        @endif
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaProvincias" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código</th>
                        <th scope="col">Departamento</th>
                        <th scope="col">Distritos</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.zonas.provincias._Modal')

    <x-modal-detalle id="modalProvinciaVer" titulo="Detalle de la provincia">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" />
            <x-detalle-campo etiqueta="Código" campo="codigo" />
            <x-detalle-campo etiqueta="Departamento" campo="departamento" />
            <x-detalle-campo etiqueta="Distritos" campo="distritos" />
            <x-detalle-campo etiqueta="Creado el" campo="creado" />
            <x-detalle-campo etiqueta="Actualizado el" campo="actualizado" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;

            const ui = T.iniciar({
                tabla: '#tablaProvincias', formulario: '#formularioProvincia', modal: '#modalProvincia',
                botonNuevo: '#btnNuevaProvincia', campoId: 'provincia_id', modulo: 'zonas-ubigeo',
                ruta: @json(route('panel.zonas.provincias.index')),
                tituloNuevo: 'Nueva provincia', tituloEditar: 'Editar provincia', tituloEliminar: '¿Eliminar provincia?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'departamento', render: DataTable.render.text() },
                    { data: 'distritos_count' },
                    { data: null, render: T.acciones(false, true, 'zonas-ubigeo'), orderable: false, searchable: false },
                ],
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalProvinciaVer');
                    llenarCampos(ventana, fila);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });

            const filtroDepartamento = document.getElementById('filtroDepartamento');
            ui.tabla.search.fixed('departamento', (_texto, fila) => !filtroDepartamento.value || String(fila.departamento_id) === filtroDepartamento.value);
            filtroDepartamento.addEventListener('change', () => ui.tabla.draw());
            ui.tabla.draw();
        })();
    </script>
@endpush

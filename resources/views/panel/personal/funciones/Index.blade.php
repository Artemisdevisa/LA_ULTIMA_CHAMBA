@extends('layouts.panel')

@section('title', 'Funciones - RECOLECTA')
@section('greeting', 'Funciones o Tipo de personal')
@section('role', 'Gestión de funciones del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevaFuncion"><i class="bi bi-plus-lg me-1"></i> Nueva Función</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaFunciones" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Personal</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.personal.funciones._Modal')

    <x-modal-detalle id="modalFuncionVer" titulo="Detalle de la función">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" />
            <x-detalle-campo etiqueta="Tipo" campo="tipo" />
            <x-detalle-campo etiqueta="Descripción" campo="descripcion" ancho="col-12" />
            <x-detalle-campo etiqueta="Personal asignado" campo="personal_count" />
            <x-detalle-campo etiqueta="Creada el" campo="creada" />
            <x-detalle-campo etiqueta="Actualizada el" campo="actualizada" ancho="col-12" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const nombre = document.getElementById('nombre');
            const aviso = document.getElementById('aviso_predefinida');

            function ajustarPredefinida(esPredefinida) {
                nombre.readOnly = esPredefinida;
                aviso.classList.toggle('d-none', !esPredefinida);
            }

            T.iniciar({
                tabla: '#tablaFunciones', formulario: '#formularioFuncion', modal: '#modalFuncion',
                botonNuevo: '#btnNuevaFuncion', campoId: 'funcion_id', modulo: 'personal-funciones',
                ruta: @json(route('panel.personal.funciones.index')),
                tituloNuevo: 'Nueva función', tituloEditar: 'Editar función', tituloEliminar: '¿Eliminar función?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'descripcion', render: (valor, tipo) => tipo === 'display' ? (valor ? DataTable.render.text().display(valor) : '—') : valor ?? '' },
                    { data: 'tipo', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estado ${valor === 'Predefinida' ? 'estado-azul' : 'estado-gris'}">${valor}</span>` : valor },
                    { data: 'personal_count' },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'estado', render: T.estado },
                    { data: null, render: T.acciones(false, true, 'personal-funciones'), orderable: false, searchable: false },
                ],
                alAbrir: (fila, formulario) => {
                    formulario.elements.requiere_cuenta.checked = Boolean(fila?.requiere_cuenta);
                    formulario.elements.acceso_panel.checked = Boolean(fila?.acceso_panel);
                    formulario.elements.es_predefinida.value = fila?.es_predefinida ? 1 : 0;
                    ajustarPredefinida(Boolean(fila?.es_predefinida));
                },
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalFuncionVer');
                    llenarCampos(ventana, { ...fila, descripcion: fila.descripcion || '—' });
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });
        })();
    </script>
@endpush

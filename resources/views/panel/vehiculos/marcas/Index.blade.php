@extends('layouts.panel')

@section('title', 'Marcas - RECOLECTA')
@section('greeting', 'Marcas')
@section('role', 'Gestión de marcas de la flota vehicular')

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-end">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevaMarca"><i class="bi bi-plus-lg me-1"></i> Nueva marca</button>
    </div>
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaMarcas" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead><tr><th scope="col">Imagen</th><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estado</th><th scope="col">Creación</th><th scope="col">Acciones</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    @include('panel.vehiculos.marcas._Modal')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            let temporal = null;
            let imagenActual = '';
            const preview = document.getElementById('vistaPrevia');
            function mostrarImagen(url) {
                if (temporal) { URL.revokeObjectURL(temporal); temporal = null; }
                preview.classList.toggle('d-none', !url);
                if (url) preview.src = url;
                else preview.removeAttribute('src');
            }
            const ui = T.iniciar({
                tabla: '#tablaMarcas', formulario: '#formularioMarca', modal: '#modalMarca',
                botonNuevo: '#btnNuevaMarca', campoId: 'marca_id', modulo: 'vehiculos-marcas',
                ruta: @json(route('panel.vehiculos.marcas')),
                tituloNuevo: 'Nueva marca', tituloEditar: 'Editar marca', tituloEliminar: '¿Eliminar marca?',
                erroresIniciales: @json($errors->all()),
                busqueda: @json(request('buscar', '')),
                orden: [[4, 'desc']],
                columnas: [
                    { data: 'imagen_url', render: T.imagen, orderable: false, searchable: false },
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'descripcion', render: DataTable.render.text() },
                    { data: 'estado', render: T.estado },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: null, render: T.acciones(false, false, 'vehiculos-marcas'), orderable: false, searchable: false },
                ],
                alAbrir: (fila) => {
                    imagenActual = fila?.imagen_url ?? '';
                    mostrarImagen(imagenActual);
                    document.getElementById('ayudaImagen').classList.toggle('d-none', !imagenActual);
                },
            });
            document.getElementById('imagen').addEventListener('change', (evento) => {
                const archivo = evento.target.files[0];
                mostrarImagen(imagenActual);
                if (archivo) { temporal = URL.createObjectURL(archivo); preview.src = temporal; preview.classList.remove('d-none'); }
            });
        })();
    </script>
@endpush

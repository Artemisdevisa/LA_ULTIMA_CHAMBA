@extends('layouts.panel')

@section('title', 'Vehículos - RECOLECTA')
@section('greeting', 'Vehículos')
@section('role', 'Gestión de la flota vehicular')

@include('panel._datatables')

@section('content')
    {{-- Filtro de tipo: se coloca en la barra de la tabla, junto al filtro de estado --}}
    <template id="plantillaFiltroTipo">
        <div class="filtro-tipo d-inline-flex align-items-center gap-2 ms-3">
            <label class="mb-0" for="filtroTipo">Tipo:</label>
            <select id="filtroTipo" class="form-select form-select-sm w-auto">
                <option value="">Todos</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->id }}" @selected(request('tipo') == $tipo->id)>{{ $tipo->nombre }}</option>
                @endforeach
            </select>
        </div>
    </template>
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoVehiculo"><i class="bi bi-plus-lg me-1"></i> Nuevo Vehículo</button>
    </div>
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaVehiculos" class="table table-hover tabla-panel align-middle w-100">
                <thead><tr><th scope="col">Imagen</th><th scope="col">Nombre</th><th scope="col">Código</th><th scope="col">Placa</th><th scope="col">Marca</th><th scope="col">Modelo</th><th scope="col">Tipo</th><th scope="col">Color</th><th scope="col">Año</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    @include('panel.vehiculos.vehiculos._Modal')
    <x-validacion-en-vivo formulario="formularioVehiculo"
        :ruta="route('panel.vehiculos.listado.validar-campo')"
        :campos="['nombre', 'placa', 'anio', 'modelo_id', 'tipo_vehiculo_id', 'color_id', 'capacidad_ocupantes', 'capacidad_carga', 'capacidad_combustible', 'capacidad_compactacion', 'descripcion']"
        campo-id="vehiculo_id" />
    @include('panel.vehiculos.vehiculos._ModalImagenes')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            let siguienteCodigo = @json($siguienteCodigo);
            let reabrirImagenes = @json(session('abrir_imagenes'));
            const selectMarca = document.getElementById('marca_id');
            const selectModelo = document.getElementById('modelo_id');
            const selectTipo = document.getElementById('tipo_vehiculo_id');
            // Modelo que el vehículo ya tenía al abrir el formulario: se ofrece aunque esté inactivo
            let modeloOriginal = '';
            function filtrarModelos() {
                for (const opcion of selectModelo.options) {
                    if (opcion.value) {
                        const inactivoAjeno = opcion.dataset.activo === '0' && opcion.value !== modeloOriginal;
                        opcion.hidden = opcion.dataset.marca !== selectMarca.value || inactivoAjeno;
                        opcion.disabled = opcion.hidden;
                    }
                }
                if (selectModelo.selectedOptions[0]?.hidden) selectModelo.value = '';
            }
            // Las marcas inactivas no se ofrecen, salvo la que el vehículo ya tiene al editarlo
            function ocultarMarcasInactivas() {
                for (const opcion of selectMarca.options) {
                    opcion.hidden = opcion.dataset.activa === '0' && opcion.value !== selectMarca.value;
                    opcion.disabled = opcion.hidden;
                }
            }
            // Los tipos inactivos no se ofrecen, salvo el que el vehículo ya tiene al editarlo
            function ocultarTiposInactivos() {
                for (const opcion of selectTipo.options) {
                    opcion.hidden = opcion.dataset.activo === '0' && opcion.value !== selectTipo.value;
                    opcion.disabled = opcion.hidden;
                }
            }
            function marcaSegunModelo() {
                modeloOriginal = selectModelo.value;
                selectMarca.value = selectModelo.selectedOptions[0]?.dataset.marca ?? '';
                ocultarMarcasInactivas();
                ocultarTiposInactivos();
                filtrarModelos();
            }
            selectMarca.addEventListener('change', filtrarModelos);
            /** Cuadrito con el color del vehículo junto a su nombre. */
            function muestraDeColor(valor, tipo, fila) {
                if (tipo !== 'display') return valor;
                const contenedor = document.createElement('span');
                contenedor.className = 'd-inline-flex align-items-center gap-2';
                const muestra = document.createElement('span');
                muestra.className = 'd-inline-block rounded border flex-shrink-0';
                muestra.style.width = '20px';
                muestra.style.height = '20px';
                muestra.style.backgroundColor = /^#[0-9A-Fa-f]{6}$/.test(fila.color_rgb) ? fila.color_rgb : 'transparent';
                muestra.title = fila.color_rgb;
                contenedor.append(muestra, document.createTextNode(valor));
                return contenedor;
            }
            const ui = T.iniciar({
                tabla: '#tablaVehiculos', formulario: '#formularioVehiculo', modal: '#modalVehiculo',
                botonNuevo: '#btnNuevoVehiculo', campoId: 'vehiculo_id', modulo: 'vehiculos-listado',
                ruta: @json(route('panel.vehiculos.listado')),
                tituloNuevo: 'Nuevo vehículo', tituloEditar: 'Editar vehículo', tituloEliminar: '¿Eliminar vehículo?',
                erroresIniciales: @json($errors->all()),
                busqueda: @json(request('buscar', '')),
                columnas: [
                    { data: 'imagen_url', render: T.imagen, orderable: false, searchable: false },
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'codigo', render: DataTable.render.text() },
                    { data: 'placa', render: DataTable.render.text() },
                    { data: 'marca', render: DataTable.render.text() },
                    { data: 'modelo', render: DataTable.render.text() },
                    { data: 'tipo', render: DataTable.render.text() },
                    { data: 'color', render: muestraDeColor },
                    { data: 'anio', render: DataTable.render.text() },
                    { data: 'estado', render: T.estado },
                    { data: null, render: T.acciones(true, false, 'vehiculos-listado'), orderable: false, searchable: false },
                ],
                alCargar: (datos) => {
                    siguienteCodigo = datos.siguienteCodigo;
                    if (reabrirImagenes) {
                        const fila = datos.data.find((v) => v.id === Number(reabrirImagenes));
                        reabrirImagenes = null;
                        if (fila) T.abrirGaleria(fila, () => ui.tabla.ajax.reload(null, false));
                    }
                },
                alAbrir: (fila, formulario) => {
                    formulario.elements.codigo.value = fila?.codigo ?? siguienteCodigo;
                    marcaSegunModelo();
                },
                alRestaurar: marcaSegunModelo,
                alAccion: (accion, fila) => {
                    if (accion === 'imagenes') T.abrirGaleria(fila, () => ui.tabla.ajax.reload(null, false));
                },
            });
            const barraTabla = ui.tabla.table().container();
            (barraTabla.querySelector('.filtro-estado') ?? barraTabla.querySelector('.dt-length'))
                .after(document.getElementById('plantillaFiltroTipo').content.cloneNode(true));
            const filtroTipo = document.getElementById('filtroTipo');
            ui.tabla.search.fixed('tipo', (_texto, fila) => !filtroTipo.value || String(fila.tipo_vehiculo_id) === filtroTipo.value);
            filtroTipo.addEventListener('change', () => ui.tabla.draw());
            ui.tabla.draw();
        })();
    </script>
@endpush

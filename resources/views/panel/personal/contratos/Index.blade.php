@extends('layouts.panel')

@section('title', 'Contratos - RECOLECTA')
@section('greeting', 'Contratos')
@section('role', 'Contratos del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoContrato"><i class="bi bi-plus-lg me-1"></i> Nuevo Contrato</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaContratos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">DNI</th>
                        <th scope="col">Empleado</th>
                        <th scope="col">Función</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Inicio</th>
                        <th scope="col">Término</th>
                        <th scope="col">Salario</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.personal.contratos._Modal')

    <x-modal-detalle id="modalContratoVer" titulo="Detalle del contrato">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Personal" campo="empleado" ancho="col-12" />
            <x-detalle-campo etiqueta="DNI" campo="dni" />
            <x-detalle-campo etiqueta="Función" campo="funcion" />
            <x-detalle-campo etiqueta="Tipo" campo="tipo_texto" />
            <x-detalle-campo etiqueta="Inicio" campo="inicio_texto" />
            <x-detalle-campo etiqueta="Término" campo="termino_texto" />
            <x-detalle-campo etiqueta="Salario" campo="salario_texto" />
            <x-detalle-campo etiqueta="Período de prueba" campo="periodo" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const selectTipo = document.getElementById('contrato_tipo');
            const campoFechaTermino = document.getElementById('contrato_fecha_termino');
            const campoPersonal = document.getElementById('contrato_personal_id');
            const nombrePersonal = document.getElementById('contrato_personal_nombre');
            const aviso = document.getElementById('aviso_fecha_termino');
            const campoId = document.getElementById('contrato_id');
            let tipoAnterior = selectTipo.value;
            let ultimaFechaTemporal = '';

            function ajustarFechaTermino() {
                const esTemporal = selectTipo.value === 'eventual';
                const editando = campoId.value !== '';
                const habilitada = esTemporal || editando;

                campoFechaTermino.disabled = !habilitada;
                campoFechaTermino.required = esTemporal;
                document.getElementById('asterisco_fecha_termino').classList.toggle('d-none', !esTemporal);
                if (!habilitada) campoFechaTermino.value = '';
            }

            // Al cambiar el tipo a mano: de temporal a nombrado/permanente se quita la fecha de término (el contrato pasa
            // a ser indefinido) y se recuerda por si el usuario vuelve a temporal.
            selectTipo.addEventListener('change', (evento) => {
                const nuevoTipo = selectTipo.value;
                if (evento.isTrusted) {
                    if (tipoAnterior === 'eventual' && nuevoTipo !== 'eventual' && nuevoTipo !== '') {
                        ultimaFechaTemporal = campoFechaTermino.value;
                        campoFechaTermino.value = '';
                        aviso.classList.toggle('d-none', ultimaFechaTemporal === '');
                    } else if (nuevoTipo === 'eventual') {
                        aviso.classList.add('d-none');
                        if (campoFechaTermino.value === '' && ultimaFechaTemporal !== '') campoFechaTermino.value = ultimaFechaTemporal;
                    }
                }
                tipoAnterior = nuevoTipo;
                ajustarFechaTermino();
            });
            campoFechaTermino.addEventListener('input', () => aviso.classList.add('d-none'));

            T.iniciar({
                tabla: '#tablaContratos', formulario: '#formularioContrato', modal: '#modalContrato',
                botonNuevo: '#btnNuevoContrato', campoId: 'contrato_id', modulo: 'personal-contratos',
                ruta: @json(route('panel.personal.contratos.index')),
                tituloNuevo: 'Nuevo contrato', tituloEditar: 'Editar contrato', tituloEliminar: '¿Eliminar contrato?',
                erroresIniciales: @json($errors->all()),
                orden: [[4, 'desc']],
                columnas: [
                    { data: 'dni', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'empleado', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'funcion', render: (valor, tipo) => tipo === 'display' ? `<span class="etiqueta etiqueta-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'tipo_texto', render: DataTable.render.text() },
                    { data: 'inicio', render: T.fecha, className: 'text-nowrap' },
                    { data: 'termino', render: T.fecha, className: 'text-nowrap' },
                    { data: 'salario_texto', render: DataTable.render.text() },
                    { data: 'estado', render: T.estado },
                    { data: null, render: T.acciones(false, true, 'personal-contratos'), orderable: false, searchable: false },
                ],
                alAbrir: (fila, formulario) => {
                    const editando = Boolean(fila);
                    formulario.elements.activo.checked = editando ? Boolean(fila.activo) : true;
                    // La persona solo se elige al crear: un contrato editado conserva la suya
                    campoPersonal.disabled = editando;
                    nombrePersonal.disabled = editando;
                    campoPersonal.dispatchEvent(new Event('change'));
                    tipoAnterior = selectTipo.value;
                    ultimaFechaTemporal = '';
                    aviso.classList.add('d-none');
                    ajustarFechaTermino();
                },
                alRestaurar: () => {
                    campoPersonal.dispatchEvent(new Event('change'));
                    nombrePersonal.disabled = campoId.value !== '';
                    campoPersonal.disabled = campoId.value !== '';
                    ajustarFechaTermino();
                },
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalContratoVer');
                    llenarCampos(ventana, { ...fila, inicio_texto: fila.inicio.mostrar, termino_texto: fila.termino.mostrar });
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });
        })();
    </script>
@endpush

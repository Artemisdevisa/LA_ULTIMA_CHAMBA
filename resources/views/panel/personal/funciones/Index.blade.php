@extends('layouts.panel')

@section('title', 'Funciones - RECOLECTA')
@section('greeting', 'Funciones o Tipo de personal')
@section('role', 'Gestión de funciones del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

{{-- Tabla con DataTables: la lógica común (cargar, crear, editar, eliminar) está en panel._datatables --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevaFuncion">
            <i class="bi bi-plus-lg me-1"></i> Nueva Función
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaFunciones" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Accesos</th>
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
            <x-detalle-campo etiqueta="Accesos" campo="accesos" />
            <x-detalle-campo etiqueta="Estado" campo="estado" />
            <x-detalle-campo etiqueta="Personal asignado" campo="personal_count" />
            <x-detalle-campo etiqueta="Creada el" campo="creacion" />
            <x-detalle-campo etiqueta="Actualizada el" campo="actualizacion" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const puedeEditar = T.tienePermiso('personal-funciones', 'editar');
            const puedeEliminar = T.tienePermiso('personal-funciones', 'eliminar');

            /** "Panel web, App móvil", "Cuenta sin acceso" o "Sin cuenta". */
            function textoDeAccesos(fila) {
                if (!fila.requiere_cuenta) return 'Sin cuenta';
                const accesos = [fila.acceso_panel ? 'Panel web' : '', fila.acceso_app ? 'App móvil' : ''].filter(Boolean);
                return accesos.length ? accesos.join(', ') : 'Cuenta sin acceso';
            }

            /** Estado: solo es botón si se puede cambiar (con permiso y sin ser una predefinida activa). */
            function estado(valor, tipo, fila) {
                if (tipo !== 'display') return valor ? 'Activo' : 'Inactivo';
                const clase = `estado ${valor ? 'estado-activo' : 'estado-inactivo'}`;
                if (!puedeEditar || (fila.es_predefinida && valor)) return `<span class="${clase}">${valor ? 'Activo' : 'Inactivo'}</span>`;
                return `<button type="button" data-accion="cambiar-estado" title="Cambiar estado" class="${clase}">${valor ? 'Activo' : 'Inactivo'}</button>`;
            }

            /** Eliminar solo aparece si se puede: no es predefinida y nadie tiene la función. */
            function acciones(_valor, tipo, fila) {
                if (tipo !== 'display') return '';
                return `<div class="d-flex gap-2 justify-content-end">
                    ${T.botonAccion('ver', 'bi-eye', 'Ver detalle', 'btn-outline-oscuro', true)}
                    ${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', puedeEditar)}
                    ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', puedeEliminar && !fila.es_predefinida && fila.personal_count === 0)}
                </div>`;
            }

            /** Al desactivar se pide confirmación: quien tiene la función ya no podrá iniciar sesión. */
            async function cambiarEstado(fila) {
                if (fila.estado) {
                    const confirmar = await Swal.fire({
                        title: '¿Desactivar función?',
                        text: fila.personal_count > 0
                            ? `${fila.personal_count} persona(s) tienen la función «${fila.nombre}»: no podrán iniciar sesión y no se podrá asignar a personal nuevo.`
                            : `No se podrá asignar «${fila.nombre}» a personal nuevo.`,
                        icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, desactivar', cancelButtonText: 'Cancelar',
                    });
                    if (!confirmar.isConfirmed) return;
                }
                try {
                    const datos = await T.pedirJson(fila.estado_url, { method: 'PATCH' });
                    pantalla.tabla.ajax.reload(null, false);
                    T.exito(datos.message);
                } catch (error) {
                    T.avisarError(error);
                }
            }

            /** Predefinida: nombre y accesos bloqueados. Si no, los accesos siguen al interruptor de cuenta. */
            function ajustarFormulario(formulario, predefinida) {
                formulario.elements.nombre.readOnly = predefinida;
                document.getElementById('aviso_predefinida').classList.toggle('d-none', !predefinida);
                formulario.elements.requiere_cuenta.disabled = false;
                formulario.elements.requiere_cuenta.dispatchEvent(new Event('change'));
                if (predefinida) {
                    formulario.querySelectorAll('.form-check-input').forEach((interruptor) => { interruptor.disabled = true; });
                }
            }

            const pantalla = T.iniciar({
                tabla: '#tablaFunciones', formulario: '#formularioFuncion', modal: '#modalFuncion',
                botonNuevo: '#btnNuevaFuncion', campoId: 'funcion_id', modulo: 'personal-funciones',
                ruta: @json(route('panel.personal.funciones.index')),
                tituloNuevo: 'Nueva función', tituloEditar: 'Editar función', tituloEliminar: '¿Eliminar función?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'descripcion', render: (valor, tipo) => tipo === 'display' ? (valor ? DataTable.render.text().display(valor) : '—') : valor ?? '' },
                    { data: 'es_predefinida', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estado ${valor ? 'estado-azul' : 'estado-gris'}">${valor ? 'Predefinida' : 'Personalizada'}</span>` : (valor ? 'Predefinida' : 'Personalizada') },
                    { data: null, render: (_valor, _tipo, fila) => textoDeAccesos(fila), className: 'text-nowrap' },
                    { data: 'personal_count' },
                    { data: 'creacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'actualizacion', render: T.fecha, className: 'text-nowrap' },
                    { data: 'estado', render: estado },
                    { data: null, render: acciones, orderable: false, searchable: false },
                ],
                alAbrir: (fila, formulario) => ajustarFormulario(formulario, Boolean(fila?.es_predefinida)),
                alRestaurar: (formulario) => ajustarFormulario(formulario, false),
                alAccion: (accion, fila) => {
                    if (accion === 'cambiar-estado') return cambiarEstado(fila);
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalFuncionVer');
                    llenarCampos(ventana, {
                        ...fila,
                        descripcion: fila.descripcion || '—',
                        tipo: fila.es_predefinida ? 'Predefinida' : 'Personalizada',
                        accesos: textoDeAccesos(fila),
                        estado: fila.estado ? 'Activa' : 'Inactiva',
                        creacion: fila.creacion.mostrar,
                        actualizacion: fila.actualizacion.mostrar,
                    });
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });

            T.agregarFiltroEstado(pantalla.tabla, 'estado');
        })();
    </script>
@endpush

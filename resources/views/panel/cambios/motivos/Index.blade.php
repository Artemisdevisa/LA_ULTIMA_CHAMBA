@extends('layouts.panel')

@section('title', 'Catálogo de Motivos de Cambio - RECOLECTA')
@section('greeting', 'Catálogo de Motivos de Cambio')
@section('role', 'Motivos para justificar los cambios operativos')

{{-- Recursos y textos comunes de DataTables (window.TablasPanel) --}}
@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.cambios.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoMotivo">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Motivo
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaMotivos" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.cambios.motivos._Modal')
@endsection

@push('scripts')
    <script>
        const modalMotivo = new bootstrap.Modal('#modalMotivo');
        const formulario = document.getElementById('formularioMotivo');
        const erroresMotivo = document.getElementById('erroresMotivo');
        const rutaListado = @json(route('panel.cambios.motivos.index'));
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        async function pedirJson(url, opciones = {}) {
            const respuesta = await fetch(url, {
                ...opciones,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf,
                },
            });
            const datos = await respuesta.json().catch(() => ({}));

            if (!respuesta.ok) {
                const mensaje = respuesta.status === 401
                    ? 'Tu sesión venció. Vuelve a iniciar sesión.'
                    : respuesta.status === 419
                        ? 'La sesión caducó. Recarga la página e inténtalo de nuevo.'
                        : datos.message || 'No se pudo completar la operación.';
                const error = new Error(mensaje);
                error.errores = datos.errors;
                throw error;
            }

            return datos;
        }

        function avisarError(error) {
            Swal.fire({ icon: 'error', title: 'No se pudo completar la operación', text: error.message });
        }

        const tabla = new DataTable('#tablaMotivos', {
            processing: true,
            serverSide: false,
            ajax: (_datos, responder) => {
                pedirJson(rutaListado).then(responder).catch((error) => {
                    responder({ data: [] });
                    avisarError(error);
                });
            },
            order: [[3, 'desc']],
            language: { ...TablasPanel.idioma, emptyTable: 'Aún no hay motivos registrados.', zeroRecords: 'Ningún motivo coincide con la búsqueda.' },
            columns: [
                { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                { data: 'descripcion', render: DataTable.render.text() },
                {
                    data: 'activo', searchable: false,
                    render: (valor, tipo) => {
                        if (tipo !== 'display') return valor ? 'Activo' : 'Inactivo';
                        return `<button type="button" class="estado btn-estado-motivo ${valor ? 'estado-activo' : 'estado-inactivo'}" title="Cambiar estado">${valor ? 'Activo' : 'Inactivo'}</button>`;
                    },
                },
                { data: 'creacion', render: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' }, className: 'text-nowrap' },
                { data: 'actualizacion', render: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' }, className: 'text-nowrap' },
                {
                    data: null, orderable: false, searchable: false,
                    render: (_valor, tipo) => {
                        if (tipo !== 'display') return '';
                        const puedeEditar = (window.PERMISOS ?? []).includes('cambios-motivos.editar');
                        const puedeEliminar = (window.PERMISOS ?? []).includes('cambios-motivos.eliminar');
                        return `
                        <div class="d-flex gap-2 justify-content-end">
                            ${puedeEditar ? `<button type="button" class="btn btn-sm btn-outline-neutro btn-editar-motivo" title="Editar" aria-label="Editar motivo"><i class="bi bi-pencil"></i></button>` : ''}
                            ${puedeEliminar ? `<button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-motivo" title="Eliminar" aria-label="Eliminar motivo"><i class="bi bi-trash"></i></button>` : ''}
                        </div>`;
                    },
                },
            ],
        });
        TablasPanel.agregarFiltroEstado(tabla, 'activo');

        function limpiarErrores() {
            erroresMotivo.textContent = '';
            erroresMotivo.classList.add('d-none');
        }

        function abrirModalMotivo(motivo = null) {
            formulario.reset();
            limpiarErrores();
            formulario.action = motivo ? motivo.actualizar_url : rutaListado;
            document.getElementById('metodoMotivo').value = motivo ? 'PUT' : 'POST';
            document.getElementById('motivoId').value = motivo?.id ?? '';
            document.getElementById('tituloModalMotivo').textContent = motivo ? 'Editar motivo' : 'Nuevo motivo';
            formulario.elements.nombre.value = motivo?.nombre ?? '';
            formulario.elements.descripcion.value = motivo?.descripcion ?? '';
            modalMotivo.show();
        }

        const btnNuevoMotivo = document.getElementById('btnNuevoMotivo');
        if (!(window.PERMISOS ?? []).includes('cambios-motivos.crear')) {
            btnNuevoMotivo.remove();
        } else {
            btnNuevoMotivo.addEventListener('click', () => abrirModalMotivo());
        }

        document.getElementById('tablaMotivos').addEventListener('click', async (evento) => {
            const boton = evento.target.closest('.btn-editar-motivo, .btn-eliminar-motivo, .btn-estado-motivo');
            if (!boton) return;
            const motivo = tabla.row(boton.closest('tr')).data();
            if (!motivo) return;
            if (boton.classList.contains('btn-editar-motivo')) return abrirModalMotivo(motivo);

            const esEstado = boton.classList.contains('btn-estado-motivo');
            if (!esEstado) {
                const confirmacion = await Swal.fire({
                    title: '¿Eliminar motivo?',
                    text: `Se eliminará el motivo ${motivo.nombre}. Esta acción no se puede deshacer.`,
                    icon: 'warning', showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#DC2626',
                });
                if (!confirmacion.isConfirmed) return;
            }

            boton.disabled = true;
            try {
                const datos = await pedirJson(esEstado ? motivo.estado_url : motivo.eliminar_url, { method: esEstado ? 'PATCH' : 'DELETE' });
                tabla.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: datos.message, timer: 2200, showConfirmButton: false });
            } catch (error) {
                avisarError(error);
            } finally {
                boton.disabled = false;
            }
        });

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            limpiarErrores();
            const boton = formulario.querySelector('[type="submit"]');
            if (boton.disabled) return;
            boton.disabled = true;

            try {
                const datos = await pedirJson(formulario.action, { method: 'POST', body: new FormData(formulario) });
                modalMotivo.hide();
                tabla.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: datos.message, timer: 2200, showConfirmButton: false });
            } catch (error) {
                erroresMotivo.textContent = error.errores ? Object.values(error.errores).flat().join(' ') : error.message;
                erroresMotivo.classList.remove('d-none');
            } finally {
                boton.disabled = false;
            }
        });
    </script>
@endpush

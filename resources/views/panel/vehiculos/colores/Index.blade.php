@extends('layouts.panel')

@section('title', 'Colores - RECOLECTA')
@section('greeting', 'Colores')
@section('role', 'Gestión de colores de la flota vehicular')

@push('estilos')
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .tabla-vehiculos { --bs-table-hover-bg: var(--color-light-bg); }
        .tabla-vehiculos thead th {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-size: .75rem;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .tabla-vehiculos th, .tabla-vehiculos td {
            border-color: var(--color-border);
            vertical-align: middle;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }
        .dt-container .page-item.active .page-link {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }
    </style>
@endpush

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex gap-2 justify-content-end">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoColor">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Color
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaColores" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Color</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Código RGB</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.colores._Modal')
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        const modalColor = new bootstrap.Modal('#modalColor');
        const formulario = document.getElementById('formularioColor');
        const erroresColor = document.getElementById('erroresColor');
        const rutaListado = @json(route('panel.vehiculos.colores'));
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

        const tabla = new DataTable('#tablaColores', {
            processing: true,
            serverSide: false,
            ajax: (_datos, responder) => {
                pedirJson(rutaListado).then(responder).catch((error) => {
                    responder({ data: [] });
                    avisarError(error);
                });
            },
            order: [[4, 'desc']],
            language: {
                emptyTable: 'Aún no hay colores registrados.',
                zeroRecords: 'Ningún color coincide con la búsqueda.',
                search: 'Buscar:',
                lengthMenu: 'Mostrar _MENU_ registros',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                infoFiltered: '(filtrados de _MAX_ registros)',
                loadingRecords: 'Cargando…',
                processing: 'Procesando…',
                paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                aria: { orderable: 'Ordenar esta columna', orderableReverse: 'Invertir el orden' },
            },
            columns: [
                {
                    data: 'color_rgb', orderable: false, searchable: false,
                    render: (valor, tipo) => {
                        if (tipo !== 'display') return valor;
                        const muestra = document.createElement('span');
                        muestra.className = 'd-inline-block rounded border';
                        muestra.style.width = '28px';
                        muestra.style.height = '28px';
                        muestra.style.backgroundColor = /^#[0-9A-Fa-f]{6}$/.test(valor) ? valor : 'transparent';
                        muestra.title = valor;
                        return muestra;
                    },
                },
                { data: 'nombre', render: DataTable.render.text(), className: 'fw-bold' },
                { data: 'color_rgb', render: DataTable.render.text() },
                { data: 'descripcion', render: DataTable.render.text() },
                { data: 'creacion', render: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' }, className: 'text-nowrap' },
                { data: 'actualizacion', render: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' }, className: 'text-nowrap' },
                {
                    data: null, orderable: false, searchable: false,
                    render: (_valor, tipo) => {
                        if (tipo !== 'display') return '';
                        const puedeEditar = (window.PERMISOS ?? []).includes('vehiculos-colores.editar');
                        const puedeEliminar = (window.PERMISOS ?? []).includes('vehiculos-colores.eliminar');
                        return `
                        <div class="d-flex gap-2 justify-content-end">
                            ${puedeEditar ? `<button type="button" class="btn btn-sm btn-outline-neutro btn-editar-color" title="Editar" aria-label="Editar color"><i class="bi bi-pencil"></i></button>` : ''}
                            ${puedeEliminar ? `<button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-color" title="Eliminar" aria-label="Eliminar color"><i class="bi bi-trash"></i></button>` : ''}
                        </div>`;
                    },
                },
            ],
        });

        function limpiarErrores() {
            erroresColor.textContent = '';
            erroresColor.classList.add('d-none');
            formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        }

        function abrirModalColor(color = null) {
            formulario.reset();
            limpiarErrores();
            formulario.action = color ? color.actualizar_url : rutaListado;
            document.getElementById('metodoColor').value = color ? 'PUT' : 'POST';
            document.getElementById('colorId').value = color?.id ?? '';
            document.getElementById('tituloModalColor').textContent = color ? 'Editar color' : 'Nuevo color';
            formulario.elements.nombre.value = color?.nombre ?? '';
            formulario.elements.descripcion.value = color?.descripcion ?? '';
            formulario.elements.color_rgb.value = color?.color_rgb ?? '#FFFFFF';
            document.getElementById('selectorColor').value = formulario.elements.color_rgb.value;
            modalColor.show();
        }

        const btnNuevoColor = document.getElementById('btnNuevoColor');
        if (!(window.PERMISOS ?? []).includes('vehiculos-colores.crear')) {
            btnNuevoColor.remove();
        } else {
            btnNuevoColor.addEventListener('click', () => abrirModalColor());
        }

        document.getElementById('tablaColores').addEventListener('click', async (evento) => {
            const boton = evento.target.closest('.btn-editar-color, .btn-eliminar-color');
            if (!boton) return;
            const color = tabla.row(boton.closest('tr')).data();
            if (!color) return;
            if (boton.classList.contains('btn-editar-color')) return abrirModalColor(color);

            const confirmacion = await Swal.fire({
                title: '¿Eliminar color?',
                text: `Se eliminará el color ${color.nombre}. Esta acción no se puede deshacer.`,
                icon: 'warning', showCancelButton: true,
                confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#DC2626',
            });
            if (!confirmacion.isConfirmed) return;

            boton.disabled = true;
            try {
                const datos = await pedirJson(color.eliminar_url, { method: 'DELETE' });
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
                modalColor.hide();
                tabla.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: datos.message, timer: 2200, showConfirmButton: false });
            } catch (error) {
                erroresColor.textContent = error.errores ? Object.values(error.errores).flat().join(' ') : error.message;
                erroresColor.classList.remove('d-none');
            } finally {
                boton.disabled = false;
            }
        });

        @if (session('exito'))
            Swal.fire({ icon: 'success', title: @json(session('exito')), timer: 2200, showConfirmButton: false });
        @endif
        @if (session('error'))
            Swal.fire({ icon: 'error', title: @json(session('error')) });
        @endif
        @if ($errors->any())
            const idEnEdicion = document.getElementById('colorId').value;
            formulario.action = idEnEdicion ? `${rutaListado}/${idEnEdicion}` : rutaListado;
            document.getElementById('metodoColor').value = idEnEdicion ? 'PUT' : 'POST';
            document.getElementById('tituloModalColor').textContent = idEnEdicion ? 'Editar color' : 'Nuevo color';
            modalColor.show();
        @endif
    </script>
@endpush

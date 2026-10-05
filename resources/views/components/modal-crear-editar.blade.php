{{--
    Modal para crear y editar un registro (un solo formulario para las dos acciones).

    PROPIEDADES
        id            Identificador del modal (único en la página).
        titulo        Título al crear.
        tituloEditar  Título al editar (por defecto "Editar").
        accion        URL a la que se envía al crear (ruta store).
        base          URL base para editar: se envía a "{base}/{id}" con método PUT.
        tamano        Clase opcional del diálogo: "modal-lg", "modal-sm"...
        archivos      true si el formulario sube archivos (agrega enctype multipart).

    USO
        <x-modal-crear-editar id="modalX" titulo="Nueva X" titulo-editar="Editar X"
                              :accion="route('...store')" :base="route('...index')">
            ...campos del formulario (label, input y @error)...
        </x-modal-crear-editar>

    BOTONES QUE LO ABREN (atributos data-*)
        Crear:   <button type="button" data-crear="modalX">
        Editar:  <x-boton-editar modal="modalX" :registro="$modelo" />

    ATRIBUTOS ESPECIALES EN LOS CAMPOS
        data-defecto="valor"     Valor que el campo tiene al crear (por ejemplo, el año actual).
        data-bloquear-al-editar  El campo se desactiva al editar (no se puede cambiar).
        Ejemplo: <input name="anio" data-defecto="{{ now()->year }}">
                 <select name="personal_id" data-bloquear-al-editar>...</select>

    EVENTO "change"
        Al limpiar o rellenar el formulario, el modal dispara "change" en cada campo. Así, una página
        puede mostrar u ocultar campos según otro (por ejemplo, la licencia solo para conductores).

    ERRORES DE VALIDACIÓN
        El formulario envía "_modal" (id) y "registro_id". Si el servidor devuelve errores para
        este modal, se reabre solo, en el mismo modo (crear o editar) y con lo que se escribió.
--}}
@props(['id', 'titulo', 'tituloEditar' => 'Editar', 'accion', 'base', 'tamano' => '', 'archivos' => false])

@php
    $viniDeEsteModal = old('_modal') === $id;
    $reabrir = $viniDeEsteModal && $errors->any();
    $registroIdAnterior = $viniDeEsteModal ? (string) old('registro_id') : '';
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true"
     data-accion="{{ $accion }}" data-base="{{ $base }}"
     data-titulo-crear="{{ $titulo }}" data-titulo-editar="{{ $tituloEditar }}"
     data-reabrir="{{ $reabrir ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered {{ $tamano }}">
        <form method="POST" action="{{ $accion }}" class="modal-content" @if ($archivos) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="_modal" value="{{ $id }}">
            <input type="hidden" name="_method" value="{{ $registroIdAnterior !== '' ? 'PUT' : 'POST' }}">
            <input type="hidden" name="registro_id" value="{{ $registroIdAnterior }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" data-titulo>{{ $registroIdAnterior !== '' ? $tituloEditar : $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                {{ $slot }}
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>

        </form>
    </div>
</div>

@once
    @push('scripts')
        <script>
            /** Campos internos del formulario: el JS nunca los limpia ni los rellena. */
            const CAMPOS_DE_CONTROL = ['_token', '_method', '_modal', 'registro_id'];

            /** Deja los campos como al crear: vacíos, o con su data-defecto, y sin marca de error. */
            function limpiarFormulario(formulario) {
                for (const control of formulario.elements) {
                    if (!control.name || CAMPOS_DE_CONTROL.includes(control.name)) {
                        continue;
                    }
                    if (control.type === 'checkbox' || control.type === 'radio') {
                        control.checked = control.dataset.defecto === '1';
                    } else if (control.type !== 'file') {
                        control.value = control.dataset.defecto ?? '';
                    }
                    control.classList.remove('is-invalid');
                    control.dispatchEvent(new Event('change', { bubbles: true }));
                }
                formulario.querySelectorAll('input[type=file]').forEach((archivo) => { archivo.value = ''; });
            }

            /** Escribe el registro en los campos cuyo name coincide con una clave. */
            function rellenarFormulario(formulario, registro, soloBloqueados = false) {
                for (const [campo, valor] of Object.entries(registro)) {
                    const control = formulario.elements[campo];
                    if (!control || CAMPOS_DE_CONTROL.includes(campo) || control.type === 'file') {
                        continue;
                    }
                    if (soloBloqueados && !('bloquearAlEditar' in control.dataset)) {
                        continue;
                    }
                    if (control.type === 'checkbox') {
                        control.checked = Boolean(valor);
                    } else {
                        control.value = valor ?? '';
                    }
                    // Asignar por código no dispara "change"; se avisa para que la página reaccione.
                    control.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            /** Pone el modal en modo crear (sin id) o editar (con id): URL, método, título y bloqueos. */
            function configurarModal(modalElemento, registroId) {
                const formulario = modalElemento.querySelector('form');
                const editando = registroId !== null && registroId !== '';

                formulario.action = editando
                    ? `${modalElemento.dataset.base}/${registroId}`
                    : modalElemento.dataset.accion;
                formulario.elements['_method'].value = editando ? 'PUT' : 'POST';
                formulario.elements['registro_id'].value = editando ? registroId : '';
                modalElemento.querySelector('[data-titulo]').textContent = editando
                    ? modalElemento.dataset.tituloEditar
                    : modalElemento.dataset.tituloCrear;

                for (const control of formulario.elements) {
                    if ('bloquearAlEditar' in control.dataset) {
                        control.disabled = editando;
                    }
                }
            }

            /** Abre el modal en modo crear (registro = null) o editar (con los datos de la fila). */
            function abrirModal(modalElemento, registro = null) {
                const formulario = modalElemento.querySelector('form');

                limpiarFormulario(formulario);
                configurarModal(modalElemento, registro ? registro.id : null);

                if (registro) {
                    rellenarFormulario(formulario, registro);
                }

                bootstrap.Modal.getOrCreateInstance(modalElemento).show();
            }

            document.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-crear], [data-editar]');
                if (!boton) return;

                const modalElemento = document.getElementById(boton.dataset.crear ?? boton.dataset.editar);
                const registro = boton.dataset.registro ? JSON.parse(boton.dataset.registro) : null;

                abrirModal(modalElemento, registro);
            });

            // Si la validación falló, se reabre con lo que el usuario escribió (sin limpiar).
            document.querySelectorAll('.modal[data-reabrir="1"]').forEach((modalElemento) => {
                const formulario = modalElemento.querySelector('form');
                const registroId = formulario.elements['registro_id'].value;

                configurarModal(modalElemento, registroId);

                // Los campos bloqueados no se envían, así que se restauran desde la fila editada.
                if (registroId !== '') {
                    const botonDeLaFila = [...document.querySelectorAll(`[data-editar="${modalElemento.id}"]`)]
                        .find((boton) => String(JSON.parse(boton.dataset.registro).id) === registroId);

                    if (botonDeLaFila) {
                        rellenarFormulario(formulario, JSON.parse(botonDeLaFila.dataset.registro), true);
                    }
                }

                bootstrap.Modal.getOrCreateInstance(modalElemento).show();
            });
        </script>
    @endpush
@endonce

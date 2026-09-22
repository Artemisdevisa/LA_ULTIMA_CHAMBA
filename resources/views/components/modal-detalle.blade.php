{{--
    Modal de solo lectura (sin formulario) para ver el detalle de un registro.

    PROPIEDADES
        id      Identificador del modal.
        titulo  Título de la ventana.
        tamano  Clase opcional del diálogo: "modal-lg"...

    USO
        <x-modal-detalle id="modalXVer" titulo="Detalle de X">
            <dl class="row mb-0">
                <dt class="col-sm-4">Nombre</dt>
                <dd class="col-sm-8" data-campo="nombre"></dd>
            </dl>
        </x-modal-detalle>

    Se abre con <x-boton-ver>. Los datos del registro se colocan por marcas data-*:

        data-campo="clave"
            Escribe el valor de esa clave como texto (si no existe, muestra "—").

        <img data-imagen="clave"> y <span data-sin-imagen="clave">
            Si el registro trae una URL en esa clave, se muestra la imagen y se oculta el marcador
            (el span); si no, al revés. El JS alterna la clase d-none en ambos elementos.

        data-lista="clave" (sobre un <tbody> o cualquier contenedor) con un <template> adentro
            Repite el <template> una vez por cada elemento del arreglo que trae esa clave; dentro
            de cada copia, los data-campo se rellenan con los valores de ese elemento.
        data-vacio="clave"
            Elemento que se muestra solo cuando esa lista no tiene elementos.

    Todos los valores se escriben como texto, nunca como HTML.
--}}
@props(['id', 'titulo', 'tamano' => ''])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $tamano }}">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                {{ $slot }}
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            /** Escribe cada valor en el elemento con data-campo="clave" (los de dentro de un <template> no cuentan). */
            function llenarCampos(contenedor, registro) {
                contenedor.querySelectorAll('[data-campo]').forEach((hueco) => {
                    hueco.textContent = registro[hueco.dataset.campo] ?? '—';
                });
            }

            /** Muestra la imagen si el registro trae su URL; si no, muestra el marcador. */
            function llenarImagenes(modalElemento, registro) {
                modalElemento.querySelectorAll('img[data-imagen]').forEach((imagen) => {
                    const url = registro[imagen.dataset.imagen];
                    const marcador = modalElemento.querySelector(`[data-sin-imagen="${imagen.dataset.imagen}"]`);

                    if (url) {
                        imagen.src = url;
                    } else {
                        imagen.removeAttribute('src');
                    }
                    imagen.classList.toggle('d-none', !url);
                    marcador?.classList.toggle('d-none', Boolean(url));
                });
            }

            /** Repite el <template> de cada lista una vez por elemento, y muestra "vacío" si no hay ninguno. */
            function llenarListas(modalElemento, registro) {
                modalElemento.querySelectorAll('[data-lista]').forEach((contenedor) => {
                    const clave = contenedor.dataset.lista;
                    const elementos = registro[clave] ?? [];
                    const plantilla = contenedor.querySelector('template');

                    contenedor.querySelectorAll('[data-generado]').forEach((nodo) => nodo.remove());

                    elementos.forEach((elemento) => {
                        const copia = plantilla.content.cloneNode(true);
                        llenarCampos(copia, elemento);
                        [...copia.children].forEach((nodo) => { nodo.dataset.generado = ''; });
                        contenedor.appendChild(copia);
                    });

                    modalElemento.querySelectorAll(`[data-vacio="${clave}"]`)
                        .forEach((vacio) => vacio.classList.toggle('d-none', elementos.length > 0));
                });
            }

            document.querySelectorAll('[data-ver]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const modalElemento = document.getElementById(boton.dataset.ver);
                    const registro = JSON.parse(boton.dataset.registro);

                    llenarCampos(modalElemento, registro);
                    llenarImagenes(modalElemento, registro);
                    llenarListas(modalElemento, registro);

                    bootstrap.Modal.getOrCreateInstance(modalElemento).show();
                });
            });
        </script>
    @endpush
@endonce

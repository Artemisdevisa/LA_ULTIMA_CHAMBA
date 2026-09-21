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

    Se abre con <x-boton-ver>. Cada data-campo="clave" recibe el valor de esa clave del registro
    (si no existe, muestra "—"). Los valores se escriben como texto, nunca como HTML.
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
            document.querySelectorAll('[data-ver]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const modalElemento = document.getElementById(boton.dataset.ver);
                    const registro = JSON.parse(boton.dataset.registro);

                    modalElemento.querySelectorAll('[data-campo]').forEach((hueco) => {
                        hueco.textContent = registro[hueco.dataset.campo] ?? '—';
                    });

                    bootstrap.Modal.getOrCreateInstance(modalElemento).show();
                });
            });
        </script>
    @endpush
@endonce

{{--
    Buscador que filtra en vivo (sin recargar la página ni presionar Enter), reemplazando
    el contenido de un contenedor con lo que responda el servidor.

    PROPIEDADES
        contenedor    id del elemento cuyo contenido se reemplaza con la respuesta.
        accion        URL a la que se le pega ?campo=texto (normalmente la misma ruta index).
        valor         Valor inicial (normalmente $busqueda).
        placeholder   Texto de ejemplo del input.
        campo         Nombre del parámetro de búsqueda (por defecto "q").

    USO
        <x-buscador-en-vivo contenedor="tabla-personal" :accion="route('panel.personal.listado.index')"
                             :valor="$busqueda" placeholder="Buscar por nombre o DNI" />

    En el controlador, cuando la petición viene de este buscador (encabezado X-Requested-With),
    se debe devolver solo la vista parcial de la tabla, no la página completa.
--}}
@props(['contenedor', 'accion', 'valor' => '', 'placeholder' => 'Buscar...', 'campo' => 'q'])

<div class="input-group">
    <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
    <input type="text" class="form-control border-start-0 ps-0" data-buscador-en-vivo
           data-contenedor="{{ $contenedor }}" data-accion="{{ $accion }}" data-campo="{{ $campo }}"
           value="{{ $valor }}" placeholder="{{ $placeholder }}">
</div>

@once
    @push('scripts')
        <script>
            function buscarEnVivo(input) {
                const contenedor = document.getElementById(input.dataset.contenedor);
                const url = new URL(input.dataset.accion, window.location.origin);
                url.searchParams.set(input.dataset.campo, input.value);

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((respuesta) => respuesta.text())
                    .then((html) => {
                        contenedor.innerHTML = html;
                        window.history.replaceState(null, '', url);
                    });
            }

            document.querySelectorAll('[data-buscador-en-vivo]').forEach((input) => {
                let temporizador = null;

                input.addEventListener('input', () => {
                    clearTimeout(temporizador);
                    temporizador = setTimeout(() => buscarEnVivo(input), 350);
                });
            });
        </script>
    @endpush
@endonce

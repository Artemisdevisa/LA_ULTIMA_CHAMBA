{{--
    Una tarjeta de la galería de imágenes. El JS arma la misma estructura a mano
    (en tarjetaImagenHtml, dentro de _ModalImagenes.blade.php) para las imágenes nuevas.

    Se usa con @include (no es un componente): recibe $imagen, un array con 'id', 'url' y 'es_perfil'.
--}}
<div class="col-6 col-md-4" data-imagen-id="{{ $imagen['id'] }}">
    <img src="{{ $imagen['url'] }}" alt="Imagen del vehículo"
         class="imagen-galeria rounded {{ $imagen['es_perfil'] ? 'imagen-principal' : 'border' }}">

    <div class="d-flex justify-content-between align-items-center mt-2">
        <span class="estado {{ $imagen['es_perfil'] ? 'estado-activo' : 'estado-inactivo' }}">
            {{ $imagen['es_perfil'] ? 'Principal' : 'No principal' }}
        </span>

        <div class="d-flex gap-1">
            @unless ($imagen['es_perfil'])
                <button type="button" class="btn btn-sm btn-outline-neutro btn-hacer-principal" data-id="{{ $imagen['id'] }}" title="Hacer principal">
                    <i class="bi bi-star"></i>
                </button>
            @endunless

            <button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-imagen" data-id="{{ $imagen['id'] }}" title="Eliminar">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>
</div>

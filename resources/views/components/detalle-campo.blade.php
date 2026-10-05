{{--
    Un campo dentro de un <x-modal-detalle>: la etiqueta arriba, en gris y pequeña, y el valor
    abajo, en negrita. Se usa en vez de los <dt>/<dd> sueltos, para que todas las pantallas de
    "Ver detalle" se vean igual.

    PROPIEDADES
        etiqueta  Texto de arriba (por ejemplo "DNI").
        campo     Clave del registro (igual que antes en data-campo).
        ancho     Clase de columna. Por defecto "col-12 col-md-6".

    USO
        <x-detalle-campo etiqueta="DNI" campo="dni" />
        <x-detalle-campo etiqueta="Descripción" campo="descripcion" ancho="col-12" />
--}}
@props(['etiqueta', 'campo', 'ancho' => 'col-12 col-md-6'])

<div class="{{ $ancho }}">
    <div class="text-uppercase texto-suave fw-semibold mb-1" style="font-size: .7rem; letter-spacing: .04em;">
        {{ $etiqueta }}
    </div>
    <div class="fw-semibold" data-campo="{{ $campo }}">—</div>
</div>

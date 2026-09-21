{{--
    Botón ojo que abre un <x-modal-detalle> con los datos de la fila.

    PROPIEDADES
        modal     id del modal de detalle.
        registro  Arreglo ya preparado con lo que se va a mostrar (fechas formateadas, textos...).
                  Cada clave se escribe en el elemento con data-campo="clave" del modal.

    USO
        <x-boton-ver modal="modalXVer" :registro="['nombre' => $m->nombre, 'creada' => $m->created_at->format('d/m/Y')]" />
--}}
@props(['modal', 'registro'])

<button type="button" class="btn btn-sm btn-outline-oscuro" title="Ver detalle"
        data-ver="{{ $modal }}" data-registro="{{ json_encode($registro) }}">
    <i class="bi bi-eye"></i>
</button>

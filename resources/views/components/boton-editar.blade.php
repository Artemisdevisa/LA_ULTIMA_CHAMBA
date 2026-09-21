{{--
    Botón lápiz que abre un <x-modal-crear-editar> en modo editar, con los datos de la fila.

    PROPIEDADES
        modal     id del modal que debe abrir.
        registro  El modelo Eloquent (viaja completo como JSON) o un arreglo ya preparado, cuando
                  hay que dar formato a algún valor (por ejemplo, una hora). El modal rellena los
                  campos cuyo name coincida con una clave.

    USO
        <x-boton-editar modal="modalX" :registro="$modelo" />
        <x-boton-editar modal="modalX" :registro="['id' => $m->id, 'hora' => substr($m->hora, 0, 5)]" />
--}}
@props(['modal', 'registro'])

<button type="button" class="btn btn-sm btn-outline-neutro" title="Editar"
        data-editar="{{ $modal }}"
        data-registro="{{ is_array($registro) ? json_encode($registro) : $registro->toJson() }}">
    <i class="bi bi-pencil"></i>
</button>

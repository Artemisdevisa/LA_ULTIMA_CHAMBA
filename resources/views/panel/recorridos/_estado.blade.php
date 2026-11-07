@if ($estado === 'en_curso')
    <span class="etiqueta etiqueta-azul">En Curso</span>
@elseif ($estado === 'completado')
    <span class="etiqueta etiqueta-verde">Completado</span>
@elseif ($estado === 'cancelado')
    <span class="etiqueta etiqueta-roja">Cancelado</span>
@else
    <span class="etiqueta etiqueta-gris">{{ ucfirst($estado) }}</span>
@endif

{{--
    Tarjeta de un número resumen (Dashboard, Recorridos, Historial...). Todas las pantallas usan
    esta misma tarjeta para que los contadores se vean iguales en todo el panel.

    Uso:
        <x-tarjeta-metrica titulo="Completos" :valor="$completos" icono="bi-check2-circle" color="verde">
            100% con todo el personal presente
        </x-tarjeta-metrica>

    color: oscuro | verde | ambar | rojo | azul (la paleta de RECOLECTA, igual que en la app móvil).
    Los estilos (.metrica-*) están en layouts/panel.blade.php.
    clave: opcional; pone data-tarjeta="clave" en el número para actualizarlo por JavaScript.
    El contenido (slot) es la línea de detalle debajo del número; es opcional.
--}}
@props(['titulo', 'valor', 'icono', 'color' => 'oscuro', 'clave' => null])

@php
    $color = in_array($color, ['oscuro', 'verde', 'ambar', 'rojo', 'azul'], true) ? $color : 'oscuro';
    // Pegado al cierre de la etiqueta: data-tarjeta="total">5
    $atributoClave = $clave ? ' data-tarjeta="'.e($clave).'"' : '';
@endphp

<div {{ $attributes->class(['tarjeta h-100 p-3', 'metrica-'.$color]) }}>
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div class="metrica-titulo pt-1">{{ $titulo }}</div>
        <div class="metrica-icono">
            <i class="bi {{ $icono }}"></i>
        </div>
    </div>
    <div class="metrica-valor"{!! $atributoClave !!}>{{ $valor }}</div>
    @if ($slot->isNotEmpty())
        <div class="metrica-detalle">{{ $slot }}</div>
    @endif
</div>

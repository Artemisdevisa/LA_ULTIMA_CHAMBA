{{--
    Tarjeta de un número resumen (Dashboard, Recorridos, Historial...). Todas las pantallas usan
    esta misma tarjeta para que los contadores se vean iguales en todo el panel.

    Uso:
        <x-tarjeta-metrica titulo="Completos" :valor="$completos" icono="bi-check2-circle" color="verde">
            100% con todo el personal presente
        </x-tarjeta-metrica>

    color: oscuro | verde | ambar | rojo | azul (la paleta de RECOLECTA, igual que en la app móvil)
    clave: opcional; pone data-tarjeta="clave" en el número para actualizarlo por JavaScript.
    El contenido (slot) es la línea de detalle debajo del número; es opcional.
--}}
@props(['titulo', 'valor', 'icono', 'color' => 'oscuro', 'clave' => null])

@php
    $colores = [
        'oscuro' => ['borde' => 'border-dark', 'texto' => 'text-dark', 'fondo' => 'bg-light'],
        'verde' => ['borde' => 'border-success', 'texto' => 'text-success', 'fondo' => 'bg-success-subtle'],
        'ambar' => ['borde' => 'border-warning', 'texto' => 'text-warning', 'fondo' => 'bg-warning-subtle'],
        'rojo' => ['borde' => 'border-danger', 'texto' => 'text-danger', 'fondo' => 'bg-danger-subtle'],
        'azul' => ['borde' => 'border-info', 'texto' => 'text-info', 'fondo' => 'bg-info-subtle'],
    ];
    $estilo = $colores[$color] ?? $colores['oscuro'];
    // Pegado al cierre de la etiqueta: data-tarjeta="total">5
    $atributoClave = $clave ? ' data-tarjeta="'.e($clave).'"' : '';
@endphp

<div {{ $attributes->class(['tarjeta h-100 p-3 border-start border-4', $estilo['borde']]) }}>
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
            <div @class(['small fw-semibold text-uppercase', $color === 'oscuro' ? 'texto-suave' : $estilo['texto']])>{{ $titulo }}</div>
            <div @class(['display-6 fw-bold mt-1', $estilo['texto']]){!! $atributoClave !!}>{{ $valor }}</div>
        </div>
        <div @class(['p-2 rounded', $estilo['fondo'], $estilo['texto']])>
            <i class="bi {{ $icono }} fs-4"></i>
        </div>
    </div>
    @if ($slot->isNotEmpty())
        <div class="small texto-suave mt-2">{{ $slot }}</div>
    @endif
</div>

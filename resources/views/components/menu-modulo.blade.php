{{--
    Pantalla de entrada de un módulo: una tarjeta por cada sección (Vehículos, Personal, Zonas,
    Cambios, Usuarios). Todas las entradas de módulo usan este componente para verse iguales.

    Uso:
        <x-menu-modulo :secciones="[
            ['ruta' => 'panel.vehiculos.marcas', 'icono' => 'bi-award', 'titulo' => 'Marcas', 'descripcion' => 'Marcas registradas'],
            ...
        ]" />

    'principal' => true destaca en verde la sección más usada del módulo.
--}}
@props(['secciones'])

@pushOnce('estilos', 'menu-modulo')
    <style>
        .tarjeta-seccion {
            display: block;
            height: 100%;
            padding: 1.75rem 1rem;
            text-align: center;
            text-decoration: none;
            color: var(--color-dark);
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .85rem;
            box-shadow: var(--sombra-suave);
            transition: transform .15s ease-in-out, box-shadow .15s ease-in-out, border-color .15s ease-in-out;
        }

        .tarjeta-seccion:hover {
            transform: translateY(-3px);
            border-color: var(--color-primary);
            box-shadow: 0 .5rem 1rem rgba(15, 23, 42, .08);
            color: var(--color-dark);
        }

        .icono-seccion {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-muted);
            font-size: 1.6rem;
            transition: all .15s ease-in-out;
        }

        .tarjeta-seccion:hover .icono-seccion,
        .tarjeta-seccion-principal .icono-seccion {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        .tarjeta-seccion-principal {
            border-color: var(--color-primary);
        }
    </style>
@endPushOnce

{{-- Mismo ancho de tarjeta en todos los módulos, tengan 2 o 5 secciones --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-5 g-3">
    @foreach ($secciones as $seccion)
        <div class="col">
            <a href="{{ route($seccion['ruta']) }}"
               @class(['tarjeta-seccion', 'tarjeta-seccion-principal' => $seccion['principal'] ?? false])>
                <div class="icono-seccion d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="bi {{ $seccion['icono'] }}"></i>
                </div>
                <h5 class="fw-bold mb-1">{{ $seccion['titulo'] }}</h5>
                <p class="small texto-suave mb-0">{{ $seccion['descripcion'] }}</p>
            </a>
        </div>
    @endforeach
</div>

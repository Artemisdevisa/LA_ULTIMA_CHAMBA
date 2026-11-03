<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RECOLECTA')</title>

    {{--
        Lo que puede hacer la función de quien inició sesión, para que los botones de acciones
        que no puede usar salgan deshabilitados en vez de solo fallar al hacer clic. El servidor
        sigue siendo quien de verdad lo bloquea (VerificarPermiso); esto es solo para la vista.
    --}}
    <script>window.PERMISOS = @json(auth('personal')->user()?->funcion?->clavesDePermisos() ?? []);</script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --color-primary: #16A34A;   /* Verde Esmeralda */
            --color-dark: #0F172A;      /* Azul Marino Oscuro */
            --color-warning: #F59E0B;   /* Ámbar de Tráfico */
            --color-light-bg: #F8FAFC;  /* Gris Claro Base */
            --color-white: #FFFFFF;     /* Blanco Puro */
            --color-danger: #DC2626;    /* Rojo Carmesí */

            --color-primary-soft: #DCFCE7;  /* Verde suave para estados activos */
            --color-border: #E2E8F0;        /* Borde sutil */
            --color-muted: #64748B;         /* Texto secundario */
        }

        /* Reserva siempre el espacio de la barra de scroll: evita que el contenido
           salte de lado al pasar a una página corta (por ejemplo la última). */
        html {
            overflow-y: scroll;
            scrollbar-gutter: stable;
        }

        body {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
        }

        .texto-suave {
            color: var(--color-muted);
        }

        /* ---------- Layout: sidebar fijo en escritorio, offcanvas en móvil ---------- */
        @media (min-width: 992px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: 240px;
                height: 100vh;
                overflow-y: auto;
            }

            .contenido-principal {
                margin-left: 240px;
            }
        }

        .sidebar {
            background-color: var(--color-white);
            border-right: 1px solid var(--color-border);
        }

        /* ---------- Tarjetas ---------- */
        .tarjeta {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .75rem;
        }

        /* ---------- Sidebar: item Dashboard ---------- */
        .item-menu {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .55rem .75rem;
            border-radius: .5rem;
            border: 1px solid var(--color-border);
            background-color: var(--color-white);
            color: var(--color-dark);
            font-weight: 600;
            text-decoration: none;
        }

        .item-menu:hover {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        .item-activo {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        /* ---------- Sidebar: tarjetas de módulo ---------- */
        .modulo-card {
            display: block;
            height: 100%;
            padding: .75rem .25rem;
            text-align: center;
            font-size: .75rem;
            line-height: 1.2;
            text-decoration: none;
            color: var(--color-dark);
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .5rem;
            transition: all .15s ease-in-out;
        }

        .modulo-card i {
            color: var(--color-muted);
        }

        .modulo-card:hover {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        .modulo-card:hover i {
            color: var(--color-primary);
        }

        .modulo-activo,
        .modulo-activo:hover {
            background-color: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary);
            font-weight: 600;
        }

        .modulo-activo i {
            color: var(--color-primary);
        }

        /* ---------- Botones de la paleta ---------- */
        .btn-verde {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
        }

        .btn-verde:hover {
            background-color: #15803D;
            border-color: #15803D;
            color: var(--color-white);
        }

        .btn-outline-oscuro {
            background-color: transparent;
            border: 1px solid var(--color-dark);
            color: var(--color-dark);
        }

        .btn-outline-oscuro:hover {
            background-color: var(--color-dark);
            color: var(--color-white);
        }

        .btn-outline-rojo {
            background-color: transparent;
            border: 1px solid var(--color-danger);
            color: var(--color-danger);
        }

        .btn-outline-rojo:hover {
            background-color: var(--color-danger);
            color: var(--color-white);
        }

        .btn-outline-verde {
            background-color: transparent;
            border: 1px solid var(--color-primary);
            color: var(--color-primary);
        }

        .btn-outline-verde:hover {
            background-color: var(--color-primary);
            color: var(--color-white);
        }

        .btn-outline-neutro {
            background-color: transparent;
            border: 1px solid var(--color-border);
            color: var(--color-muted);
        }

        .btn-outline-neutro:hover {
            background-color: var(--color-light-bg);
            border-color: var(--color-muted);
            color: var(--color-dark);
        }

        /* ---------- Elementos decorativos ---------- */
        .badge-alerta {
            background-color: var(--color-danger);
            color: var(--color-white);
            font-size: .6rem;
        }

        .avatar-iniciales {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-dark);
            font-weight: 600;
        }

        .banner-destacado {
            background-color: var(--color-light-bg);
            border: 2px dashed var(--color-border);
            border-radius: .75rem;
        }

        .barra-texto {
            height: 10px;
            border-radius: 2px;
            background-color: var(--color-border);
        }

        .placeholder-imagen {
            background-color: #E9EEF3;
            background-image:
                linear-gradient(to top right, transparent calc(50% - 1px), #94A3B8 calc(50% - 1px), #94A3B8 calc(50% + 1px), transparent calc(50% + 1px)),
                linear-gradient(to bottom right, transparent calc(50% - 1px), #94A3B8 calc(50% - 1px), #94A3B8 calc(50% + 1px), transparent calc(50% + 1px));
            border-radius: .5rem;
        }

        .icono-metrica {
            color: var(--color-primary);
        }

        /* ---------- Barras de progreso ---------- */
        .progress {
            height: 8px;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
        }

        .progress-bar {
            background-color: var(--color-dark);
        }

        .mini-tarjeta {
            border: 1px solid var(--color-border);
            border-radius: .5rem;
            padding: .85rem .25rem;
        }

        /* ---------- Formularios ---------- */
        .form-control:focus,
        .form-select:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        /* ---------- Estado (Activo / Inactivo): cuadro suave con punto de color ---------- */
        .estado {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .2rem .55rem;
            border: 1px solid;
            border-radius: .375rem;
            font-size: .78rem;
            font-weight: 500;
            white-space: nowrap;
        }

        /* Cuando la etiqueta es un botón (por ejemplo, para cambiar el estado). */
        button.estado {
            cursor: pointer;
        }

        button.estado:hover {
            filter: brightness(.95);
        }

        .estado::before {
            content: '';
            width: .45rem;
            height: .45rem;
            border-radius: 50%;
        }

        .estado-activo {
            background-color: #F0FDF4;
            border-color: #BBF7D0;
            color: #15803D;
        }

        .estado-activo::before {
            background-color: var(--color-primary);
        }

        .estado-inactivo {
            background-color: #F8FAFC;
            border-color: var(--color-border);
            color: var(--color-muted);
        }

        .estado-inactivo::before {
            background-color: #94A3B8;
        }
    </style>

    @stack('estilos')
</head>
<body>

    @php
        /** @var array<int, array{ruta: string, icono: string, texto: string, activo?: string, ancho?: bool, modulo?: string}> $modulosSidebar */
        $modulosSidebar = [
            ['ruta' => 'panel.vehiculos.index', 'icono' => 'bi-truck',             'texto' => 'Vehículos', 'activo' => 'panel.vehiculos.*', 'modulo' => 'vehiculos'],
            ['ruta' => 'panel.personal.index', 'icono' => 'bi-person',             'texto' => 'Personal', 'activo' => 'panel.personal.*', 'modulo' => 'personal'],
            ['ruta' => 'panel.zonas.index',    'icono' => 'bi-geo-alt',            'texto' => 'Zonas', 'activo' => 'panel.zonas.*', 'modulo' => 'zonas'],
            ['ruta' => 'panel.programaciones.index', 'icono' => 'bi-calendar',         'texto' => 'Programación', 'activo' => 'panel.programaciones.*', 'modulo' => 'programaciones'],
            ['ruta' => 'panel.cambios.index', 'icono' => 'bi-arrow-left-right', 'texto' => 'Cambios', 'activo' => 'panel.cambios.*', 'modulo' => 'cambios'],
            ['ruta' => 'panel.turnos.index',   'icono' => 'bi-clock',              'texto' => 'Turnos', 'activo' => 'panel.turnos.*', 'modulo' => 'turnos'],
            ['ruta' => 'panel.feriados.index', 'icono' => 'bi-calendar-event',     'texto' => 'Feriados', 'activo' => 'panel.feriados.*', 'modulo' => 'feriados'],
            ['ruta' => 'panel.recorridos.index', 'icono' => 'bi-signpost',         'texto' => 'Recorridos', 'activo' => 'panel.recorridos.*', 'modulo' => 'recorridos'],
            ['ruta' => 'panel.usuarios-roles.index', 'icono' => 'bi-people',        'texto' => 'Usuarios', 'activo' => 'panel.usuarios-roles.*', 'modulo' => 'usuarios-roles'],
            ['ruta' => 'panel.resenas',        'icono' => 'bi-star',               'texto' => 'Reseñas'],
            ['ruta' => 'panel.reportes',       'icono' => 'bi-file-earmark-text',  'texto' => 'Reportes'],
        ];

        // Una tarjeta sin la clave 'modulo' siempre se muestra. El resto tiene varias pantallas
        // adentro (Personal incluye Contratos, Vacaciones, etc.): se muestra si la Función de
        // quien inició sesión puede ver al menos una.
        $modulosSidebar = array_filter(
            $modulosSidebar,
            fn ($modulo) => ! isset($modulo['modulo']) || collect(\App\Models\Permiso::MODULOS_POR_TARJETA_SIDEBAR[$modulo['modulo']] ?? [])
                ->contains(fn ($submodulo) => auth('personal')->user()?->tienePermiso($submodulo, 'ver') ?? false),
        );
    @endphp

    {{-- ============ SIDEBAR ============ --}}
    <div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar">

        <div class="offcanvas-header border-bottom">
            <h6 class="offcanvas-title mb-0 fw-bold">RECOLECTA</h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column p-3">

            {{-- Logo --}}
            <div class="d-flex align-items-center gap-2 mb-4">
                <div class="d-flex align-items-center justify-content-center rounded"
                     style="width: 38px; height: 38px; border: 1px solid var(--color-border);">
                    <span class="texto-suave" style="font-size: .6rem;">LOGO</span>
                </div>
                <div class="flex-grow-1">
                    <div class="barra-texto mb-1" style="width: 80%;"></div>
                    <div class="barra-texto" style="width: 55%; height: 7px;"></div>
                </div>
            </div>

            {{-- Dashboard: muestra datos de Programaciones, así que depende de ese permiso --}}
            @if (auth('personal')->user()?->tienePermiso('programaciones', 'ver'))
                <a href="{{ route('panel.dashboard') }}"
                   class="item-menu mb-3 {{ request()->routeIs('panel.dashboard') ? 'item-activo' : '' }}">
                    <i class="bi bi-grid-1x2"></i>
                    <span class="small">Dashboard</span>
                </a>
            @endif

            {{-- Módulos --}}
            <p class="text-uppercase fw-semibold texto-suave mb-2" style="font-size: .7rem; letter-spacing: .06em;">
                Módulos
            </p>

            <div class="row row-cols-2 g-2">
                @foreach ($modulosSidebar as $modulo)
                    <div class="{{ ($modulo['ancho'] ?? false) ? 'col-12' : 'col' }}">
                        <a href="{{ route($modulo['ruta']) }}"
                           class="modulo-card {{ request()->routeIs($modulo['activo'] ?? $modulo['ruta']) ? 'modulo-activo' : '' }}">
                            <i class="bi {{ $modulo['icono'] }} d-block fs-5 mb-1"></i>
                            {{ $modulo['texto'] }}
                        </a>
                    </div>
                @endforeach
            </div>

            {{-- Acciones finales --}}
            <div class="mt-auto pt-4 d-grid gap-2">
                <form method="POST" action="{{ route('logout') }}" class="d-grid">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-rojo">
                        <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
                    </button>
                </form>
                <a href="{{ route('inicio') }}" class="btn btn-sm btn-outline-neutro">
                    <i class="bi bi-box-arrow-in-left me-1"></i> Inicio
                </a>
            </div>

        </div>
    </div>

    {{-- ============ CONTENIDO PRINCIPAL ============ --}}
    <div class="contenido-principal p-3 p-lg-4">

        {{-- Barra superior --}}
        <div class="d-flex align-items-center justify-content-between mb-4">

            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-neutro d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0">@yield('greeting', 'Hola, Carlos')</h4>
                    <p class="small texto-suave mb-0">@yield('role', 'Administrador del sistema')</p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <a href="#" class="texto-suave fs-5"><i class="bi bi-search"></i></a>

                <a href="#" class="texto-suave fs-5 position-relative">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill badge-alerta">3</span>
                </a>

                <div class="avatar-iniciales d-flex align-items-center justify-content-center">CV</div>
            </div>
        </div>

        @yield('content')

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    @stack('scripts')
</body>
</html>

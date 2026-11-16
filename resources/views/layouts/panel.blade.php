<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RECOLECTA')</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-recolecta.png') }}">

    {{--
        Lo que puede hacer la función de quien inició sesión, para que los botones de acciones
        que no puede usar salgan deshabilitados en vez de solo fallar al hacer clic. El servidor
        sigue siendo quien de verdad lo bloquea (VerificarPermiso); esto es solo para la vista.
    --}}
    <script>window.PERMISOS = @json(auth('personal')->user()?->funcion?->clavesDePermisos() ?? []);</script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* =====================================================================
           1. PALETA RECOLECTA
           Es la misma de la app móvil (rsu_mobile: res/values/colors.xml). Si se
           cambia un color aquí, hay que cambiarlo también allá.
           ===================================================================== */
        :root {
            --color-primary: #16A34A;       /* Verde Esmeralda (primary) */
            --color-primary-dark: #15803D;  /* Verde al pasar el mouse */
            --color-dark: #0F172A;          /* Azul Marino Oscuro (dark) */
            --color-warning: #F59E0B;       /* Ámbar de Tráfico (warning) */
            --color-light-bg: #F8FAFC;      /* Gris Claro Base (light_bg) */
            --color-white: #FFFFFF;         /* Blanco Puro (white) */
            --color-danger: #DC2626;        /* Rojo Carmesí (danger) */
            --color-info: #2563EB;          /* Azul de la ruta en el mapa (ruta) */

            --color-primary-soft: #DCFCE7;  /* Verde suave para estados activos (primary_soft) */
            --color-danger-soft: #FEF2F2;   /* Rojo suave (danger_soft) */
            --color-warning-soft: #FEF3C7;  /* Ámbar suave (warning_soft) */
            --color-border: #E2E8F0;        /* Borde sutil (border) */
            --color-muted: #64748B;         /* Texto secundario (muted) */

            --ancho-sidebar: 248px;
            --sombra-suave: 0 1px 2px rgba(15, 23, 42, .04), 0 1px 3px rgba(15, 23, 42, .06);

            /* Los colores de Bootstrap (text-primary, bg-success, badge, alertas...) usan la misma
               paleta, para que la web y el celular se vean como una sola aplicación */
            --bs-primary: #16A34A;   --bs-primary-rgb: 22, 163, 74;
            --bs-success: #16A34A;   --bs-success-rgb: 22, 163, 74;
            --bs-danger: #DC2626;    --bs-danger-rgb: 220, 38, 38;
            --bs-warning: #F59E0B;   --bs-warning-rgb: 245, 158, 11;
            --bs-info: #2563EB;      --bs-info-rgb: 37, 99, 235;
            --bs-dark: #0F172A;      --bs-dark-rgb: 15, 23, 42;
            --bs-secondary-color: #64748B;
            --bs-border-color: #E2E8F0;
            --bs-body-color: #0F172A;
            --bs-body-bg: #F8FAFC;
            --bs-link-color: #15803D;  --bs-link-color-rgb: 21, 128, 61;
            --bs-link-hover-color: #166534;
            --bs-body-font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        /* Los botones de Bootstrap traen sus colores fijos: se pasan a la paleta */
        .btn-primary, .btn-success {
            --bs-btn-bg: var(--color-primary); --bs-btn-border-color: var(--color-primary);
            --bs-btn-hover-bg: var(--color-primary-dark); --bs-btn-hover-border-color: var(--color-primary-dark);
            --bs-btn-active-bg: var(--color-primary-dark); --bs-btn-active-border-color: var(--color-primary-dark);
            --bs-btn-disabled-bg: var(--color-primary); --bs-btn-disabled-border-color: var(--color-primary);
        }
        .btn-danger {
            --bs-btn-bg: var(--color-danger); --bs-btn-border-color: var(--color-danger);
            --bs-btn-hover-bg: #B91C1C; --bs-btn-hover-border-color: #B91C1C;
        }
        .btn-warning {
            --bs-btn-bg: var(--color-warning); --bs-btn-border-color: var(--color-warning); --bs-btn-color: var(--color-dark);
            --bs-btn-hover-bg: #D97706; --bs-btn-hover-border-color: #D97706;
        }
        .btn-outline-primary, .btn-outline-success {
            --bs-btn-color: var(--color-primary); --bs-btn-border-color: var(--color-primary);
            --bs-btn-hover-bg: var(--color-primary); --bs-btn-hover-border-color: var(--color-primary);
            --bs-btn-active-bg: var(--color-primary-dark); --bs-btn-active-border-color: var(--color-primary-dark);
        }
        .btn-outline-danger {
            --bs-btn-color: var(--color-danger); --bs-btn-border-color: var(--color-danger);
            --bs-btn-hover-bg: var(--color-danger); --bs-btn-hover-border-color: var(--color-danger);
        }
        .btn-info, .btn-outline-info {
            --bs-btn-color: var(--color-info); --bs-btn-border-color: var(--color-info);
            --bs-btn-hover-bg: var(--color-info); --bs-btn-hover-border-color: var(--color-info); --bs-btn-hover-color: #fff;
        }
        .btn-info { --bs-btn-bg: var(--color-info); --bs-btn-color: #fff; }
        .form-check-input:checked { background-color: var(--color-primary); border-color: var(--color-primary); }
        .nav-pills .nav-link.active { background-color: var(--color-primary); }
        .nav-tabs .nav-link { color: var(--color-muted); }
        .nav-tabs .nav-link.active { color: var(--color-primary); font-weight: 600; }

        /* =====================================================================
           2. BASE
           ===================================================================== */
        /* Barras de scroll delgadas y del color del borde en todo el panel (página, tablas, modales),
           en vez de la barra gris gruesa del sistema. scrollbar-gutter reserva su espacio para que
           el contenido no salte de lado al pasar a una página corta. */
        * {
            scrollbar-width: thin;
            scrollbar-color: #CBD5E1 transparent;
        }

        html {
            scrollbar-gutter: stable;
        }

        body {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
            font-family: var(--bs-body-font-family);
            -webkit-font-smoothing: antialiased;
        }

        .texto-suave {
            color: var(--color-muted);
        }

        /* =====================================================================
           3. MENÚ LATERAL (fijo en escritorio, deslizable en celular)
           ===================================================================== */
        @media (min-width: 992px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: var(--ancho-sidebar);
                height: 100vh;
                overflow-y: auto;
            }

            .contenido-principal {
                margin-left: var(--ancho-sidebar);
            }
        }

        .sidebar {
            --bs-offcanvas-bg: var(--color-dark);
            --bs-offcanvas-color: #CBD5E1;
            /* En escritorio Bootstrap deja el offcanvas-lg transparente con !important */
            background-color: var(--color-dark) !important;
            color: #CBD5E1;
        }

        /* El menú sigue pudiendo bajar (rueda o dedo) si la pantalla es baja, pero sin mostrar barra */
        .sidebar,
        .sidebar .offcanvas-body {
            scrollbar-width: none;
        }

        .sidebar::-webkit-scrollbar,
        .sidebar .offcanvas-body::-webkit-scrollbar {
            display: none;
        }

        .sidebar .btn-close {
            filter: invert(1);
        }

        .marca {
            display: flex;
            align-items: center;
            gap: .65rem;
            text-decoration: none;
        }

        .marca img {
            width: 40px;
            height: 40px;
            border-radius: .6rem;
            background-color: var(--color-white);
            object-fit: contain;
        }

        .marca-nombre {
            color: var(--color-white);
            font-weight: 700;
            letter-spacing: .04em;
            line-height: 1.1;
        }

        .marca-detalle {
            color: #94A3B8;
            font-size: .72rem;
        }

        .titulo-menu {
            margin: 1rem 0 .5rem;
            color: #64748B;
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        /* Dashboard: botón ancho arriba de las tarjetas */
        .item-menu {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .6rem .75rem;
            border-radius: .6rem;
            border: 1px solid rgba(255, 255, 255, .08);
            background-color: rgba(255, 255, 255, .04);
            color: #E2E8F0;
            font-weight: 600;
            font-size: .9rem;
            text-decoration: none;
            transition: all .15s ease-in-out;
        }

        /* Módulos: tarjetas en cuadrícula de 2 columnas (ícono arriba, nombre abajo) */
        .modulo-card {
            display: block;
            height: 100%;
            padding: .6rem .25rem;
            text-align: center;
            font-size: .76rem;
            font-weight: 500;
            line-height: 1.2;
            text-decoration: none;
            color: #CBD5E1;
            background-color: rgba(255, 255, 255, .04);
            border: 1px solid rgba(255, 255, 255, .08);
            border-radius: .6rem;
            transition: all .15s ease-in-out;
        }

        .modulo-card i {
            color: #94A3B8;
            transition: color .15s ease-in-out;
        }

        .item-menu:hover,
        .modulo-card:hover {
            background-color: rgba(22, 163, 74, .15);
            border-color: rgba(22, 163, 74, .5);
            color: var(--color-white);
        }

        .modulo-card:hover i {
            color: #4ADE80;
        }

        /* La pantalla en la que se está */
        .item-activo,
        .item-activo:hover,
        .modulo-activo,
        .modulo-activo:hover {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-white);
            font-weight: 600;
        }

        .modulo-activo i,
        .modulo-activo:hover i {
            color: var(--color-white);
        }

        .tarjeta-usuario {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .65rem;
            border-radius: .6rem;
            background-color: rgba(255, 255, 255, .05);
        }

        /* =====================================================================
           4. BARRA SUPERIOR
           ===================================================================== */
        .barra-superior {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--color-border);
        }

        .titulo-pagina {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
        }

        .chip-usuario {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .3rem .5rem .3rem .3rem;
            border: 1px solid var(--color-border);
            border-radius: 999px;
            background-color: var(--color-white);
            color: var(--color-dark);
        }

        .chip-usuario:hover {
            border-color: var(--color-primary);
        }

        .avatar-iniciales {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 50%;
            background-color: var(--color-primary-soft);
            color: var(--color-primary-dark);
            font-weight: 700;
            font-size: .8rem;
        }

        /* =====================================================================
           5. TARJETAS Y BOTONES PROPIOS
           ===================================================================== */
        .tarjeta {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .85rem;
            box-shadow: var(--sombra-suave);
        }

        .btn {
            border-radius: .5rem;
            font-weight: 500;
        }

        .btn-verde {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
        }

        .btn-verde:hover, .btn-verde:focus-visible {
            background-color: var(--color-primary-dark);
            border-color: var(--color-primary-dark);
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
            background-color: var(--color-white);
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

        /* ---------- Tarjeta de métrica (componente x-tarjeta-metrica) ---------- */
        .metrica-oscuro { --metrica-color: var(--color-dark);  --metrica-suave: #F1F5F9; }
        .metrica-verde  { --metrica-color: var(--color-primary); --metrica-suave: var(--color-primary-soft); }
        .metrica-ambar  { --metrica-color: #D97706;            --metrica-suave: var(--color-warning-soft); }
        .metrica-rojo   { --metrica-color: var(--color-danger); --metrica-suave: #FEE2E2; }
        .metrica-azul   { --metrica-color: var(--color-info);   --metrica-suave: #DBEAFE; }

        .metrica-titulo {
            color: var(--color-muted);
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .metrica-icono {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: .65rem;
            background-color: var(--metrica-suave);
            color: var(--metrica-color);
            font-size: 1.2rem;
        }

        .metrica-valor {
            margin: .35rem 0 .4rem;
            color: var(--metrica-color);
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            letter-spacing: -.02em;
        }

        .metrica-detalle {
            color: var(--color-muted);
            font-size: .8rem;
        }

        /* ---------- Tarjeta de recorrido del dashboard ---------- */
        .dato-recorrido {
            padding: .55rem .35rem;
            border-radius: .6rem;
            background-color: var(--color-light-bg);
            text-align: center;
            min-width: 0;
        }

        .dato-recorrido .etiqueta {
            color: var(--color-muted);
            font-size: .7rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .conteo-personal {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            padding: .5rem;
            border-radius: .6rem;
            font-size: .85rem;
            font-weight: 600;
        }

        .conteo-presentes { background-color: #F0FDF4; color: #15803D; }
        .conteo-faltantes { background-color: #FEF2F2; color: #B91C1C; }
        .conteo-cero      { background-color: var(--color-light-bg); color: var(--color-muted); }

        /* ---------- Barras de progreso ---------- */
        .progress {
            height: 8px;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
        }

        .progress-bar {
            background-color: var(--color-primary);
        }

        .mini-tarjeta {
            border: 1px solid var(--color-border);
            border-radius: .5rem;
            padding: .85rem .25rem;
        }

        /* =====================================================================
           6. FORMULARIOS Y MODALES
           ===================================================================== */
        .form-control, .form-select {
            border-color: var(--color-border);
            border-radius: .5rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .form-label {
            font-weight: 500;
        }

        .modal-content {
            border: 0;
            border-radius: .85rem;
            box-shadow: 0 20px 45px rgba(15, 23, 42, .18);
        }

        .modal-header {
            border-bottom-color: var(--color-border);
        }

        .modal-footer {
            border-top-color: var(--color-border);
        }

        /* =====================================================================
           7. TABLAS (todas, con o sin DataTables)
           ===================================================================== */
        .table {
            --bs-table-hover-bg: var(--color-light-bg);
            --bs-table-border-color: var(--color-border);
            margin-bottom: 0;
        }

        .table > thead > tr > th {
            background-color: var(--color-light-bg);
            color: var(--color-muted);
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            white-space: nowrap;
            border-bottom-width: 1px;
        }

        .table > tbody > tr > td {
            vertical-align: middle;
        }

        /* DataTables: buscador, cantidad de filas y paginación con la paleta */
        .dt-container .dt-search input,
        .dt-container .dt-length select {
            border: 1px solid var(--color-border);
            border-radius: .5rem;
            padding: .3rem .65rem;
        }

        /* Los selects (Mostrar N registros, Estado) dejan a la derecha el lugar de la flecha;
           sin esto la flecha de Bootstrap queda encima del número. */
        .dt-container .dt-length select,
        .dt-container .filtro-estado select {
            min-width: 4.5rem;
            padding-right: 2rem;
            background-position: right .6rem center;
            cursor: pointer;
        }

        .dt-container .dt-length label,
        .dt-container .filtro-estado label {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: var(--color-muted);
            font-size: .875rem;
        }

        .dt-container .dt-length select:focus,
        .dt-container .filtro-estado select:focus,
        .dt-container .dt-search input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .dt-container .dt-info {
            color: var(--color-muted);
            font-size: .85rem;
        }

        .dt-container .page-link,
        .pagination .page-link {
            color: var(--color-dark);
            border-color: var(--color-border);
        }

        .dt-container .page-item.active .page-link,
        .pagination .page-item.active .page-link {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-white);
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

        .estado-alerta {
            background-color: #FEF2F2;
            border-color: #FECACA;
            color: #B91C1C;
        }

        .estado-alerta::before {
            background-color: var(--color-danger);
        }

        /* Avisos de SweetAlert2 (los colores de sus botones se fijan en el script del final) */
        .swal2-popup { border-radius: .85rem; font-family: var(--bs-body-font-family); }
    </style>

    @stack('estilos')
</head>
<body>

    @php
        $usuario = auth('personal')->user();

        /**
         * Tarjetas de módulos del menú lateral. Cada una:
         *  - ruta / icono / texto: a dónde lleva y cómo se ve
         *  - activo: patrón de rutas que la marcan como seleccionada
         *  - modulo: clave en Permiso::MODULOS_POR_TARJETA_SIDEBAR; sin ella, siempre se muestra
         *
         * @var list<array{ruta: string, icono: string, texto: string, activo?: string, modulo?: string}> $modulosSidebar
         */
        $modulosSidebar = [
            ['ruta' => 'panel.vehiculos.index', 'icono' => 'bi-truck', 'texto' => 'Vehículos', 'activo' => 'panel.vehiculos.*', 'modulo' => 'vehiculos'],
            ['ruta' => 'panel.personal.index', 'icono' => 'bi-person', 'texto' => 'Personal', 'activo' => 'panel.personal.*', 'modulo' => 'personal'],
            ['ruta' => 'panel.zonas.index', 'icono' => 'bi-geo-alt', 'texto' => 'Zonas', 'activo' => 'panel.zonas.*', 'modulo' => 'zonas'],
            ['ruta' => 'panel.programaciones.index', 'icono' => 'bi-calendar', 'texto' => 'Programación', 'activo' => ['panel.programaciones.*', 'panel.grupos-personal.*'], 'modulo' => 'programaciones'],
            ['ruta' => 'panel.cambios.index', 'icono' => 'bi-arrow-left-right', 'texto' => 'Cambios', 'activo' => 'panel.cambios.*', 'modulo' => 'cambios'],
            ['ruta' => 'panel.turnos.index', 'icono' => 'bi-clock', 'texto' => 'Turnos', 'activo' => 'panel.turnos.*', 'modulo' => 'turnos'],
            ['ruta' => 'panel.feriados.index', 'icono' => 'bi-calendar-event', 'texto' => 'Feriados', 'activo' => 'panel.feriados.*', 'modulo' => 'feriados'],
            ['ruta' => 'panel.recorridos.index', 'icono' => 'bi-signpost', 'texto' => 'Recorridos', 'activo' => 'panel.recorridos.*', 'modulo' => 'recorridos'],
            ['ruta' => 'panel.usuarios-roles.index', 'icono' => 'bi-people', 'texto' => 'Usuarios', 'activo' => 'panel.usuarios-roles.*', 'modulo' => 'usuarios-roles'],
            ['ruta' => 'panel.resenas', 'icono' => 'bi-star', 'texto' => 'Reseñas'],
            ['ruta' => 'panel.reportes', 'icono' => 'bi-file-earmark-text', 'texto' => 'Reportes'],
        ];

        // Un módulo tiene varias pantallas adentro (Personal incluye Contratos, Vacaciones, etc.):
        // se muestra si la Función de quien inició sesión puede ver al menos una.
        $modulosSidebar = array_filter(
            $modulosSidebar,
            fn (array $item): bool => ! isset($item['modulo'])
                || collect(\App\Models\Permiso::MODULOS_POR_TARJETA_SIDEBAR[$item['modulo']] ?? [])
                    ->contains(fn ($submodulo) => $usuario?->tienePermiso($submodulo, 'ver') ?? false),
        );

        // Nombre, función e iniciales reales de quien inició sesión (no datos de ejemplo)
        $primerNombre = $usuario ? explode(' ', trim($usuario->nombres))[0] : 'Usuario';
        $nombreCorto = $usuario ? trim($primerNombre.' '.$usuario->apellido_paterno) : 'Usuario';
        $iniciales = $usuario
            ? mb_strtoupper(mb_substr($usuario->nombres, 0, 1).mb_substr((string) $usuario->apellido_paterno, 0, 1))
            : 'U';
        $nombreFuncion = $usuario?->funcion?->nombre ?? 'Personal';
    @endphp

    {{-- ============ MENÚ LATERAL ============ --}}
    <aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar" aria-label="Menú principal">

        <div class="offcanvas-header border-bottom border-secondary-subtle">
            <span class="marca-nombre">RECOLECTA</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Cerrar menú"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column p-3">

            {{-- Marca: el mismo logo de la app móvil --}}
            <a href="{{ route('panel.dashboard') }}" class="marca px-2 pt-1">
                <img src="{{ asset('img/logo-recolecta.png') }}" alt="Logo de RECOLECTA">
                <span>
                    <span class="marca-nombre d-block">RECOLECTA</span>
                    <span class="marca-detalle">Municipalidad de JLO</span>
                </span>
            </a>

            <nav class="mt-3" aria-label="Módulos">
                {{-- Dashboard: muestra datos de Programaciones, así que depende de ese permiso --}}
                @if ($usuario?->tienePermiso('programaciones', 'ver'))
                    <a href="{{ route('panel.dashboard') }}"
                       class="item-menu {{ request()->routeIs('panel.dashboard') ? 'item-activo' : '' }}">
                        <i class="bi bi-grid-1x2"></i> Dashboard
                    </a>
                @endif

                <div class="titulo-menu">Módulos</div>

                <div class="row row-cols-2 g-2">
                    @foreach ($modulosSidebar as $modulo)
                        <div class="col">
                            <a href="{{ route($modulo['ruta']) }}"
                               class="modulo-card {{ request()->routeIs(...(array) ($modulo['activo'] ?? $modulo['ruta'])) ? 'modulo-activo' : '' }}">
                                <i class="bi {{ $modulo['icono'] }} d-block fs-5 mb-1"></i>
                                {{ $modulo['texto'] }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </nav>

            {{-- Quién inició sesión y cerrar sesión --}}
            <div class="mt-auto pt-3">
                <div class="tarjeta-usuario">
                    <div class="avatar-iniciales d-flex align-items-center justify-content-center">{{ $iniciales }}</div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="text-white small fw-semibold text-truncate">{{ $nombreCorto }}</div>
                        <div class="marca-detalle text-truncate">{{ $nombreFuncion }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm text-white-50 px-2" title="Cerrar sesión" aria-label="Cerrar sesión">
                            <i class="bi bi-box-arrow-right fs-5"></i>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </aside>

    {{-- ============ CONTENIDO PRINCIPAL ============ --}}
    <main class="contenido-principal p-3 p-lg-4">

        {{-- Barra superior: título de la pantalla (o saludo) y usuario --}}
        <header class="barra-superior">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-neutro d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Abrir menú">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="titulo-pagina">@yield('greeting', 'Hola, '.$primerNombre)</h1>
                    <p class="small texto-suave mb-0">@yield('role', $nombreFuncion.' · '.ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')))</p>
                </div>
            </div>

            <div class="dropdown">
                <button class="chip-usuario dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar-iniciales d-flex align-items-center justify-content-center">{{ $iniciales }}</span>
                    <span class="d-none d-sm-block text-start lh-sm">
                        <span class="d-block small fw-semibold">{{ $nombreCorto }}</span>
                        <span class="d-block texto-suave" style="font-size: .72rem;">{{ $nombreFuncion }}</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item" href="{{ route('inicio') }}">
                            <i class="bi bi-house me-2"></i>Página de inicio
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        @yield('content')

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        // Todos los avisos con la paleta: confirmar en verde, cancelar en gris. Una pantalla puede
        // pedir otro color (p. ej. confirmButtonColor rojo al eliminar) y ese manda.
        window.Swal = Swal.mixin({ confirmButtonColor: '#16A34A', cancelButtonColor: '#64748B', denyButtonColor: '#DC2626' });
    </script>
    @stack('scripts')
</body>
</html>

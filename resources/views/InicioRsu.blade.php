<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RECOLECTA — Municipalidad de JLO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --color-primary: #16A34A;   /* Verde Esmeralda */
            --color-dark: #0F172A;      /* Azul Marino Oscuro */
            --color-warning: #F59E0B;   /* Ámbar de Tráfico */
            --color-light-bg: #F8FAFC;  /* Gris Claro Base */
            --color-white: #FFFFFF;     /* Blanco Puro */
            --color-danger: #DC2626;    /* Rojo Carmesí */

            --color-primary-hover: #15803D; /* Verde oscurecido para hover */
            --color-primary-soft: #DCFCE7;  /* Verde suave para fondos */
            --color-border: #E2E8F0;        /* Borde sutil */
            --color-muted: #64748B;         /* Texto secundario */

            --sombra-suave: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px rgba(15, 23, 42, .06);
            --sombra-elevada: 0 12px 32px rgba(15, 23, 42, .12);
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 5rem;   /* para que el navbar fijo no tape los títulos */
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: var(--color-dark);
            background-color: var(--color-white);
        }

        .texto-suave {
            color: var(--color-muted);
        }

        .fondo-claro {
            background-color: var(--color-light-bg);
        }

        .fondo-blanco {
            background-color: var(--color-white);
        }

        .texto-verde {
            color: var(--color-primary);
        }

        .texto-ambar {
            color: var(--color-warning);
        }

        /* Título de sección con una barrita verde debajo */
        .titulo-seccion {
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .titulo-seccion::after {
            content: '';
            display: block;
            width: 56px;
            height: 4px;
            margin: 1rem auto 0;
            border-radius: 999px;
            background-color: var(--color-primary);
        }

        .etiqueta-seccion {
            display: inline-block;
            padding: .35rem .9rem;
            border-radius: 999px;
            background-color: var(--color-primary-soft);
            color: var(--color-primary-hover);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        /* ---------- Navbar ---------- */
        .navbar-rsu {
            background-color: rgba(255, 255, 255, .92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--color-border);
        }

        .navbar-rsu .navbar-brand {
            color: var(--color-dark);
            letter-spacing: -.01em;
        }

        .navbar-rsu .nav-link {
            color: var(--color-muted);
            font-weight: 500;
            position: relative;
        }

        .navbar-rsu .nav-link:hover,
        .navbar-rsu .nav-link:focus {
            color: var(--color-primary);
        }

        /* Subrayado que crece al pasar el mouse */
        .navbar-rsu .nav-link::after {
            content: '';
            position: absolute;
            left: .5rem;
            right: .5rem;
            bottom: .25rem;
            height: 2px;
            border-radius: 999px;
            background-color: var(--color-primary);
            transform: scaleX(0);
            transition: transform .25s ease;
        }

        .navbar-rsu .nav-link:hover::after {
            transform: scaleX(1);
        }

        /* ---------- Botones ---------- */
        .btn-verde {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(22, 163, 74, .28);
            transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease;
        }

        .btn-verde:hover,
        .btn-verde:focus {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
            color: var(--color-white);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(22, 163, 74, .34);
        }

        .btn-outline-oscuro {
            background-color: transparent;
            border: 1px solid var(--color-dark);
            color: var(--color-dark);
            font-weight: 600;
            transition: background-color .2s ease, color .2s ease;
        }

        .btn-outline-oscuro:hover,
        .btn-outline-oscuro:focus {
            background-color: var(--color-dark);
            color: var(--color-white);
        }

        /* Variante clara, para usarse sobre la foto del hero */
        .btn-outline-claro {
            background-color: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .7);
            color: var(--color-white);
            font-weight: 600;
            backdrop-filter: blur(4px);
            transition: background-color .2s ease, color .2s ease;
        }

        .btn-outline-claro:hover,
        .btn-outline-claro:focus {
            background-color: var(--color-white);
            color: var(--color-dark);
        }

        /* ---------- Tarjetas ---------- */
        .tarjeta {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: 1rem;
            box-shadow: var(--sombra-suave);
            transition: transform .25s ease, box-shadow .25s ease;
        }

        .tarjeta-elevable:hover {
            transform: translateY(-6px);
            box-shadow: var(--sombra-elevada);
        }

        /* ---------- Hero ---------- */
        .hero {
            position: relative;
            min-height: 600px;
            display: flex;
            align-items: center;
            background-image:
                linear-gradient(100deg, rgba(15, 23, 42, .92) 0%, rgba(15, 23, 42, .72) 45%, rgba(15, 23, 42, .35) 100%),
                url('https://images.unsplash.com/photo-1574974671999-24b7dfbb0d53?auto=format&fit=crop&w=1600&q=70');
            background-size: cover;
            background-position: center;
            color: var(--color-white);
        }

        .hero h1 {
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .hero .lead {
            color: #E2E8F0;
        }

        /* ---------- Estadísticas montadas sobre el hero ---------- */
        .franja-estadisticas {
            margin-top: -4.5rem;
            position: relative;
            z-index: 2;
        }

        .numero-estadistica {
            font-size: 2.75rem;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -.03em;
        }

        /* ---------- Imágenes ---------- */
        .imagen-seccion {
            width: 100%;
            height: 100%;
            min-height: 340px;
            object-fit: cover;
            border-radius: 1rem;
            box-shadow: var(--sombra-elevada);
        }

        /* ---------- Pasos ---------- */
        .circulo-paso {
            width: 56px;
            height: 56px;
            background-color: var(--color-primary);
            color: var(--color-white);
            font-weight: 800;
            font-size: 1.25rem;
            box-shadow: 0 8px 20px rgba(22, 163, 74, .3);
        }

        .icono-paso {
            width: 64px;
            height: 64px;
            border-radius: 1rem;
            background-color: var(--color-primary-soft);
            color: var(--color-primary);
            font-size: 1.75rem;
        }

        /* ---------- Buscador de zona ---------- */
        .tarjeta-buscador {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: 1rem;
            box-shadow: var(--sombra-elevada);
        }

        .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        /* ---------- Reseñas ---------- */
        .avatar-resena {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--color-primary-soft);
        }

        .comilla-resena {
            font-size: 2.5rem;
            line-height: 1;
            color: var(--color-primary-soft);
        }

        /* ---------- Footer ---------- */
        .pie-pagina {
            background-color: var(--color-dark);
            color: var(--color-white);
        }

        .pie-pagina .texto-pie {
            color: #CBD5E1;
        }

        .pie-pagina a {
            color: #CBD5E1;
            text-decoration: none;
            transition: color .2s ease;
        }

        .pie-pagina a:hover {
            color: var(--color-primary);
        }

        .borde-pie {
            border-top: 1px solid rgba(255, 255, 255, .15);
        }

        /* Respeta a quien pidió menos animación en su sistema */
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .tarjeta,
            .btn-verde,
            .navbar-rsu .nav-link::after {
                transition: none;
            }
        }
    </style>
</head>
<body>

    {{-- ============ NAVBAR ============ --}}
    <nav class="navbar navbar-expand-lg navbar-rsu sticky-top py-3">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#inicio">
                <i class="bi bi-recycle texto-verde me-1"></i>
                RECOLECTA <span class="texto-suave fw-normal d-none d-sm-inline">— Municipalidad de JLO</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#como-funciona">¿Cómo funciona?</a></li>
                    <li class="nav-item"><a class="nav-link" href="#zonas">Zonas de cobertura</a></li>
                    <li class="nav-item"><a class="nav-link" href="#resenas">Calificar servicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
                </ul>
                <a href="{{ route('login') }}" class="btn btn-outline-oscuro ms-lg-3 px-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
                </a>
            </div>
        </div>
    </nav>

    {{-- ============ HERO ============ --}}
    <section id="inicio" class="hero pt-5 pb-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-lg-7">
                    <h1 class="display-4 mb-3">
                        Recolección de residuos más eficiente para
                        <span class="texto-verde">José Leonardo Ortiz</span>
                    </h1>

                    <p class="lead mb-4 pe-lg-5">
                        Consulta el horario de recolección de tu zona, sigue el recorrido de las
                        unidades y ayúdanos a mejorar el servicio con tu calificación.
                    </p>

                    <div class="d-flex flex-column flex-sm-row gap-3">
                        <a href="#zonas" class="btn btn-verde btn-lg px-4">
                            <i class="bi bi-geo-alt me-1"></i> Consultar mi zona
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-outline-claro btn-lg px-4">
                            Acceso del personal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ESTADÍSTICAS ============ --}}
    <section class="fondo-claro pb-5">
        <div class="container franja-estadisticas">
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4">
                        <i class="bi bi-geo-alt fs-1 texto-verde"></i>
                        <div class="numero-estadistica mt-2">24</div>
                        <div class="texto-suave">Zonas cubiertas</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4">
                        <i class="bi bi-truck fs-1 texto-verde"></i>
                        <div class="numero-estadistica mt-2">18</div>
                        <div class="texto-suave">Vehículos operativos</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4">
                        <i class="bi bi-star-fill fs-1 texto-ambar"></i>
                        <div class="numero-estadistica mt-2">4.6</div>
                        <div class="texto-suave">Calificación promedio del servicio</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ¿CÓMO FUNCIONA? ============ --}}
    <section id="como-funciona" class="py-5 fondo-claro">
        <div class="container py-4">
            <div class="text-center mb-5">
                <span class="etiqueta-seccion mb-3">En tres pasos</span>
                <h2 class="titulo-seccion mt-3">¿Cómo funciona?</h2>
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 p-lg-5">
                        <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-4">1</div>
                        <div class="icono-paso d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <h5 class="fw-bold">Consulta tu zona</h5>
                        <p class="texto-suave mb-0">Encuentra el día y el horario de recolección de tu calle.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 p-lg-5">
                        <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-4">2</div>
                        <div class="icono-paso d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-truck"></i>
                        </div>
                        <h5 class="fw-bold">Espera el camión</h5>
                        <p class="texto-suave mb-0">Saca tus residuos en el turno programado para tu sector.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 p-lg-5">
                        <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-4">3</div>
                        <div class="icono-paso d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-star"></i>
                        </div>
                        <h5 class="fw-bold">Califica el servicio</h5>
                        <p class="texto-suave mb-0">Tu opinión nos ayuda a corregir rutas y turnos.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ SEPARACIÓN DE RESIDUOS ============ --}}
    <section class="py-5 fondo-blanco">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <img src="https://images.pexels.com/photos/7512766/pexels-photo-7512766.jpeg?auto=compress&cs=tinysrgb&w=900"
                         alt="Vecina separando residuos metálicos en un contenedor de reciclaje"
                         class="imagen-seccion" loading="lazy">
                </div>

                <div class="col-lg-6">
                    <span class="etiqueta-seccion mb-3">Separa en casa</span>
                    <h2 class="fw-bold mt-3 mb-3" style="letter-spacing: -.02em;">
                        Separar tus residuos acelera toda la ruta
                    </h2>
                    <p class="texto-suave mb-4">
                        Cuando los residuos llegan separados, la unidad demora menos en cada punto
                        y el recorrido completo de tu zona termina antes.
                    </p>

                    <ul class="list-unstyled mb-0">
                        <li class="d-flex mb-3">
                            <i class="bi bi-check-circle-fill texto-verde fs-5 me-3"></i>
                            <span><strong>Plástico, vidrio y metal</strong> en bolsas separadas y limpias.</span>
                        </li>
                        <li class="d-flex mb-3">
                            <i class="bi bi-check-circle-fill texto-verde fs-5 me-3"></i>
                            <span><strong>Residuos orgánicos</strong> bien cerrados, para evitar derrames.</span>
                        </li>
                        <li class="d-flex">
                            <i class="bi bi-check-circle-fill texto-verde fs-5 me-3"></i>
                            <span><strong>Saca la bolsa</strong> hasta 30 minutos antes del turno de tu zona.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ BUSCADOR DE ZONA ============ --}}
    <section id="zonas" class="py-5 fondo-claro">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-5 order-lg-2">
                    <img src="https://images.pexels.com/photos/11115604/pexels-photo-11115604.jpeg?auto=compress&cs=tinysrgb&w=900"
                         alt="Camión recolector vaciando un contenedor de residuos"
                         class="imagen-seccion" loading="lazy">
                </div>

                <div class="col-lg-7 order-lg-1">
                    <div class="tarjeta-buscador p-4 p-md-5">
                        <span class="etiqueta-seccion mb-3">Zonas de cobertura</span>
                        <h3 class="fw-bold mt-3 mb-2" style="letter-spacing: -.02em;">Consulta tu zona</h3>
                        <p class="texto-suave mb-4">
                            Escribe tu dirección o el nombre de tu urbanización para ver el día
                            y el turno en que pasa la unidad.
                        </p>

                        <form id="formZona" class="row g-2">
                            <div class="col-12 col-sm">
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-white">
                                        <i class="bi bi-search texto-suave"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0 ps-0"
                                           placeholder="Ej. Av. Chiclayo 100, Urb. Latina">
                                </div>
                            </div>
                            <div class="col-12 col-sm-auto d-grid">
                                <button type="submit" class="btn btn-verde btn-lg px-4">Buscar</button>
                            </div>
                        </form>

                        <p class="texto-suave small mb-0 mt-3">
                            <i class="bi bi-info-circle me-1"></i>
                            24 zonas cubiertas en el distrito, de lunes a sábado.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ RESEÑAS RECIENTES ============ --}}
    <section id="resenas" class="py-5 fondo-blanco">
        <div class="container py-4">
            <div class="text-center mb-5">
                <span class="etiqueta-seccion mb-3">Lo que dicen los vecinos</span>
                <h2 class="titulo-seccion mt-3">Reseñas recientes</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 d-flex flex-column">
                        <div class="comilla-resena mb-2"><i class="bi bi-quote"></i></div>
                        <p class="mb-4">El camión llegó puntual en el turno de la mañana.</p>

                        <div class="d-flex align-items-center mt-auto">
                            <img src="https://randomuser.me/api/portraits/women/44.jpg"
                                 alt="Foto de Ana Quispe" class="avatar-resena me-3" loading="lazy">
                            <div>
                                <div class="fw-bold">Ana Quispe</div>
                                <div class="small">
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 d-flex flex-column">
                        <div class="comilla-resena mb-2"><i class="bi bi-quote"></i></div>
                        <p class="mb-4">Faltó recojo en una calle de mi urbanización.</p>

                        <div class="d-flex align-items-center mt-auto">
                            <img src="https://randomuser.me/api/portraits/men/32.jpg"
                                 alt="Foto de Pedro Núñez" class="avatar-resena me-3" loading="lazy">
                            <div>
                                <div class="fw-bold">Pedro Núñez</div>
                                <div class="small">
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta tarjeta-elevable h-100 p-4 d-flex flex-column">
                        <div class="comilla-resena mb-2"><i class="bi bi-quote"></i></div>
                        <p class="mb-4">Buen servicio, el personal fue muy amable.</p>

                        <div class="d-flex align-items-center mt-auto">
                            <img src="https://randomuser.me/api/portraits/women/68.jpg"
                                 alt="Foto de Rosa Chávez" class="avatar-resena me-3" loading="lazy">
                            <div>
                                <div class="fw-bold">Rosa Chávez</div>
                                <div class="small">
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FOOTER ============ --}}
    <footer id="contacto" class="pie-pagina pt-5 pb-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="fw-bold">
                        <i class="bi bi-recycle texto-verde me-1"></i> RECOLECTA
                    </h5>
                    <p class="texto-pie mb-0">
                        Sistema de gestión de residuos sólidos urbanos de la Municipalidad Distrital
                        de José Leonardo Ortiz.
                    </p>
                </div>

                <div class="col-md-4">
                    <h6 class="fw-bold mb-3">Enlaces</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#inicio">Inicio</a></li>
                        <li class="mb-2"><a href="#como-funciona">Cómo funciona</a></li>
                        <li class="mb-2"><a href="#zonas">Zonas de cobertura</a></li>
                        <li class="mb-2"><a href="#contacto">Contacto</a></li>
                    </ul>
                </div>

                <div class="col-md-4">
                    <h6 class="fw-bold mb-3">Contacto</h6>
                    <ul class="list-unstyled texto-pie">
                        <li class="mb-2"><i class="bi bi-telephone me-2"></i>(074) 123-456</li>
                        <li class="mb-2"><i class="bi bi-geo-alt me-2"></i>Av. Chiclayo 100, José Leonardo Ortiz</li>
                        <li class="mb-2"><i class="bi bi-envelope me-2"></i>contacto@munijlo.gob.pe</li>
                    </ul>
                </div>
            </div>

            <div class="borde-pie mt-4 pt-4">
                <p class="text-center texto-pie small mb-0">
                    &copy; 2026 Municipalidad Distrital de José Leonardo Ortiz — RECOLECTA
                </p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("formZona").addEventListener("submit", function (e) {
            e.preventDefault();
            alert("Búsqueda de zona: funcionalidad en construcción.");
        });
    </script>
</body>
</html>

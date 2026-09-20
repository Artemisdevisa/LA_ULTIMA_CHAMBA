<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RECOLECTA — Municipalidad de JLO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --color-primary: #16A34A;   /* Verde Esmeralda */
            --color-dark: #0F172A;      /* Azul Marino Oscuro */
            --color-warning: #F59E0B;   /* Ámbar de Tráfico */
            --color-light-bg: #F8FAFC;  /* Gris Claro Base */
            --color-white: #FFFFFF;     /* Blanco Puro */
            --color-danger: #DC2626;    /* Rojo Carmesí */

            --color-primary-hover: #15803D; /* Verde oscurecido para hover */
            --color-border: #E2E8F0;        /* Borde sutil */
            --color-muted: #64748B;         /* Texto secundario */
        }

        body {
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

        /* ---------- Navbar ---------- */
        .navbar-rsu {
            background-color: var(--color-white);
            border-bottom: 1px solid var(--color-border);
        }

        .navbar-rsu .navbar-brand {
            color: var(--color-dark);
        }

        .navbar-rsu .nav-link {
            color: var(--color-muted);
        }

        .navbar-rsu .nav-link:hover,
        .navbar-rsu .nav-link:focus {
            color: var(--color-primary);
        }

        /* ---------- Botones ---------- */
        .btn-verde {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
        }

        .btn-verde:hover,
        .btn-verde:focus {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
            color: var(--color-white);
        }

        .btn-outline-oscuro {
            background-color: transparent;
            border: 1px solid var(--color-dark);
            color: var(--color-dark);
        }

        .btn-outline-oscuro:hover,
        .btn-outline-oscuro:focus {
            background-color: var(--color-dark);
            color: var(--color-white);
        }

        /* ---------- Tarjetas ---------- */
        .tarjeta {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .75rem;
        }

        .tarjeta-buscador {
            background-color: var(--color-white);
            border: 2px dashed var(--color-primary);
            border-radius: .75rem;
        }

        /* ---------- Hero ---------- */
        .imagen-placeholder {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .75rem;
            max-width: 400px;
            height: 300px;
        }

        /* ---------- Pasos ---------- */
        .circulo-paso {
            width: 48px;
            height: 48px;
            background-color: var(--color-primary);
            color: var(--color-white);
            font-weight: 700;
        }

        /* ---------- Reseñas ---------- */
        .avatar-resena {
            width: 48px;
            height: 48px;
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            color: var(--color-muted);
        }

        /* ---------- Formulario ---------- */
        .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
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
        }

        .pie-pagina a:hover {
            color: var(--color-primary);
        }

        .borde-pie {
            border-top: 1px solid rgba(255, 255, 255, .15);
        }
    </style>
</head>
<body>

    {{-- ============ NAVBAR ============ --}}
    <nav class="navbar navbar-expand-lg navbar-rsu sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#inicio">
                <i class="bi bi-recycle texto-verde me-1"></i>
                RECOLECTA <span class="texto-suave fw-normal">— Municipalidad de JLO</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal">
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
                <a href="{{ route('login') }}" class="btn btn-outline-oscuro ms-lg-3">Iniciar Sesión</a>
            </div>
        </div>
    </nav>

    {{-- ============ HERO ============ --}}
    <section id="inicio" class="py-5 fondo-claro">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h1 class="display-5 fw-bold mb-3">
                        Recolección de residuos más eficiente para José Leonardo Ortiz
                    </h1>
                    <p class="lead texto-suave mb-4">
                        Consulta los horarios de recolección de tu zona y ayúdanos a mejorar el servicio.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="#zonas" class="btn btn-verde btn-lg">Consultar mi zona</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-oscuro btn-lg">Iniciar Sesión</a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="imagen-placeholder d-flex flex-column align-items-center justify-content-center mx-auto">
                        <i class="bi bi-truck texto-verde" style="font-size: 5rem;"></i>
                        <span class="texto-suave mt-2">Imagen referencial</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ESTADÍSTICAS ============ --}}
    <section class="py-5 fondo-blanco">
        <div class="container">
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <i class="bi bi-geo-alt fs-1 texto-verde"></i>
                        <div class="display-6 fw-bold">24</div>
                        <div class="texto-suave">Zonas cubiertas</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <i class="bi bi-truck fs-1 texto-verde"></i>
                        <div class="display-6 fw-bold">18</div>
                        <div class="texto-suave">Vehículos operativos</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <i class="bi bi-star-fill fs-1 texto-ambar"></i>
                        <div class="display-6 fw-bold">4.6</div>
                        <div class="texto-suave">Calificación promedio del servicio</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ¿CÓMO FUNCIONA? ============ --}}
    <section id="como-funciona" class="py-5 fondo-claro">
        <div class="container">
            <h2 class="text-center fw-bold mb-5">¿Cómo funciona?</h2>

            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-3">1</div>
                    <div><i class="bi bi-geo-alt fs-2 texto-verde"></i></div>
                    <h5 class="fw-bold mt-2">Consulta tu zona</h5>
                    <p class="texto-suave">Encuentra el horario de recolección de tu calle.</p>
                </div>

                <div class="col-md-4">
                    <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-3">2</div>
                    <div><i class="bi bi-truck fs-2 texto-verde"></i></div>
                    <h5 class="fw-bold mt-2">Espera el camión</h5>
                    <p class="texto-suave">Sigue el recorrido en el día y turno programado.</p>
                </div>

                <div class="col-md-4">
                    <div class="circulo-paso rounded-circle d-inline-flex align-items-center justify-content-center mb-3">3</div>
                    <div><i class="bi bi-star fs-2 texto-verde"></i></div>
                    <h5 class="fw-bold mt-2">Califica el servicio</h5>
                    <p class="texto-suave">Ayúdanos a mejorar con tu opinión.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ BUSCADOR DE ZONA ============ --}}
    <section id="zonas" class="py-5 fondo-blanco">
        <div class="container">
            <div class="tarjeta-buscador mx-auto" style="max-width: 700px;">
                <div class="p-4 p-md-5 text-center">
                    <h3 class="fw-bold mb-4">Consulta tu zona</h3>

                    <form id="formZona" class="row g-2 justify-content-center">
                        <div class="col-12 col-sm-8">
                            <input type="text" class="form-control form-control-lg" placeholder="Ingresa tu dirección o distrito">
                        </div>
                        <div class="col-12 col-sm-auto d-grid">
                            <button type="submit" class="btn btn-verde btn-lg">Buscar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ RESEÑAS RECIENTES ============ --}}
    <section id="resenas" class="py-5 fondo-claro">
        <div class="container">
            <h2 class="text-center fw-bold mb-5">Reseñas recientes</h2>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-resena rounded-circle d-flex align-items-center justify-content-center me-3">
                                <i class="bi bi-person fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Ana Quispe</div>
                                <div>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                </div>
                            </div>
                        </div>
                        <p class="texto-suave mb-0">"El camión llegó puntual en el turno de la mañana."</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-resena rounded-circle d-flex align-items-center justify-content-center me-3">
                                <i class="bi bi-person fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Pedro Núñez</div>
                                <div>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                    <i class="bi bi-star texto-suave"></i>
                                </div>
                            </div>
                        </div>
                        <p class="texto-suave mb-0">"Faltó recojo en una calle de mi urbanización."</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="tarjeta shadow-sm h-100 p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-resena rounded-circle d-flex align-items-center justify-content-center me-3">
                                <i class="bi bi-person fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Rosa Chávez</div>
                                <div>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                    <i class="bi bi-star-fill texto-ambar"></i>
                                </div>
                            </div>
                        </div>
                        <p class="texto-suave mb-0">"Buen servicio, el personal fue muy amable."</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FOOTER ============ --}}
    <footer id="contacto" class="pie-pagina py-5">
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

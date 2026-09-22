<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar Sesión — RECOLECTA | Municipalidad de JLO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: var(--color-dark);
        }

        .texto-suave {
            color: var(--color-muted);
        }

        .fondo-blanco {
            background-color: var(--color-white);
        }

        .linea-divisoria {
            border-color: var(--color-border);
            opacity: 1;
        }

        /* ---------- Panel izquierdo: foto con degradado ---------- */
        .panel-marca {
            position: relative;
            background-image:
                linear-gradient(165deg, rgba(15, 23, 42, .94) 0%, rgba(20, 83, 45, .88) 55%, rgba(22, 163, 74, .78) 100%),
                url('https://images.unsplash.com/photo-1574974671999-24b7dfbb0d53?auto=format&fit=crop&w=1400&q=70');
            background-size: cover;
            background-position: center;
            color: var(--color-white);
        }

        .emblema {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, .12);
            border: 2px solid rgba(255, 255, 255, .45);
            backdrop-filter: blur(6px);
            font-size: 2.75rem;
            color: var(--color-white);
        }

        .titulo-marca {
            color: var(--color-white);
            text-decoration: none;
            font-weight: 800;
            letter-spacing: -.02em;
            transition: opacity .2s ease;
        }

        .titulo-marca:hover {
            color: var(--color-white);
            opacity: .85;
        }

        .texto-panel {
            color: #CBD5E1;
        }

        .linea-panel {
            border-color: rgba(255, 255, 255, .22);
            opacity: 1;
        }

        .icono-modulo {
            width: 52px;
            height: 52px;
            border-radius: .85rem;
            background-color: rgba(255, 255, 255, .12);
            border: 1px solid rgba(255, 255, 255, .22);
            color: var(--color-white);
            font-size: 1.5rem;
        }

        /* ---------- Banda de marca solo para móvil ---------- */
        .banda-movil {
            background-image:
                linear-gradient(120deg, rgba(15, 23, 42, .93) 0%, rgba(22, 163, 74, .85) 100%),
                url('https://images.unsplash.com/photo-1574974671999-24b7dfbb0d53?auto=format&fit=crop&w=800&q=60');
            background-size: cover;
            background-position: center;
            color: var(--color-white);
        }

        /* ---------- Formulario ---------- */
        .label-campo {
            font-size: .75rem;
            letter-spacing: .05em;
            font-weight: 700;
            color: var(--color-muted);
        }

        .form-control,
        .btn {
            border-radius: .5rem;
        }

        /* Campo de una sola pieza: el ícono va encima del input, no en un
           recuadro aparte. Así no hay costura visible al llenarlo. */
        .campo {
            position: relative;
        }

        .campo .icono-campo {
            position: absolute;
            left: .95rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-muted);
            pointer-events: none;
            transition: color .2s ease;
        }

        .campo:focus-within .icono-campo {
            color: var(--color-primary);
        }

        .campo .form-control {
            border-color: var(--color-border);
            padding: .7rem 1rem .7rem 2.75rem;
            background-color: var(--color-white);
        }

        .campo .form-control::placeholder {
            color: #94A3B8;
        }

        /* Focus en verde, reemplazando el anillo azul por defecto de Bootstrap */
        .campo .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        /* El autocompletado de Chrome pinta el fondo de azul y rompe el diseño:
           lo tapamos con una sombra interna blanca y fijamos el color del texto. */
        .campo .form-control:-webkit-autofill,
        .campo .form-control:-webkit-autofill:hover,
        .campo .form-control:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px var(--color-white) inset;
            -webkit-text-fill-color: var(--color-dark);
            caret-color: var(--color-dark);
            transition: background-color 9999s ease-in-out 0s;
        }

        .form-check-input:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .form-check-input:checked {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        /* Botón del ojo, flotando dentro del campo de contraseña */
        .btn-ojo {
            position: absolute;
            right: .4rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background-color: transparent;
            color: var(--color-muted);
            padding: .35rem .5rem;
            line-height: 1;
        }

        .btn-ojo:hover,
        .btn-ojo:focus {
            color: var(--color-primary);
            background-color: transparent;
        }

        .campo-password .form-control {
            padding-right: 3rem;
        }

        .campo-password .form-control.is-invalid {
            background-image: none;
        }

        .btn-ingresar {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
            box-shadow: 0 6px 16px rgba(22, 163, 74, .28);
            transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease;
        }

        .btn-ingresar:hover,
        .btn-ingresar:focus {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
            color: var(--color-white);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(22, 163, 74, .34);
        }

        .enlace-verde {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 600;
        }

        .enlace-verde:hover {
            color: var(--color-primary-hover);
            text-decoration: underline;
        }

        .enlace-volver {
            color: var(--color-muted);
            text-decoration: none;
            font-weight: 500;
        }

        .enlace-volver:hover {
            color: var(--color-primary);
        }

        /* ---------- Pie ---------- */
        .nota-pie {
            font-size: .78rem;
            color: #94A3B8;
        }

        .nota-pie a {
            color: #94A3B8;
            text-decoration: none;
        }

        .nota-pie a:hover {
            color: var(--color-primary);
        }

        @media (prefers-reduced-motion: reduce) {
            .btn-ingresar {
                transition: none;
            }
        }
    </style>
</head>
<body>

    <div class="d-flex flex-column min-vh-100">

        <div class="row g-0 flex-grow-1">

            {{-- ============ COLUMNA IZQUIERDA (escritorio) ============ --}}
            <div class="col-lg-7 panel-marca d-none d-lg-flex align-items-center justify-content-center p-5">
                <div style="max-width: 520px;">

                    <div class="emblema d-flex align-items-center justify-content-center mb-4">
                        <i class="bi bi-recycle"></i>
                    </div>

                    <h1 class="display-4 mb-2">
                        <a class="titulo-marca" href="{{ route('inicio') }}">RECOLECTA</a>
                    </h1>

                    <p class="texto-panel mb-4">
                        Municipalidad Distrital de José Leonardo Ortiz<br>
                        Gestión de Residuos Sólidos Urbanos
                    </p>

                    <p class="fs-4 fw-semibold mb-4" style="letter-spacing: -.02em;">
                        Recolección inteligente para nuestro distrito
                    </p>

                    <hr class="my-4 linea-panel">

                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-center">
                            <div class="icono-modulo d-flex align-items-center justify-content-center me-3 flex-shrink-0">
                                <i class="bi bi-truck"></i>
                            </div>
                            <div>
                                <div class="fw-semibold">Flota en tiempo real</div>
                                <div class="texto-panel small">Estado y ubicación de cada unidad operativa.</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center">
                            <div class="icono-modulo d-flex align-items-center justify-content-center me-3 flex-shrink-0">
                                <i class="bi bi-geo-alt"></i>
                            </div>
                            <div>
                                <div class="fw-semibold">Cobertura por zonas</div>
                                <div class="texto-panel small">24 zonas programadas de lunes a sábado.</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center">
                            <div class="icono-modulo d-flex align-items-center justify-content-center me-3 flex-shrink-0">
                                <i class="bi bi-star"></i>
                            </div>
                            <div>
                                <div class="fw-semibold">Calidad del servicio</div>
                                <div class="texto-panel small">Reseñas de los vecinos para corregir rutas.</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ============ COLUMNA DERECHA ============ --}}
            <div class="col-lg-5 fondo-blanco d-flex flex-column">

                {{-- Banda de marca, reemplaza al panel izquierdo en pantallas chicas --}}
                <div class="banda-movil d-lg-none text-center px-4 py-5">
                    <div class="emblema d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="bi bi-recycle"></i>
                    </div>
                    <h1 class="h3 mb-1">
                        <a class="titulo-marca" href="{{ route('inicio') }}">RECOLECTA</a>
                    </h1>
                    <p class="texto-panel small mb-0">Municipalidad Distrital de José Leonardo Ortiz</p>
                </div>

                <div class="flex-grow-1 d-flex align-items-center justify-content-center p-4 p-md-5">
                    <div class="w-100" style="max-width: 400px;">

                        <a href="{{ route('inicio') }}" class="enlace-volver small d-inline-block mb-4">
                            <i class="bi bi-arrow-left me-1"></i> Volver al inicio
                        </a>

                        <h2 class="fw-bold mb-1" style="letter-spacing: -.02em;">Iniciar Sesión</h2>
                        <p class="texto-suave mb-4">Ingresa con tu cuenta institucional</p>

                        <form id="formLogin" method="POST" action="{{ route('login.store') }}">
                            @csrf

                            @error('email')
                                <div class="alert alert-danger py-2">{{ $message }}</div>
                            @enderror

                            <div class="mb-3">
                                <label for="email" class="form-label label-campo">EMAIL</label>
                                <div class="campo">
                                    <i class="bi bi-envelope icono-campo"></i>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                                           id="email" name="email" value="{{ old('email') }}"
                                           placeholder="nombre@muni.gob" autocomplete="username">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label label-campo">CONTRASEÑA</label>
                                <div class="campo campo-password">
                                    <i class="bi bi-lock icono-campo"></i>
                                    <input type="password" class="form-control @error('email') is-invalid @enderror"
                                           id="password" name="password"
                                           placeholder="Tu contraseña" autocomplete="current-password">
                                    <button class="btn btn-ojo" type="button" id="btnVerPassword"
                                            aria-label="Mostrar u ocultar la contraseña">
                                        <i class="bi bi-eye" id="iconoOjo"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="recordarme" name="remember">
                                    <label class="form-check-label small texto-suave" for="recordarme">Recordarme</label>
                                </div>
                                <a href="#" class="small enlace-verde">¿Olvidaste tu contraseña?</a>
                            </div>

                            <button type="submit" class="btn btn-ingresar w-100 py-2 fw-semibold">
                                Ingresar <i class="bi bi-arrow-right ms-1"></i>
                            </button>

                        </form>

                        <div class="d-flex align-items-center my-4">
                            <hr class="flex-grow-1 my-0 linea-divisoria">
                            <span class="px-3 small texto-suave">o</span>
                            <hr class="flex-grow-1 my-0 linea-divisoria">
                        </div>

                        <p class="text-center small texto-suave mb-0">
                            ¿Eres vecino de JLO y quieres calificar el servicio?
                            <a href="{{ route('inicio') }}#resenas" class="enlace-verde">Ingresa aquí</a>
                        </p>

                    </div>
                </div>

                {{-- Pie discreto, dentro de la columna del formulario --}}
                <footer class="px-4 pb-4 text-center">
                    <p class="nota-pie mb-1">
                        <a href="#">Términos y condiciones</a>
                        <span class="mx-2">&middot;</span>
                        <a href="#">Soporte</a>
                    </p>
                    <p class="nota-pie mb-0">
                        &copy; 2026 Municipalidad Distrital de José Leonardo Ortiz
                    </p>
                </footer>
            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("btnVerPassword").addEventListener("click", function () {
            const campo = document.getElementById("password");
            const icono = document.getElementById("iconoOjo");
            const oculto = campo.type === "password";

            campo.type = oculto ? "text" : "password";
            icono.classList.toggle("bi-eye", !oculto);
            icono.classList.toggle("bi-eye-slash", oculto);
        });

    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar Sesión — RECOLECTA | Municipalidad de JLO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600&display=swap" rel="stylesheet">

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

        .linea-divisoria {
            border-color: var(--color-border);
            opacity: 1;
        }

        /* ---------- Columna izquierda ---------- */
        .escudo-placeholder {
            width: 150px;
            height: 150px;
            border: 2px solid var(--color-border);
            background-color: var(--color-white);
        }

        .fuente-manuscrita {
            font-family: 'Caveat', cursive;
            color: var(--color-primary);
        }

        .icono-modulo {
            color: var(--color-primary);
        }

        .titulo-marca {
            color: var(--color-dark);
            text-decoration: none;
        }

        .titulo-marca:hover {
            color: var(--color-primary);
        }

        /* ---------- Formulario ---------- */
        .label-campo {
            font-size: .75rem;
            letter-spacing: .05em;
            font-weight: 600;
            color: var(--color-muted);
        }

        .form-control,
        .input-group-text,
        .btn {
            border-radius: 6px;
        }

        .form-control,
        .input-group-text {
            border-color: var(--color-border);
        }

        /* Focus en verde, reemplazando el anillo azul por defecto de Bootstrap */
        .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: none;
        }

        .input-group:focus-within {
            border-radius: 6px;
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control,
        .input-group:focus-within .btn-ojo {
            border-color: var(--color-primary);
        }

        .form-check-input:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .form-check-input:checked {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .btn-ojo {
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            color: var(--color-muted);
        }

        .btn-ojo:hover {
            background-color: var(--color-light-bg);
            color: var(--color-dark);
        }

        .btn-ingresar {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
        }

        .btn-ingresar:hover,
        .btn-ingresar:focus {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
            color: var(--color-white);
        }

        .enlace-verde {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 500;
        }

        .enlace-verde:hover {
            color: var(--color-primary-hover);
            text-decoration: underline;
        }

        /* ---------- Footer ---------- */
        .pie-pagina {
            background-color: var(--color-light-bg);
            border-top: 1px solid var(--color-border);
        }
    </style>
</head>
<body>

    <div class="d-flex flex-column min-vh-100">

        <div class="row g-0 flex-grow-1">

            {{-- ============ COLUMNA IZQUIERDA ============ --}}
            <div class="col-lg-7 fondo-claro d-none d-lg-flex align-items-center justify-content-center p-5">
                <div class="text-center" style="max-width: 560px;">

                    <div class="escudo-placeholder rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4">
                        <span class="texto-suave small fw-semibold">ESCUDO JLO</span>
                    </div>

                    <h1 class="display-4 fw-bold mb-2">
                        <a class="titulo-marca" href="{{ route('inicio') }}">RECOLECTA</a>
                    </h1>

                    <p class="texto-suave small mb-4">
                        Municipalidad Distrital de José Leonardo Ortiz — Gestión de Residuos Sólidos Urbanos
                    </p>

                    <p class="fuente-manuscrita fs-2 mb-2">
                        Recolección inteligente para nuestro distrito
                    </p>

                    <p class="texto-suave mb-4">
                        Gestión, programación y monitoreo de la recolección de residuos en JLO
                    </p>

                    <hr class="my-4 linea-divisoria">

                    <div class="row text-center">
                        <div class="col-4">
                            <i class="bi bi-truck fs-2 icono-modulo"></i>
                            <p class="small texto-suave mt-2 mb-0">Flota en tiempo real</p>
                        </div>
                        <div class="col-4">
                            <i class="bi bi-geo-alt fs-2 icono-modulo"></i>
                            <p class="small texto-suave mt-2 mb-0">Cobertura por zonas</p>
                        </div>
                        <div class="col-4">
                            <i class="bi bi-star fs-2 icono-modulo"></i>
                            <p class="small texto-suave mt-2 mb-0">Calidad del servicio</p>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ============ COLUMNA DERECHA ============ --}}
            <div class="col-lg-5 fondo-blanco d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="w-100" style="max-width: 400px;">

                    <p class="small texto-suave mb-4">
                        <span class="fw-bold" style="color: var(--color-dark);">RECOLECTA</span><br>
                        Municipalidad de JLO
                    </p>

                    <h2 class="fw-bold mb-1">Iniciar Sesión</h2>
                    <p class="texto-suave mb-4">Ingresa con tu cuenta institucional</p>

                    <form id="formLogin">

                        <div class="mb-3">
                            <label for="email" class="form-label label-campo">EMAIL</label>
                            <div class="input-group">
                                <span class="input-group-text fondo-blanco">
                                    <i class="bi bi-envelope texto-suave"></i>
                                </span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email"
                                       placeholder="nombre@muni.gob" autocomplete="username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label label-campo">CONTRASEÑA</label>
                            <div class="input-group">
                                <span class="input-group-text fondo-blanco">
                                    <i class="bi bi-lock texto-suave"></i>
                                </span>
                                <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password"
                                       placeholder="••••••••" autocomplete="current-password">
                                <button class="btn btn-ojo border-start-0" type="button" id="btnVerPassword">
                                    <i class="bi bi-eye" id="iconoOjo"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="recordarme">
                                <label class="form-check-label small texto-suave" for="recordarme">Recordarme</label>
                            </div>
                            <a href="#" class="small enlace-verde">¿Olvidaste tu contraseña?</a>
                        </div>

                        <button type="submit" class="btn btn-ingresar w-100 py-2 fw-semibold">Ingresar</button>

                    </form>

                    <div class="d-flex align-items-center my-4">
                        <hr class="flex-grow-1 my-0 linea-divisoria">
                        <span class="px-3 small texto-suave">o</span>
                        <hr class="flex-grow-1 my-0 linea-divisoria">
                    </div>

                    <p class="text-center small texto-suave mb-0">
                        ¿Eres vecino de JLO y quieres calificar el servicio?
                        <a href="#" class="enlace-verde">Ingresa aquí</a>
                    </p>

                </div>
            </div>

        </div>

        {{-- ============ FOOTER ============ --}}
        <footer class="pie-pagina py-3">
            <p class="text-center small texto-suave mb-0">
                &copy; 2026 Municipalidad Distrital de José Leonardo Ortiz — RECOLECTA
                &middot; <a href="#" class="text-decoration-none texto-suave">Términos y condiciones</a>
                &middot; <a href="#" class="text-decoration-none texto-suave">Soporte</a>
            </p>
        </footer>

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

        document.getElementById("formLogin").addEventListener("submit", function (e) {
            e.preventDefault();
            window.location.href = "{{ route('panel.dashboard') }}";
        });
    </script>
</body>
</html>

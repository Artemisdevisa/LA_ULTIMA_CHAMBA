<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marca tu asistencia — RECOLECTA | Municipalidad de JLO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --color-primary: #16A34A;
            --color-primary-hover: #15803D;
            --color-primary-soft: #DCFCE7;
            --color-dark: #0F172A;
            --color-warning: #F59E0B;
            --color-border: #E2E8F0;
            --color-muted: #64748B;
            --color-white: #FFFFFF;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: var(--color-dark);
            min-height: 100vh;
            background-image:
                linear-gradient(165deg, rgba(15, 23, 42, .94) 0%, rgba(20, 83, 45, .88) 55%, rgba(22, 163, 74, .78) 100%),
                url('https://images.unsplash.com/photo-1574974671999-24b7dfbb0d53?auto=format&fit=crop&w=1400&q=70');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .titulo-marca {
            color: var(--color-white);
            text-decoration: none;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .titulo-marca:hover {
            color: var(--color-white);
            opacity: .85;
        }

        .texto-claro {
            color: #CBD5E1;
        }

        .texto-suave {
            color: var(--color-muted);
        }

        /* ---------- Reloj ---------- */
        .reloj {
            font-size: 3.5rem;
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1;
            color: var(--color-white);
            font-variant-numeric: tabular-nums;
        }

        /* ---------- Tarjeta ---------- */
        .tarjeta-marcar {
            border: 0;
            border-radius: 1.25rem;
            box-shadow: 0 24px 48px rgba(15, 23, 42, .35);
        }

        .label-campo {
            font-size: .75rem;
            letter-spacing: .05em;
            font-weight: 700;
            color: var(--color-muted);
        }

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
        }

        .campo:focus-within .icono-campo {
            color: var(--color-primary);
        }

        .campo .form-control {
            border-color: var(--color-border);
            border-radius: .6rem;
            padding: .8rem 1rem .8rem 2.75rem;
            font-size: 1.05rem;
        }

        .campo .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 .2rem rgba(22, 163, 74, .15);
        }

        .campo-password .form-control {
            padding-right: 3rem;
        }

        .btn-ojo {
            position: absolute;
            right: .4rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background-color: transparent;
            color: var(--color-muted);
            padding: .35rem .5rem;
        }

        .btn-ojo:hover,
        .btn-ojo:focus {
            color: var(--color-primary);
        }

        .btn-marcar {
            background-color: var(--color-primary);
            border: 1px solid var(--color-primary);
            color: var(--color-white);
            border-radius: .6rem;
            box-shadow: 0 6px 16px rgba(22, 163, 74, .28);
        }

        .btn-marcar:hover,
        .btn-marcar:focus {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
            color: var(--color-white);
        }

        /* ---------- Resultado de la marca ---------- */
        .resultado {
            border-radius: 1rem;
            background-color: var(--color-primary-soft);
            border: 1px solid #BBF7D0;
        }

        .resultado-tarde {
            background-color: #FEF3C7;
            border-color: #FDE68A;
        }

        .icono-resultado {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background-color: var(--color-primary);
            color: var(--color-white);
            font-size: 1.6rem;
        }

        .resultado-tarde .icono-resultado {
            background-color: var(--color-warning);
        }

        .enlace-volver {
            color: #CBD5E1;
            text-decoration: none;
        }

        .enlace-volver:hover {
            color: var(--color-white);
        }
    </style>
</head>
<body>

    <main class="container d-flex flex-column align-items-center justify-content-center min-vh-100 py-5">
        <div class="w-100" style="max-width: 440px;">

            {{-- ============ ENCABEZADO CON RELOJ ============ --}}
            <div class="text-center mb-4">
                <a class="titulo-marca h4 d-inline-block mb-3" href="{{ route('inicio') }}">
                    <i class="bi bi-recycle me-1"></i> RECOLECTA
                </a>
                <div class="reloj" id="reloj">--:--:--</div>
                <div class="texto-claro mt-2 text-capitalize" id="fecha">&nbsp;</div>
            </div>

            {{-- ============ TARJETA ============ --}}
            <div class="card tarjeta-marcar">
                <div class="card-body p-4 p-md-5">

                    <h1 class="h3 fw-bold mb-1" style="letter-spacing: -.02em;">Marca tu asistencia</h1>
                    <p class="texto-suave mb-4">Ingresa tu DNI y tu contraseña. La hora la toma el sistema.</p>

                    @if (session('marcado'))
                        @php($marcado = session('marcado'))
                        <div class="resultado p-3 mb-4 d-flex align-items-center gap-3 {{ $marcado['estado'] === 'tardanza' ? 'resultado-tarde' : '' }}">
                            <div class="icono-resultado d-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="bi {{ $marcado['tipo'] === 'entrada' ? 'bi-box-arrow-in-right' : 'bi-box-arrow-right' }}"></i>
                            </div>
                            <div>
                                <div class="fw-bold">{{ ucfirst($marcado['tipo']) }} registrada a las {{ $marcado['hora'] }}</div>
                                <div class="small">{{ $marcado['nombre'] }}</div>
                                <div class="small texto-suave">
                                    {{ $marcado['fecha'] }} · Turno {{ $marcado['turno'] }}
                                    @if ($marcado['estado'] === 'tardanza')
                                        · <strong class="text-warning-emphasis">Tardanza</strong>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">
                            <i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('marcar-asistencia.store') }}" id="formMarcar">
                        @csrf

                        <div class="mb-3">
                            <label for="dni" class="form-label label-campo">DNI</label>
                            <div class="campo">
                                <i class="bi bi-person-vcard icono-campo"></i>
                                <input type="text" class="form-control" id="dni" name="dni" value="{{ old('dni') }}"
                                       inputmode="numeric" maxlength="8" pattern="\d{8}" placeholder="8 dígitos"
                                       autocomplete="off" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label label-campo">CONTRASEÑA</label>
                            <div class="campo campo-password">
                                <i class="bi bi-lock icono-campo"></i>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Tu contraseña" autocomplete="off" required>
                                <button class="btn btn-ojo" type="button" id="btnVerPassword" aria-label="Mostrar u ocultar la contraseña">
                                    <i class="bi bi-eye" id="iconoOjo"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-marcar btn-lg w-100 fw-semibold" id="btnMarcar">
                            <i class="bi bi-fingerprint me-1"></i> Marcar asistencia
                        </button>
                    </form>

                </div>
            </div>

            <div class="text-center mt-4">
                <a href="{{ route('inicio') }}" class="enlace-volver small">
                    <i class="bi bi-arrow-left me-1"></i> Volver al inicio
                </a>
            </div>

        </div>
    </main>

    <script>
        /** Reloj con la hora de Lima, la misma que usa el servidor al marcar. */
        const reloj = document.getElementById('reloj');
        const fecha = document.getElementById('fecha');

        function actualizarReloj() {
            const ahora = new Date();
            reloj.textContent = ahora.toLocaleTimeString('es-PE', { timeZone: 'America/Lima', hour12: false });
            fecha.textContent = ahora.toLocaleDateString('es-PE', { timeZone: 'America/Lima', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }

        actualizarReloj();
        setInterval(actualizarReloj, 1000);

        document.getElementById('btnVerPassword').addEventListener('click', () => {
            const campo = document.getElementById('password');
            const icono = document.getElementById('iconoOjo');
            const oculto = campo.type === 'password';

            campo.type = oculto ? 'text' : 'password';
            icono.classList.toggle('bi-eye', !oculto);
            icono.classList.toggle('bi-eye-slash', oculto);
        });

        /** Evita marcar dos veces por un doble clic. */
        document.getElementById('formMarcar').addEventListener('submit', () => {
            document.getElementById('btnMarcar').disabled = true;
        });
    </script>
</body>
</html>

@extends('layouts.panel')

@php
    $codigo = '#REC-'.str_pad($recorrido->id, 4, '0', STR_PAD_LEFT);
    $programacion = $recorrido->programacion;
    $ayudantesTitulares = $programacion?->ayudantes->pluck('id') ?? collect();
    $enCurso = $recorrido->estado === 'en_curso';
@endphp

@section('title', "Recorrido {$codigo} - RECOLECTA")
@section('greeting', 'Gestión de Recorridos')
@section('role', 'Detalle del recorrido y su trayecto GPS')

@push('estilos')
    @include('panel.personal._estilos')
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        #mapa-recorrido {
            height: 520px;
            border-radius: 0.75rem;
            z-index: 0;
        }

        @media (max-width: 767.98px) {
            #mapa-recorrido { height: 360px; }
        }

        .dato-recorrido + .dato-recorrido {
            border-top: 1px solid #E2E8F0;
        }

        .leyenda-mapa .punto {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: -1px;
        }

        .marcador-recorrido {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow: 0 0 0 1px rgba(15, 23, 42, .35), 0 2px 6px rgba(15, 23, 42, .35);
        }

        .observacion-recorrido {
            white-space: pre-line;
            background: #F8FAFC;
            border-left: 4px solid #16A34A;
            border-radius: 0.5rem;
        }
    </style>
@endpush

@section('content')

    @include('panel.personal._alertas')
    @include('panel.recorridos._pestanas')

    {{-- ============ CABECERA ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('panel.recorridos.historial') }}"
                   class="btn btn-outline-secondary" title="Volver">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="fw-bold mb-0 font-monospace text-primary">{{ $codigo }}</h4>
                        @include('panel.recorridos._estado', ['estado' => $recorrido->estado])
                    </div>
                    <div class="texto-suave small">
                        {{ $recorrido->fecha_ejecucion?->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
                        · {{ $programacion?->zona?->nombre ?? 'Sin zona' }}
                    </div>
                </div>
            </div>

            @if ($enCurso)
                <form method="POST" action="{{ route('panel.recorridos.update', $recorrido) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="estado" value="completado">
                    <button type="submit" class="btn btn-outline-verde">
                        <i class="bi bi-flag-fill me-1"></i> Finalizar recorrido
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- ============ MAPA DEL TRAYECTO ============ --}}
        <div class="col-12 col-xl-8 order-xl-2">
            <div class="tarjeta shadow-sm p-3 h-100">
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-map me-2 text-success"></i>Trayecto del recorrido</h5>
                    <div class="leyenda-mapa small texto-suave d-flex flex-wrap gap-3">
                        <span><span class="punto" style="background:#16A34A"></span>Inicio</span>
                        <span><span class="punto" style="background:{{ $enCurso ? '#2563EB' : '#DC2626' }}"></span>{{ $enCurso ? 'Posición actual' : 'Fin' }}</span>
                        <span><span class="punto" style="background:#2563EB;border-radius:2px;height:4px;width:16px;vertical-align:2px"></span>Ruta</span>
                    </div>
                </div>

                <div id="mapa-recorrido"></div>

                <div id="mapa-sin-puntos" class="text-center texto-suave py-3 {{ $trayecto->isEmpty() ? '' : 'd-none' }}">
                    <i class="bi bi-geo-alt fs-4 d-block mb-1"></i>
                    {{ $enCurso ? 'Esperando las primeras coordenadas del vehículo…' : 'Este recorrido no tiene coordenadas GPS registradas.' }}
                </div>

                @if ($enCurso)
                    <div class="small texto-suave mt-2">
                        <i class="bi bi-broadcast text-primary me-1"></i>
                        El trayecto se actualiza solo cada 10 segundos mientras el recorrido está en curso.
                        <span id="ultima-actualizacion"></span>
                    </div>
                @endif
            </div>
        </div>

        {{-- ============ DATOS DEL RECORRIDO ============ --}}
        <div class="col-12 col-xl-4 order-xl-1">
            <div class="tarjeta shadow-sm p-3 mb-4">
                <h5 class="fw-bold mb-2">Datos del recorrido</h5>

                <div class="dato-recorrido py-2">
                    <span class="texto-suave small d-block">Turno</span>
                    <span class="fw-semibold">
                        {{ $programacion?->turno?->nombre ?? '—' }}
                        @if ($programacion?->turno)
                            <span class="texto-suave fw-normal">
                                ({{ substr((string) $programacion->turno->hora_inicio, 0, 5) }} - {{ substr((string) $programacion->turno->hora_fin, 0, 5) }})
                            </span>
                        @endif
                    </span>
                </div>
                <div class="dato-recorrido py-2">
                    <span class="texto-suave small d-block">Vehículo</span>
                    <span class="fw-semibold">
                        {{ $programacion?->vehiculo?->placa ?? '—' }}
                        @if ($programacion?->vehiculo?->modelo)
                            <span class="texto-suave fw-normal">({{ $programacion->vehiculo->modelo->nombre }})</span>
                        @endif
                    </span>
                </div>
                <div class="dato-recorrido py-2">
                    <span class="texto-suave small d-block">Conductor</span>
                    <span class="fw-semibold">{{ $recorrido->conductor?->nombre_completo ?? '—' }}</span>
                    @if ($recorrido->conductor_id === $programacion?->conductor_id)
                        <span class="etiqueta etiqueta-gris">Titular</span>
                    @else
                        <span class="etiqueta etiqueta-ambar">Retén</span>
                    @endif
                </div>
                <div class="dato-recorrido py-2">
                    <span class="texto-suave small d-block">Ayudantes</span>
                    @forelse ($recorrido->ayudantes as $ayudante)
                        <div>
                            <span class="fw-semibold">{{ $ayudante->nombre_completo }}</span>
                            @if ($ayudantesTitulares->contains($ayudante->id))
                                <span class="etiqueta etiqueta-gris">Titular</span>
                            @else
                                <span class="etiqueta etiqueta-ambar">Retén</span>
                            @endif
                        </div>
                    @empty
                        <span class="texto-suave">Sin ayudantes</span>
                    @endforelse
                </div>
                <div class="dato-recorrido py-2">
                    <div class="row g-2">
                        <div class="col-6">
                            <span class="texto-suave small d-block">Inicio real</span>
                            <span class="fw-semibold">{{ $recorrido->hora_inicio_real?->format('H:i:s') ?? '—' }}</span>
                        </div>
                        <div class="col-6">
                            <span class="texto-suave small d-block">Fin real</span>
                            <span class="fw-semibold">{{ $recorrido->hora_fin_real?->format('H:i:s') ?? ($enCurso ? 'En ruta' : '—') }}</span>
                        </div>
                    </div>
                </div>
                <div class="dato-recorrido py-2">
                    <div class="row g-2">
                        <div class="col-6">
                            <span class="texto-suave small d-block">Duración</span>
                            <span class="fw-semibold">{{ $duracion ?? '—' }}</span>
                        </div>
                        <div class="col-6">
                            <span class="texto-suave small d-block">Puntos GPS</span>
                            <span class="fw-semibold" id="total-puntos">{{ $trayecto->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tarjeta shadow-sm p-3">
                <h5 class="fw-bold mb-2"><i class="bi bi-chat-left-text me-2 text-success"></i>Observación del conductor</h5>
                @if (filled($recorrido->observacion))
                    <div class="observacion-recorrido p-3">{{ $recorrido->observacion }}</div>
                @else
                    <p class="texto-suave mb-0">{{ $enCurso ? 'Se registrará cuando el conductor finalice el recorrido.' : 'Sin observación.' }}</p>
                @endif
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const CENTRO_JLO = [-6.7600, -79.8360];
            const EN_CURSO = @json($enCurso);
            const URL_DATOS = @json(route('panel.recorridos.show', $recorrido));
            let trayecto = @json($trayecto);

            const mapa = L.map('mapa-recorrido').setView(CENTRO_JLO, 14);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(mapa);

            function icono(color) {
                return L.divIcon({
                    className: '',
                    html: `<div class="marcador-recorrido" style="background:${color}"></div>`,
                    iconSize: [18, 18],
                    iconAnchor: [9, 9],
                });
            }

            const linea = L.polyline([], { color: '#2563EB', weight: 5, opacity: 0.85 }).addTo(mapa);
            const marcadorInicio = L.marker(CENTRO_JLO, { icon: icono('#16A34A'), title: 'Inicio' }).bindTooltip('Inicio');
            const marcadorFin = L.marker(CENTRO_JLO, { icon: icono(EN_CURSO ? '#2563EB' : '#DC2626') })
                .bindTooltip(EN_CURSO ? 'Posición actual' : 'Fin');

            function dibujar(encuadrar) {
                document.getElementById('mapa-sin-puntos').classList.toggle('d-none', trayecto.length > 0);
                document.getElementById('total-puntos').textContent = trayecto.length;
                if (trayecto.length === 0) return;

                linea.setLatLngs(trayecto);
                marcadorInicio.setLatLng(trayecto[0]).addTo(mapa);
                marcadorFin.setLatLng(trayecto[trayecto.length - 1]).addTo(mapa);

                if (encuadrar) {
                    if (trayecto.length === 1) {
                        mapa.setView(trayecto[0], 17);
                    } else {
                        mapa.fitBounds(linea.getBounds(), { padding: [30, 30] });
                    }
                }
            }

            dibujar(true);
            // El mapa nace dentro de una tarjeta con flex: se recalcula su tamaño ya pintado
            setTimeout(() => mapa.invalidateSize(), 200);

            if (!EN_CURSO) return;

            // Seguimiento en vivo: se piden las coordenadas nuevas mientras siga en curso
            const etiquetaHora = document.getElementById('ultima-actualizacion');
            const temporizador = setInterval(async function () {
                try {
                    const respuesta = await fetch(URL_DATOS, { headers: { 'Accept': 'application/json' } });
                    if (!respuesta.ok) return;
                    const datos = await respuesta.json();
                    const primeraVez = trayecto.length === 0;
                    trayecto = (datos.coordenadas || []).map(p => [Number(p.latitud), Number(p.longitud)]);
                    dibujar(primeraVez);
                    if (trayecto.length > 0 && !primeraVez) mapa.panTo(trayecto[trayecto.length - 1]);
                    etiquetaHora.textContent = '(última actualización: ' + new Date().toLocaleTimeString('es-PE') + ')';

                    if (datos.estado !== 'en_curso') {
                        clearInterval(temporizador);
                        window.location.reload();
                    }
                } catch (e) {
                    // Sin conexión momentánea: se reintenta en el siguiente ciclo
                }
            }, 10000);
        });
    </script>
@endpush

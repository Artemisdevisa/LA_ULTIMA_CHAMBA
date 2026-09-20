@extends('layouts.panel')

@section('title', 'Dashboard - RECOLECTA')

@section('content')

    {{-- Banner destacado --}}
    <div class="banner-destacado p-3 p-md-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-auto">
                <div class="placeholder-imagen" style="width: 90px; height: 90px;"></div>
            </div>
            <div class="col">
                <h5 class="fw-bold mb-1">Campaña de separación de residuos 2026</h5>
                <p class="small texto-suave mb-0">
                    Texto de ejemplo para el espacio destacado. Dos líneas máximo de descripción
                    del aviso o campaña activa.
                </p>
            </div>
            <div class="col-12 col-md-auto text-md-end">
                <a href="#" class="btn btn-sm btn-outline-oscuro">Ver detalle</a>
            </div>
        </div>
    </div>

    {{-- Estadísticas --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-truck fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">42</div>
                <div class="small texto-suave">Vehículos activos</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-people fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">128</div>
                <div class="small texto-suave">Personal en turno</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-geo-alt fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">17</div>
                <div class="small texto-suave">Zonas cubiertas</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-trash fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">312 <span class="fs-5 texto-suave">t</span></div>
                <div class="small texto-suave">Residuos recolectados</div>
            </div>
        </div>
    </div>

    {{-- Paneles --}}
    <div class="row g-3">

        {{-- Estado de recorridos --}}
        <div class="col-lg-7">
            <div class="tarjeta shadow-sm h-100 p-3 p-md-4">
                <h5 class="fw-bold mb-3">Estado de Recorridos Hoy</h5>

                <div class="row g-2 text-center mb-4">
                    <div class="col-6 col-md-3">
                        <div class="mini-tarjeta">
                            <div class="fs-3 fw-bold" style="color: var(--color-primary);">24</div>
                            <div class="small texto-suave">Completados</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mini-tarjeta">
                            <div class="fs-3 fw-bold" style="color: var(--color-warning);">9</div>
                            <div class="small texto-suave">En curso</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mini-tarjeta">
                            <div class="fs-3 fw-bold">6</div>
                            <div class="small texto-suave">Pendientes</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mini-tarjeta">
                            <div class="fs-3 fw-bold" style="color: var(--color-danger);">2</div>
                            <div class="small texto-suave">Con retraso</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Zona Norte</span>
                        <span class="texto-suave">78%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="78" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: 78%;"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Zona Centro</span>
                        <span class="texto-suave">54%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="54" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: 54%;"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Zona Sur</span>
                        <span class="texto-suave">32%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="32" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: 32%;"></div>
                    </div>
                </div>

                <div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Zona Poniente</span>
                        <span class="texto-suave">15%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="15" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: 15%;"></div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Actividad reciente --}}
        <div class="col-lg-5">
            <div class="tarjeta shadow-sm h-100 p-3 p-md-4 d-flex flex-column">
                <h5 class="fw-bold mb-3">Actividad Reciente</h5>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--color-border);"></div>
                    <div class="flex-grow-1">
                        <div class="barra-texto mb-1" style="width: 90%;"></div>
                        <div class="barra-texto" style="width: 60%; height: 7px;"></div>
                    </div>
                    <span class="small texto-suave text-nowrap">hace 5 min</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--color-border);"></div>
                    <div class="flex-grow-1">
                        <div class="barra-texto mb-1" style="width: 85%;"></div>
                        <div class="barra-texto" style="width: 50%; height: 7px;"></div>
                    </div>
                    <span class="small texto-suave text-nowrap">hace 22 min</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--color-border);"></div>
                    <div class="flex-grow-1">
                        <div class="barra-texto mb-1" style="width: 95%;"></div>
                        <div class="barra-texto" style="width: 55%; height: 7px;"></div>
                    </div>
                    <span class="small texto-suave text-nowrap">hace 1 h</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--color-border);"></div>
                    <div class="flex-grow-1">
                        <div class="barra-texto mb-1" style="width: 80%;"></div>
                        <div class="barra-texto" style="width: 45%; height: 7px;"></div>
                    </div>
                    <span class="small texto-suave text-nowrap">hace 3 h</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--color-border);"></div>
                    <div class="flex-grow-1">
                        <div class="barra-texto mb-1" style="width: 88%;"></div>
                        <div class="barra-texto" style="width: 52%; height: 7px;"></div>
                    </div>
                    <span class="small texto-suave text-nowrap">ayer</span>
                </div>

                <a href="#" class="btn btn-sm btn-verde w-100 mt-auto">Ver todo</a>
            </div>
        </div>

    </div>

@endsection

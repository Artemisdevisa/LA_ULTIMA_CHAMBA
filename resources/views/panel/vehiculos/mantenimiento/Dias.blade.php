@extends('layouts.panel')

@section('title', 'Días de mantenimiento - RECOLECTA')
@section('greeting', 'Mantenimiento')
@section('role', 'Días programados de un horario de mantenimiento')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('panel.dashboard') }}"><i class="bi bi-house"></i> Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.index') }}">Gestión de vehículos</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.mantenimientos.index') }}">Mantenimiento</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.mantenimientos.horarios.index', $horario->mantenimiento) }}">{{ $horario->mantenimiento->nombre }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $horario->dia_semana }} / {{ $horario->vehiculo->placa }}</li>
        </ol>
    </nav>

    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.mantenimientos.horarios.index', $horario->mantenimiento) }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver a los horarios</a>
        <button type="button" class="d-none" id="btnNuevoDia" tabindex="-1" aria-hidden="true"></button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h2 class="h5 fw-bold mb-1"><i class="bi bi-calendar-week me-2"></i>{{ $horario->mantenimiento->nombre }} – Días programados</h2>
        <p class="texto-suave small mb-3">
            {{ $horario->dia_semana }} · {{ $horario->vehiculo->placa }} · {{ \App\Models\MantenimientoHorario::TIPOS[$horario->tipo] }}
            · {{ substr($horario->hora_inicio, 0, 5) }} a {{ substr($horario->hora_fin, 0, 5) }}
            · Responsable: {{ $horario->responsable->nombre_completo }}
        </p>
        <div class="table-responsive">
            <table id="tablaDias" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Observación</th>
                        <th scope="col">Imagen</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Editar</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.mantenimiento._ModalDia')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const clasesEstado = { pendiente: 'estado-ambar', realizado: 'estado-activo', no_realizado: 'estado-rojo' };
            const vistaPrevia = document.getElementById('dia_vista_previa');
            let temporal = null;
            let imagenActual = '';

            function mostrarImagen(url) {
                if (temporal) { URL.revokeObjectURL(temporal); temporal = null; }
                vistaPrevia.classList.toggle('d-none', !url);
                if (url) vistaPrevia.src = url; else vistaPrevia.removeAttribute('src');
            }

            T.iniciar({
                tabla: '#tablaDias', formulario: '#formularioDia', modal: '#modalDia',
                botonNuevo: '#btnNuevoDia', campoId: 'dia_id',
                ruta: @json(route('panel.vehiculos.mantenimientos.dias.index', $horario)),
                tituloNuevo: 'Actualizar día de mantenimiento', tituloEditar: 'Actualizar día de mantenimiento',
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'fecha_texto', render: (valor, tipo, fila) => tipo === 'sort' ? fila.fecha : valor, className: 'fw-bold text-nowrap' },
                    { data: 'observacion', render: (valor, tipo) => tipo === 'display' ? (valor ? DataTable.render.text().display(valor) : 'Pendiente') : (valor ?? '') },
                    { data: 'imagen_url', orderable: false, searchable: false, render: (url, tipo) => tipo === 'display'
                        ? (url ? `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="Imagen del mantenimiento" width="56" height="40" class="rounded border" style="object-fit: cover;"></a>` : '-')
                        : '' },
                    { data: 'estado_texto', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<span class="estado ${clasesEstado[fila.estado] ?? 'estado-gris'}">${valor}</span>` : valor },
                    { data: null, orderable: false, searchable: false, render: (_valor, tipo) => tipo === 'display'
                        ? T.botonAccion('editar', 'bi-pencil', 'Editar día', 'btn-outline-neutro', true) : '' },
                ],
                alAbrir: (fila) => {
                    imagenActual = fila?.imagen_url ?? '';
                    mostrarImagen(imagenActual);
                },
            });

            document.getElementById('dia_imagen').addEventListener('change', (evento) => {
                const archivo = evento.target.files[0];
                mostrarImagen(imagenActual);
                if (archivo) { temporal = URL.createObjectURL(archivo); vistaPrevia.src = temporal; vistaPrevia.classList.remove('d-none'); }
            });
        })();
    </script>
@endpush

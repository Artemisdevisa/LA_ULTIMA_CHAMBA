@extends('layouts.panel')

@section('title', 'Permisos de '.$funcion->nombre.' - RECOLECTA')
@section('greeting', 'Permisos de '.$funcion->nombre)
@section('role', 'Qué puede ver, crear, editar o eliminar esta función en el panel')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
    <style>
        .tarjeta-modulo-permisos {
            background-color: var(--color-light-bg);
            border: 1px solid var(--color-border);
            border-radius: .75rem;
        }

        .permiso-chip {
            display: flex;
            align-items: center;
            gap: .6rem;
            background-color: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: .6rem;
            padding: .6rem .75rem;
            cursor: pointer;
        }

        .permiso-chip:has(.campo-permiso:checked) {
            border-color: var(--color-primary);
            background-color: var(--color-primary-soft);
        }

        .permiso-icono {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            border-radius: .5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-white);
            font-size: .9rem;
        }

        .permiso-icono-ver { background-color: #16A34A; }
        .permiso-icono-crear { background-color: #2563EB; }
        .permiso-icono-editar { background-color: #D97706; }
        .permiso-icono-eliminar { background-color: #DC2626; }

        .permiso-clave {
            font-size: .68rem;
            color: var(--color-muted);
        }
    </style>
@endpush

@php
    $iconosModulo = [
        'vehiculos' => 'bi-truck', 'personal' => 'bi-person', 'zonas' => 'bi-geo-alt',
        'programaciones' => 'bi-calendar', 'cambios' => 'bi-arrow-left-right', 'turnos' => 'bi-clock',
        'feriados' => 'bi-calendar-event', 'recorridos' => 'bi-signpost', 'usuarios-roles' => 'bi-people',
    ];
    $iconosAccion = ['ver' => 'bi-eye', 'crear' => 'bi-plus-lg', 'editar' => 'bi-pencil', 'eliminar' => 'bi-trash'];
    $etiquetasAccion = ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'];
@endphp

@section('content')

    @include('panel.usuariosRoles._alertas')

    <div class="tarjeta shadow-sm p-3 mb-4">
        <a href="{{ route('panel.usuarios-roles.funciones.index') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
    </div>

    <form method="POST" action="{{ route('panel.usuarios-roles.personal.permisos.update', $funcion) }}">
        @csrf
        @method('PUT')

        <div class="tarjeta shadow-sm p-3 p-md-4 mb-3">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-lock me-1"></i> Configurar permisos de acceso</h6>
                    <p class="small texto-suave mb-0">
                        Selecciona lo que el personal con la función <strong>{{ $funcion->nombre }}</strong> puede hacer en cada módulo.
                    </p>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="marcarTodo">
                    <label class="form-check-label small fw-semibold" for="marcarTodo">Seleccionar todo</label>
                </div>
            </div>
        </div>

        <div class="row row-cols-1 row-cols-lg-2 g-3">
            @foreach ($modulos as $claveModulo => $etiquetaModulo)
                <div class="col">
                    <div class="tarjeta-modulo-permisos p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0 text-primary">
                                <i class="bi {{ $iconosModulo[$claveModulo] ?? 'bi-grid' }} me-1"></i> {{ $etiquetaModulo }}
                            </h6>
                            <div class="form-check small">
                                <input class="form-check-input modulo-todo" type="checkbox" data-modulo="{{ $claveModulo }}" id="todo_{{ $claveModulo }}">
                                <label class="form-check-label" for="todo_{{ $claveModulo }}">Todo</label>
                            </div>
                        </div>

                        <div class="row row-cols-1 row-cols-sm-2 g-2">
                            @foreach ($acciones as $accion)
                                @php($clave = "{$claveModulo}.{$accion}")
                                <div class="col">
                                    <label class="permiso-chip" for="permiso_{{ $claveModulo }}_{{ $accion }}">
                                        <span class="permiso-icono permiso-icono-{{ $accion }}">
                                            <i class="bi {{ $iconosAccion[$accion] }}"></i>
                                        </span>
                                        <span class="flex-grow-1">
                                            <span class="d-block fw-semibold small">{{ $etiquetasAccion[$accion] }} {{ $etiquetaModulo }}</span>
                                            <span class="d-block permiso-clave">{{ $clave }}</span>
                                        </span>
                                        <input class="form-check-input campo-permiso m-0" type="checkbox"
                                               name="permisos[]" value="{{ $clave }}" id="permiso_{{ $claveModulo }}_{{ $accion }}"
                                               data-modulo="{{ $claveModulo }}"
                                               @checked(in_array($clave, $concedidos, true))>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('panel.usuarios-roles.funciones.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            <button type="submit" class="btn btn-verde"><i class="bi bi-check-lg me-1"></i> Guardar permisos</button>
        </div>
    </form>

@endsection

@push('scripts')
    <script>
        const marcarTodo = document.getElementById('marcarTodo');
        const camposTodo = document.querySelectorAll('.modulo-todo');
        const campos = document.querySelectorAll('.campo-permiso');

        function camposDelModulo(modulo) {
            return [...campos].filter((campo) => campo.dataset.modulo === modulo);
        }

        function actualizarCasillasTodo() {
            marcarTodo.checked = [...campos].every((campo) => campo.checked);
            camposTodo.forEach((casilla) => {
                casilla.checked = camposDelModulo(casilla.dataset.modulo).every((campo) => campo.checked);
            });
        }

        marcarTodo.addEventListener('change', () => {
            campos.forEach((campo) => { campo.checked = marcarTodo.checked; });
            actualizarCasillasTodo();
        });

        camposTodo.forEach((casilla) => casilla.addEventListener('change', () => {
            camposDelModulo(casilla.dataset.modulo).forEach((campo) => { campo.checked = casilla.checked; });
            actualizarCasillasTodo();
        }));

        campos.forEach((campo) => campo.addEventListener('change', actualizarCasillasTodo));

        actualizarCasillasTodo();
    </script>
@endpush

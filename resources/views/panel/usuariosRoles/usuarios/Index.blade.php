@extends('layouts.panel')

@section('title', 'Usuarios - RECOLECTA')
@section('greeting', 'Usuarios')
@section('role', 'Cuentas de personal y de ciudadanos')

@push('estilos')
    @include('panel.usuariosRoles._estilos')
@endpush

@section('content')

    @include('panel.usuariosRoles._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.usuarios-roles.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            <a href="{{ route('panel.usuarios-roles.roles.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-shield-lock me-1"></i> Gestionar roles
            </a>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="tabsUsuarios" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-personal-boton" data-bs-toggle="tab" data-bs-target="#tab-personal"
                    type="button" role="tab" aria-controls="tab-personal" aria-selected="true">
                Personal
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-ciudadanos-boton" data-bs-toggle="tab" data-bs-target="#tab-ciudadanos"
                    type="button" role="tab" aria-controls="tab-ciudadanos" aria-selected="false">
                Ciudadanos
            </button>
        </li>
    </ul>

    <div class="tab-content" id="contenidoTabsUsuarios">

        {{-- ============ PESTAÑA: PERSONAL ============ --}}
        <div class="tab-pane fade show active" id="tab-personal" role="tabpanel" aria-labelledby="tab-personal-boton">
            <div class="tarjeta shadow-sm p-3 mb-3">
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-verde" data-crear="modalCuentaPersonal">
                        <i class="bi bi-plus-lg me-1"></i> Nueva cuenta de personal
                    </button>
                </div>
            </div>

            <div class="tarjeta shadow-sm p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Nombre</th>
                                <th scope="col">Función</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Rol</th>
                                <th scope="col" class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($personal as $usuario)
                                <tr>
                                    <td class="fw-bold">{{ $usuario->name }}</td>

                                    <td>
                                        @if ($usuario->personal)
                                            <span class="etiqueta etiqueta-azul">{{ $usuario->personal->funcion->nombre }}</span>
                                        @endif
                                    </td>

                                    <td class="texto-suave">{{ $usuario->email }}</td>

                                    <td>
                                        <span class="etiqueta {{ $usuario->activo ? 'etiqueta-verde' : 'etiqueta-gris' }}">
                                            {{ $usuario->activo ? 'Activa' : 'Inactiva' }}
                                        </span>
                                    </td>

                                    <td>
                                        @forelse ($usuario->roles as $rol)
                                            <span class="etiqueta etiqueta-azul">{{ $rol->nombre }}</span>
                                        @empty
                                            <span class="etiqueta etiqueta-gris">Sin rol</span>
                                        @endforelse
                                    </td>

                                    <td>
                                        <div class="d-flex gap-2 justify-content-end">
                                            <x-boton-editar modal="modalCuentaPersonal" :registro="[
                                                'id' => $usuario->id,
                                                'name' => $usuario->name,
                                                'email' => $usuario->email,
                                                'personal_id' => $usuario->personal_id,
                                                'personal_nombre' => $usuario->personal->nombre_completo,
                                            ]" />

                                            <button type="button" class="btn btn-sm btn-outline-neutro" title="Asignar rol"
                                                    data-bs-toggle="modal" data-bs-target="#modalRoles{{ $usuario->id }}">
                                                <i class="bi bi-shield-lock"></i>
                                            </button>

                                            <form method="POST" action="{{ route('panel.usuarios-roles.usuarios.estado', $usuario) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-neutro"
                                                        title="{{ $usuario->activo ? 'Desactivar cuenta' : 'Activar cuenta' }}">
                                                    <i class="bi {{ $usuario->activo ? 'bi-toggle2-on' : 'bi-toggle2-off' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center texto-suave py-4">Aún no hay cuentas de personal.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ============ PESTAÑA: CIUDADANOS ============ --}}
        <div class="tab-pane fade" id="tab-ciudadanos" role="tabpanel" aria-labelledby="tab-ciudadanos-boton">
            <div class="tarjeta shadow-sm p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Nombre</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Registrado</th>
                                <th scope="col" class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ciudadanos as $usuario)
                                <tr>
                                    <td class="fw-bold">{{ $usuario->name }}</td>
                                    <td class="texto-suave">{{ $usuario->email }}</td>
                                    <td>{{ $usuario->created_at->format('d/m/Y') }}</td>
                                    <td>
                                        <div class="d-flex gap-2 justify-content-end">
                                            <form method="POST" action="{{ route('panel.usuarios-roles.usuarios.estado', $usuario) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-neutro"
                                                        title="{{ $usuario->activo ? 'Desactivar cuenta' : 'Activar cuenta' }}">
                                                    <i class="bi {{ $usuario->activo ? 'bi-toggle2-on' : 'bi-toggle2-off' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center texto-suave py-4">Aún no hay cuentas de ciudadanos.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <x-modal-crear-editar id="modalCuentaPersonal" titulo="Nueva cuenta de personal" titulo-editar="Editar cuenta"
                :accion="route('panel.usuarios-roles.usuarios.store')"
                :base="route('panel.usuarios-roles.usuarios.index')">

        <div class="row g-3">
            <div class="col-12">
                <label for="cuenta_personal_personal_nombre" class="form-label">Personal vinculado</label>
                <div class="position-relative">
                    <input type="text" class="form-control @error('personal_id') is-invalid @enderror"
                           id="cuenta_personal_personal_nombre" name="personal_nombre"
                           autocomplete="off" data-bloquear-al-editar required
                           placeholder="Escribe el nombre...">
                    <div class="lista-sugerencias d-none" id="sugerenciasPersonal"></div>
                </div>

                <input type="hidden" id="cuenta_personal_personal_id" name="personal_id" data-bloquear-al-editar>

                <div class="form-text">No se puede cambiar después de crear la cuenta.</div>
                @error('personal_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="cuenta_personal_name" class="form-label">Nombre de la cuenta</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror"
                       id="cuenta_personal_name" name="name" maxlength="150" value="{{ old('name') }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="cuenta_personal_email" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="cuenta_personal_email" name="email" maxlength="150" value="{{ old('email') }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="cuenta_personal_password" class="form-label">Contraseña</label>
                <div class="position-relative campo-password">
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="cuenta_personal_password" name="password" minlength="8">
                    <button type="button" class="btn btn-ojo" data-toggle-ojo="cuenta_personal_password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <div class="form-text">Al editar, déjala en blanco para conservar la actual.</div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </x-modal-crear-editar>

    @foreach ($personal as $usuario)
        <div class="modal fade" id="modalRoles{{ $usuario->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('panel.usuarios-roles.usuarios.roles.update', $usuario) }}" class="modal-content">
                    @csrf
                    @method('PUT')

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Roles de {{ $usuario->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        @if ($roles->isEmpty())
                            <p class="texto-suave mb-0">
                                Aún no hay roles creados. <a href="{{ route('panel.usuarios-roles.roles.index') }}">Crea uno primero</a>.
                            </p>
                        @else
                            @foreach ($roles as $rol)
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="roles[]" value="{{ $rol->id }}"
                                           id="rol{{ $rol->id }}_usuario{{ $usuario->id }}"
                                           @checked($usuario->roles->contains('id', $rol->id))>
                                    <label class="form-check-label" for="rol{{ $rol->id }}_usuario{{ $usuario->id }}">
                                        {{ $rol->nombre }}
                                        @if ($rol->descripcion)
                                            <span class="texto-suave">— {{ $rol->descripcion }}</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-verde">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

@endsection

@push('scripts')
    <script>
        const personalSinCuenta = @json($personalSinCuenta->map(fn ($persona) => [
            'id' => $persona->id,
            'nombre' => $persona->nombre_completo,
        ]));

        const inputPersonalNombre = document.getElementById('cuenta_personal_personal_nombre');
        const inputPersonalId = document.getElementById('cuenta_personal_personal_id');
        const listaSugerencias = document.getElementById('sugerenciasPersonal');

        function ocultarSugerencias() {
            listaSugerencias.classList.add('d-none');
            listaSugerencias.innerHTML = '';
        }

        function elegirPersona(persona) {
            inputPersonalNombre.value = persona.nombre;
            inputPersonalId.value = persona.id;
            ocultarSugerencias();
        }

        inputPersonalNombre.addEventListener('input', () => {
            inputPersonalId.value = '';

            const texto = inputPersonalNombre.value.trim().toLowerCase();
            if (texto === '') {
                ocultarSugerencias();
                return;
            }

            const coincidencias = personalSinCuenta.filter((persona) => persona.nombre.toLowerCase().includes(texto));
            if (coincidencias.length === 0) {
                ocultarSugerencias();
                return;
            }

            listaSugerencias.innerHTML = '';
            coincidencias.forEach((persona) => {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = persona.nombre;
                boton.addEventListener('mousedown', (evento) => {
                    evento.preventDefault();
                    elegirPersona(persona);
                });
                listaSugerencias.appendChild(boton);
            });
            listaSugerencias.classList.remove('d-none');
        });

        inputPersonalNombre.addEventListener('blur', ocultarSugerencias);

        document.querySelectorAll('[data-toggle-ojo]').forEach((boton) => {
            boton.addEventListener('click', () => {
                const campo = document.getElementById(boton.dataset.toggleOjo);
                const icono = boton.querySelector('i');
                const oculto = campo.type === 'password';

                campo.type = oculto ? 'text' : 'password';
                icono.classList.toggle('bi-eye', !oculto);
                icono.classList.toggle('bi-eye-slash', oculto);
            });
        });
    </script>
@endpush

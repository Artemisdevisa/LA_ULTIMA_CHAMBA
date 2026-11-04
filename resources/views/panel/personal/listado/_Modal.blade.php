{{--
    Modal reutilizable: sirve para registrar y para editar (con foto).
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalPersonal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" id="formularioPersonal" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="registro_id" id="registro_id" value="{{ old('registro_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo personal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                <div class="col-12 col-md-8">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="persona_nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nombres') is-invalid @enderror"
                               id="persona_nombres" name="nombres" maxlength="150" value="{{ old('nombres') }}" required>
                        @error('nombres')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="persona_apellido_paterno" class="form-label">Apellido paterno <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('apellido_paterno') is-invalid @enderror"
                               id="persona_apellido_paterno" name="apellido_paterno" maxlength="100" value="{{ old('apellido_paterno') }}" required>
                        @error('apellido_paterno')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="persona_apellido_materno" class="form-label">Apellido materno <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('apellido_materno') is-invalid @enderror"
                               id="persona_apellido_materno" name="apellido_materno" maxlength="100" value="{{ old('apellido_materno') }}" required>
                        @error('apellido_materno')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="persona_dni" class="form-label">DNI <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('dni') is-invalid @enderror"
                               id="persona_dni" name="dni" maxlength="8" inputmode="numeric" pattern="\d{8}"
                               data-validar-en-vivo value="{{ old('dni') }}" required>
                        <div class="invalid-feedback">@error('dni'){{ $message }}@else El DNI debe tener 8 dígitos.@enderror</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="persona_email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="persona_email" name="email" maxlength="150" pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                               data-validar-en-vivo value="{{ old('email') }}" required>
                        <div class="invalid-feedback">@error('email'){{ $message }}@else Escribe un correo válido, por ejemplo nombre@dominio.com.@enderror</div>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="persona_telefono" class="form-label">Teléfono <span class="texto-suave fw-normal">(opcional)</span></label>
                        <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                               id="persona_telefono" name="telefono" maxlength="9" pattern="\d{9}" inputmode="numeric"
                               data-validar-en-vivo value="{{ old('telefono') }}">
                        <div class="invalid-feedback">@error('telefono'){{ $message }}@else Debe tener 9 dígitos.@enderror</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="persona_fecha_nacimiento" class="form-label">Fecha de nacimiento <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                               id="persona_fecha_nacimiento" name="fecha_nacimiento" max="{{ now()->subYears(18)->toDateString() }}"
                               value="{{ old('fecha_nacimiento') }}" required>
                        @error('fecha_nacimiento')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="persona_funcion_id" class="form-label">Función <span class="text-danger">*</span></label>
                        <select class="form-select @error('funcion_id') is-invalid @enderror"
                                id="persona_funcion_id" name="funcion_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($funciones as $funcion)
                                <option value="{{ $funcion->id }}"
                                        @if ($funcion->nombre === 'Conductor') data-conductor @endif
                                        @if ($funcion->requiere_cuenta) data-requiere-cuenta @endif
                                        @selected((string) old('funcion_id') === (string) $funcion->id)>
                                    {{ $funcion->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('funcion_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="persona_activo" class="form-label">Estado <span class="text-danger">*</span></label>
                        <select class="form-select @error('activo') is-invalid @enderror" id="persona_activo" name="activo"
                                data-defecto="1" required>
                            <option value="1" @selected(old('activo', '1') === '1')>Activo</option>
                            <option value="0" @selected(old('activo') === '0')>Inactivo</option>
                        </select>
                        @error('activo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- La contraseña solo se pide si la función elegida necesita cuenta de acceso. --}}
                    <div class="col-12 col-md-4 d-none" id="grupo_password">
                        <label for="persona_password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="persona_password" name="password" minlength="6" autocomplete="new-password">
                        <div class="form-text">Mínimo 6 caracteres. Al editar, déjala vacía para conservar la actual.</div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- La licencia (número, clase y categoría) solo se pide cuando la función elegida es Conductor. --}}
                    <div class="col-12 col-md-9" id="grupo_licencia">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label for="persona_licencia" class="form-label">Número de licencia <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('licencia') is-invalid @enderror"
                                       id="persona_licencia" name="licencia" maxlength="9" pattern="[A-Z]\d{8}"
                                       data-validar-en-vivo value="{{ old('licencia') }}">
                                <div class="invalid-feedback">@error('licencia'){{ $message }}@else Formato: una letra y 8 dígitos (ej. Q12345678).@enderror</div>
                            </div>

                            <div class="col-6 col-md-4">
                                <label for="persona_licencia_clase" class="form-label">Clase <span class="text-danger">*</span></label>
                                <select class="form-select @error('licencia_clase') is-invalid @enderror"
                                        id="persona_licencia_clase" name="licencia_clase">
                                    <option value="">Seleccione...</option>
                                    @foreach (\App\Models\Personal::CLASES_DE_LICENCIA as $clase)
                                        <option value="{{ $clase }}" @selected(old('licencia_clase') === $clase)>{{ $clase }}</option>
                                    @endforeach
                                </select>
                                @error('licencia_clase')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-6 col-md-4">
                                <label for="persona_licencia_categoria" class="form-label">Categoría <span class="text-danger">*</span></label>
                                <select class="form-select @error('licencia_categoria') is-invalid @enderror"
                                        id="persona_licencia_categoria" name="licencia_categoria" disabled>
                                    <option value="">Elige la clase</option>
                                    {{-- data-clases dice en qué clases existe cada categoría (por ejemplo "A B"); el JS lo usa para filtrar. --}}
                                    @foreach (\App\Models\Personal::CATEGORIAS_DE_LICENCIA as $categoria => $clases)
                                        <option value="{{ $categoria }}" data-clases="{{ implode(' ', $clases) }}"
                                                @selected(old('licencia_categoria') === $categoria)>{{ $categoria }}</option>
                                    @endforeach
                                </select>
                                @error('licencia_categoria')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <div class="form-text" id="descripcion_licencia"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="persona_direccion" class="form-label">Dirección <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                               id="persona_direccion" name="direccion" maxlength="255" minlength="10" value="{{ old('direccion') }}" required>
                        <div class="form-text">Dirección completa, mínimo 10 caracteres.</div>
                        @error('direccion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">Foto de perfil <span class="text-danger">*</span></label>

                    <input type="hidden" id="persona_imagen_actual_url" name="imagen_url">

                    <label for="persona_imagen" id="caja_foto_personal"
                           class="d-flex flex-column align-items-center justify-content-center text-center rounded-3 border p-3"
                           style="cursor: pointer; background-color: var(--color-light-bg); min-height: 230px;">
                        <img id="vista_previa_foto_personal" alt="" class="d-none rounded-3 mb-2"
                             style="max-width: 100%; max-height: 180px; object-fit: cover;">
                        <i class="bi bi-image fs-1 texto-suave" id="icono_sin_foto_personal"></i>
                        <div class="small texto-suave mt-2" id="texto_caja_foto_personal">Haga clic para seleccionar una imagen</div>
                    </label>

                    <input type="file" accept="image/jpeg,image/png,image/webp"
                           class="d-none @error('imagen') is-invalid @enderror" id="persona_imagen" name="imagen">
                    <div class="form-text">JPG, PNG o WEBP, máximo 2 MB. Al editar, si no eliges otra se conserva la actual.</div>
                    <div class="invalid-feedback d-block" id="error_imagen">@error('imagen'){{ $message }}@enderror</div>
                </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>

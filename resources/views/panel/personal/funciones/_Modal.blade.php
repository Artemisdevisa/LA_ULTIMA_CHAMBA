{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalFuncion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioFuncion" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="funcion_id" value="{{ old('funcion_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nueva función</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12">
                        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="nombre" name="nombre" minlength="3" maxlength="100" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text d-none" id="aviso_predefinida">
                            Función predefinida: el sistema depende de su nombre y de sus accesos, solo se puede cambiar la descripción.
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  id="descripcion" name="descripcion" rows="2" maxlength="255">{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Sin cuenta de acceso no hay panel ni app: al apagarla se apagan y bloquean los otros dos. --}}
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="requiere_cuenta"
                                   name="requiere_cuenta" value="1" @checked(old('requiere_cuenta'))
                                   onchange="document.querySelectorAll('.check-acceso').forEach((acceso) => { if (!this.checked) acceso.checked = false; acceso.disabled = !this.checked; })">
                            <label class="form-check-label" for="requiere_cuenta">¿El personal con esta función necesita cuenta de acceso?</label>
                            <div class="form-text mt-0">Al registrar personal con esta función se le pedirá una contraseña.</div>
                            @error('requiere_cuenta')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input check-acceso" type="checkbox" role="switch" id="acceso_panel"
                                   name="acceso_panel" value="1" @checked(old('acceso_panel'))>
                            <label class="form-check-label" for="acceso_panel">¿Puede entrar al panel web?</label>
                            <div class="form-text mt-0">Lo que ve dentro se configura en Funciones y Permisos.</div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input check-acceso" type="checkbox" role="switch" id="acceso_app"
                                   name="acceso_app" value="1" @checked(old('acceso_app'))>
                            <label class="form-check-label" for="acceso_app">¿Puede usar la app móvil?</label>
                            <div class="form-text mt-0">Inicia sesión en la app con su correo y contraseña.</div>
                        </div>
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

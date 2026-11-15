{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalFuncion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioFuncion" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="funcion_id" value="{{ old('funcion_id') }}">
            <input type="hidden" name="es_predefinida" id="es_predefinida" value="0">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nueva función</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                           id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                    @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text d-none" id="aviso_predefinida">Las funciones predefinidas no se pueden renombrar.</div>
                </div>

                <div class="mb-0">
                    <label for="descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
                    <textarea class="form-control @error('descripcion') is-invalid @enderror"
                              id="descripcion" name="descripcion" rows="3" maxlength="255">{{ old('descripcion') }}</textarea>
                    @error('descripcion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="requiere_cuenta"
                           name="requiere_cuenta" value="1" @checked(old('requiere_cuenta'))>
                    <label class="form-check-label" for="requiere_cuenta">¿El personal con esta función necesita cuenta de acceso?</label>
                </div>

                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="acceso_panel"
                           name="acceso_panel" value="1" @checked(old('acceso_panel'))>
                    <label class="form-check-label" for="acceso_panel">¿Puede entrar al panel web?</label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>

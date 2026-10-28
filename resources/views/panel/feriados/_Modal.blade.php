{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalFeriado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioFeriado" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="feriado_id" value="{{ old('feriado_id') }}">
            <input type="hidden" name="_modal" value="modalFeriado">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo Feriado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
                    <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                           id="fecha" name="fecha" value="{{ old('fecha') }}" required>
                    @error('fecha')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('descripcion') is-invalid @enderror"
                           id="descripcion" name="descripcion" maxlength="150" value="{{ old('descripcion') }}"
                           placeholder="Ej. Fiestas Patrias" required>
                    @error('descripcion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="feriado_activo"
                               name="activo" value="1"
                               @checked(old('_modal') === 'modalFeriado' ? old('activo') : true)>
                        <label class="form-check-label" for="feriado_activo">Feriado activo</label>
                    </div>
                    <div class="form-text">Los feriados inactivos no se consideran en las validaciones de la programación.</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>

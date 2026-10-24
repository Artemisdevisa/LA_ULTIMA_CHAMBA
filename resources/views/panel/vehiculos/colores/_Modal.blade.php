{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalColor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioColor" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="metodoColor" value="POST">
            <input type="hidden" name="color_id" id="colorId" value="{{ old('color_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalColor">Nuevo color</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div id="erroresColor" class="alert alert-danger d-none" role="alert"></div>
                <div class="row g-3">

                    <div class="col-12 col-md-4">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="nombre" name="nombre" maxlength="255" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- La paleta y el código hex se mantienen sincronizados; se envía el código hex. --}}
                    <div class="col-12 col-md-8">
                        <label for="color_rgb" class="form-label">Color</label>
                        <div class="input-group has-validation">
                            <input type="color" class="form-control form-control-color" id="selectorColor"
                                   value="{{ old('color_rgb', '#FFFFFF') }}" title="Elegir color de la paleta"
                                   oninput="document.getElementById('color_rgb').value = this.value.toUpperCase()">
                            <input type="text" class="form-control text-uppercase @error('color_rgb') is-invalid @enderror"
                                   id="color_rgb" name="color_rgb" maxlength="7" pattern="#[0-9A-Fa-f]{6}"
                                   placeholder="#FFFFFF" value="{{ old('color_rgb', '#FFFFFF') }}" required
                                   oninput="if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) document.getElementById('selectorColor').value = this.value">
                            @error('color_rgb')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  id="descripcion" name="descripcion" rows="2" maxlength="255" required>{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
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

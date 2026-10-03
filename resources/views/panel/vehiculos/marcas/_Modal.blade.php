{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalMarca" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioMarca" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="metodoMarca" value="POST">
            <input type="hidden" name="marca_id" id="marcaId" value="{{ old('marca_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalMarca">Nueva marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12 col-md-8">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="nombre" name="nombre" maxlength="255" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select @error('estado') is-invalid @enderror" id="estado" name="estado" required>
                            <option value="1" @selected(old('estado', '1') == '1')>Activo</option>
                            <option value="0" @selected(old('estado') === '0')>Inactivo</option>
                        </select>
                        @error('estado')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="imagen" class="form-label">Imagen <span class="texto-suave fw-normal">(opcional)</span></label>
                        <input type="file" accept="image/png, image/jpeg, image/webp"
                               class="form-control @error('imagen') is-invalid @enderror" id="imagen" name="imagen"
                               onchange="document.getElementById('vistaPrevia').src = window.URL.createObjectURL(this.files[0]);
                                         document.getElementById('vistaPrevia').classList.remove('d-none');">
                        <div class="form-text d-none" id="ayudaImagen">Déjalo vacío para conservar la imagen actual.</div>
                        @error('imagen')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        {{-- Vista previa: la imagen actual al editar, o la elegida antes de guardar. --}}
                        <img id="vistaPrevia" alt="Vista previa" class="rounded border mt-2 d-none"
                             style="width: 96px; height: 64px; object-fit: contain;">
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

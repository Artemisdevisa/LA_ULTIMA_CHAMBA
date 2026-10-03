{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalModelo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioModelo" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="metodoModelo" value="POST">
            <input type="hidden" name="modelo_id" id="modeloId" value="{{ old('modelo_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalModelo">Nuevo modelo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="nombre" name="nombre" maxlength="255" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="marca_id" class="form-label">Marca</label>
                        <select class="form-select @error('marca_id') is-invalid @enderror" id="marca_id" name="marca_id" required>
                            <option value="">Seleccione una marca</option>
                            @foreach ($marcas as $marca)
                                <option value="{{ $marca->id }}" @selected(old('marca_id') == $marca->id)>{{ $marca->nombre }}</option>
                            @endforeach
                        </select>
                        @error('marca_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="imagen" class="form-label">Imagen <span class="texto-suave fw-normal">(opcional)</span></label>
                        <input type="file" accept="image/png, image/jpeg, image/webp"
                               class="form-control @error('imagen') is-invalid @enderror" id="imagen" name="imagen">
                        <div class="form-text d-none" id="ayudaImagen">Déjalo vacío para conservar la imagen actual.</div>
                        @error('imagen')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  id="descripcion" name="descripcion" rows="2" maxlength="255">{{ old('descripcion') }}</textarea>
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

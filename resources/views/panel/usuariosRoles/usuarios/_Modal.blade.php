{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalCiudadano" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioCiudadano" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="usuario_id" value="{{ old('usuario_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo ciudadano</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                           id="name" name="name" maxlength="150" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo <span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                           id="email" name="email" maxlength="150" value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                    <div class="position-relative campo-password">
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" minlength="6" required>
                        <button type="button" class="btn-ojo" data-mostrar-contrasena="password" tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text">Mínimo 6 caracteres. Al editar, déjala vacía para conservar la actual.</div>
                </div>

                <div class="mb-3">
                    <label for="distrito_id" class="form-label">Distrito <span class="text-danger">*</span></label>
                    <select class="form-select @error('distrito_id') is-invalid @enderror" id="distrito_id" name="distrito_id" required>
                        @foreach ($distritos as $distrito)
                            <option value="{{ $distrito->id }}" @selected(old('distrito_id', $distritoJloId) == $distrito->id)>{{ $distrito->nombre }}</option>
                        @endforeach
                    </select>
                    @error('distrito_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="telefono" class="form-label">Teléfono <span class="texto-suave fw-normal">(opcional)</span></label>
                    <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                           id="telefono" name="telefono" maxlength="9" value="{{ old('telefono') }}">
                    @error('telefono')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-0">
                    <label for="direccion" class="form-label">Dirección <span class="texto-suave fw-normal">(opcional)</span></label>
                    <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                           id="direccion" name="direccion" maxlength="255" value="{{ old('direccion') }}">
                    @error('direccion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts', 'mostrar-contrasena')
    <script>
        document.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-mostrar-contrasena]');
            if (!boton) return;
            const campo = document.getElementById(boton.dataset.mostrarContrasena);
            const esTexto = campo.type === 'text';
            campo.type = esTexto ? 'password' : 'text';
            boton.querySelector('i').className = esTexto ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    </script>
@endPushOnce

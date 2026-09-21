{{-- Campos compartidos por Create y Edit. $personal es null al crear. --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="nombre" class="form-label fw-semibold">Nombre completo</label>
        <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre', $personal?->nombre) }}">
        @error('nombre')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="dni" class="form-label fw-semibold">DNI</label>
        <input type="text" name="dni" id="dni" maxlength="8" inputmode="numeric" class="form-control @error('dni') is-invalid @enderror" value="{{ old('dni', $personal?->dni) }}">
        @error('dni')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="licencia" class="form-label fw-semibold">Licencia <span class="texto-suave fw-normal">(opcional)</span></label>
        <input type="text" name="licencia" id="licencia" class="form-control @error('licencia') is-invalid @enderror" value="{{ old('licencia', $personal?->licencia) }}">
        @error('licencia')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="email" class="form-label fw-semibold">Correo electrónico</label>
        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $personal?->email) }}">
        @error('email')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="fecha_nacimiento" class="form-label fw-semibold">Fecha de nacimiento</label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control @error('fecha_nacimiento') is-invalid @enderror" value="{{ old('fecha_nacimiento', $personal?->fecha_nacimiento?->format('Y-m-d')) }}">
        @error('fecha_nacimiento')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="funcion_id" class="form-label fw-semibold">Función</label>
        <select name="funcion_id" id="funcion_id" class="form-select @error('funcion_id') is-invalid @enderror">
            <option value="">Seleccione...</option>
            @foreach ($funciones as $funcion)
                <option value="{{ $funcion->id }}" @selected((string) old('funcion_id', $personal?->funcion_id) === (string) $funcion->id)>
                    {{ $funcion->nombre }}
                </option>
            @endforeach
        </select>
        @error('funcion_id')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="direccion" class="form-label fw-semibold">Dirección <span class="texto-suave fw-normal">(opcional)</span></label>
        <input type="text" name="direccion" id="direccion" class="form-control @error('direccion') is-invalid @enderror" value="{{ old('direccion', $personal?->direccion) }}">
        @error('direccion')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="imagen" class="form-label fw-semibold">Foto <span class="texto-suave fw-normal">(JPG, PNG o WEBP, máx. 2 MB)</span></label>
        @if ($personal?->urlImagen())
            <div class="mb-2">
                <img src="{{ $personal->urlImagen() }}" alt="Foto actual" class="foto-personal-grande">
            </div>
        @endif
        <input type="file" name="imagen" id="imagen" accept="image/jpeg,image/png,image/webp" class="form-control @error('imagen') is-invalid @enderror">
        @error('imagen')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
</div>

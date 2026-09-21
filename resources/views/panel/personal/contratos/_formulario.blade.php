{{-- Campos compartidos por Create y Edit. $contrato es null al crear. --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="personal_id" class="form-label fw-semibold">Personal</label>
        @if ($contrato)
            <input type="text" class="form-control" value="{{ $contrato->personal->nombre }}" disabled>
        @else
            <select name="personal_id" id="personal_id" class="form-select @error('personal_id') is-invalid @enderror">
                <option value="">Seleccione...</option>
                @foreach ($personal as $persona)
                    <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                        {{ $persona->nombre }} — {{ $persona->dni }}
                    </option>
                @endforeach
            </select>
            @error('personal_id')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
        @endif
    </div>

    <div class="col-12 col-md-6">
        <label for="tipo" class="form-label fw-semibold">Tipo de contrato</label>
        <select name="tipo" id="tipo" class="form-select @error('tipo') is-invalid @enderror">
            <option value="">Seleccione...</option>
            @foreach (\App\Models\Contrato::TIPOS as $tipo)
                <option value="{{ $tipo }}" @selected(old('tipo', $contrato?->tipo) === $tipo)>{{ ucfirst($tipo) }}</option>
            @endforeach
        </select>
        @error('tipo')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="fecha_inicio" class="form-label fw-semibold">Fecha de inicio</label>
        <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', $contrato?->fecha_inicio?->format('Y-m-d')) }}">
        @error('fecha_inicio')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="fecha_termino" class="form-label fw-semibold">Fecha de término <span class="texto-suave fw-normal">(obligatoria en eventuales)</span></label>
        <input type="date" name="fecha_termino" id="fecha_termino" class="form-control @error('fecha_termino') is-invalid @enderror" value="{{ old('fecha_termino', $contrato?->fecha_termino?->format('Y-m-d')) }}">
        @error('fecha_termino')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
</div>

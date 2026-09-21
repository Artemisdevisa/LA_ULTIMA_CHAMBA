{{-- Campos compartidos por Create y Edit. $asistencia es null al crear. --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="personal_id" class="form-label fw-semibold">Personal</label>
        @if ($asistencia)
            <input type="text" class="form-control" value="{{ $asistencia->personal->nombre }}" disabled>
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

    <div class="col-12 col-md-3">
        <label for="fecha" class="form-label fw-semibold">Fecha</label>
        <input type="date" name="fecha" id="fecha" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', $asistencia?->fecha?->format('Y-m-d') ?? now()->toDateString()) }}">
        @error('fecha')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="hora_marcado" class="form-label fw-semibold">Hora de marcado</label>
        <input type="time" name="hora_marcado" id="hora_marcado" class="form-control @error('hora_marcado') is-invalid @enderror" value="{{ old('hora_marcado', $asistencia?->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : null) }}">
        <div class="form-text">Se deja vacía si la persona faltó.</div>
        @error('hora_marcado')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="estado" class="form-label fw-semibold">Estado</label>
        <select name="estado" id="estado" class="form-select @error('estado') is-invalid @enderror">
            <option value="">Seleccione...</option>
            @foreach (\App\Models\Asistencia::ESTADOS as $estado)
                <option value="{{ $estado }}" @selected(old('estado', $asistencia?->estado) === $estado)>{{ ucfirst($estado) }}</option>
            @endforeach
        </select>
        @error('estado')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
</div>

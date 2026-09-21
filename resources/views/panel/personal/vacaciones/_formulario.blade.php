{{-- Campos compartidos por Create y Edit. $vacacion es null al crear. --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="personal_id" class="form-label fw-semibold">Personal</label>
        @if ($vacacion)
            <input type="text" class="form-control" value="{{ $vacacion->personal->nombre }}" disabled>
        @else
            <select name="personal_id" id="personal_id" class="form-select @error('personal_id') is-invalid @enderror">
                <option value="">Seleccione...</option>
                @foreach ($personal as $persona)
                    <option value="{{ $persona->id }}" @selected((string) old('personal_id') === (string) $persona->id)>
                        {{ $persona->nombre }} — {{ $persona->dni }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Solo aparece el personal nombrado o con contrato permanente.</div>
            @error('personal_id')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
        @endif
    </div>

    <div class="col-12 col-md-2">
        <label for="anio" class="form-label fw-semibold">Año</label>
        <input type="number" name="anio" id="anio" class="form-control @error('anio') is-invalid @enderror" value="{{ old('anio', $vacacion?->anio ?? now()->year) }}">
        @error('anio')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-2">
        <label for="dias_programados" class="form-label fw-semibold">Días programados</label>
        <input type="number" name="dias_programados" id="dias_programados" min="0" max="30" class="form-control @error('dias_programados') is-invalid @enderror" value="{{ old('dias_programados', $vacacion?->dias_programados) }}">
        @error('dias_programados')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-2">
        <label for="dias_pendientes" class="form-label fw-semibold">Días pendientes</label>
        <input type="number" name="dias_pendientes" id="dias_pendientes" min="0" max="30" class="form-control @error('dias_pendientes') is-invalid @enderror" value="{{ old('dias_pendientes', $vacacion?->dias_pendientes) }}">
        @error('dias_pendientes')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <p class="small texto-suave mb-0">Máximo 30 días por año entre programados y pendientes.</p>
    </div>
</div>

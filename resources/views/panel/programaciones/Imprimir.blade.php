<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Programaciones - RECOLECTA</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 24px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .sub { color: #666; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        .acciones { margin-bottom: 12px; }
        @media print { .acciones { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="acciones">
        <button type="button" onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>

    <h1>Programaciones de recolección</h1>
    <div class="sub">
        Generado el {{ now()->format('d/m/Y H:i') }} · {{ $filas->count() }} {{ $filas->count() === 1 ? 'registro' : 'registros' }}
        @if ($filtros['q'] !== '') · Búsqueda: «{{ $filtros['q'] }}» @endif
        @if ($filtros['desde']) · Desde: {{ \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') }} @endif
        @if ($filtros['hasta']) · Hasta: {{ \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') }} @endif
        @if ($filtros['estado']) · Estado: {{ $filtros['estado'] }} @endif
    </div>

    <table>
        <thead>
            <tr>
                @foreach (['Turno', 'Horario', 'Vehículo', 'Conductor', 'Ayudantes', 'Zona', 'Días', 'Desde', 'Hasta', 'Estado'] as $columna)
                    <th>{{ $columna }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    @foreach ($fila as $celda)
                        <td>{{ $celda }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="10">No hay programaciones con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

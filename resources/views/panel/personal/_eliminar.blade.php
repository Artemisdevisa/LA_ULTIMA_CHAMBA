{{-- Uso: @include('panel.personal._eliminar', ['ruta' => route(...), 'mensaje' => '¿Eliminar ...?']) --}}
<form method="POST" action="{{ $ruta }}" onsubmit="return confirm('{{ $mensaje }}')">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-rojo" title="Eliminar">
        <i class="bi bi-trash"></i>
    </button>
</form>

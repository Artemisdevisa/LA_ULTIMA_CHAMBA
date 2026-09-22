@if (session('exito'))
    <div class="alert alert-success">{{ session('exito') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@extends('layouts.panel')

@section('title', 'Catálogo de Motivos de Cambio - RECOLECTA')

@section('content')

    {{-- Encabezado principal --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-tags-fill me-2 text-success"></i>Catálogo de Motivos de Cambio
            </h4>
            <p class="small texto-suave mb-0">
                Administración de causas y justificaciones estandarizadas para reprogramaciones y modificaciones operativas.
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-verde btn-sm" id="btn-nuevo-motivo">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Motivo
            </button>
        </div>
    </div>

    {{-- Pestañas de Navegación entre Módulos de Gestión de Cambios --}}
    <ul class="nav nav-pills mb-4 border-bottom pb-2">
        <li class="nav-item">
            <a class="nav-link text-muted fw-semibold" href="{{ route('panel.cambios.historial.index') }}">
                <i class="bi bi-clock-history me-1"></i> Historial de Modificaciones
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active bg-success text-white fw-semibold" href="{{ route('panel.cambios.motivos.index') }}">
                <i class="bi bi-tags me-1"></i> Catálogo de Motivos
            </a>
        </li>
    </ul>

    {{-- Tarjetas KPI --}}
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="tarjeta shadow-sm p-3 border-start border-4 border-dark">
                <div class="small fw-semibold texto-suave text-uppercase">Total Motivos</div>
                <div class="fs-3 fw-bold mt-1">{{ $totalMotivos }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="tarjeta shadow-sm p-3 border-start border-4 border-success">
                <div class="small fw-semibold text-success text-uppercase">Activos</div>
                <div class="fs-3 fw-bold mt-1 text-success">{{ $activosCount }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="tarjeta shadow-sm p-3 border-start border-4 border-secondary">
                <div class="small fw-semibold texto-suave text-uppercase">Inactivos</div>
                <div class="fs-3 fw-bold mt-1 text-secondary">{{ $inactivosCount }}</div>
            </div>
        </div>
    </div>

    {{-- Filtros y Búsqueda --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.cambios.motivos.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Buscar por nombre o descripción..."
                           value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>Solo Activos</option>
                    <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Solo Inactivos</option>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-verde btn-sm flex-grow-1">Filtrar</button>
                <a href="{{ route('panel.cambios.motivos.index') }}" class="btn btn-outline-neutro btn-sm" title="Limpiar">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Tabla de Motivos --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        @if ($motivos->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold mb-1">No hay motivos registrados</h6>
                <p class="small texto-suave mb-0">Haga clic en "Nuevo Motivo" para agregar la primera justificación operativa.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th scope="col" style="width: 70px;">ID</th>
                            <th scope="col">Nombre del Motivo</th>
                            <th scope="col">Descripción</th>
                            <th scope="col" style="width: 120px;">Estado</th>
                            <th scope="col" class="text-end" style="width: 130px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @foreach ($motivos as $motivo)
                            <tr>
                                <td class="fw-bold text-muted">#{{ $motivo->id }}</td>
                                <td>
                                    <span class="fw-bold text-dark">{{ $motivo->nombre }}</span>
                                </td>
                                <td>
                                    <span class="texto-suave">{{ $motivo->descripcion ?? '—' }}</span>
                                </td>
                                <td>
                                    <button type="button" class="estado btn-toggle-estado border-0 {{ $motivo->activo ? 'estado-activo' : 'estado-inactivo' }}"
                                            data-id="{{ $motivo->id }}"
                                            title="Clic para cambiar estado">
                                        {{ $motivo->activo ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-oscuro btn-editar-motivo"
                                                data-id="{{ $motivo->id }}"
                                                data-nombre="{{ $motivo->nombre }}"
                                                data-descripcion="{{ $motivo->descripcion }}"
                                                data-activo="{{ $motivo->activo ? '1' : '0' }}"
                                                title="Editar motivo">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-motivo"
                                                data-id="{{ $motivo->id }}"
                                                data-nombre="{{ $motivo->nombre }}"
                                                title="Eliminar motivo">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $motivos->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Crear / Editar Motivo --}}
    <div class="modal fade" id="modalMotivo" tabindex="-1" aria-labelledby="modalMotivoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content tarjeta border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalMotivoLabel">
                        <i class="bi bi-tag-fill text-success me-2"></i><span id="txt-modal-titulo">Nuevo Motivo</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="formMotivo">
                    <div class="modal-body p-4">
                        <input type="hidden" id="motivo-id" value="">

                        <div class="mb-3">
                            <label for="motivo-nombre" class="form-label small fw-bold text-uppercase mb-1">
                                Nombre del Motivo <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="motivo-nombre" class="form-control form-control-sm"
                                   placeholder="Ej. Descanso médico, Falla mecánica, etc." required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label for="motivo-descripcion" class="form-label small fw-bold text-uppercase mb-1">
                                Descripción
                            </label>
                            <textarea id="motivo-descripcion" class="form-control form-control-sm" rows="3"
                                      placeholder="Explicación detallada del caso en que aplica..." maxlength="255"></textarea>
                        </div>

                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="motivo-activo" checked>
                            <label class="form-check-label small fw-semibold" for="motivo-activo">Motivo Activo (disponible para selección)</label>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-neutro btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-verde btn-sm" id="btn-guardar-motivo">
                            <i class="bi bi-check-lg me-1"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const modalEl = document.getElementById('modalMotivo');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;

    const form = document.getElementById('formMotivo');
    const inputId = document.getElementById('motivo-id');
    const inputNombre = document.getElementById('motivo-nombre');
    const inputDescripcion = document.getElementById('motivo-descripcion');
    const checkActivo = document.getElementById('motivo-activo');
    const txtTitulo = document.getElementById('txt-modal-titulo');
    const btnGuardar = document.getElementById('btn-guardar-motivo');

    // Botón Nuevo
    document.getElementById('btn-nuevo-motivo')?.addEventListener('click', function () {
        inputId.value = '';
        inputNombre.value = '';
        inputDescripcion.value = '';
        checkActivo.checked = true;
        txtTitulo.textContent = 'Nuevo Motivo';
        modal.show();
    });

    // Botones Editar
    document.querySelectorAll('.btn-editar-motivo').forEach(btn => {
        btn.addEventListener('click', function () {
            inputId.value = this.getAttribute('data-id');
            inputNombre.value = this.getAttribute('data-nombre') || '';
            inputDescripcion.value = this.getAttribute('data-descripcion') || '';
            checkActivo.checked = this.getAttribute('data-activo') === '1';
            txtTitulo.textContent = 'Editar Motivo #' + inputId.value;
            modal.show();
        });
    });

    // Envío del Formulario (Crear / Actualizar)
    form?.addEventListener('submit', async function (e) {
        e.preventDefault();

        const id = inputId.value;
        const url = id ? `/panel/cambios/motivos/${id}` : '/panel/cambios/motivos';
        const method = id ? 'PUT' : 'POST';

        btnGuardar.disabled = true;
        btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    nombre: inputNombre.value.trim(),
                    descripcion: inputDescripcion.value.trim(),
                    activo: checkActivo.checked
                })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                const errorMsg = data.errors ? Object.values(data.errors).flat().join('<br>') : (data.message || 'Error al guardar.');
                Swal.fire({
                    icon: 'error',
                    title: 'Error de validación',
                    html: errorMsg
                });
                btnGuardar.disabled = false;
                btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar';
                return;
            }

            modal.hide();
            await Swal.fire({
                icon: 'success',
                title: '¡Operación Exitosa!',
                text: data.message || 'Motivo guardado correctamente.',
                timer: 1400,
                showConfirmButton: false
            });
            window.location.reload();

        } catch (err) {
            console.error(err);
            btnGuardar.disabled = false;
            btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar';
            Swal.fire({
                icon: 'error',
                title: 'Error de Red',
                text: 'No se pudo conectar con el servidor.'
            });
        }
    });

    // Alternar Estado
    document.querySelectorAll('.btn-toggle-estado').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.getAttribute('data-id');
            if (!id) return;

            try {
                const res = await fetch(`/panel/cambios/motivos/${id}/estado`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await res.json();
                if (data.success) {
                    if (data.activo) {
                        this.classList.remove('estado-inactivo');
                        this.classList.add('estado-activo');
                        this.textContent = 'Activo';
                    } else {
                        this.classList.remove('estado-activo');
                        this.classList.add('estado-inactivo');
                        this.textContent = 'Inactivo';
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Estado actualizado',
                        text: data.message,
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo cambiar el estado del motivo.'
                });
            }
        });
    });

    // Eliminar Motivo
    document.querySelectorAll('.btn-eliminar-motivo').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');

            const result = await Swal.fire({
                icon: 'warning',
                title: '¿Eliminar motivo?',
                text: `¿Está seguro de eliminar el motivo "${nombre}"? Esta acción no se puede deshacer.`,
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            });

            if (!result.isConfirmed) return;

            try {
                const res = await fetch(`/panel/cambios/motivos/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await res.json();
                if (data.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Eliminado',
                        text: data.message,
                        timer: 1300,
                        showConfirmButton: false
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo eliminar',
                        text: data.message || 'Ocurrió un error al intentar eliminar el motivo.'
                    });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error de Red',
                    text: 'No se pudo conectar con el servidor.'
                });
            }
        });
    });
});
</script>
@endpush


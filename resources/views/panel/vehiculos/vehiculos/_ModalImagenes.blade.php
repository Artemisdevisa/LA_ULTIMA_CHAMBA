<div class="modal fade" id="modalImagenesVehiculo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Imágenes del vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorImagenesVehiculo" class="alert alert-danger d-none" role="alert"></div>
                <form id="formularioImagenesVehiculo" class="row g-2 mb-4">
                    @csrf
                    <div class="col">
                        <input type="file" name="imagenes[]" multiple accept="image/png,image/jpeg,image/webp" class="form-control" required aria-label="Imágenes del vehículo">
                        <div class="form-text">Máximo 10 imágenes por envío, 2 MB cada una. La primera será principal si aún no hay una.</div>
                    </div>
                    <div class="col-auto"><button type="submit" class="btn btn-verde"><i class="bi bi-upload me-1"></i> Subir</button></div>
                </form>
                <div id="galeriaImagenesVehiculo" class="row g-3" aria-live="polite"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cerrar</button></div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const contenedor = document.getElementById('modalImagenesVehiculo');
            const modal = bootstrap.Modal.getOrCreateInstance(contenedor);
            const formulario = document.getElementById('formularioImagenesVehiculo');
            const galeria = document.getElementById('galeriaImagenesVehiculo');
            const error = document.getElementById('errorImagenesVehiculo');
            let vehiculo = null;
            let version = 0;
            let alCambiar = null;

            function ocupado(valor) {
                formulario.querySelectorAll('input, button').forEach((control) => { control.disabled = valor; });
                galeria.querySelectorAll('button').forEach((control) => { control.disabled = valor; });
            }

            function mostrarError(excepcion) {
                error.textContent = excepcion.errores ? Object.values(excepcion.errores).flat().join(' ') : excepcion.message;
                error.classList.remove('d-none');
            }

            function pintar(imagenes) {
                galeria.replaceChildren();
                if (!imagenes.length) {
                    const vacio = document.createElement('p');
                    vacio.className = 'col-12 text-center texto-suave py-3';
                    vacio.textContent = 'Este vehículo aún no tiene imágenes.';
                    galeria.append(vacio);
                    return;
                }
                for (const imagen of [...imagenes].sort((a, b) => Number(b.es_perfil) - Number(a.es_perfil))) {
                    const tarjeta = document.createElement('div');
                    tarjeta.className = 'col-6 col-md-4';
                    const enlace = document.createElement('a');
                    enlace.href = imagen.url;
                    enlace.target = '_blank';
                    enlace.rel = 'noopener';
                    const foto = document.createElement('img');
                    foto.src = imagen.url;
                    foto.alt = 'Imagen del vehículo';
                    foto.className = 'rounded border w-100' + (imagen.es_perfil ? ' border-success border-3' : '');
                    foto.style.height = '150px';
                    foto.style.objectFit = 'cover';
                    enlace.append(foto);
                    const acciones = document.createElement('div');
                    acciones.className = 'd-flex flex-wrap gap-2 align-items-center mt-2';
                    const etiqueta = document.createElement('span');
                    etiqueta.className = 'badge ' + (imagen.es_perfil ? 'bg-success' : 'bg-secondary');
                    etiqueta.textContent = imagen.es_perfil ? 'Principal' : 'No principal';
                    acciones.append(etiqueta);
                    if (!imagen.es_perfil) {
                        const principal = document.createElement('button');
                        principal.type = 'button';
                        principal.className = 'btn btn-sm btn-outline-neutro';
                        principal.textContent = 'Hacer principal';
                        principal.dataset.accion = 'principal';
                        principal.dataset.url = imagen.principal_url;
                        acciones.append(principal);
                    }
                    const eliminar = document.createElement('button');
                    eliminar.type = 'button';
                    eliminar.className = 'btn btn-sm btn-outline-rojo';
                    eliminar.textContent = 'Eliminar';
                    eliminar.dataset.accion = 'eliminar';
                    eliminar.dataset.url = imagen.eliminar_url;
                    acciones.append(eliminar);
                    tarjeta.append(enlace, acciones);
                    galeria.append(tarjeta);
                }
            }

            TablasVehiculos.abrirGaleria = async (fila, recargar) => {
                const actual = ++version;
                vehiculo = fila;
                alCambiar = recargar;
                formulario.reset();
                error.classList.add('d-none');
                contenedor.querySelector('.modal-title').textContent = 'Imágenes de ' + fila.placa;
                galeria.textContent = 'Cargando imágenes…';
                ocupado(true);
                modal.show();
                try {
                    const datos = await TablasVehiculos.pedirJson(fila.imagenes_url);
                    if (actual === version) pintar(datos.imagenes);
                } catch (excepcion) {
                    if (actual === version) { galeria.replaceChildren(); mostrarError(excepcion); }
                } finally {
                    if (actual === version) ocupado(false);
                }
            };

            contenedor.addEventListener('hidden.bs.modal', () => { version += 1; });

            formulario.addEventListener('submit', async (evento) => {
                evento.preventDefault();
                const actual = version;
                const fila = vehiculo;
                if (!fila || formulario.querySelector('[type="submit"]').disabled) return;
                const archivos = new FormData(formulario);
                ocupado(true);
                error.classList.add('d-none');
                try {
                    await TablasVehiculos.pedirJson(fila.imagenes_url, { method: 'POST', body: archivos });
                    alCambiar?.();
                    const datos = await TablasVehiculos.pedirJson(fila.imagenes_url);
                    if (actual === version) { pintar(datos.imagenes); formulario.reset(); }
                } catch (excepcion) {
                    if (actual === version) mostrarError(excepcion);
                } finally {
                    if (actual === version) ocupado(false);
                }
            });

            galeria.addEventListener('click', async (evento) => {
                const boton = evento.target.closest('button[data-accion]');
                if (!boton || boton.disabled) return;
                const actual = version;
                const eliminar = boton.dataset.accion === 'eliminar';
                if (eliminar) {
                    const confirmacion = await Swal.fire({
                        title: '¿Eliminar imagen?', icon: 'warning', showCancelButton: true,
                        confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
                    });
                    if (!confirmacion.isConfirmed || actual !== version) return;
                }
                ocupado(true);
                error.classList.add('d-none');
                try {
                    const datos = await TablasVehiculos.pedirJson(boton.dataset.url, { method: eliminar ? 'DELETE' : 'PATCH' });
                    alCambiar?.();
                    if (actual === version) pintar(datos.imagenes);
                } catch (excepcion) {
                    if (actual === version) mostrarError(excepcion);
                } finally {
                    if (actual === version) ocupado(false);
                }
            });
        })();
    </script>
@endpush

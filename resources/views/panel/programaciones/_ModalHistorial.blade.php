    {{-- ============ MODAL HISTORIAL DE CAMBIOS (ACCESO DIRECTO) ============ --}}
    <div class="modal fade" id="modalHistorial" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Historial de cambios <span class="texto-suave fw-normal" id="historial-titulo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="historial-contenido"></div>
            </div>
        </div>
    </div>

@push('scripts')
<script>
    (() => {
        const ETIQUETAS = { creada: 'Creada', modificada: 'Modificada', iniciada: 'Iniciada', finalizada: 'Finalizada' };
        const COLORES = { creada: 'success', modificada: 'primary', iniciada: 'info', finalizada: 'dark' };

        function linea(texto, clase = '') {
            const div = document.createElement('div');
            div.className = clase;
            div.textContent = texto;
            return div;
        }

        function tarjeta(registro) {
            const caja = document.createElement('div');
            caja.className = 'border rounded p-3 mb-3';

            const cabecera = document.createElement('div');
            cabecera.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 mb-1';
            const insignia = document.createElement('span');
            insignia.className = `badge text-bg-${COLORES[registro.accion] ?? 'secondary'}`;
            insignia.textContent = ETIQUETAS[registro.accion] ?? registro.accion;
            cabecera.append(insignia, linea(`${registro.fecha} · ${registro.usuario}`, 'small texto-suave'));
            caja.appendChild(cabecera);

            // Día al que se refiere: un cambio individual es de un solo día
            caja.appendChild(registro.dia
                ? linea(`Día modificado: ${registro.dia}`, 'small fw-semibold text-primary')
                : linea('Toda la programación', 'small texto-suave'));

            if (registro.detalle) {
                caja.appendChild(linea(registro.detalle, 'small'));
            }

            registro.cambios.forEach((cambio) => {
                const fila = document.createElement('div');
                fila.className = 'small mt-1';
                const campo = document.createElement('strong');
                campo.textContent = `${cambio.campo}: `;
                fila.appendChild(campo);

                if (cambio.antes === null) {
                    fila.append(cambio.despues);
                } else {
                    const antes = document.createElement('span');
                    antes.className = 'text-decoration-line-through texto-suave';
                    antes.textContent = cambio.antes;
                    fila.append(antes, ' → ', cambio.despues);
                }
                caja.appendChild(fila);
            });

            return caja;
        }

        document.addEventListener('click', async (evento) => {
            const boton = evento.target.closest('.btn-historial');
            if (!boton) return;

            const contenido = document.getElementById('historial-contenido');
            document.getElementById('historial-titulo').textContent = `· ${boton.dataset.titulo}`;
            contenido.replaceChildren(linea('Cargando…', 'texto-suave'));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();

            try {
                const respuesta = await fetch(boton.dataset.url, { headers: { Accept: 'application/json' } });
                if (!respuesta.ok) throw new Error();
                const registros = await respuesta.json();

                contenido.replaceChildren(...(registros.length
                    ? registros.map(tarjeta)
                    : [linea('Esta programación aún no tiene cambios registrados.', 'texto-suave')]));
            } catch (error) {
                contenido.replaceChildren(linea('No se pudo cargar el historial.', 'text-danger'));
            }
        });
    })();
</script>
@endpush

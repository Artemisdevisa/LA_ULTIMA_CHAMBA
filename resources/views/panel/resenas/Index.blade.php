@extends('layouts.panel')

@section('title', 'Reseñas - RECOLECTA')
@section('greeting', 'Reseñas')
@section('role', 'Calificaciones y comentarios de los vecinos sobre el servicio')

{{--
    Las tarjetas se pintan con $resumen (Resena::resumen()) y la tabla se carga por JSON desde
    ResenaController@index con los filtros del formulario. Si todavía no hay ninguna reseña,
    en lugar de los filtros y la tabla se muestra el mensaje #sinResenas.
--}}

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        .estrellas {
            color: var(--color-warning);
            white-space: nowrap;
            letter-spacing: .05em;
        }

        .estrellas .bi-star {
            color: #CBD5E1;
        }

        .comentario-corto {
            max-width: 340px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* La tarjeta de calificaciones bajas resalta: requiere atención */
        .metrica-atencion {
            border: 2px solid var(--color-danger);
        }

        .sin-resenas-icono {
            font-size: 3rem;
            color: var(--color-warning);
        }
    </style>
@endpush

{{-- Tabla con DataTables (orden y paginación en el navegador) --}}
@include('panel._datatables')

@section('content')

    {{-- ============ TARJETAS DE RESUMEN ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Calificación promedio" :valor="number_format($resumen['promedio'], 1)" icono="bi-star-half" color="ambar" clave="promedio">
                <span class="estrellas" id="estrellasPromedio">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="bi {{ $i <= floor($resumen['promedio']) ? 'bi-star-fill' : ($i - $resumen['promedio'] < 1 ? 'bi-star-half' : 'bi-star') }}"></i>
                    @endfor
                </span>
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Total de reseñas" :valor="$resumen['total']" icono="bi-chat-square-text" clave="total">
                Desde el inicio del servicio
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Con comentario" :valor="$resumen['con_comentario']" icono="bi-chat-quote" color="azul" clave="con_comentario">
                <span data-tarjeta="porcentaje_con_comentario">{{ $resumen['porcentaje_con_comentario'] }}</span>% del total
            </x-tarjeta-metrica>
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta-metrica titulo="Calificación baja (1-2★)" :valor="$resumen['bajas']" icono="bi-exclamation-triangle" color="rojo" class="metrica-atencion" clave="bajas">
                Requieren atención
            </x-tarjeta-metrica>
        </div>
    </div>

    {{-- ============ SIN RESEÑAS: reemplaza a los filtros y la tabla ============ --}}
    <div id="sinResenas" class="tarjeta shadow-sm p-5 text-center {{ $resumen['total'] > 0 ? 'd-none' : '' }}">
        <i class="bi bi-chat-square-heart sin-resenas-icono"></i>
        <h5 class="fw-bold mt-3 mb-2">Aún no hay reseñas</h5>
        <p class="texto-suave mb-0">
            Cuando los vecinos califiquen un recorrido desde la app móvil, sus reseñas aparecerán aquí.
        </p>
    </div>

    <div id="conResenas" class="{{ $resumen['total'] > 0 ? '' : 'd-none' }}">

        {{-- ============ FILTROS ============ --}}
        <form id="filtrosResenas" class="tarjeta shadow-sm p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="buscar" class="form-label small fw-semibold mb-1">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="search" id="buscar" name="buscar" maxlength="100" class="form-control" placeholder="Buscar por ciudadano, zona o comentario">
                    </div>
                </div>
                <div class="col-12 col-lg-3">
                    <label for="zona" class="form-label small fw-semibold mb-1">Zona</label>
                    <select id="zona" name="zona_id" class="form-select">
                        <option value="">Todas las zonas</option>
                        @foreach ($zonas as $zona)
                            <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col col-lg-2">
                    <label for="calificacion" class="form-label small fw-semibold mb-1">Calificación</label>
                    <select id="calificacion" name="calificacion" class="form-select">
                        <option value="">Todas</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}">{{ $i }} {{ $i === 1 ? 'estrella' : 'estrellas' }}</option>
                        @endfor
                    </select>
                </div>
                {{-- Los filtros se aplican solos al cambiar; solo queda el botón de limpiar --}}
                <div class="col-auto col-lg-1 d-flex">
                    <button type="reset" class="btn btn-outline-neutro w-100" title="Limpiar filtros" aria-label="Limpiar filtros">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
        </form>

        {{-- ============ TABLA DE RESEÑAS ============ --}}
        <div class="tarjeta shadow-sm p-3 p-md-4">
            <div class="border-bottom pb-3 mb-3">
                <h5 class="fw-bold mb-1">Listado de reseñas</h5>
                <p class="texto-suave small mb-0">
                    Cada reseña corresponde a un recorrido calificado por un vecino desde la app móvil.
                </p>
            </div>

            <div class="table-responsive">
                <table id="tablaResenas" class="table table-hover tabla-panel align-middle w-100">
                    <thead>
                        <tr>
                            <th scope="col">Ciudadano</th>
                            <th scope="col">Zona</th>
                            <th scope="col">Recorrido</th>
                            <th scope="col">Calificación</th>
                            <th scope="col">Comentario</th>
                            <th scope="col">Fecha</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- ============ MODAL VER RESEÑA COMPLETA (botón del ojo) ============ --}}
    <x-modal-detalle id="modalResenaVer" titulo="Detalle de la reseña">
        <dl class="row mb-0">
            <dt class="col-sm-4">Ciudadano</dt>
            <dd class="col-sm-8" data-campo="ciudadano"></dd>
            <dt class="col-sm-4">Zona</dt>
            <dd class="col-sm-8" data-campo="zona"></dd>
            <dt class="col-sm-4">Recorrido</dt>
            <dd class="col-sm-8" data-campo="recorrido"></dd>
            <dt class="col-sm-4">Calificación</dt>
            <dd class="col-sm-8" data-campo="calificacion"></dd>
            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8" data-campo="fecha"></dd>
            <dt class="col-sm-12">Comentario</dt>
            <dd class="col-sm-12 mb-0 p-3 rounded bg-light" data-campo="comentario"></dd>
        </dl>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const texto = DataTable.render.text();
            const esc = (valor) => texto.display(valor ?? '');
            /** Para valores dentro de un atributo HTML (data-registro="..."). */
            const atributo = (valor) => String(valor).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const RUTA = @json(route('panel.resenas'));
            const formulario = document.getElementById('filtrosResenas');

            /** Estrellas llenas/medias/vacías para un promedio (p. ej. 4.5 → ★★★★½). */
            function estrellasDe(valor) {
                let html = '';
                for (let i = 1; i <= 5; i++) {
                    const clase = i <= Math.floor(valor) ? 'bi-star-fill' : (i - valor < 1 ? 'bi-star-half' : 'bi-star');
                    html += `<i class="bi ${clase}"></i>`;
                }
                return html;
            }

            function pintarResumen(resumen) {
                const valores = { ...resumen, promedio: Number(resumen.promedio).toFixed(1) };
                for (const [clave, valor] of Object.entries(valores)) {
                    document.querySelectorAll(`[data-tarjeta="${clave}"]`).forEach((e) => { e.textContent = valor; });
                }
                document.getElementById('estrellasPromedio').innerHTML = estrellasDe(Number(resumen.promedio));

                // Sin ninguna reseña: el mensaje reemplaza a los filtros y la tabla
                const hayResenas = resumen.total > 0;
                document.getElementById('sinResenas').classList.toggle('d-none', hayResenas);
                document.getElementById('conResenas').classList.toggle('d-none', !hayResenas);
            }

            const tabla = new DataTable('#tablaResenas', {
                data: [],
                order: [[5, 'desc']],
                pageLength: 20,
                lengthMenu: [20, 50, 100],
                // El buscador es el del formulario de filtros (busca en el servidor)
                layout: { topEnd: null },
                language: { ...T.idioma, emptyTable: 'Ninguna reseña coincide con los filtros.' },
                columns: [
                    { data: 'ciudadano', render: (valor, tipo) => tipo === 'display' ? `<span class="fw-semibold text-nowrap">${esc(valor)}</span>` : valor },
                    { data: 'zona', render: (valor, tipo) => tipo === 'display' ? `<span class="text-nowrap">${esc(valor)}</span>` : valor },
                    { data: 'recorrido', render: (valor, tipo) => {
                        if (tipo !== 'display') return valor ?? 'General';
                        if (!valor) return '<span class="etiqueta etiqueta-gris">General</span>';
                        // "25/11/2026 · Mañana" → fecha arriba y turno abajo
                        const [fecha, turno] = valor.split(' · ');
                        return `<div class="fw-semibold text-nowrap">${esc(fecha)}</div>${turno ? `<div class="small texto-suave">${esc(turno)}</div>` : ''}`;
                    } },
                    { data: 'calificacion', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estrellas" title="${valor} de 5">${estrellasDe(valor)}</span>` : valor },
                    { data: 'comentario', orderable: false, render: (valor, tipo) => tipo === 'display'
                        ? (valor ? `<div class="comentario-corto small" title="${atributo(valor)}">${esc(valor)}</div>` : '<span class="small texto-suave fst-italic">— sin comentario —</span>')
                        : (valor ?? '') },
                    { data: 'fecha', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="small text-nowrap">${esc(valor.mostrar)}</span>` : (tipo === 'sort' || tipo === 'type' ? valor.ordenar : valor.mostrar) },
                    { data: null, orderable: false, searchable: false, className: 'text-end', render: (_valor, tipo, fila) => {
                        if (tipo !== 'display') return '';
                        const registro = {
                            ciudadano: fila.ciudadano,
                            zona: fila.zona,
                            recorrido: fila.recorrido ?? 'General',
                            calificacion: `${fila.calificacion} de 5 estrellas`,
                            fecha: fila.fecha.mostrar,
                            comentario: fila.comentario || 'Sin comentario',
                        };
                        return `<button type="button" class="btn btn-sm btn-outline-oscuro" title="Ver detalle" aria-label="Ver detalle"
                                    data-ver="modalResenaVer" data-registro="${atributo(JSON.stringify(registro))}"><i class="bi bi-eye"></i></button>`;
                    } },
                ],
            });

            // Cada pedido lleva un número: si llega la respuesta de uno viejo (el usuario siguió
            // escribiendo), se descarta para no pisar la tabla con resultados desactualizados.
            let ultimoPedido = 0;

            async function cargar() {
                const numeroPedido = ++ultimoPedido;
                const filtros = new URLSearchParams(new FormData(formulario));
                [...filtros.keys()].forEach((clave) => { if (filtros.get(clave) === '') filtros.delete(clave); });
                try {
                    const datos = await T.pedirJson(filtros.size ? `${RUTA}?${filtros}` : RUTA);
                    if (numeroPedido !== ultimoPedido) return;
                    tabla.clear().rows.add(datos.data).draw();
                    pintarResumen(datos.resumen);
                } catch (error) {
                    if (numeroPedido === ultimoPedido) T.avisarError(error);
                }
            }

            // Filtrado automático: los combos al cambiar y el buscador al dejar de escribir
            let espera;
            document.getElementById('buscar').addEventListener('input', () => {
                clearTimeout(espera);
                espera = setTimeout(cargar, 350);
            });
            formulario.querySelectorAll('select').forEach((combo) => combo.addEventListener('change', cargar));

            // Enter en el buscador no recarga la página: filtra al momento
            formulario.addEventListener('submit', (evento) => {
                evento.preventDefault();
                clearTimeout(espera);
                cargar();
            });
            // "Limpiar filtros": se recarga después de que el navegador vacíe los campos
            formulario.addEventListener('reset', () => {
                clearTimeout(espera);
                setTimeout(cargar);
            });

            cargar();
        })();
    </script>
@endpush

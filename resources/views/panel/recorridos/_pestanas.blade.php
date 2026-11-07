{{-- Navegación interna del módulo Recorridos --}}
<ul class="nav nav-pills pestanas-recorridos gap-2 mb-4">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('panel.recorridos.index') ? 'active' : '' }}"
           href="{{ route('panel.recorridos.index') }}">
            <i class="bi bi-broadcast me-1"></i> Operación de hoy
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('panel.recorridos.historial', 'panel.recorridos.show') ? 'active' : '' }}"
           href="{{ route('panel.recorridos.historial') }}">
            <i class="bi bi-clock-history me-1"></i> Recorridos realizados
        </a>
    </li>
</ul>

@once
    @push('estilos')
        <style>
            .pestanas-recorridos .nav-link {
                color: #0F172A;
                background: #fff;
                border: 1px solid #E2E8F0;
                border-radius: 0.6rem;
                font-weight: 600;
            }

            .pestanas-recorridos .nav-link:hover {
                border-color: #16A34A;
                color: #16A34A;
            }

            .pestanas-recorridos .nav-link.active {
                background: #16A34A;
                border-color: #16A34A;
                color: #fff;
            }
        </style>
    @endpush
@endonce

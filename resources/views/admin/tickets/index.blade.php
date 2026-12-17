@extends('components.layouts.admin')

@section('title', 'Gestión de Tickets - TRANSDRIZA')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Sección Superior: Indicadores Rápidos (KPIs) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- KPI 1 -->
        <div class="bg-surface-card p-4 rounded-xl border border-surface-border flex items-center justify-between shadow-xs">
            <div class="flex flex-col">
                <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider">TOTAL TICKETS ACTIVOS</span>
                <span id="total-activos-kpi" class="text-2xl font-bold text-on-surface mt-1">{{ $totalActivos ?? 0 }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[26px]">confirmation_number</span>
            </div>
        </div>
        <!-- KPI 2 -->
        <div class="bg-surface-card p-4 rounded-xl border border-surface-border flex items-center justify-between shadow-xs">
            <div class="flex flex-col">
                <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider">TIEMPO PROMEDIO RESOLUCIÓN</span>
                <span class="text-2xl font-bold text-on-surface mt-1">1h 42m</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-teal-50 flex items-center justify-center text-accent-teal">
                <span class="material-symbols-outlined text-[26px]">timer</span>
            </div>
        </div>
    </div>

    <!-- Cabecera de Página -->
    <div class="bg-surface-card rounded-xl p-5 border border-surface-border shadow-xs flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-on-surface tracking-tight">Gestión de tickets de soporte técnico</h1>
                <p class="text-xs text-text-secondary mt-0.5">Control operativo, tiempos de SLA y atención en patios industriales</p>
            </div>
        </div>

        <!-- Barra de Filtros -->
        <form id="filter-form" action="{{ route('admin.tickets.index') }}" method="GET" class="bg-surface-subtle/70 border border-surface-border rounded-lg p-3 flex flex-col gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-center">
                
                <!-- 1. Buscador -->
                <div class="relative lg:col-span-2">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-secondary text-[18px]">search</span>
                    <input id="search-input" name="search" value="{{ request('search') }}" 
                           class="w-full pl-9 pr-3 py-2 bg-surface-card border border-surface-border rounded-lg text-sm text-on-surface focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs" 
                           placeholder="Buscar por folio, título o solicitante..." type="text" />
                </div>

                <!-- 2. Filtro Patio -->
                <div>
                    <select name="patio_id" class="w-full px-3 py-2 bg-surface-card border border-surface-border rounded-lg text-sm text-on-surface focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs cursor-pointer">
                        <option value="">🏢 Todos los Patios</option>
                        @foreach($patios as $patio)
                            <option value="{{ $patio->id_patio }}" {{ request('patio_id') == $patio->id_patio ? 'selected' : '' }}>{{ $patio->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Filtro Prioridad -->
                <div>
                    <select name="prioridad_id" class="w-full px-3 py-2 bg-surface-card border border-surface-border rounded-lg text-sm text-on-surface focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs cursor-pointer">
                        <option value="">⚡ Prioridad: Todas</option>
                        @foreach($prioridades as $prio)
                            <option value="{{ $prio->id_prioridad }}" {{ request('prioridad_id') == $prio->id_prioridad ? 'selected' : '' }}>{{ $prio->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Filtro Estado -->
                <div>
                    <select name="estado_id" class="w-full px-3 py-2 bg-surface-card border border-surface-border rounded-lg text-sm text-on-surface focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs cursor-pointer">
                        <option value="">📌 Estado: Todos</option>
                        @foreach($estadosList as $est)
                            <option value="{{ $est->id_estado }}" {{ request('estado_id') == $est->id_estado ? 'selected' : '' }}>{{ $est->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Botones y Estado -->
            <div class="flex items-center justify-between text-xs">
                <span class="text-text-secondary flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">info</span>
                    Los filtros se aplican automáticamente
                </span>
                
                <div class="flex items-center gap-2">
                    <button type="button" id="btn-limpiar" class="inline-flex items-center gap-1 text-text-secondary hover:text-accent-red font-medium transition-colors bg-white border border-surface-border px-3 py-1.5 rounded-lg shadow-sm">
                        <span class="material-symbols-outlined text-[16px]">filter_alt_off</span> Limpiar filtros
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Barra de la vista de una sola sección (aparece con "Ver todos") -->
    <div id="vista-seccion" class="hidden items-center justify-between bg-surface-card rounded-xl px-4 py-3 border border-surface-border shadow-xs">
        <div class="flex items-center gap-2">
            <span id="vista-seccion-punto" class="w-2.5 h-2.5 rounded-full"></span>
            <span id="vista-seccion-titulo" class="font-bold text-sm uppercase tracking-wide text-on-surface"></span>
            <span id="vista-seccion-total" class="px-2 py-0.5 rounded-full font-bold text-xs"></span>
        </div>
        <button type="button" id="btn-volver-tablero" class="inline-flex items-center gap-1 text-xs font-semibold text-primary bg-surface-subtle hover:bg-primary hover:text-white transition-colors border border-surface-border px-3 py-1.5 rounded-lg">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span> Volver al tablero
        </button>
    </div>

    <!-- Tablero Kanban (se pinta con JavaScript) -->
    <div id="kanban-container" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start transition-opacity duration-300"></div>
</div>

<!-- SCRIPT: TABLERO, FILTROS AJAX Y "VER TODOS" POR SECCIÓN -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filter-form');
    const searchInput = document.getElementById('search-input');
    const selectEstado = form.querySelector('select[name="estado_id"]');
    const kanbanContainer = document.getElementById('kanban-container');
    const kpiActivos = document.getElementById('total-activos-kpi');
    const btnLimpiar = document.getElementById('btn-limpiar');
    const barraSeccion = document.getElementById('vista-seccion');
    const btnVolver = document.getElementById('btn-volver-tablero');

    const POR_COLUMNA = 5;      // tickets visibles por columna en el tablero
    const POR_PAGINA = 24;      // tickets que se agregan con "Mostrar más" en la vista de sección

    const ESTADOS = {
        'Nuevo':       { bg: 'bg-primary',     badge: 'bg-blue-100 text-primary' },
        'En Progreso': { bg: 'bg-amber-500',   badge: 'bg-amber-100 text-amber-700' },
        'Resuelto':    { bg: 'bg-emerald-500', badge: 'bg-emerald-100 text-emerald-700' },
        'Cerrado':     { bg: 'bg-slate-500',   badge: 'bg-slate-100 text-slate-700' }
    };
    // nombre del estado -> id_estado (para el filtro)
    const ID_ESTADO = @json($estadosList->pluck('id_estado', 'nombre'));
    const NOMBRE_ESTADO = Object.fromEntries(Object.entries(ID_ESTADO).map(([n, id]) => [String(id), n]));

    let datos = @json($ticketsPorEstado);
    let visiblesSeccion = POR_PAGINA;

    // ---------- Utilidades ----------
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const rtf = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });
    function haceCuanto(fecha) {
        const seg = (new Date(fecha) - new Date()) / 1000;
        const pasos = [[60, 'second'], [60, 'minute'], [24, 'hour'], [7, 'day'], [4.345, 'week'], [12, 'month'], [Infinity, 'year']];
        let v = seg;
        for (const [div, unidad] of pasos) {
            if (Math.abs(v) < div) return rtf.format(Math.round(v), unidad);
            v /= div;
        }
    }
    function colorPrioridad(nombre) {
        const n = String(nombre || '').toUpperCase();
        if (n === 'CRÍTICA' || n === 'CRITICA') return ['bg-red-600', 'bg-red-100 text-accent-red'];
        if (n === 'ALTA')  return ['bg-amber-500', 'bg-amber-100 text-amber-700'];
        if (n === 'MEDIA') return ['bg-blue-500', 'bg-blue-100 text-blue-700'];
        return ['bg-gray-400', 'bg-gray-100 text-gray-700'];
    }

    function tarjeta(ticket) {
        const [barra, badge] = colorPrioridad(ticket.prioridad?.nombre);
        const desc = ticket.descripcion || '';
        return `
            <div class="bg-surface-card rounded-lg p-3.5 border border-surface-border shadow-xs relative overflow-hidden group hover:shadow-md transition-shadow">
                <div class="absolute left-0 top-0 bottom-0 w-1 ${barra}"></div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono text-xs font-bold text-primary">${esc(ticket.folio)}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase ${badge}">${esc(ticket.prioridad?.nombre || 'N/A')}</span>
                </div>
                <h3 class="font-bold text-sm text-on-surface leading-snug mb-2 group-hover:text-primary transition-colors">
                    ${esc(desc.length > 60 ? desc.substring(0, 60) + '...' : desc)}
                </h3>
                <div class="space-y-1 mb-3 text-xs text-text-secondary">
                    <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px]">location_on</span><span class="truncate">${esc(ticket.patio?.nombre || 'Sin Patio')}</span></div>
                    <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px]">person</span><span class="truncate">${esc(ticket.usuario?.nombre_completo || 'Sin usuario')}</span></div>
                    <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px]">schedule</span><span>${haceCuanto(ticket.fecha_creacion)}</span></div>
                </div>
                <div class="pt-2 border-t border-surface-border flex items-center justify-between">
                    <span class="inline-flex items-center gap-1 text-[11px] text-text-secondary font-medium"><span class="material-symbols-outlined text-[14px]">category</span> ${esc(ticket.categoria?.nombre || 'Sin cat')}</span>
                    <a href="/admin/tickets/${ticket.id_ticket}" class="px-2.5 py-1 rounded bg-surface-subtle text-primary hover:bg-primary hover:text-white transition-colors text-xs font-semibold flex items-center gap-1">
                        <span>Ver detalle</span><span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    </a>
                </div>
            </div>`;
    }

    const vacio = `<div class="text-center py-8 text-xs text-gray-400 border-2 border-dashed border-gray-200 rounded-lg col-span-full">No hay tickets en este estado.</div>`;

    // ---------- Vista tablero: 4 columnas con 5 tickets cada una ----------
    function pintarTablero() {
        barraSeccion.classList.add('hidden');
        barraSeccion.classList.remove('flex');
        kanbanContainer.className = 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start transition-opacity duration-300';

        kanbanContainer.innerHTML = Object.keys(ESTADOS).map(estado => {
            const color = ESTADOS[estado];
            const tickets = datos[estado] || [];
            const restantes = tickets.length - POR_COLUMNA;
            const botonVerTodos = restantes > 0 ? `
                <button type="button" data-ver-todos="${esc(estado)}"
                        class="w-full py-2 rounded-lg border border-dashed border-surface-border text-xs font-semibold text-primary hover:bg-primary hover:text-white hover:border-primary transition-colors flex items-center justify-center gap-1">
                    Ver todos (${tickets.length}) <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </button>` : '';
            return `
                <div class="bg-surface-subtle rounded-xl p-3 border border-surface-border flex flex-col gap-3">
                    <div class="flex items-center justify-between px-1 py-0.5">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full ${color.bg}"></span>
                            <span class="font-bold text-xs uppercase tracking-wide text-on-surface">${estado}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full ${color.badge} font-bold text-xs">${tickets.length}</span>
                    </div>
                    <div class="flex flex-col gap-3">${tickets.length ? tickets.slice(0, POR_COLUMNA).map(tarjeta).join('') : vacio}</div>
                    ${botonVerTodos}
                </div>`;
        }).join('');
    }

    // ---------- Vista de una sola sección: todos sus tickets a lo ancho ----------
    function pintarSeccion(estado) {
        const color = ESTADOS[estado] || { bg: 'bg-gray-400', badge: 'bg-gray-100 text-gray-700' };
        const tickets = datos[estado] || [];

        barraSeccion.classList.remove('hidden');
        barraSeccion.classList.add('flex');
        document.getElementById('vista-seccion-punto').className = `w-2.5 h-2.5 rounded-full ${color.bg}`;
        document.getElementById('vista-seccion-titulo').textContent = estado;
        const total = document.getElementById('vista-seccion-total');
        total.className = `px-2 py-0.5 rounded-full font-bold text-xs ${color.badge}`;
        total.textContent = tickets.length;

        kanbanContainer.className = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-start transition-opacity duration-300';
        const botonMas = tickets.length > visiblesSeccion ? `
            <button type="button" id="btn-mostrar-mas" class="col-span-full mx-auto px-4 py-2 rounded-lg border border-surface-border bg-surface-card text-xs font-semibold text-primary hover:bg-primary hover:text-white transition-colors">
                Mostrar más (${tickets.length - visiblesSeccion} restantes)
            </button>` : '';
        kanbanContainer.innerHTML = (tickets.length ? tickets.slice(0, visiblesSeccion).map(tarjeta).join('') : vacio) + botonMas;
    }

    function pintar() {
        const estado = NOMBRE_ESTADO[selectEstado.value];
        if (estado) pintarSeccion(estado); else pintarTablero();
    }

    // ---------- Petición AJAX con los filtros ----------
    function fetchTickets() {
        const params = new URLSearchParams(new FormData(form)).toString();
        kanbanContainer.style.opacity = '0.5';

        fetch(`${form.action}?${params}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                kpiActivos.innerText = data.totalActivos;
                datos = data.ticketsPorEstado || {};
                visiblesSeccion = POR_PAGINA;
                pintar();
                history.replaceState(null, '', `${form.action}${params ? '?' + params : ''}`);
            })
            .catch(error => console.error('Error:', error))
            .finally(() => { kanbanContainer.style.opacity = '1'; });
    }

    // "Ver todos" de una columna y "Mostrar más" (delegación de eventos)
    kanbanContainer.addEventListener('click', function(e) {
        const verTodos = e.target.closest('[data-ver-todos]');
        if (verTodos) {
            selectEstado.value = ID_ESTADO[verTodos.dataset.verTodos] ?? '';
            fetchTickets();
            window.scrollTo({ top: form.getBoundingClientRect().top + window.scrollY - 90, behavior: 'smooth' });
            return;
        }
        if (e.target.closest('#btn-mostrar-mas')) {
            visiblesSeccion += POR_PAGINA;
            pintar();
        }
    });

    btnVolver.addEventListener('click', function() {
        selectEstado.value = '';
        fetchTickets();
    });

    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); fetchTickets(); }
    });

    form.querySelectorAll('select').forEach(select => select.addEventListener('change', fetchTickets));

    btnLimpiar.addEventListener('click', function() {
        searchInput.value = '';
        form.querySelectorAll('select').forEach(select => { select.value = ''; });
        fetchTickets();
    });

    pintar();
});
</script>
@endsection

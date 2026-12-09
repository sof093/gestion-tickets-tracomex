{{-- ================= DESGLOSE EJECUTIVO POR PATIO ================= --}}
@php
    $iconosTipo = ['Terminal Automotriz' => 'directions_boat', 'Patio de Maniobras' => 'local_shipping'];
@endphp
<div class="rep-card bg-white rounded-xl border border-surface-border shadow-sm overflow-hidden" x-data="detallePatio()" @abrir-patio.window="abrir($event.detail)">
    <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-on-surface">Desglose ejecutivo por patio operativo</h2>
            <p class="text-xs text-text-secondary">Métricas de respuesta técnica, severidad y cumplimiento de Grupo TRACOMEX</p>
        </div>
        <div class="no-print flex items-center gap-2">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-[18px]">search</span>
                <input type="text" x-model="filtro" placeholder="Filtrar patio..."
                       class="pl-9 pr-3 py-2 w-56 bg-surface-subtle border border-surface-border rounded-lg text-sm focus:ring-2 focus:ring-primary focus:outline-none">
            </div>
            <button type="button" onclick="descargarCsvPatios()" title="Descargar CSV"
                    class="w-9 h-9 flex items-center justify-center rounded-lg border border-surface-border text-primary hover:bg-surface-subtle">
                <span class="material-symbols-outlined text-[20px]">download</span>
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table id="tablaPatios" class="w-full text-sm">
            <thead class="bg-surface-subtle text-[11px] font-bold uppercase tracking-wider text-text-secondary">
                <tr>
                    <th class="px-5 py-3 text-left">Patio / centro logístico</th>
                    <th class="px-3 py-3 text-center">Tickets totales</th>
                    <th class="px-3 py-3 text-center">Críticos</th>
                    <th class="px-3 py-3 text-center">En progreso</th>
                    <th class="px-3 py-3 text-center">Resueltos</th>
                    <th class="px-3 py-3 text-center">MTTR promedio</th>
                    <th class="px-3 py-3 text-left">Cumplimiento SLA</th>
                    <th class="px-3 py-3 text-center">Tendencia</th>
                    <th class="px-3 py-3 text-center no-print">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($patios as $p)
                    <tr data-buscar="{{ mb_strtolower($p->nombre.' '.$p->ciudad) }}"
                        x-show="filtro === '' || $el.dataset.buscar.includes(filtro.toLowerCase())"
                        class="hover:bg-surface-subtle/60">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">{{ $iconosTipo[$p->tipo] ?? 'warehouse' }}</span>
                                </div>
                                <div>
                                    <p class="font-bold text-on-surface">{{ $p->nombre }}</p>
                                    <p class="text-[11px] text-text-secondary">{{ $p->tipo }} · {{ $p->ciudad }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center font-bold text-on-surface">{{ $p->total }}</td>
                        <td class="px-3 py-3 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-700">{{ $p->criticos }}</span></td>
                        <td class="px-3 py-3 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-700">{{ $p->en_progreso }}</span></td>
                        <td class="px-3 py-3 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-700">{{ $p->resueltos }}</span></td>
                        <td class="px-3 py-3 text-center font-mono text-xs text-on-surface">{{ $fmt($p->mttr) }}</td>
                        <td class="px-3 py-3">
                            @if($p->sla !== null)
                                @php $ok = $p->sla >= $kpis['meta_sla']; @endphp
                                <div class="flex items-center gap-2">
                                    <div class="w-24 h-2 rounded-full bg-surface-subtle overflow-hidden">
                                        <div class="h-full rounded-full {{ $ok ? 'bg-primary' : 'bg-red-500' }}" style="width: {{ $p->sla }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold {{ $ok ? 'text-primary' : 'text-red-600' }}">{{ $p->sla }}%</span>
                                </div>
                            @else
                                <span class="text-xs text-text-secondary">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center">
                            @if($p->tendencia === 'up')
                                <span class="material-symbols-outlined text-[20px] text-emerald-600" title="Mejoró vs periodo anterior">trending_up</span>
                            @elseif($p->tendencia === 'down')
                                <span class="material-symbols-outlined text-[20px] text-red-600" title="Empeoró vs periodo anterior">trending_down</span>
                            @else
                                <span class="material-symbols-outlined text-[20px] text-text-secondary" title="Sin cambio">trending_flat</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center no-print">
                            <button type="button" title="Ver tickets del patio en este periodo"
                                    @click="abrir('{{ route('admin.reportes.patio', $p->id_patio) }}')"
                                    @disabled($p->total === 0)
                                    class="inline-flex w-8 h-8 items-center justify-center rounded-lg text-text-secondary hover:text-primary hover:bg-surface-subtle disabled:opacity-30 disabled:cursor-not-allowed">
                                <span class="material-symbols-outlined text-[20px]">visibility</span>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- ===== MODAL: TICKETS DEL PATIO SELECCIONADO (SOLO EL PERIODO DEL REPORTE) ===== --}}
    <div x-show="abierto" x-cloak x-transition.opacity @keydown.escape.window="abierto = false"
         class="no-print fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @click.self="abierto = false">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-5xl max-h-[85vh] flex flex-col">
            <div class="px-5 py-4 border-b border-surface-border flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-bold text-on-surface" x-text="'Patio ' + titulo"></h3>
                    <p class="text-xs text-text-secondary">
                        Tickets del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}
                        · <span x-text="tickets.length"></span> registro(s)
                    </p>
                </div>
                <button type="button" @click="abierto = false" class="text-text-secondary hover:text-on-surface">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="overflow-y-auto flex-1 min-h-0">
                <p x-show="cargando" class="p-6 text-sm text-text-secondary">Cargando tickets...</p>
                <p x-show="error" class="p-6 text-sm text-red-600" x-text="error"></p>
                <table x-show="!cargando && !error" class="w-full text-sm">
                    <thead class="bg-surface-subtle text-[11px] font-bold uppercase tracking-wider text-text-secondary sticky top-0">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Folio</th>
                            <th class="px-4 py-2.5 text-left">Fecha</th>
                            <th class="px-4 py-2.5 text-left">Falla</th>
                            <th class="px-4 py-2.5 text-left">Reportó</th>
                            <th class="px-4 py-2.5 text-left">Prioridad</th>
                            <th class="px-4 py-2.5 text-left">Estado</th>
                            <th class="px-4 py-2.5 text-center">Resolución</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="t in tickets" :key="t.id">
                            <tr class="hover:bg-surface-subtle/60">
                                <td class="px-4 py-2.5">
                                    <a :href="urlTicket.replace('__ID__', t.id)" class="font-bold text-primary hover:underline" x-text="t.folio"></a>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-text-secondary whitespace-nowrap" x-text="t.fecha"></td>
                                <td class="px-4 py-2.5 text-on-surface" x-text="t.falla"></td>
                                <td class="px-4 py-2.5 text-xs text-text-secondary" x-text="t.usuario"></td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold" :class="colorPrioridad[t.color] || 'bg-gray-100 text-gray-600'" x-text="t.prioridad"></span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-on-surface" x-text="t.estado"></td>
                                <td class="px-4 py-2.5 text-center text-xs font-mono whitespace-nowrap"
                                    :class="t.en_sla === null ? 'text-text-secondary' : (t.en_sla ? 'text-emerald-700' : 'text-red-600 font-bold')"
                                    :title="t.en_sla === null ? 'Sin resolver' : (t.en_sla ? 'Dentro del SLA' : 'Fuera del SLA')"
                                    x-text="t.resolucion"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>[x-cloak]{display:none !important;}</style>
<script>
    // Modal "Ver": carga solo los tickets del patio seleccionado en el periodo del reporte
    function detallePatio() {
        return {
            filtro: '',
            abierto: false,
            cargando: false,
            error: '',
            titulo: '',
            tickets: [],
            urlTicket: @json(route('admin.tickets.show', '__ID__')),
            colorPrioridad: {
                red: 'bg-red-100 text-red-700', amber: 'bg-amber-100 text-amber-700',
                blue: 'bg-blue-100 text-primary', gray: 'bg-slate-100 text-slate-700'
            },
            abrir(url) {
                this.abierto = true;
                this.cargando = true;
                this.error = '';
                this.tickets = [];
                this.titulo = '';
                const params = new URLSearchParams({ desde: @json($desde->format('Y-m-d')), hasta: @json($hasta->format('Y-m-d')) });
                fetch(`${url}?${params}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.ok ? r.json() : Promise.reject(r.status))
                    .then(data => { this.titulo = data.patio; this.tickets = data.tickets; })
                    .catch(() => { this.error = 'No se pudieron cargar los tickets del patio.'; })
                    .finally(() => { this.cargando = false; });
            }
        };
    }

    // Descarga la tabla de patios como CSV (abre bien en Excel)
    function descargarCsvPatios() {
        const datos = @json($patios->values());
        const fmt = m => m === null ? '' : Math.round(m);
        const filas = [['Patio', 'Ciudad', 'Tipo', 'Tickets', 'Criticos', 'En progreso', 'Resueltos', 'MTTR (min)', 'SLA %']]
            .concat(datos.map(p => [p.nombre, p.ciudad, p.tipo, p.total, p.criticos, p.en_progreso, p.resueltos, fmt(p.mttr), p.sla ?? '']));
        const csv = '﻿' + filas.map(f => f.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
        a.download = 'reporte_patios_{{ $desde->format('Ymd') }}_{{ $hasta->format('Ymd') }}.csv';
        a.click();
    }
</script>

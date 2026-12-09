{{-- ================= KPIs SUPERIORES ================= --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">

    {{-- Volumen --}}
    <div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-text-secondary">Volumen del periodo</p>
                <p class="text-sm font-semibold text-on-surface mt-0.5">Total de tickets generados</p>
            </div>
            <div class="w-11 h-11 rounded-lg bg-blue-50 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[24px]">confirmation_number</span>
            </div>
        </div>
        <p class="text-4xl font-extrabold text-on-surface mt-3">{{ number_format($kpis['total']) }}</p>
        <p class="text-xs mt-2 flex items-center gap-1 {{ ($kpis['variacion_total'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
            @if($kpis['variacion_total'] === null)
                <span class="text-text-secondary">Sin datos del periodo anterior</span>
            @else
                <span class="material-symbols-outlined text-[16px]">{{ $kpis['variacion_total'] >= 0 ? 'trending_up' : 'trending_down' }}</span>
                {{ $kpis['variacion_total'] > 0 ? '+' : '' }}{{ $kpis['variacion_total'] }}%
                <span class="text-text-secondary">vs periodo anterior</span>
            @endif
        </p>
    </div>

    {{-- Cumplimiento SLA --}}
    @php $okSla = $kpis['sla'] !== null && $kpis['sla'] >= $kpis['meta_sla']; @endphp
    <div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-text-secondary">Eficacia operativa</p>
                <p class="text-sm font-semibold text-on-surface mt-0.5">Cumplimiento SLA</p>
            </div>
            <div class="w-11 h-11 rounded-lg {{ $okSla ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600' }} flex items-center justify-center">
                <span class="material-symbols-outlined text-[24px]">verified</span>
            </div>
        </div>
        <p class="text-4xl font-extrabold mt-3 {{ $okSla ? 'text-emerald-700' : 'text-red-600' }}">
            {{ $kpis['sla'] !== null ? $kpis['sla'].'%' : '—' }}
        </p>
        <p class="text-xs mt-2 flex items-center gap-1 text-text-secondary">
            <span class="material-symbols-outlined text-[16px]">{{ $okSla ? 'check_circle' : 'error' }}</span>
            Meta institucional: &gt; {{ number_format($kpis['meta_sla'], 1) }}%
        </p>
    </div>

    {{-- MTTR --}}
    <div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-text-secondary">Respuesta técnica</p>
                <p class="text-sm font-semibold text-on-surface mt-0.5">Tiempo promedio de resolución (MTTR)</p>
            </div>
            <div class="w-11 h-11 rounded-lg bg-blue-50 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[24px]">timer</span>
            </div>
        </div>
        <p class="text-4xl font-extrabold text-accent-teal mt-3">{{ $fmt($kpis['mttr']) }}</p>
        <p class="text-xs mt-2 flex items-center gap-1 text-text-secondary">
            @if($kpis['dif_mttr'] !== null)
                <span class="material-symbols-outlined text-[16px] {{ $kpis['dif_mttr'] <= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                    {{ $kpis['dif_mttr'] <= 0 ? 'arrow_downward' : 'arrow_upward' }}
                </span>
                {{ $kpis['dif_mttr'] <= 0 ? '-' : '+' }}{{ $fmt(abs($kpis['dif_mttr'])) }} vs periodo anterior
            @else
                Sin datos del periodo anterior
            @endif
        </p>
    </div>
</div>

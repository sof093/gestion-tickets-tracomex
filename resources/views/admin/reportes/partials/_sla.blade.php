{{-- ================= TIEMPOS DE RESOLUCIÓN VS SLA ================= --}}
@php
    $barra = ['red' => 'bg-red-600', 'amber' => 'bg-amber-600', 'blue' => 'bg-primary', 'gray' => 'bg-slate-600'];
    $punto = ['red' => 'bg-red-600', 'amber' => 'bg-amber-600', 'blue' => 'bg-primary', 'gray' => 'bg-slate-600'];
    $saludable = $kpis['sla'] !== null && $kpis['sla'] >= $kpis['meta_sla'];
@endphp
<div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm h-full flex flex-col">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="font-bold text-on-surface">Tiempos de resolución y desempeño</h2>
            <p class="text-xs text-text-secondary">Tiempo real promedio contra el SLA de cada prioridad</p>
        </div>
        <span class="text-[10px] font-bold uppercase px-3 py-1.5 rounded-full whitespace-nowrap
                     {{ $saludable ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
            {{ $saludable ? 'Cumplimiento saludable' : 'Cumplimiento en riesgo' }}
        </span>
    </div>

    <div class="mt-4 space-y-4 flex-1">
        @foreach($sla as $s)
            @php $excedido = $s->holgura !== null && $s->holgura < 0; @endphp
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1.5">
                    <span class="flex items-center gap-2 font-bold text-on-surface">
                        <span class="w-2.5 h-2.5 rounded-full {{ $punto[$s->color] ?? 'bg-gray-500' }}"></span>
                        {{ ucfirst(mb_strtolower($s->nombre)) }}
                        <span class="font-normal text-text-secondary">({{ $s->resueltos }} resueltos)</span>
                    </span>
                    <span class="flex items-center gap-3">
                        <span class="text-on-surface">Real: <b>{{ $fmt($s->real_resolucion) }}</b></span>
                        <span class="text-text-secondary">SLA: {{ $fmt($s->sla_resolucion) }}</span>
                        @if($s->holgura !== null)
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $excedido ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $excedido ? 'Excedido '.abs($s->holgura).'%' : '+'.$s->holgura.'% holgura' }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-gray-100 text-gray-500">Sin datos</span>
                        @endif
                    </span>
                </div>
                <div class="h-2.5 rounded-full bg-surface-subtle overflow-hidden">
                    <div class="h-full rounded-full {{ $excedido ? 'bg-red-600' : ($barra[$s->color] ?? 'bg-gray-500') }}"
                         style="width: {{ $s->avance }}%"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 pt-3 border-t border-gray-100 grid grid-cols-2 gap-3 text-xs text-text-secondary">
        <span>Tiempo promedio de respuesta (asignación): <b class="text-on-surface whitespace-nowrap">{{ $fmt($kpis['respuesta_prom']) }}</b></span>
        <span class="text-right">Periodo: <b class="text-on-surface">{{ $desde->format('d/m/Y') }} – {{ $hasta->format('d/m/Y') }}</b></span>
    </div>
</div>

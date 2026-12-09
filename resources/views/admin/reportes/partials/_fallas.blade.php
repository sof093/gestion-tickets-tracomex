{{-- ================= TOP 5 FALLAS MÁS COMUNES ================= --}}
@php
    // Ícono según el prefijo del código de falla (RED = redes, SOF = software)
    $icono = fn ($codigo) => match (substr((string) $codigo, 0, 3)) {
        'RED' => 'lan', 'SOF' => 'desktop_windows', 'HAR' => 'memory', 'IMP' => 'print', default => 'build',
    };
    $coloresBarra = ['bg-primary', 'bg-accent-teal', 'bg-slate-600', 'bg-slate-500', 'bg-slate-400'];
    $sumaTop = $topFallas->sum('porcentaje');
@endphp
<div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm h-full flex flex-col">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="font-bold text-on-surface">Top {{ max($topFallas->count(), 1) }} frecuencia por falla</h2>
            <p class="text-xs text-text-secondary">Fallas con mayor recurrencia técnica</p>
        </div>
        <span class="material-symbols-outlined text-[22px] text-text-secondary">handyman</span>
    </div>

    <div class="mt-4 space-y-2.5 flex-1">
        @forelse($topFallas as $i => $f)
            <div class="bg-surface-subtle rounded-lg px-3 py-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-sm font-bold text-on-surface min-w-0">
                        <span class="material-symbols-outlined text-[18px] text-primary">{{ $icono($f->codigo) }}</span>
                        <span class="truncate">{{ $i + 1 }}. {{ $f->nombre }}</span>
                    </span>
                    <span class="text-sm font-bold whitespace-nowrap {{ $i === 0 ? 'text-primary' : 'text-on-surface' }}">{{ $f->total }} eventos</span>
                </div>
                <div class="h-1.5 rounded-full bg-white mt-2 overflow-hidden">
                    <div class="h-full rounded-full {{ $coloresBarra[$i] ?? 'bg-slate-400' }}" style="width: {{ $f->barra }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-text-secondary mt-1">
                    <span>{{ $f->grupo }}{{ $f->codigo ? ' · '.$f->codigo : '' }}</span>
                    <span>{{ $f->porcentaje }}% del total</span>
                </div>
            </div>
        @empty
            <p class="text-sm text-text-secondary">Sin fallas registradas en el periodo.</p>
        @endforelse
    </div>

    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-text-secondary">
        <span>
            {{ $topFallas->count() === 1 ? 'Esta falla concentra' : 'Estas '.$topFallas->count().' fallas concentran' }}
            el {{ round($sumaTop, 1) }}% de los tickets
        </span>
        <span class="material-symbols-outlined text-[18px] text-emerald-600">check_circle</span>
    </div>
</div>

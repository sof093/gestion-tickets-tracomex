{{-- ================= DISTRIBUCIÓN POR ESTADO ================= --}}
@php
    $coloresEstado = ['Resuelto' => 'bg-primary', 'Cerrado' => 'bg-accent-teal', 'En Progreso' => 'bg-amber-500', 'Nuevo' => 'bg-accent-light'];
@endphp
<div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm h-full flex flex-col">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="font-bold text-on-surface">Distribución por estado</h2>
            <p class="text-xs text-text-secondary">Corte de los {{ number_format($kpis['total']) }} tickets del periodo</p>
        </div>
        <span class="text-[10px] font-bold uppercase px-2 py-1 rounded bg-surface-subtle text-primary">En vivo</span>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-5 mt-4 flex-1">
        <div class="relative w-44 h-44 flex-shrink-0">
            <canvas id="chartEstados"></canvas>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <span class="text-3xl font-extrabold text-on-surface">{{ number_format($kpis['total']) }}</span>
                <span class="text-[10px] font-bold uppercase tracking-wider text-text-secondary">Tickets</span>
            </div>
        </div>

        <div class="flex-1 w-full space-y-2">
            @foreach($estados as $e)
                <div class="flex items-center justify-between bg-surface-subtle rounded-lg px-3 py-2">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-sm {{ $coloresEstado[$e->nombre] ?? 'bg-gray-400' }}"></span>
                        <span class="text-sm text-on-surface">{{ $e->nombre }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-sm font-bold text-on-surface">{{ $e->total }}</span>
                        <span class="block text-[10px] text-text-secondary">({{ $e->porcentaje }}%)</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
        <span class="flex items-center gap-1 text-text-secondary">
            <span class="material-symbols-outlined text-[16px]">info</span>
            {{ $kpis['sin_asignar'] }} tickets sin técnico asignado
        </span>
        <a href="{{ route('admin.tickets.index') }}" class="no-print font-bold text-primary hover:underline">Ver tickets</a>
    </div>
</div>

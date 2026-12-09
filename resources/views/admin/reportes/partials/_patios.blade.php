{{-- ================= VOLUMEN DE TICKETS POR PATIO ================= --}}
@php $lider = $patios->first(); @endphp
<div class="rep-card bg-white rounded-xl p-5 border border-surface-border shadow-sm h-full flex flex-col">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="font-bold text-on-surface">Volumen de tickets por patio operativo</h2>
            <p class="text-xs text-text-secondary">Carga técnica por nodo logístico</p>
        </div>
        <span class="flex items-center gap-1.5 text-xs text-text-secondary">
            <span class="w-2.5 h-2.5 rounded-full bg-primary"></span> Volumen real
        </span>
    </div>

    <div class="relative h-72 min-h-[18rem] mt-4">
        <canvas id="chartPatios"></canvas>
    </div>

    @if($lider && $lider->total > 0)
        <div class="mt-4 rounded-lg bg-surface-subtle px-4 py-3 flex items-center justify-between gap-3 text-xs">
            <p class="text-on-surface">
                <b>Patio {{ $lider->nombre }}:</b> mayor volumen del periodo con {{ $lider->total }} tickets
                ({{ $lider->porcentaje }}% del total){{ $lider->criticos ? ', '.$lider->criticos.' de ellos críticos' : '' }}.
            </p>
            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('abrir-patio', { detail: @js(route('admin.reportes.patio', $lider->id_patio)) }))"
                    class="no-print flex items-center gap-1 font-bold text-primary whitespace-nowrap hover:underline">
                Ver tickets <span class="material-symbols-outlined text-[16px]">visibility</span>
            </button>
        </div>
    @endif
</div>

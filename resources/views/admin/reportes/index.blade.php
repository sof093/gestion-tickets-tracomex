<!-- reportes/index.blade.php -->
@extends('components.layouts.admin')

@section('title', 'Reportes y Métricas - Grupo TRACOMEX')

@section('content')
@php
    // Formatea minutos como "1h 48m" (disponible también en los partials)
    $fmt = fn ($min) => \App\Services\ReporteService::formatoMinutos($min);
@endphp

<style>
    /* ===== Estilos de impresión / Guardar como PDF ===== */
    @media print {
        aside, header, footer, .no-print { display: none !important; }
        body { background: #fff !important; }
        body > div { margin-left: 0 !important; transition: none !important; }
        main { padding: 0 !important; }
        .print-only { display: block !important; }
        .rep-card { break-inside: avoid; box-shadow: none !important; }
        @page { size: A4 landscape; margin: 12mm; }
    }
    .print-only { display: none; }
</style>

{{-- ================= ENCABEZADO ================= --}}
<div class="mb-6 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
    <div>
        <nav class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-text-secondary mb-1.5">
            <span>Configuración TI</span>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span>Auditoría y operaciones</span>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-primary">Reportes ejecutivos</span>
        </nav>
        <h1 class="text-2xl font-extrabold text-on-surface tracking-tight">Reportes y analíticas operativas</h1>
        <p class="print-only text-sm text-text-secondary mt-1">
            Periodo: {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}
            · Patio: {{ $idPatio ? optional($listaPatios->firstWhere('id_patio', $idPatio))->nombre : 'Todos los patios' }}
            · Generado: {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>
    <button type="button" onclick="window.print()"
            class="no-print inline-flex items-center gap-2 bg-primary hover:bg-primary-container text-white text-sm font-bold px-4 py-2.5 rounded-lg shadow-sm transition-colors">
        <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
        Exportar reporte PDF
    </button>
</div>

{{-- ================= FILTROS ================= --}}
<form method="GET" action="{{ route('admin.reportes.index') }}"
      class="no-print bg-white rounded-xl border border-surface-border shadow-sm p-4 mb-6 flex flex-col md:flex-row md:items-end gap-3">
    <div class="flex-1">
        <label class="block text-[11px] font-bold uppercase tracking-wider text-text-secondary mb-1">Patio</label>
        <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-primary text-[20px]">warehouse</span>
            <select name="id_patio" class="w-full pl-10 pr-3 py-2 bg-surface-subtle border border-surface-border rounded-lg text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <option value="">Todos los Patios</option>
                @foreach($listaPatios as $p)
                    <option value="{{ $p->id_patio }}" @selected($idPatio == $p->id_patio)>{{ $p->nombre }} — {{ $p->ciudad }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-text-secondary mb-1">Desde</label>
        <input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}"
               class="px-3 py-2 bg-surface-subtle border border-surface-border rounded-lg text-sm focus:ring-2 focus:ring-primary focus:outline-none">
    </div>
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-text-secondary mb-1">Hasta</label>
        <input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}"
               class="px-3 py-2 bg-surface-subtle border border-surface-border rounded-lg text-sm focus:ring-2 focus:ring-primary focus:outline-none">
    </div>
    <div class="flex gap-2">
        <button type="submit" class="inline-flex items-center gap-1.5 bg-primary text-white text-sm font-bold px-4 py-2 rounded-lg hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]">filter_alt</span> Aplicar
        </button>
        <a href="{{ route('admin.reportes.index') }}" class="inline-flex items-center gap-1.5 border border-surface-border text-text-secondary text-sm font-semibold px-3 py-2 rounded-lg hover:bg-surface-subtle">
            <span class="material-symbols-outlined text-[18px]">restart_alt</span> Limpiar
        </a>
    </div>
</form>

@if($errors->any())
    <div class="no-print mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

@if($kpis['total'] === 0)
    <div class="bg-white rounded-xl border border-surface-border shadow-sm p-10 text-center">
        <span class="material-symbols-outlined text-[48px] text-gray-300">query_stats</span>
        <p class="mt-2 font-bold text-on-surface">No hay tickets en el periodo seleccionado</p>
        <p class="text-sm text-text-secondary">Prueba con otro rango de fechas u otro patio.</p>
    </div>
@else
    @include('admin.reportes.partials._kpis')

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-6">
        <div class="xl:col-span-5">@include('admin.reportes.partials._estados')</div>
        <div class="xl:col-span-7">@include('admin.reportes.partials._sla')</div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-6">
        <div class="xl:col-span-7">@include('admin.reportes.partials._patios')</div>
        <div class="xl:col-span-5">@include('admin.reportes.partials._fallas')</div>
    </div>

    @include('admin.reportes.partials._tabla-patios')
@endif

{{-- ================= GRÁFICAS (Chart.js) ================= --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.color = '#49607e';

    // --- Dona: distribución por estado ---
    const donaEl = document.getElementById('chartEstados');
    if (donaEl) {
        const estados = @json($estados->values());
        const colores = { 'Resuelto': '#0059bb', 'Cerrado': '#007dac', 'En Progreso': '#f59e0b', 'Nuevo': '#81cfff' };
        new Chart(donaEl, {
            type: 'doughnut',
            data: {
                labels: estados.map(e => e.nombre),
                datasets: [{
                    data: estados.map(e => e.total),
                    backgroundColor: estados.map(e => colores[e.nombre] ?? '#94a3b8'),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                }]
            },
            options: {
                cutout: '72%',
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => ` ${c.label}: ${c.parsed} (${estados[c.dataIndex].porcentaje}%)` } }
                }
            }
        });
    }

    // --- Barras: tickets por patio ---
    const barrasEl = document.getElementById('chartPatios');
    if (barrasEl) {
        const patios = @json($patios->values());
        const paleta = ['#0059bb', '#1d6fd1', '#3b82d6', '#007dac', '#475569', '#64748b', '#94a3b8', '#cbd5e1'];
        new Chart(barrasEl, {
            type: 'bar',
            data: {
                labels: patios.map(p => p.nombre),
                datasets: [{
                    label: 'Tickets',
                    data: patios.map(p => p.total),
                    backgroundColor: patios.map((p, i) => paleta[i % paleta.length]),
                    borderRadius: 6,
                    maxBarThickness: 48,
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => ` ${c.parsed.y} tickets (${patios[c.dataIndex].porcentaje}%)` } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { weight: 'bold', size: 11 } } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f8' } }
                }
            }
        });
    }
});
</script>
@endsection

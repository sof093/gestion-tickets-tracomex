{{-- Barra de paginación de Usuarios (se recarga por AJAX junto con la tabla) --}}
@if($usuarios->total() > 0)
<div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 bg-slate-50/60 text-xs">
    <span class="text-slate-500">
        Mostrando <span class="font-semibold text-slate-700">{{ $usuarios->firstItem() }}–{{ $usuarios->lastItem() }}</span>
        de <span class="font-semibold text-slate-700">{{ $usuarios->total() }}</span> usuarios
    </span>

    @if($usuarios->hasPages())
    @php
        $actual = $usuarios->currentPage();
        $ultima = $usuarios->lastPage();
        $desde  = max(1, $actual - 2);
        $hasta  = min($ultima, $actual + 2);
        $btn    = 'min-w-[32px] h-8 px-2 inline-flex items-center justify-center rounded-lg border font-semibold transition-colors';
        $normal = $btn . ' border-slate-200 bg-white text-slate-600 hover:bg-primary hover:text-white hover:border-primary cursor-pointer';
        $activo = $btn . ' border-primary bg-primary text-white';
        $inact  = $btn . ' border-slate-200 bg-white text-slate-300 cursor-not-allowed';
    @endphp
    <nav class="flex items-center gap-1" aria-label="Paginación de usuarios">
        @if($usuarios->onFirstPage())
            <span class="{{ $inact }}"><span class="material-symbols-outlined text-[18px]">chevron_left</span></span>
        @else
            <a href="{{ $usuarios->previousPageUrl() }}" data-pagina class="{{ $normal }}" title="Anterior"><span class="material-symbols-outlined text-[18px]">chevron_left</span></a>
        @endif

        @if($desde > 1)
            <a href="{{ $usuarios->url(1) }}" data-pagina class="{{ $normal }}">1</a>
            @if($desde > 2)<span class="px-1 text-slate-400">…</span>@endif
        @endif

        @for($p = $desde; $p <= $hasta; $p++)
            @if($p === $actual)
                <span class="{{ $activo }}">{{ $p }}</span>
            @else
                <a href="{{ $usuarios->url($p) }}" data-pagina class="{{ $normal }}">{{ $p }}</a>
            @endif
        @endfor

        @if($hasta < $ultima)
            @if($hasta < $ultima - 1)<span class="px-1 text-slate-400">…</span>@endif
            <a href="{{ $usuarios->url($ultima) }}" data-pagina class="{{ $normal }}">{{ $ultima }}</a>
        @endif

        @if($usuarios->hasMorePages())
            <a href="{{ $usuarios->nextPageUrl() }}" data-pagina class="{{ $normal }}" title="Siguiente"><span class="material-symbols-outlined text-[18px]">chevron_right</span></a>
        @else
            <span class="{{ $inact }}"><span class="material-symbols-outlined text-[18px]">chevron_right</span></span>
        @endif
    </nav>
    @endif
</div>
@endif

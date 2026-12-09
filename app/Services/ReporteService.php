<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================
 * SERVICIO DE REPORTES Y MÉTRICAS
 * ==========================================================
 * Concentra todas las consultas agregadas del módulo de reportes.
 *
 * Definiciones (minutos corridos, 24/7):
 *  - Tiempo de respuesta  = fecha_asignacion - fecha_creacion
 *  - Tiempo de resolución = fecha_resolucion - fecha_creacion
 *  - MTTR                 = promedio del tiempo de resolución
 *  - Cumplimiento SLA     = % de tickets con resolución <= prioridades.tiempo_resolucion_min
 */
class ReporteService
{
    /** Meta institucional de cumplimiento SLA (%). */
    public const META_SLA = 92.0;

    protected Carbon $desde;
    protected Carbon $hasta;
    protected ?int $idPatio;

    public function __construct(Carbon $desde, Carbon $hasta, ?int $idPatio = null)
    {
        $this->desde   = $desde->copy()->startOfDay();
        $this->hasta   = $hasta->copy()->endOfDay();
        $this->idPatio = $idPatio;
    }

    // ----------------------------------------------------------
    // Consulta base: tickets filtrados por periodo y patio
    // ----------------------------------------------------------
    protected function base(?Carbon $desde = null, ?Carbon $hasta = null): Builder
    {
        return DB::table('tickets as t')
            ->whereBetween('t.fecha_creacion', [$desde ?? $this->desde, $hasta ?? $this->hasta])
            ->when($this->idPatio, fn ($q) => $q->where('t.id_patio', $this->idPatio));
    }

    /** Periodo anterior de la misma duración (para comparar tendencias). */
    protected function periodoAnterior(): array
    {
        $dias  = $this->desde->diffInDays($this->hasta) + 1;
        $hasta = $this->desde->copy()->subSecond();
        $desde = $hasta->copy()->subDays($dias - 1)->startOfDay();

        return [$desde, $hasta];
    }

    // ==========================================================
    // 1. KPIs SUPERIORES
    // ==========================================================
    public function kpis(): array
    {
        $actual   = $this->resumen($this->base());
        [$d, $h]  = $this->periodoAnterior();
        $anterior = $this->resumen($this->base($d, $h));

        $variacion = $anterior['total'] > 0
            ? round((($actual['total'] - $anterior['total']) / $anterior['total']) * 100, 1)
            : null;

        $difMttr = ($actual['mttr'] !== null && $anterior['mttr'] !== null)
            ? (int) round($actual['mttr'] - $anterior['mttr'])
            : null;

        return [
            'total'           => $actual['total'],
            'variacion_total' => $variacion,
            'sla'             => $actual['sla'],
            'meta_sla'        => self::META_SLA,
            'mttr'            => $actual['mttr'],
            'dif_mttr'        => $difMttr,
            'respuesta_prom'  => $actual['respuesta'],
            'sin_asignar'     => $actual['sin_asignar'],
        ];
    }

    /** Totales de un conjunto de tickets (total, SLA %, MTTR, respuesta, sin asignar). */
    protected function resumen(Builder $q): array
    {
        $r = $q->leftJoin('prioridades as p', 'p.id_prioridad', '=', 't.id_prioridad')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(t.fecha_resolucion IS NOT NULL) as resueltos')
            ->selectRaw('SUM(t.fecha_resolucion IS NOT NULL AND TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) <= p.tiempo_resolucion_min) as en_sla')
            ->selectRaw('AVG(CASE WHEN t.fecha_resolucion IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) END) as mttr')
            ->selectRaw('AVG(CASE WHEN t.fecha_asignacion IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_asignacion) END) as respuesta')
            ->selectRaw('SUM(t.id_tecnico IS NULL) as sin_asignar')
            ->first();

        return [
            'total'       => (int) $r->total,
            'sla'         => $r->resueltos > 0 ? round($r->en_sla / $r->resueltos * 100, 1) : null,
            'mttr'        => $r->mttr !== null ? (float) $r->mttr : null,
            'respuesta'   => $r->respuesta !== null ? (float) $r->respuesta : null,
            'sin_asignar' => (int) $r->sin_asignar,
        ];
    }

    // ==========================================================
    // 2. DISTRIBUCIÓN POR ESTADO (gráfica de dona)
    // ==========================================================
    public function porEstado(): Collection
    {
        $conteos = $this->base()
            ->select('t.id_estado', DB::raw('COUNT(*) as total'))
            ->groupBy('t.id_estado')
            ->pluck('total', 'id_estado');

        $total = $conteos->sum();

        return DB::table('estados')->orderBy('orden')->get()->map(fn ($e) => (object) [
            'nombre'     => $e->nombre,
            'total'      => (int) ($conteos[$e->id_estado] ?? 0),
            'porcentaje' => $total > 0 ? round(($conteos[$e->id_estado] ?? 0) / $total * 100, 1) : 0,
        ]);
    }

    // ==========================================================
    // 3. TIEMPOS VS SLA POR PRIORIDAD
    // ==========================================================
    public function slaPorPrioridad(): Collection
    {
        $datos = $this->base()
            ->whereNotNull('t.fecha_resolucion')
            ->select('t.id_prioridad')
            ->selectRaw('COUNT(*) as resueltos')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion)) as real_resolucion')
            ->selectRaw('AVG(CASE WHEN t.fecha_asignacion IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_asignacion) END) as real_respuesta')
            ->groupBy('t.id_prioridad')
            ->get()
            ->keyBy('id_prioridad');

        return DB::table('prioridades')
            ->where('estatus', 'activo')
            ->orderBy('nivel')
            ->get()
            ->map(function ($p) use ($datos) {
                $d      = $datos[$p->id_prioridad] ?? null;
                $real   = $d ? (float) $d->real_resolucion : null;
                $sla    = (int) $p->tiempo_resolucion_min;
                $holgura = ($real !== null && $sla > 0) ? round(($sla - $real) / $sla * 100) : null;

                return (object) [
                    'nombre'          => $p->nombre,
                    'color'           => $p->color,
                    'sla_resolucion'  => $sla,
                    'sla_respuesta'   => (int) $p->tiempo_respuesta_min,
                    'real_resolucion' => $real,
                    'real_respuesta'  => $d && $d->real_respuesta !== null ? (float) $d->real_respuesta : null,
                    'resueltos'       => $d ? (int) $d->resueltos : 0,
                    'holgura'         => $holgura,
                    // % de la barra: real respecto al SLA (tope 100)
                    'avance'          => ($real !== null && $sla > 0) ? min(100, round($real / $sla * 100)) : 0,
                ];
            });
    }

    // ==========================================================
    // 4. TICKETS POR PATIO (barras + tabla ejecutiva)
    // ==========================================================
    public function porPatio(): Collection
    {
        $filas = $this->base()
            ->leftJoin('prioridades as p', 'p.id_prioridad', '=', 't.id_prioridad')
            ->leftJoin('estados as e', 'e.id_estado', '=', 't.id_estado')
            ->select('t.id_patio')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(p.nivel = 1) as criticos')
            ->selectRaw("SUM(e.nombre = 'En Progreso') as en_progreso")
            ->selectRaw("SUM(e.nombre IN ('Resuelto','Cerrado')) as resueltos")
            ->selectRaw('AVG(CASE WHEN t.fecha_resolucion IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) END) as mttr')
            ->selectRaw('SUM(t.fecha_resolucion IS NOT NULL) as con_resolucion')
            ->selectRaw('SUM(t.fecha_resolucion IS NOT NULL AND TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) <= p.tiempo_resolucion_min) as en_sla')
            ->groupBy('t.id_patio')
            ->get()
            ->keyBy('id_patio');

        // SLA del periodo anterior por patio, para la columna "Tendencia"
        [$d, $h] = $this->periodoAnterior();
        $slaAnterior = $this->base($d, $h)
            ->leftJoin('prioridades as p', 'p.id_prioridad', '=', 't.id_prioridad')
            ->whereNotNull('t.fecha_resolucion')
            ->select('t.id_patio')
            ->selectRaw('SUM(TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) <= p.tiempo_resolucion_min) / COUNT(*) * 100 as sla')
            ->groupBy('t.id_patio')
            ->pluck('sla', 'id_patio');

        $totalGeneral = $filas->sum('total');

        return DB::table('patios')
            ->when($this->idPatio, fn ($q) => $q->where('id_patio', $this->idPatio))
            ->get()
            ->map(function ($patio) use ($filas, $slaAnterior, $totalGeneral) {
                $f   = $filas[$patio->id_patio] ?? null;
                $sla = ($f && $f->con_resolucion > 0) ? round($f->en_sla / $f->con_resolucion * 100, 1) : null;
                $ant = isset($slaAnterior[$patio->id_patio]) ? (float) $slaAnterior[$patio->id_patio] : null;

                $tendencia = 'flat';
                if ($sla !== null && $ant !== null) {
                    $tendencia = $sla - $ant > 1 ? 'up' : ($ant - $sla > 1 ? 'down' : 'flat');
                }

                return (object) [
                    'id_patio'    => $patio->id_patio,
                    'nombre'      => $patio->nombre,
                    'ciudad'      => $patio->ciudad,
                    'tipo'        => $patio->tipo,
                    'total'       => $f ? (int) $f->total : 0,
                    'criticos'    => $f ? (int) $f->criticos : 0,
                    'en_progreso' => $f ? (int) $f->en_progreso : 0,
                    'resueltos'   => $f ? (int) $f->resueltos : 0,
                    'mttr'        => $f && $f->mttr !== null ? (float) $f->mttr : null,
                    'sla'         => $sla,
                    'tendencia'   => $tendencia,
                    'porcentaje'  => $totalGeneral > 0 && $f ? round($f->total / $totalGeneral * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    // ==========================================================
    // 5. TOP FALLAS MÁS COMUNES
    // ==========================================================
    /**
     * Agrupa por falla; los tickets sin falla (registros antiguos)
     * se agrupan por subcategoría y, si tampoco tienen, por categoría.
     */
    public function topFallas(int $limite = 5): Collection
    {
        $total = $this->base()->count();

        $rows = $this->base()
            ->leftJoin('fallas as f', 'f.id_falla', '=', 't.id_falla')
            ->leftJoin('subcategorias as s', 's.id_subcat', '=', DB::raw('COALESCE(f.id_subcat, t.id_subcat)'))
            ->leftJoin('categorias as c', 'c.id_cat', '=', 't.id_categoria')
            ->selectRaw("COALESCE(f.nombre, s.nombre, c.nombre, 'Sin clasificar') as nombre")
            ->selectRaw('COALESCE(f.codigo_falla, \'\') as codigo')
            ->selectRaw("COALESCE(s.nombre, c.nombre, '') as grupo")
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw('COALESCE(f.nombre, s.nombre, c.nombre, \'Sin clasificar\'), COALESCE(f.codigo_falla, \'\'), COALESCE(s.nombre, c.nombre, \'\')')
            ->orderByDesc('total')
            ->limit($limite)
            ->get();

        $max = $rows->max('total') ?: 1;

        return $rows->map(fn ($r) => (object) [
            'nombre'     => $r->nombre,
            'codigo'     => $r->codigo,
            'grupo'      => $r->grupo,
            'total'      => (int) $r->total,
            'porcentaje' => $total > 0 ? round($r->total / $total * 100, 1) : 0,
            'barra'      => round($r->total / $max * 100),
        ]);
    }

    // ==========================================================
    // 6. DETALLE: TICKETS DE UN PATIO EN EL PERIODO
    // ==========================================================
    public function ticketsDePatio(int $idPatio, int $limite = 300): Collection
    {
        return $this->base()
            ->where('t.id_patio', $idPatio)
            ->leftJoin('prioridades as p', 'p.id_prioridad', '=', 't.id_prioridad')
            ->leftJoin('estados as e', 'e.id_estado', '=', 't.id_estado')
            ->leftJoin('fallas as f', 'f.id_falla', '=', 't.id_falla')
            ->leftJoin('subcategorias as s', 's.id_subcat', '=', 't.id_subcat')
            ->leftJoin('categorias as c', 'c.id_cat', '=', 't.id_categoria')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 't.id_usuario')
            ->select(
                't.id_ticket', 't.folio', 't.fecha_creacion', 't.fecha_resolucion',
                'p.nombre as prioridad', 'p.color', 'p.tiempo_resolucion_min',
                'e.nombre as estado', 'u.nombre_completo as usuario'
            )
            ->selectRaw("COALESCE(f.nombre, s.nombre, c.nombre, 'Sin clasificar') as falla")
            ->selectRaw('CASE WHEN t.fecha_resolucion IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.fecha_creacion, t.fecha_resolucion) END as minutos')
            ->orderByDesc('t.fecha_creacion')
            ->limit($limite)
            ->get()
            ->map(fn ($t) => [
                'id'         => $t->id_ticket,
                'folio'      => $t->folio,
                'fecha'      => Carbon::parse($t->fecha_creacion)->format('d/m/Y H:i'),
                'falla'      => $t->falla,
                'usuario'    => $t->usuario,
                'prioridad'  => $t->prioridad,
                'color'      => $t->color,
                'estado'     => $t->estado,
                'resolucion' => self::formatoMinutos($t->minutos !== null ? (float) $t->minutos : null),
                // null = aún sin resolver; true/false = dentro/fuera del SLA
                'en_sla'     => $t->minutos !== null ? (int) $t->minutos <= (int) $t->tiempo_resolucion_min : null,
            ]);
    }

    // ==========================================================
    // Utilidad: minutos -> "1h 48m"
    // ==========================================================
    public static function formatoMinutos(?float $min): string
    {
        if ($min === null) {
            return '—';
        }
        $min = (int) round($min);
        $d = intdiv($min, 1440);
        $h = intdiv($min % 1440, 60);
        $m = $min % 60;

        if ($d > 0) {
            return "{$d}d {$h}h";
        }
        return $h > 0 ? "{$h}h " . str_pad($m, 2, '0', STR_PAD_LEFT) . 'm' : "{$m}m";
    }
}

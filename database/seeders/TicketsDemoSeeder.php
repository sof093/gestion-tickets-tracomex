<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================
 * TICKETS DE DEMOSTRACIÓN PARA EL MÓDULO DE REPORTES
 * ==========================================================
 * Ejecutar:  php artisan db:seed --class=TicketsDemoSeeder
 * Eliminar:  DELETE FROM tickets WHERE folio LIKE 'DEMO-%';
 *
 * Usa ÚNICAMENTE lo que existe en tus catálogos y las mismas reglas
 * que un ticket real (TicketController@store):
 *  - Categoría → subcategoría → falla tomadas de tus catálogos.
 *  - Prioridad = nivel_impacto del departamento del usuario que reporta.
 *  - Marca solo en tickets de la categoría "Hardware".
 *  - Solo patios y usuarios con estatus "activo".
 *  - Técnico = usuario con rol Administrador.
 *
 * Es re-ejecutable: borra los tickets DEMO anteriores antes de insertar.
 */
class TicketsDemoSeeder extends Seeder
{
    private const TOTAL = 200;
    private const DIAS  = 60;

    /** Fallas de ejemplo que agregaba la versión anterior de este seeder (se eliminan). */
    private const FALLAS_VERSION_ANTERIOR = [
        'RED-15-001' => 'Sin conexión Wi-Fi en rampa',
        'SOF-10-002' => 'Lentitud extrema del equipo',
        'RED-16-001' => 'Puerto de red dañado',
        'SOF-14-001' => 'Equipo no reconoce escáner',
        'SOF-12-001' => 'Páginas internas no cargan',
        'SOF-10-001' => 'Pantalla azul al iniciar',
        'SOF-13-001' => 'Alerta de virus en equipo',
        'RED-17-001' => 'Switch sin energía',
        'SOF-11-002' => 'Excel se cierra inesperadamente',
    ];

    public function run(): void
    {
        mt_srand(2026); // Datos reproducibles

        // ---------- 1. Limpiar demo anterior ----------
        DB::table('tickets')->where('folio', 'like', 'DEMO-%')->delete();
        $this->eliminarFallasVersionAnterior();

        // ---------- 2. Catálogos reales ----------
        $fallas = DB::table('fallas as f')
            ->join('subcategorias as s', 's.id_subcat', '=', 'f.id_subcat')
            ->join('categorias as c', 'c.id_cat', '=', 's.id_cat')
            ->select('f.id_falla', 'f.nombre', 'f.id_subcat', 's.id_cat', 'c.nombre as categoria')
            ->get()
            ->all();

        if (empty($fallas)) {
            $this->command->error('No hay fallas en Catálogos > Categorías. Registra al menos una falla y vuelve a ejecutar.');
            return;
        }

        $usuarios = DB::table('usuarios as u')
            ->join('departamentos as d', 'd.id_departamento', '=', 'u.id_departamento')
            ->where('u.estatus', 'activo')
            ->select('u.id_usuario', 'd.nivel_impacto')
            ->get()
            ->all();

        $patios      = DB::table('patios')->where('estatus', 'activo')->orderBy('id_patio')->pluck('id_patio')->all();
        $prioridades = DB::table('prioridades')->get()->keyBy('id_prioridad');
        $estados     = DB::table('estados')->pluck('id_estado', 'nombre');
        $tecnicos    = DB::table('usuarios')->where('id_rol', 1)->where('estatus', 'activo')->pluck('id_usuario')->all();
        $marcas      = DB::table('marcas')->pluck('id_marca')->all();

        if (empty($usuarios) || empty($patios) || empty($tecnicos)) {
            $this->command->error('Se necesitan usuarios activos, patios activos y al menos un Administrador.');
            return;
        }

        // Peso aleatorio (fijo por la semilla) para que unas fallas y patios se repitan más que otros
        $pesosFalla = array_map(fn () => mt_rand(1, 10), $fallas);
        $pesosPatio = array_map(fn () => mt_rand(1, 10), $patios);

        // ---------- 3. Generar tickets ----------
        $ahora   = now();
        $tickets = [];

        for ($i = 1; $i <= self::TOTAL; $i++) {
            $falla   = $this->elegirPonderado($fallas, $pesosFalla);
            $usuario = $usuarios[array_rand($usuarios)];

            // Misma regla que TicketController@store: prioridad = nivel de impacto del departamento
            $prioridad = $prioridades[$usuario->nivel_impacto] ?? $prioridades->last();

            // 55% en los últimos 30 días y 45% en los 30 anteriores
            $dia = mt_rand(1, 100) <= 55 ? mt_rand(0, 29) : mt_rand(30, self::DIAS - 1);
            $creacion = $ahora->copy()->subDays($dia)->setTime(mt_rand(7, 19), mt_rand(0, 59), mt_rand(0, 59));
            if ($creacion->greaterThan($ahora)) {
                $creacion = $ahora->copy()->subMinutes(mt_rand(30, 300));
            }

            // Tiempos según el SLA de la prioridad (≈10% lo exceden)
            $minRespuesta  = (int) round($prioridad->tiempo_respuesta_min * mt_rand(20, 110) / 100);
            $factorResol   = mt_rand(1, 100) <= 10 ? mt_rand(105, 180) : mt_rand(25, 95);
            $minResolucion = max($minRespuesta + 5, (int) round($prioridad->tiempo_resolucion_min * $factorResol / 100));

            $asignacion = $creacion->copy()->addMinutes($minRespuesta);
            $resolucion = $creacion->copy()->addMinutes($minResolucion);
            $diasAntig  = $creacion->diffInDays($ahora);

            // Estado según antigüedad
            $r = mt_rand(1, 100);
            if ($asignacion->greaterThan($ahora) || ($diasAntig < 5 && $r <= 25)) {
                $estado = 'Nuevo';
            } elseif ($resolucion->greaterThan($ahora) || ($diasAntig < 5 && $r <= 60) || $r <= 5) {
                $estado = 'En Progreso';
            } else {
                $estado = mt_rand(1, 100) <= 60 ? 'Cerrado' : 'Resuelto';
            }

            $esHardware = mb_strtolower($falla->categoria) === 'hardware';

            $tickets[] = [
                'folio'            => 'DEMO-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'id_usuario'       => $usuario->id_usuario,
                'id_patio'         => $this->elegirPonderado($patios, $pesosPatio),
                'id_categoria'     => $falla->id_cat,
                'id_subcat'        => $falla->id_subcat,
                'id_falla'         => $falla->id_falla,
                'id_marca'         => ($esHardware && $marcas) ? $marcas[array_rand($marcas)] : null,
                'id_prioridad'     => $prioridad->id_prioridad,
                'id_estado'        => $estados[$estado],
                'id_tecnico'       => $estado === 'Nuevo' ? null : $tecnicos[array_rand($tecnicos)],
                'descripcion'      => '[DEMO] ' . $falla->nombre,
                'fecha_creacion'   => $creacion,
                'fecha_asignacion' => $estado === 'Nuevo' ? null : $asignacion,
                'fecha_resolucion' => in_array($estado, ['Resuelto', 'Cerrado']) ? $resolucion : null,
            ];
        }

        foreach (array_chunk($tickets, 50) as $lote) {
            DB::table('tickets')->insert($lote);
        }

        // ---------- 4. Resumen ----------
        $this->command->info(self::TOTAL . ' tickets de demostración creados con ' . count($fallas)
            . ' falla(s), ' . count($patios) . ' patio(s) y ' . count($usuarios) . ' usuario(s) de tus catálogos.');

        if (count($fallas) < 5) {
            $this->command->warn('Solo hay ' . count($fallas) . ' falla(s) registradas: el "Top 5 fallas" mostrará menos de 5. '
                . 'Agrega más fallas en Catálogos > Categorías y vuelve a ejecutar el seeder.');
        }

        $niveles = collect($usuarios)->pluck('nivel_impacto')->unique()->sort()->values()->all();
        $this->command->line('Prioridades generadas (según el departamento de los usuarios): nivel ' . implode(', ', $niveles) . '.');
    }

    /** Quita las fallas de ejemplo de la versión anterior del seeder si ningún ticket real las usa. */
    private function eliminarFallasVersionAnterior(): void
    {
        foreach (self::FALLAS_VERSION_ANTERIOR as $codigo => $nombre) {
            $falla = DB::table('fallas')->where('codigo_falla', $codigo)->where('nombre', $nombre)->first();
            if ($falla && !DB::table('tickets')->where('id_falla', $falla->id_falla)->exists()) {
                DB::table('fallas')->where('id_falla', $falla->id_falla)->delete();
            }
        }
    }

    /** Elige un elemento según su peso. */
    private function elegirPonderado(array $items, array $pesos)
    {
        $tirada = mt_rand(1, array_sum($pesos));
        foreach (array_values($items) as $idx => $item) {
            $tirada -= $pesos[$idx];
            if ($tirada <= 0) {
                return $item;
            }
        }
        return end($items);
    }
}

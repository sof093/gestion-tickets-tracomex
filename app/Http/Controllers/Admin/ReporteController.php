<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patio;
use App\Services\ReporteService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReporteController extends Controller
{
    // ==========================================
    // PANEL DE REPORTES Y MÉTRICAS (SOLO ADMIN)
    // ==========================================
    public function index(Request $request)
    {
        // Solo el rol Administrador (id_rol = 1) puede ver los reportes
        $this->soloAdministrador();

        $request->validate([
            'desde'    => 'nullable|date',
            'hasta'    => 'nullable|date|after_or_equal:desde',
            'id_patio' => 'nullable|exists:patios,id_patio',
        ]);

        // Periodo por defecto: últimos 30 días
        $hasta   = $request->filled('hasta') ? Carbon::parse($request->hasta) : now();
        $desde   = $request->filled('desde') ? Carbon::parse($request->desde) : $hasta->copy()->subDays(29);
        $idPatio = $request->filled('id_patio') ? (int) $request->id_patio : null;

        $reporte = new ReporteService($desde, $hasta, $idPatio);

        $kpis      = $reporte->kpis();
        $estados   = $reporte->porEstado();
        $sla       = $reporte->slaPorPrioridad();
        $patios    = $reporte->porPatio();
        $topFallas = $reporte->topFallas(5);

        $listaPatios = Patio::orderBy('nombre')->get();

        return view('admin.reportes.index', compact(
            'kpis', 'estados', 'sla', 'patios', 'topFallas',
            'listaPatios', 'desde', 'hasta', 'idPatio'
        ));
    }

    // ==========================================
    // DETALLE DE UN PATIO (JSON PARA EL MODAL "VER")
    // ==========================================
    public function patio(Request $request, $id)
    {
        $this->soloAdministrador();

        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date|after_or_equal:desde',
        ]);

        $patio   = Patio::findOrFail($id);
        $reporte = new ReporteService(Carbon::parse($request->desde), Carbon::parse($request->hasta), $patio->id_patio);

        return response()->json([
            'patio'   => $patio->nombre . ' — ' . $patio->ciudad,
            'tickets' => $reporte->ticketsDePatio($patio->id_patio),
        ]);
    }

    // Solo el rol Administrador (id_rol = 1) puede ver los reportes
    private function soloAdministrador(): void
    {
        if ((int) Auth::user()->id_rol !== 1) {
            abort(403, 'No tienes permiso para ver los reportes.');
        }
    }
}

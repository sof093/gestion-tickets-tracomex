<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege todas las rutas /admin/*: solo el rol Administrador (id_rol = 1)
 * puede entrar. Cualquier otro usuario regresa a su Panel de Inicio.
 */
class SoloAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->is('admin', 'admin/*') && (int) $user->id_rol !== 1) {
            if ($request->expectsJson()) {
                abort(403, 'No tienes permiso para esta sección.');
            }

            return redirect()->route('user.dashboard');
        }

        return $next($request);
    }
}

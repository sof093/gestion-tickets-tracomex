<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión de cuentas desactivadas y protege todas las rutas /admin/*: solo el rol Administrador (id_rol = 1)
 * puede entrar. Cualquier otro usuario regresa a su Panel de Inicio.
 */
class SoloAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Cuenta desactivada con sesión abierta: se cierra la sesión
        if ($user && $user->estatus === 'inactivo') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'employee_id' => 'Tu cuenta está desactivada. Comunícate con el área de Sistemas.',
            ]);
        }

        if ($user && $request->is('admin', 'admin/*') && (int) $user->id_rol !== 1) {
            if ($request->expectsJson()) {
                abort(403, 'No tienes permiso para esta sección.');
            }

            return redirect()->route('user.dashboard');
        }

        return $next($request);
    }
}

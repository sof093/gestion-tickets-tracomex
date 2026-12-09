# Contexto del Proyecto: Sistema de Tickets TRACOMEX

## Stack Tecnológico
- Laravel (PHP), Blade, Tailwind CSS, Alpine.js.
- Base de datos: MySQL (XAMPP).

## Estructura de la Base de Datos Actual
El proyecto ya cuenta con tablas relacionales clave como: `usuarios`, `tickets`, `categorias`, `subcategorias`, `fallas`, `marcas`, `patios`, `departamentos`, `roles`, `estados`, `prioridades`.
*Nota técnica: Las llaves primarias de la tabla usuarios usan `id_usuario` en lugar de `id`.*

## Reglas de Desarrollo (Muy importante)
1. **No romper lo existente:** El módulo de usuario y autenticación ya está 100% funcional. No modifiques su lógica sin avisar.
2. **Estilo Visual:** Mantén el diseño actual usando Blade y Tailwind CSS. Usa los íconos de Google Material Symbols que ya están implementados.
3. **Base de Datos:** Cualquier tabla nueva **DEBE** crearse usando migraciones de Laravel (`php artisan make:migration`). Sigue la convención de nombres actuales.
4. **Modo de trabajo:** Pregúntame siempre antes de ejecutar comandos en la terminal o modificar archivos críticos.

## Objetivos (En orden de prioridad)
1. **PRIORIDAD 1: Módulo de Reportes y Métricas (Actual).** 
   - Se requiere generar gráficas y reportes para medir tiempos de respuesta (SLA), tickets por patio, fallas más comunes y rendimiento.
   - Todo esto debe verse en el panel del Administrador.
2. **PRIORIDAD 2: Módulo de Préstamo de Equipos (Futuro).**
   - Inventario de equipos (laptops, celulares).
   - Registro de préstamos y devoluciones (fechas de salida, devolución, etc.).
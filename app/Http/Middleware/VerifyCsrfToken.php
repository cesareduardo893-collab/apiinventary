<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
   protected $except = [
    'api/*',
    'api/export-database',
    'api/import-database',
    'api/reset-database',
    'login',           // ← ESTA SÍ está
    'logout',          // ← ESTA SÍ está  
    'sanctum/csrf-cookie',
    
    // Agregar estas también por seguridad
    'api/login',
    'api/logout',
    'api/register'
];
}

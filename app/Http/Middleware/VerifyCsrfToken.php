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
        '/api/6803169185:AAFB9CDdXrz2BB_nJPGd5EXLn_yTj4wum9w/webhook/update',
        '/api/1374822182:AAEQ4M1eqPErqgC162QE0FnsMxmOZt_qQR4/webhook/update',
        '/api/7131685700:AAFMPAyrWuITV4Ky8lLeURglhouu6NBUnmM/webhook/update',
    ];
}

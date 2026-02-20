<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BasicAuthMiddleware
{
    private const VALID_USER     = 'admin';
    private const VALID_PASSWORD = 'secret';

    public function handle(Request $request, Closure $next)
    {
        $user     = $request->getUser();
        $password = $request->getPassword();

        if ($user !== self::VALID_USER || $password !== self::VALID_PASSWORD) {
            return response()->json(
                ['error' => 'Unauthorized'],
                401,
                ['WWW-Authenticate' => 'Basic realm="API"']
            );
        }

        return $next($request);
    }
}
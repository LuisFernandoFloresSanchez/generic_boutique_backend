<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Para APIs, no redirigir, solo devolver null
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }
        
        // Para rutas web, intentar redirigir a login si existe
        try {
            return route('login');
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function authenticate($request, array $guards)
    {
        if (empty($guards)) {
            $guards = [null];
        }

        foreach ($guards as $guard) {
            if ($this->auth->guard($guard)->check()) {
                $token = JWTAuth::parseToken();
                $payload = $token->getPayload();

                if ($payload->get('user_type') === 'client' && $request->is('api/admin/*')) {
                    throw new \Illuminate\Auth\AuthenticationException(
                        'Unauthenticated.',
                        $guards,
                        $this->redirectTo($request)
                    );
                }

                return $this->auth->shouldUse($guard);
            }
        }

        throw new \Illuminate\Auth\AuthenticationException(
            'Unauthenticated.',
            $guards,
            $this->redirectTo($request)
        );
    }
}

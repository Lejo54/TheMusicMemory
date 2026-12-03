<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\GenericUser;


class AuthenticateMyUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $jwt = $request->session()->get('user_token');
        $user = $request->session()->get('user');

        if (!$jwt || !is_array($user) || $this->isExpired($jwt)) {
            $request->session()->invalidate();
            return to_route('view_signin');
        }

        $request->setUserResolver(fn() => new GenericUser($user));

        return $next($request);
    }

    /** Check only expired time */
    private function isExpired(string $jwt): bool
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return true;
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);

        return !isset($payload['exp']) || $payload['exp'] <= time();
    }
}


<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Students given a one-time password by their teacher must choose their own
 * before doing anything else (they can still sign out).
 */
class EnsurePasswordIsChanged
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = ['password.change', 'password.change.update', 'logout', 'home', 'pages.*'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && $user->password_change_required && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please choose a new password first.'], 403)
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Admin\SignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::guard('admin')->user();

        if (! $user || ! $user->canUsePanel() || ! SignIn::sessionValid($user)) {
            if ($user) {
                SignIn::forget();
            }
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                session([SignIn::SESSION_INTENDED => $request->getRequestUri()]);
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Invalid or expired session. Please log in again.'], 401)
                : redirect('/admin/login');
        }

        if ($permissions === ['super'] ? ! $user->isSuperAdmin() : ($permissions && ! $user->can($permissions))) {
            abort(404);
        }

        return $next($request);
    }
}

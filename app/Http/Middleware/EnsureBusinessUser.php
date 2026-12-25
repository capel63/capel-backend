<?php

namespace App\Http\Middleware;

use App\Models\BusinessUser;
use App\Services\Business\SignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessUser
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::guard('business')->user();

        if (! $user || ! $user->canUsePanel() || session(SignIn::SESSION_TOKEN_VERSION) !== $user->tokenVersion) {
            Auth::guard('business')->logout();

            return $request->expectsJson()
                ? response()->json(['message' => 'Business session revoked.'], 401)
                : redirect('/business/login');
        }

        $business = $request->route('business');
        if ($business !== null && (string) $business !== (string) $user->business_id) {
            abort(404);
        }

        if ($permissions && ! $user->can($permissions)) {
            abort(404);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\BusinessUser;
use App\Services\Business\SignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectSignedInBusinessUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('business')->user();

        if ($user && $user->canUsePanel() && session(SignIn::SESSION_TOKEN_VERSION) === $user->tokenVersion) {
            return redirect("/businesses/{$user->business_id}/dashboard");
        }

        return $next($request);
    }
}

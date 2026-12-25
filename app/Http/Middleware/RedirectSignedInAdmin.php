<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Admin\SignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectSignedInAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user();

        if ($user && $user->canUsePanel() && SignIn::sessionValid($user)) {
            return redirect('/admin/dashboard');
        }

        return $next($request);
    }
}

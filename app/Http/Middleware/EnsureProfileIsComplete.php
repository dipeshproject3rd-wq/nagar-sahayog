<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Citizens who signed up with Google have no phone number yet: ask for it once.
 */
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isCitizen() && blank($user->phone)) {
            return redirect()->route('profile.complete');
        }

        return $next($request);
    }
}

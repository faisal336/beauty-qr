<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantExists
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->restaurant) {
            return redirect()
                ->route('dashboard.profile')
                ->with('status', 'Please set up your restaurant profile to continue.');
        }

        return $next($request);
    }
}

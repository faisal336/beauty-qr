<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Allow the request if the restaurant has an active trial OR a paid plan.
     * Otherwise, bounce to settings with an upgrade prompt.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->user()?->restaurant;

        // No restaurant yet — let EnsureRestaurantExists handle redirecting
        if (! $restaurant) {
            return $next($request);
        }

        $inTrial = $restaurant->trial_ends_at?->isFuture() ?? false;
        $onPaid  = in_array($restaurant->plan_type, ['basic', 'pro', 'premium'], true);

        if (! $inTrial && ! $onPaid) {
            return redirect()
                ->route('dashboard.settings')
                ->with('status', 'Your trial has ended. Upgrade to keep publishing your menu.');
        }

        return $next($request);
    }
}

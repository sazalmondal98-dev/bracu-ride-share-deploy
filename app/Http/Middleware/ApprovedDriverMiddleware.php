<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApprovedDriverMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isApprovedDriver()) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'Only administrator-approved drivers can post rides.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActiveMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Automatically reinstate expired temporary suspensions
        if ($user->account_status === 'suspended' && $user->suspended_until && $user->suspended_until->isPast()) {
            $user->update([
                'account_status' => 'active',
                'suspended_until' => null,
            ]);
            return $next($request);
        }

        if ($user->isRemoved()) {
            $reason = $user->status_reason ?: 'Policy violation reviewed by an administrator.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(
                'error',
                "Your account has been removed by an administrator. Reason: {$reason}"
            );
        }

        if ($user->isCurrentlySuspended()) {
            $untilText = $user->suspended_until
                ? ' until ' . $user->suspended_until->format('d M Y, h:i A')
                : ' indefinitely';
            $reason = $user->status_reason ?: 'Under administrative suspension.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(
                'error',
                "Your account is suspended{$untilText}. Reason: {$reason}"
            );
        }

        return $next($request);
    }
}

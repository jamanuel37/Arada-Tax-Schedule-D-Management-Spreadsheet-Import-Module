<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureScheduleDAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->hasVerifiedEmail() && $user->status === 'active'
            && $user->customer_id && $user->customer?->status === 'active', 403);
        return $next($request);
    }
}

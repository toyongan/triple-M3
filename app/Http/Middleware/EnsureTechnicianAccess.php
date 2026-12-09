<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTechnicianAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isTechnician()) {
            return redirect()->route('home')->with('error', 'This area is reserved for technicians.');
        }

        return $next($request);
    }
}

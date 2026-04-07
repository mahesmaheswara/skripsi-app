<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthenticated
{
    public function handle(Request $request, Closure $next, string $role = null)
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->route('admin.login');
        }

        if ($role === 'owner' && ! Auth::guard('admin')->user()->isOwner()) {
            abort(403, 'Hanya owner yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Verifikasi alamat email untuk mengakses fitur ini.',
                'code' => 'email_verification_required',
            ], 403)->header('Cache-Control', 'private, no-store');
        }
        return $next($request);
    }
}

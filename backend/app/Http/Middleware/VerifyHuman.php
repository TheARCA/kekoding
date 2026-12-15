<?php

namespace App\Http\Middleware;

use App\Services\Recaptcha;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyHuman
{
    public function __construct(private Recaptcha $captcha) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->captcha->verify($request);
        return $next($request);
    }
}

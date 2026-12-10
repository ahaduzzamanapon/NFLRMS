<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;

class VerifyCsrfToken extends PreventRequestForgery
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'payment/callback',
    ];

    /**
     * Enforce strict CSRF token verification even on same-origin requests.
     *
     * @param  Request  $request
     */
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}

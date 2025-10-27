<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ThrottleSensitiveRequests
{
    public function __construct(
        protected RateLimiter $limiter
    ) {}

    /**
     * Handle an incoming request.
     * Limit sensitive credential reveal requests to 10 per minute per user.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'sensitive:' . auth()->id();

        if ($this->limiter->tooManyAttempts($key, 10)) {
            $seconds = $this->limiter->availableIn($key);

            return response()->json([
                'message' => 'Too many attempts. Please try again in ' . $seconds . ' seconds.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $this->limiter->hit($key, 60);

        return $next($request);
    }
}

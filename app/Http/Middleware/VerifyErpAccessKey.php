<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyErpAccessKey
{
    public const MIN_KEY_LENGTH = 16;

    public function handle(Request $request, Closure $next): Response
    {
        $minLength = max(self::MIN_KEY_LENGTH, (int) config('erp.min_key_length', self::MIN_KEY_LENGTH));
        $expected = (string) config('erp.access_key', '');
        $provided = (string) $request->route('accessKey', '');

        // Fail closed: missing/weak configured key or mismatch looks like a nonexistent page.
        if (strlen($expected) < $minLength || $provided === '' || ! hash_equals($expected, $provided)) {
            abort(404);
        }

        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}

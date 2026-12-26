<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);

        // En localhost no: HSTS se aplicaría a cualquier otro proyecto que corra en la máquina.
        if ($request->isSecure() && $request->getHost() !== 'localhost') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->routeIs('covers.show') && $response->isOk()) {
            // Las portadas son públicas: una hora en el navegador evita pedirlas en cada página.
            $response->headers->set('Cache-Control', 'private, max-age=3600');
        } elseif ($request->hasSession() && ($request->user() || $request->routeIs('recovery.*'))) {
            // Nada personal debe quedar en la caché del navegador ni en la de un proxy.
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $self = "'self'";
        $dev = '';

        if (app()->isLocal() && Vite::isRunningHot()) {
            $origin = trim(file_get_contents(Vite::hotFile()));
            $dev = " $origin ".preg_replace('/^http/', 'ws', $origin)." 'unsafe-inline'";
        }

        return implode('; ', [
            "default-src 'none'",
            "script-src {$self}{$dev}",
            "style-src {$self}{$dev}",
            "font-src {$self}{$dev}",
            "img-src {$self} data: blob:",
            "connect-src {$self}{$dev}",
            "manifest-src {$self}",
            "form-action {$self}",
            "base-uri 'none'",
            "frame-ancestors 'none'",
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Defensas que no dependen de la sesión: peticiones de otras webs y
 * cabeceras de seguridad.
 */
final class ProteccionPeticionesSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            // Antes del firewall, para cubrir también el login y el logout.
            KernelEvents::REQUEST => ['rechazarOtrosOrigenes', 30],
            KernelEvents::RESPONSE => 'anadirCabeceras',
        ];
    }

    /**
     * La API usa la cookie de sesión, sin token CSRF: una web ajena podría
     * hacer que el navegador de la cajera envíe un POST (una venta, un cambio
     * de precio). Todos los navegadores actuales mandan Sec-Fetch-Site u
     * Origin, así que basta con rechazar lo que venga de otro sitio.
     *
     * Las peticiones sin estas cabeceras (curl, scripts) se dejan pasar: el
     * CSRF sólo existe dentro de un navegador.
     */
    public function rechazarOtrosOrigenes(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest() || $request->isMethodSafe() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $sitio = $request->headers->get('Sec-Fetch-Site');
        $origen = $request->headers->get('Origin');

        $ajeno = null !== $sitio
            ? !\in_array($sitio, ['same-origin', 'none'], true)
            : null !== $origen && $origen !== $request->getSchemeAndHttpHost();

        if ($ajeno) {
            $event->setResponse(new JsonResponse(['error' => 'Petición rechazada.'], Response::HTTP_FORBIDDEN));
        }
    }

    public function anadirCabeceras(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $cabeceras = $event->getResponse()->headers;

        $cabeceras->set('X-Frame-Options', 'DENY');
        $cabeceras->set('X-Content-Type-Options', 'nosniff');
        $cabeceras->set('Referrer-Policy', 'same-origin');

        if ($request->isSecure()) {
            $cabeceras->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Pedidos con nombres, teléfonos y direcciones: ni el navegador ni un
        // proxy intermedio deben guardar copia. Las fotos sí se cachean.
        $ruta = $request->getPathInfo();
        if (str_starts_with($ruta, '/api/') && !str_starts_with($ruta, '/api/imagenes/')) {
            $cabeceras->set('Cache-Control', 'no-store, private');
        }
    }
}

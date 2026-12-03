<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Service\DatosInvalidos;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Errores de la API siempre en JSON `{error, campos?}`, también en producción
 * (donde Symfony devolvería una página HTML).
 */
final class ApiErroresSubscriber implements EventSubscriberInterface
{
    public function __construct(#[Autowire('%kernel.debug%')] private readonly bool $debug)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Después del firewall (prioridad 1), que convierte los AccessDenied en 401/403.
        return [KernelEvents::EXCEPTION => ['responder', -10]];
    }

    public function responder(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $e = $event->getThrowable();

        if ($e instanceof DatosInvalidos) {
            $datos = ['error' => $e->getMessage()];
            if ([] !== $e->campos) {
                $datos['campos'] = $e->campos;
            }
            $event->setResponse(new JsonResponse($datos, Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

        if ($e instanceof \JsonException) {
            $event->setResponse(new JsonResponse(['error' => 'La petición no es JSON válido.'], Response::HTTP_BAD_REQUEST));

            return;
        }

        if ($e instanceof HttpExceptionInterface) {
            $mensaje = match ($e->getStatusCode()) {
                401 => 'Inicia sesión para continuar.',
                403 => 'No tienes permiso para esto.',
                404 => 'No encontrado.',
                405 => 'Método no permitido.',
                429 => 'Demasiadas peticiones. Espera un momento.',
                default => $e->getStatusCode() < 500 ? 'Petición no válida.' : 'Error del servidor.',
            };
            $event->setResponse(new JsonResponse(['error' => $mensaje], $e->getStatusCode(), $e->getHeaders()));

            return;
        }

        // En desarrollo se deja la página de error de Symfony, con la traza.
        if (!$this->debug) {
            $event->setResponse(new JsonResponse(['error' => 'Error del servidor. Intenta de nuevo.'], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }
}

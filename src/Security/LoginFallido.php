<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/**
 * Respuesta del login fallido, en español. Correo inexistente y contraseña
 * equivocada dan el mismo mensaje: no se revela qué correos existen.
 */
final class LoginFallido implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $mensaje = match (true) {
            $exception instanceof TooManyLoginAttemptsAuthenticationException => 'Demasiados intentos. Espera unos minutos y vuelve a probar.',
            $exception instanceof CustomUserMessageAccountStatusException => $exception->getMessageKey(),
            default => 'Correo o contraseña incorrectos.',
        };

        return new JsonResponse(['error' => $mensaje], Response::HTTP_UNAUTHORIZED);
    }
}

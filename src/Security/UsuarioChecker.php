<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Usuario;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Impide entrar a los usuarios desactivados.
 *
 * Se comprueba DESPUÉS de validar la contraseña: si el aviso «desactivado»
 * saliera con cualquier contraseña, bastaría probar correos para saber cuáles
 * existen. Las sesiones ya abiertas las corta `Usuario::isEqualTo`.
 */
final class UsuarioChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof Usuario && !$user->isActivo()) {
            throw new CustomUserMessageAccountStatusException('Tu usuario está desactivado.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Usuario;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/** @extends ServiceEntityRepository<Usuario> */
final class UsuarioRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Usuario::class);
    }

    /** El login ignora mayúsculas y espacios: «Caja@Mikha.store » entra igual. */
    public function loadUserByIdentifier(string $identifier): ?Usuario
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($identifier))]);
    }

    /** Rehace el hash con el algoritmo actual cuando el guardado es antiguo. */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Usuario) {
            return;
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    public function contarAdminsActivos(): int
    {
        $n = 0;
        foreach ($this->findBy(['activo' => true]) as $usuario) {
            $n += $usuario->esAdmin() ? 1 : 0;
        }

        return $n;
    }
}

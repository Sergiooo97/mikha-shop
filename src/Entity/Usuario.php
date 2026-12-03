<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UsuarioRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Personal de la tienda: quien cobra en el punto de venta (ROLE_CAJERO) o
 * administra productos y pedidos (ROLE_ADMIN, que incluye al cajero).
 *
 * Los clientes de la tienda en línea no tienen cuenta: compran como invitados.
 */
#[ORM\Entity(repositoryClass: UsuarioRepository::class)]
#[ORM\Table(name: 'tienda_usuario')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_usuario_email', columns: ['email'])]
class Usuario implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    public const ROLES = ['ROLE_CAJERO' => 'Cajero', 'ROLE_ADMIN' => 'Administrador'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 120)]
    private string $nombre = '';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    /** Desactivar impide entrar y cierra la sesión abierta en la siguiente petición. */
    #[ORM\Column]
    private bool $activo = true;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $ultimoAcceso = null;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = trim($nombre);

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /** Roles guardados, sin ROLE_USER: es lo que se edita en el panel. */
    public function getRolesGuardados(): array
    {
        return $this->roles;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = array_values(array_intersect(array_keys(self::ROLES), $roles));

        return $this;
    }

    public function esAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->roles, true);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function getUltimoAcceso(): ?\DateTimeImmutable
    {
        return $this->ultimoAcceso;
    }

    public function setUltimoAcceso(?\DateTimeImmutable $ultimoAcceso): static
    {
        $this->ultimoAcceso = $ultimoAcceso;

        return $this;
    }

    public function eraseCredentials(): void
    {
    }

    /**
     * Symfony compara el usuario de la sesión con el de la base en cada
     * petición: si cambió la contraseña, los roles o se desactivó, la sesión
     * abierta deja de valer.
     */
    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self
            && $user->getPassword() === $this->password
            && $user->getUserIdentifier() === $this->email
            && $user->getRolesGuardados() === $this->roles
            && $this->activo;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'nombre' => $this->nombre,
            'roles' => $this->roles,
            'activo' => $this->activo,
            'ultimoAcceso' => $this->ultimoAcceso?->format(\DATE_ATOM),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ZonaEnvioRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Una localidad a la que la tienda envía, con su precio. Se editan desde el
 * panel (Envíos). El pedido guarda el nombre y el costo del momento: cambiar
 * o borrar la localidad después no altera los pedidos viejos.
 */
#[ORM\Entity(repositoryClass: ZonaEnvioRepository::class)]
#[ORM\Table(name: 'tienda_zona_envio')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_zona_envio_nombre', columns: ['nombre'])]
class ZonaEnvio
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $nombre = '';

    /** En centavos. */
    #[ORM\Column]
    private int $costo = 0;

    /** Apagada no se ofrece al pagar, pero se conserva para volver a activarla. */
    #[ORM\Column]
    private bool $activa = true;

    /** Posición en la lista que ve el cliente. */
    #[ORM\Column]
    private int $orden = 0;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCosto(): int
    {
        return $this->costo;
    }

    public function setCosto(int $costo): static
    {
        $this->costo = max(0, $costo);

        return $this;
    }

    public function isActiva(): bool
    {
        return $this->activa;
    }

    public function setActiva(bool $activa): static
    {
        $this->activa = $activa;

        return $this;
    }

    public function getOrden(): int
    {
        return $this->orden;
    }

    public function setOrden(int $orden): static
    {
        $this->orden = $orden;

        return $this;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'costo' => $this->costo,
            'activa' => $this->activa,
            'orden' => $this->orden,
        ];
    }
}

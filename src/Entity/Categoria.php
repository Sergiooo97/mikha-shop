<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CategoriaRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CategoriaRepository::class)]
#[ORM\Table(name: 'tienda_categoria')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_categoria_slug', columns: ['slug'])]
class Categoria
{
    /** Colores de la marca para la etiqueta y el fondo de las fotos. */
    public const COLORES = ['coral', 'morado', 'crema', 'ciruela'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $nombre = '';

    #[ORM\Column(length: 90)]
    private string $slug = '';

    #[ORM\Column(length: 20)]
    private string $color = 'coral';

    /** Posición en el menú de la tienda y en las pestañas del punto de venta. */
    #[ORM\Column]
    private int $orden = 0;

    #[ORM\Column]
    private bool $activa = true;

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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = \in_array($color, self::COLORES, true) ? $color : 'coral';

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

    public function isActiva(): bool
    {
        return $this->activa;
    }

    public function setActiva(bool $activa): static
    {
        $this->activa = $activa;

        return $this;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'color' => $this->color,
            'orden' => $this->orden,
            'activa' => $this->activa,
        ];
    }
}

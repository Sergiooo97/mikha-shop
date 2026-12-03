<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FolioLoteRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Una hoja de folios impresos en blanco: P-00051 a P-00150. Esos números
 * quedan apartados aunque todavía no tengan producto, para que el folio
 * automático nunca repita uno que ya está pegado en una pieza. Se registran
 * después, escaneando la etiqueta (panel → Registrar con cámara).
 */
#[ORM\Entity(repositoryClass: FolioLoteRepository::class)]
#[ORM\Table(name: 'tienda_folio_lote')]
class FolioLote
{
    /** Por hoja impresa: más no cabe en una sesión de pegado razonable. */
    public const MAX_POR_LOTE = 500;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Número del primer folio (51 = «P-00051»). */
    #[ORM\Column]
    private int $desde;

    #[ORM\Column]
    private int $hasta;

    /** Nombre de quien lo generó, tal cual (si se borra el usuario, se conserva). */
    #[ORM\Column(length: 120)]
    private string $creadoPor;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    public function __construct(int $desde, int $cantidad, string $creadoPor)
    {
        $this->desde = $desde;
        $this->hasta = $desde + $cantidad - 1;
        $this->creadoPor = mb_substr($creadoPor, 0, 120);
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDesde(): int
    {
        return $this->desde;
    }

    public function getHasta(): int
    {
        return $this->hasta;
    }

    public function contiene(int $numero): bool
    {
        return $numero >= $this->desde && $numero <= $this->hasta;
    }

    /** @return list<string> */
    public function folios(): array
    {
        return array_map(Producto::folio(...), range($this->desde, $this->hasta));
    }

    /** @param int $usados cuántos de sus folios ya tienen producto */
    public function aArray(int $usados = 0): array
    {
        return [
            'id' => $this->id,
            'primero' => Producto::folio($this->desde),
            'ultimo' => Producto::folio($this->hasta),
            'cantidad' => $this->hasta - $this->desde + 1,
            'usados' => $usados,
            'folios' => $this->folios(),
            'creadoPor' => $this->creadoPor,
            'creadoEn' => $this->creadoEn->format(\DATE_ATOM),
        ];
    }
}

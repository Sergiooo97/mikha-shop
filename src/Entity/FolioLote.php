<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FolioLoteRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Una hoja de folios impresos en blanco: P-00051 a P-00150 (o de contenedor:
 * C-001 a C-010). Esos números
 * quedan apartados aunque todavía no tengan producto, para que el folio
 * automático nunca repita uno que ya está pegado en una pieza. Se registran
 * después, escaneando la etiqueta (panel → Registrar con cámara).
 *
 * Cada folio de la hoja tiene además su fila en tienda_folio (ver Folio).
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

    /** Hoja de prueba (TEST-): se borra junto con sus folios y productos. */
    #[ORM\Column(options: ['default' => false])]
    private bool $prueba;

    /** producto | contenedor (ver Folio). */
    #[ORM\Column(length: 12, options: ['default' => Folio::PRODUCTO])]
    private string $tipo;

    public function __construct(int $desde, int $cantidad, string $creadoPor, bool $prueba = false, string $tipo = Folio::PRODUCTO)
    {
        $this->tipo = Folio::CONTENEDOR === $tipo ? Folio::CONTENEDOR : Folio::PRODUCTO;
        $this->prueba = $prueba && Folio::PRODUCTO === $this->tipo;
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

    public function isPrueba(): bool
    {
        return $this->prueba;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    /** @return list<string> */
    public function folios(): array
    {
        return array_map($this->codigo(...), range($this->desde, $this->hasta));
    }

    /** «P-00051 – P-00082» */
    public function rango(): string
    {
        return $this->codigo($this->desde).' – '.$this->codigo($this->hasta);
    }

    private function codigo(int $n): string
    {
        return Folio::CONTENEDOR === $this->tipo ? Producto::contenedor($n) : Producto::folio($n, $this->prueba);
    }

    /**
     * @param int          $usados  cuántos de sus folios ya tienen producto
     * @param list<string> $vigentes los que se pueden imprimir (sin los anulados ni los borrados)
     */
    public function aArray(int $usados = 0, ?array $vigentes = null): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'prueba' => $this->prueba,
            'primero' => $this->codigo($this->desde),
            'ultimo' => $this->codigo($this->hasta),
            'cantidad' => $this->hasta - $this->desde + 1,
            'usados' => $usados,
            'folios' => $vigentes ?? $this->folios(),
            'creadoPor' => $this->creadoPor,
            'creadoEn' => $this->creadoEn->format(\DATE_ATOM),
        ];
    }
}

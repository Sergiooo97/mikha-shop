<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FolioRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cada folio que la tienda ha emitido: de producto («P-00042», o «TEST-00003»
 * en modo prueba) o de contenedor («C-007»). Sale de una hoja en blanco
 * (`lote`) o es **manual**: asignado o escrito al registrar un producto, o un
 * contenedor escrito a mano. Que exista aquí garantiza que el número nunca se
 * repite, aunque su producto se borre: la etiqueta puede seguir pegada.
 *
 * Su estado se deduce: **registrado** si un producto tiene ese SKU (o, en un
 * contenedor, si hay productos dentro), **anulado** si se dio de baja
 * (etiqueta perdida o dañada: ya no se puede usar), y **libre** en otro caso
 * (en blanco, listo para usarse).
 *
 * Los de prueba (TEST-) se borran de verdad desde panel → Folios.
 */
#[ORM\Entity(repositoryClass: FolioRepository::class)]
#[ORM\Table(name: 'tienda_folio')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_folio_codigo', columns: ['codigo'])]
class Folio
{
    public const PRODUCTO = 'producto';
    public const CONTENEDOR = 'contenedor';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $codigo;

    #[ORM\Column(options: ['default' => false])]
    private bool $prueba;

    /** producto | contenedor (se deduce del código). */
    #[ORM\Column(length: 12, options: ['default' => self::PRODUCTO])]
    private string $tipo;

    /** La hoja en blanco de la que salió; null si es manual. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?FolioLote $lote;

    #[ORM\Column(options: ['default' => false])]
    private bool $anulado = false;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    public function __construct(string $codigo, ?FolioLote $lote = null)
    {
        $this->codigo = mb_strtoupper($codigo);
        $this->prueba = Producto::esFolioDePrueba($this->codigo);
        $this->tipo = str_starts_with($this->codigo, Producto::CONTENEDOR_PREFIJO) ? self::CONTENEDOR : self::PRODUCTO;
        $this->lote = $lote;
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function isPrueba(): bool
    {
        return $this->prueba;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function esContenedor(): bool
    {
        return self::CONTENEDOR === $this->tipo;
    }

    public function getLote(): ?FolioLote
    {
        return $this->lote;
    }

    public function isAnulado(): bool
    {
        return $this->anulado;
    }

    public function setAnulado(bool $anulado): static
    {
        $this->anulado = $anulado;

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    /**
     * @param array<string, mixed>|null $producto el que lo usa (resumen), si hay
     * @param array{productos: int, piezas: int}|null $contenido de un contenedor con productos
     */
    public function aArray(?array $producto = null, ?array $contenido = null): array
    {
        $usado = null !== $producto || null !== $contenido;

        return [
            'codigo' => $this->codigo,
            'tipo' => $this->tipo,
            'prueba' => $this->prueba,
            'estado' => $usado ? 'registrado' : ($this->anulado ? 'anulado' : 'libre'),
            'producto' => $producto,
            'contenido' => $contenido,
            'origen' => null === $this->lote ? 'manual' : 'hoja',
            'lote' => $this->lote?->getId(),
            'hoja' => $this->lote?->rango(),
            'creadoEn' => $this->creadoEn->format(\DATE_ATOM),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductoRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un artículo del inventario. El mismo stock lo venden el punto de venta y la
 * tienda en línea: cada venta lo descuenta al momento (ver Service\Ventas).
 *
 * Los importes van en centavos (enteros) para que las sumas no arrastren
 * errores de redondeo.
 */
#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[ORM\Table(name: 'tienda_producto')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_producto_slug', columns: ['slug'])]
#[ORM\UniqueConstraint(name: 'uniq_tienda_producto_sku', columns: ['sku'])]
#[ORM\Index(name: 'idx_tienda_producto_codigo_barras', columns: ['codigo_barras'])]
#[ORM\HasLifecycleCallbacks]
class Producto
{
    /** Fotos por producto. */
    public const MAX_IMAGENES = 6;

    /**
     * Folio de producto: «P-00001», «P-00002»... Es el SKU que se genera solo
     * y lo que lleva su etiqueta QR. Sólo mayúsculas, cifras y guion, para
     * que el QR salga en modo alfanumérico (más chico y fácil de leer).
     */
    public const FOLIO_PREFIJO = 'P-';
    public const FOLIO_CIFRAS = 5;

    /**
     * Modo prueba: «TEST-00001». Un producto de prueba no se vende en ningún
     * canal y se borra de verdad (con su folio) desde panel → Folios.
     */
    public const PREFIJO_PRUEBA = 'TEST-';

    /**
     * Los folios de contenedor («C-001») son de otra familia: un SKU no puede
     * tener esa forma, para que el escáner nunca confunda una caja con un
     * producto.
     */
    public const PATRON_CONTENEDOR = '~^C-?\d{1,4}$~';
    public const CONTENEDOR_PREFIJO = 'C-';
    public const CONTENEDOR_CIFRAS = 3;

    public static function folio(int $numero, bool $prueba = false): string
    {
        return ($prueba ? self::PREFIJO_PRUEBA : self::FOLIO_PREFIJO).str_pad((string) $numero, self::FOLIO_CIFRAS, '0', \STR_PAD_LEFT);
    }

    /** 7 → «C-007». */
    public static function contenedor(int $numero): string
    {
        return self::CONTENEDOR_PREFIJO.str_pad((string) $numero, self::CONTENEDOR_CIFRAS, '0', \STR_PAD_LEFT);
    }

    public static function esFolioDePrueba(string $sku): bool
    {
        return str_starts_with(mb_strtoupper($sku), self::PREFIJO_PRUEBA);
    }

    public function esPrueba(): bool
    {
        return self::esFolioDePrueba($this->sku);
    }

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    private string $nombre = '';

    #[ORM\Column(length: 180)]
    private string $slug = '';

    /** Clave interna; también se puede teclear o escanear en el punto de venta. */
    #[ORM\Column(length: 40)]
    private string $sku = '';

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $codigoBarras = null;

    #[ORM\Column(type: 'text')]
    private string $descripcion = '';

    #[ORM\Column]
    private int $precio = 0;

    /** Precio tachado para mostrar una oferta; null si no hay. */
    #[ORM\Column(nullable: true)]
    private ?int $precioAnterior = null;

    #[ORM\Column]
    private int $stock = 0;

    /** Con este stock o menos, el panel lo marca para resurtir. */
    #[ORM\Column]
    private int $stockMinimo = 3;

    /**
     * La portada: nombre del archivo en almacen/productos/. Es siempre la
     * primera de $imagenes; la caja, el carrito y las listas sólo usan ésta.
     */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $imagen = null;

    /**
     * Todas las fotos, en orden (la primera es la portada). Null en los
     * productos de antes de la galería: para ellos cuenta sólo $imagen.
     *
     * @var list<string>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $imagenes = null;

    /**
     * Dónde está guardado (la caja: «C-01»). Sólo para el personal: no sale
     * en la tienda en línea.
     */
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $ubicacion = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Categoria $categoria = null;

    /** Inactivo: no se vende en ningún canal. */
    #[ORM\Column]
    private bool $activo = true;

    /** Se muestra en la tienda en línea; si no, sólo se vende en mostrador. */
    #[ORM\Column]
    private bool $enLinea = true;

    #[ORM\Column]
    private bool $destacado = false;

    /** Promoción: un pedido que lo lleve no paga envío (es un solo viaje). */
    #[ORM\Column(options: ['default' => false])]
    private bool $envioGratis = false;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $this->creadoEn = $this->actualizadoEn = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function marcarActualizado(): void
    {
        $this->actualizadoEn = new \DateTimeImmutable();
    }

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

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): static
    {
        $this->sku = mb_strtoupper(trim($sku));

        return $this;
    }

    public function getCodigoBarras(): ?string
    {
        return $this->codigoBarras;
    }

    public function setCodigoBarras(?string $codigoBarras): static
    {
        $codigoBarras = null !== $codigoBarras ? trim($codigoBarras) : null;
        $this->codigoBarras = '' === $codigoBarras ? null : $codigoBarras;

        return $this;
    }

    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    public function setDescripcion(string $descripcion): static
    {
        $this->descripcion = trim($descripcion);

        return $this;
    }

    public function getPrecio(): int
    {
        return $this->precio;
    }

    public function setPrecio(int $precio): static
    {
        $this->precio = max(0, $precio);

        return $this;
    }

    public function getPrecioAnterior(): ?int
    {
        return $this->precioAnterior;
    }

    public function setPrecioAnterior(?int $precioAnterior): static
    {
        $this->precioAnterior = null !== $precioAnterior && $precioAnterior > 0 ? $precioAnterior : null;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = max(0, $stock);

        return $this;
    }

    public function getStockMinimo(): int
    {
        return $this->stockMinimo;
    }

    public function setStockMinimo(int $stockMinimo): static
    {
        $this->stockMinimo = max(0, $stockMinimo);

        return $this;
    }

    public function getImagen(): ?string
    {
        return $this->imagen;
    }

    /** @return list<string> */
    public function getImagenes(): array
    {
        return $this->imagenes ?? (null !== $this->imagen ? [$this->imagen] : []);
    }

    /**
     * Fija la galería completa y, con ella, la portada.
     *
     * @param list<string> $imagenes
     */
    public function setImagenes(array $imagenes): static
    {
        $imagenes = array_values(array_unique($imagenes));
        $this->imagenes = [] === $imagenes ? null : $imagenes;
        $this->imagen = $imagenes[0] ?? null;

        return $this;
    }

    public function getCategoria(): ?Categoria
    {
        return $this->categoria;
    }

    public function setCategoria(?Categoria $categoria): static
    {
        $this->categoria = $categoria;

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

    public function isEnLinea(): bool
    {
        return $this->enLinea;
    }

    public function setEnLinea(bool $enLinea): static
    {
        $this->enLinea = $enLinea;

        return $this;
    }

    public function isDestacado(): bool
    {
        return $this->destacado;
    }

    public function setDestacado(bool $destacado): static
    {
        $this->destacado = $destacado;

        return $this;
    }

    public function getUbicacion(): ?string
    {
        return $this->ubicacion;
    }

    public function setUbicacion(?string $ubicacion): static
    {
        $this->ubicacion = self::normalizarUbicacion((string) $ubicacion);

        return $this;
    }

    /**
     * Mayúsculas, y el contenedor con su folio de tres cifras: «c1», «C 01» y
     * «C-1» quedan como «C-001» (lo mismo que su etiqueta), para que se
     * ordenen bien y no se dupliquen. Otras letras («A 3») llevan dos cifras
     * («A-03»); otro texto («C-04 Y C-05», «A1-C03») sólo pasa a mayúsculas.
     * Vacío = null.
     */
    public static function normalizarUbicacion(string $texto): ?string
    {
        $texto = mb_strtoupper(trim((string) preg_replace('~\s+~u', ' ', $texto)));
        if ('' === $texto) {
            return null;
        }
        if (1 === preg_match('~^([A-Z]{1,3}) ?-? ?(\d{1,4})$~', $texto, $m)) {
            return 'C' === $m[1] ? self::contenedor((int) $m[2]) : \sprintf('%s-%02d', $m[1], (int) $m[2]);
        }

        return $texto;
    }

    public function isEnvioGratis(): bool
    {
        return $this->envioGratis;
    }

    public function setEnvioGratis(bool $envioGratis): static
    {
        $this->envioGratis = $envioGratis;

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function getActualizadoEn(): \DateTimeImmutable
    {
        return $this->actualizadoEn;
    }

    /** Lo que ve el cliente de la tienda en línea: sin datos internos. */
    public function aArrayPublico(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'descripcion' => $this->descripcion,
            'precio' => $this->precio,
            'precioAnterior' => $this->precioAnterior,
            'disponible' => $this->stock,
            'imagen' => null !== $this->imagen ? '/api/imagenes/'.$this->imagen : null,
            'imagenes' => array_map(static fn (string $n) => '/api/imagenes/'.$n, $this->getImagenes()),
            'destacado' => $this->destacado,
            'envioGratis' => $this->envioGratis,
            'categoria' => $this->categoria?->aArray(),
        ];
    }

    public function aArray(): array
    {
        return [
            ...$this->aArrayPublico(),
            'sku' => $this->sku,
            'codigoBarras' => $this->codigoBarras,
            'stock' => $this->stock,
            'stockMinimo' => $this->stockMinimo,
            'activo' => $this->activo,
            'enLinea' => $this->enLinea,
            'ubicacion' => $this->ubicacion,
            'prueba' => $this->esPrueba(),
            'actualizadoEn' => $this->actualizadoEn->format(\DATE_ATOM),
        ];
    }
}

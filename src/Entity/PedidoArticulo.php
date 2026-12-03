<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tienda_pedido_articulo')]
class PedidoArticulo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'articulos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Pedido $pedido;

    /** Null si el producto se borró después: el ticket conserva nombre y precio. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Producto $producto;

    #[ORM\Column(length: 160)]
    private string $nombre;

    #[ORM\Column(length: 40)]
    private string $sku;

    #[ORM\Column]
    private int $precioUnitario;

    #[ORM\Column]
    private int $cantidad;

    #[ORM\Column]
    private int $importe;

    public function __construct(Producto $producto, int $cantidad)
    {
        $this->producto = $producto;
        $this->nombre = $producto->getNombre();
        $this->sku = $producto->getSku();
        $this->precioUnitario = $producto->getPrecio();
        $this->cantidad = $cantidad;
        $this->importe = $this->precioUnitario * $cantidad;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPedido(): Pedido
    {
        return $this->pedido;
    }

    public function setPedido(Pedido $pedido): static
    {
        $this->pedido = $pedido;

        return $this;
    }

    public function getProducto(): ?Producto
    {
        return $this->producto;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getPrecioUnitario(): int
    {
        return $this->precioUnitario;
    }

    public function getImporte(): int
    {
        return $this->importe;
    }

    /** `$interno`: suma dónde está guardado hoy el producto (sólo para el panel). */
    public function aArray(bool $interno = false): array
    {
        return [
            'productoId' => $this->producto?->getId(),
            'nombre' => $this->nombre,
            'sku' => $this->sku,
            'precioUnitario' => $this->precioUnitario,
            'cantidad' => $this->cantidad,
            'importe' => $this->importe,
        ] + ($interno ? ['ubicacion' => $this->producto?->getUbicacion()] : []);
    }
}

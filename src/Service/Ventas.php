<?php

declare(strict_types=1);

namespace App\Service;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Pedido;
use App\Entity\PedidoArticulo;
use App\Entity\Producto;
use App\Entity\Usuario;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Alta y cancelación de ventas de los dos canales.
 *
 * Todo ocurre en una transacción: si falta stock de un artículo, no se
 * descuenta ninguno y no queda pedido a medias.
 *
 * Con el catálogo de demostración (TIENDA_FUENTE=json) el pedido se arma y se
 * valida igual, pero sólo en memoria: no se guarda ni descuenta stock.
 */
final class Ventas
{
    /** Más piezas de un mismo artículo en un pedido es casi seguro un error de captura. */
    private const MAX_PIEZAS = 999;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductoRepository $productos,
        private readonly FuenteCatalogo $fuente,
    ) {
    }

    /**
     * Normaliza lo que manda el carrito o el ticket: [{productoId, cantidad}].
     * Junta líneas repetidas del mismo producto.
     *
     * @return array<int, int> cantidad por id de producto
     */
    public static function leerArticulos(mixed $articulos): array
    {
        if (!\is_array($articulos) || [] === $articulos) {
            throw new DatosInvalidos('El pedido no tiene artículos.');
        }

        $cantidades = [];
        foreach ($articulos as $linea) {
            $id = \is_array($linea) ? filter_var($linea['productoId'] ?? null, \FILTER_VALIDATE_INT) : false;
            $cantidad = \is_array($linea) ? filter_var($linea['cantidad'] ?? null, \FILTER_VALIDATE_INT) : false;
            if (false === $id || false === $cantidad || $cantidad < 1) {
                throw new DatosInvalidos('Hay un artículo con una cantidad no válida.');
            }
            $cantidades[$id] = ($cantidades[$id] ?? 0) + $cantidad;
            if ($cantidades[$id] > self::MAX_PIEZAS) {
                throw new DatosInvalidos('La cantidad máxima por artículo es '.self::MAX_PIEZAS.'.');
            }
        }

        return $cantidades;
    }

    /**
     * Crea el pedido y descuenta el inventario.
     *
     * `$preparar` recibe el pedido con sus artículos ya cargados, para fijar
     * cliente, totales y pago antes de guardar. Si lanza DatosInvalidos, no
     * se guarda nada.
     *
     * @param array<int, int>         $cantidades
     * @param callable(Pedido): void $preparar
     */
    public function crear(string $canal, array $cantidades, callable $preparar, ?Usuario $usuario = null): Pedido
    {
        if ($this->fuente->esDemo()) {
            return $this->simular($canal, $cantidades, $preparar, $usuario);
        }

        return $this->em->wrapInTransaction(function () use ($canal, $cantidades, $preparar, $usuario): Pedido {
            $pedido = new Pedido($canal);
            $pedido->setUsuario($usuario);

            foreach ($cantidades as $id => $cantidad) {
                $producto = $this->productos->find($id);
                if (!$producto instanceof Producto || !$producto->isActivo()
                    || (Pedido::CANAL_WEB === $canal && !$producto->isEnLinea())) {
                    throw new DatosInvalidos('Uno de los artículos ya no está a la venta.');
                }

                if (!$this->productos->descontarStock($id, $cantidad)) {
                    $this->em->refresh($producto);
                    $disponible = $producto->getStock();
                    throw new DatosInvalidos(0 === $disponible
                        ? sprintf('«%s» se agotó.', $producto->getNombre())
                        : sprintf('De «%s» sólo quedan %d.', $producto->getNombre(), $disponible));
                }

                $pedido->agregarArticulo(new PedidoArticulo($producto, $cantidad));
            }

            $preparar($pedido);

            $this->em->persist($pedido);
            $this->em->flush();
            // El folio sale del id, que sólo existe después de insertar.
            $pedido->asignarFolio();
            $this->em->flush();

            // El UPDATE directo no toca las entidades cargadas: se recargan
            // para que la respuesta muestre el stock real.
            foreach ($pedido->getArticulos() as $articulo) {
                if (null !== $articulo->getProducto()) {
                    $this->em->refresh($articulo->getProducto());
                }
            }

            return $pedido;
        });
    }

    /** @param array<int, int> $cantidades */
    private function simular(string $canal, array $cantidades, callable $preparar, ?Usuario $usuario): Pedido
    {
        $pedido = new Pedido($canal);
        $pedido->setUsuario($usuario);

        foreach ($cantidades as $id => $cantidad) {
            $producto = $this->fuente->paraVenta($id)
                ?? throw new DatosInvalidos('Uno de los artículos ya no está a la venta.');
            if ($producto->getStock() < $cantidad) {
                throw new DatosInvalidos(0 === $producto->getStock()
                    ? sprintf('«%s» se agotó.', $producto->getNombre())
                    : sprintf('De «%s» sólo quedan %d.', $producto->getNombre(), $producto->getStock()));
            }
            $pedido->agregarArticulo(new PedidoArticulo($producto, $cantidad));
        }

        $preparar($pedido);
        $pedido->asignarFolioDemo();

        return $pedido;
    }

    /** Pasa un pedido a otro estado; al cancelarlo, las piezas vuelven al inventario. */
    public function cambiarEstado(Pedido $pedido, string $estado): void
    {
        if ($pedido->estaCancelado()) {
            throw new DatosInvalidos('El pedido ya está cancelado.');
        }
        if ($pedido->getEstado() === $estado) {
            return;
        }

        $validos = Pedido::CANAL_WEB === $pedido->getCanal()
            ? Pedido::ESTADOS_WEB
            : [Pedido::ESTADO_COMPLETADO, Pedido::ESTADO_CANCELADO];
        if (!\in_array($estado, $validos, true)) {
            throw new DatosInvalidos('Ese estado no aplica a este pedido.');
        }
        if (Pedido::ESTADO_ENTREGADO === $pedido->getEstado() && Pedido::ESTADO_CANCELADO === $estado) {
            throw new DatosInvalidos('Un pedido entregado no se puede cancelar.');
        }

        $this->em->wrapInTransaction(function () use ($pedido, $estado): void {
            if (Pedido::ESTADO_CANCELADO === $estado) {
                foreach ($pedido->getArticulos() as $articulo) {
                    if (null !== $producto = $articulo->getProducto()) {
                        $this->productos->devolverStock((int) $producto->getId(), $articulo->getCantidad());
                    }
                }
            }

            $pedido->setEstado($estado);
            $this->em->flush();
        });
    }
}

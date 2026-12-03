<?php

declare(strict_types=1);

namespace App\Catalogo;

use App\Entity\Categoria;
use App\Entity\Producto;
use App\Repository\CategoriaRepository;
use App\Repository\ProductoRepository;

/** El catálogo real, en las tablas tienda_*. */
final class FuenteBd implements FuenteCatalogo
{
    public function __construct(
        private readonly ProductoRepository $productos,
        private readonly CategoriaRepository $categorias,
    ) {
    }

    public function esDemo(): bool
    {
        return false;
    }

    public function categorias(bool $soloActivas = false): array
    {
        return array_map(static fn (Categoria $c) => $c->aArray(), $this->categorias->ordenadas($soloActivas));
    }

    public function catalogo(?string $categoria, ?string $busqueda, bool $soloDestacados): array
    {
        return array_map(static fn (Producto $p) => $p->aArrayPublico(), $this->productos->catalogo($categoria, $busqueda, $soloDestacados));
    }

    public function porIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $lista = $this->productos->findBy(['id' => $ids, 'activo' => true, 'enLinea' => true]);

        return array_map(static fn (Producto $p) => $p->aArrayPublico(), $lista);
    }

    public function producto(string $slug): ?array
    {
        $producto = $this->productos->findOneBy(['slug' => $slug, 'activo' => true, 'enLinea' => true]);
        if (null === $producto || false === $producto->getCategoria()?->isActiva()) {
            return null;
        }

        return $producto->aArrayPublico();
    }

    public function inventario(?string $busqueda = null, bool $soloActivos = false): array
    {
        return array_map(static fn (Producto $p) => $p->aArray(), $this->productos->inventario($busqueda, $soloActivos));
    }

    public function porCodigo(string $codigo): ?array
    {
        $producto = $this->productos->porCodigo($codigo);

        return null !== $producto && $producto->isActivo() ? $producto->aArray() : null;
    }

    public function porResurtir(int $limite = 8): array
    {
        return array_map(static fn (Producto $p) => $p->aArray(), $this->productos->porResurtir($limite));
    }

    public function paraVenta(int $id): ?Producto
    {
        return $this->productos->find($id);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalogo;

use App\Entity\Producto;

/**
 * De dónde salen categorías y productos: la base de datos (lo normal) o un
 * archivo JSON de demostración con cientos de productos (TIENDA_FUENTE=json).
 *
 * Las lecturas devuelven arreglos con la forma de Producto::aArrayPublico() o
 * aArray(); el JSON añade campos de marketplace (marca, galería, calificación,
 * vendidos...) que el frontend muestra cuando existen.
 */
interface FuenteCatalogo
{
    /** En modo demostración el catálogo es de sólo lectura y las ventas no se guardan. */
    public function esDemo(): bool;

    /** @return list<array<string, mixed>> */
    public function categorias(bool $soloActivas = false): array;

    /**
     * Lo que se muestra en la tienda en línea, sin ordenar ni paginar.
     *
     * @return list<array<string, mixed>>
     */
    public function catalogo(?string $categoria, ?string $busqueda, bool $soloDestacados): array;

    /**
     * Productos visibles en línea con esos ids (para poner al día el carrito).
     *
     * @param list<int> $ids
     *
     * @return list<array<string, mixed>>
     */
    public function porIds(array $ids): array;

    /** @return array<string, mixed>|null */
    public function producto(string $slug): ?array;

    /**
     * Todo el inventario (punto de venta y panel), con datos internos.
     *
     * @return list<array<string, mixed>>
     */
    public function inventario(?string $busqueda = null, bool $soloActivos = false): array;

    /** @return array<string, mixed>|null */
    public function porCodigo(string $codigo): ?array;

    /** @return list<array<string, mixed>> */
    public function porResurtir(int $limite = 8): array;

    /** El producto como entidad, para armar un pedido. Null si no existe. */
    public function paraVenta(int $id): ?Producto;
}

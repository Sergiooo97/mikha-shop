<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Producto;
use App\Service\Folios;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Producto> */
final class ProductoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /**
     * Catálogo de la tienda en línea: activos, visibles en línea y de una
     * categoría activa (o sin categoría).
     *
     * @return list<Producto>
     */
    public function catalogo(?string $categoria = null, ?string $busqueda = null, bool $soloDestacados = false): array
    {
        $qb = $this->base()
            ->andWhere('p.activo = true AND p.enLinea = true')
            ->andWhere('c.id IS NULL OR c.activa = true');

        if (null !== $categoria && '' !== $categoria) {
            $qb->andWhere('c.slug = :categoria')->setParameter('categoria', $categoria);
        }
        if ($soloDestacados) {
            $qb->andWhere('p.destacado = true');
        }
        $this->buscar($qb, $busqueda);

        // Primero lo que hay en existencia: lo agotado se muestra al final.
        return $qb->addSelect('CASE WHEN p.stock > 0 THEN 0 ELSE 1 END AS HIDDEN agotado')
            ->orderBy('agotado', 'ASC')
            ->addOrderBy('p.destacado', 'DESC')
            ->addOrderBy('p.nombre', 'ASC')
            ->getQuery()->getResult();
    }

    /**
     * Punto de venta y panel: todo el inventario, incluidos los productos que
     * sólo se venden en mostrador.
     *
     * @return list<Producto>
     */
    public function inventario(?string $busqueda = null, bool $soloActivos = false): array
    {
        $qb = $this->base();
        if ($soloActivos) {
            $qb->andWhere('p.activo = true');
        }
        $this->buscar($qb, $busqueda);

        return $qb->orderBy('p.nombre', 'ASC')->getQuery()->getResult();
    }

    /** Lo que lee el escáner o se teclea en caja: SKU o código de barras exactos. */
    public function porCodigo(string $codigo): ?Producto
    {
        $codigo = trim($codigo);

        return $this->createQueryBuilder('p')
            ->where('p.sku = :sku OR p.codigoBarras = :codigo')
            ->setParameter('sku', mb_strtoupper($codigo))
            ->setParameter('codigo', $codigo)
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    /** @return list<Producto> */
    public function porResurtir(int $limite = 8): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.activo = true AND p.stock <= p.stockMinimo')
            ->orderBy('p.stock', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()->getResult();
    }

    public function slugOcupado(string $slug, ?int $excepto = null): bool
    {
        return $this->ocupado('slug', $slug, $excepto);
    }

    /**
     * El número de folio más alto que ya tiene un producto («P-00041» → 41).
     * Los SKU tecleados a mano con otra forma no cuentan.
     */
    public function mayorFolio(): int
    {
        $skus = $this->createQueryBuilder('p')->select('p.sku')
            ->where('p.sku LIKE :prefijo')->setParameter('prefijo', Producto::FOLIO_PREFIJO.'%')
            ->getQuery()->getSingleColumnResult();

        $mayor = 0;
        foreach ($skus as $sku) {
            $mayor = max($mayor, Folios::numero((string) $sku) ?? 0);
        }

        return $mayor;
    }

    /** Cuántos de estos folios ya tienen producto. */
    public function cuantosConSku(array $skus): int
    {
        if ([] === $skus) {
            return 0;
        }

        return (int) $this->createQueryBuilder('p')->select('COUNT(p.id)')
            ->where('p.sku IN (:skus)')->setParameter('skus', $skus)
            ->getQuery()->getSingleScalarResult();
    }

    public function skuOcupado(string $sku, ?int $excepto = null): bool
    {
        return $this->ocupado('sku', mb_strtoupper(trim($sku)), $excepto);
    }

    /**
     * Descuenta existencias sólo si alcanzan, en una sola sentencia: dos cajas
     * (o una caja y la web) vendiendo la última pieza a la vez no pueden
     * dejar el stock en negativo.
     */
    public function descontarStock(int $id, int $cantidad): bool
    {
        return 1 === $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Producto p SET p.stock = p.stock - :cantidad WHERE p.id = :id AND p.stock >= :cantidad'
        )->execute(['id' => $id, 'cantidad' => $cantidad]);
    }

    public function devolverStock(int $id, int $cantidad): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Producto p SET p.stock = p.stock + :cantidad WHERE p.id = :id'
        )->execute(['id' => $id, 'cantidad' => $cantidad]);
    }

    private function base(): QueryBuilder
    {
        return $this->createQueryBuilder('p')->leftJoin('p.categoria', 'c')->addSelect('c');
    }

    private function buscar(QueryBuilder $qb, ?string $busqueda): void
    {
        $busqueda = trim((string) $busqueda);
        if ('' === $busqueda) {
            return;
        }

        $qb->andWhere('p.nombre LIKE :q OR p.sku LIKE :q OR p.codigoBarras = :exacto OR p.descripcion LIKE :q')
            ->setParameter('q', '%'.addcslashes($busqueda, '%_\\').'%')
            ->setParameter('exacto', $busqueda);
    }

    private function ocupado(string $campo, string $valor, ?int $excepto): bool
    {
        $qb = $this->createQueryBuilder('p')->select('COUNT(p.id)')
            ->where("p.$campo = :valor")->setParameter('valor', $valor);
        if (null !== $excepto) {
            $qb->andWhere('p.id <> :id')->setParameter('id', $excepto);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Pedido;
use App\Entity\Usuario;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Pedido> */
final class PedidoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pedido::class);
    }

    /** @return list<Pedido> */
    public function buscar(?string $canal, ?string $estado, ?string $texto, int $limite = 100): array
    {
        // Primero los ids: setMaxResults junto a un JOIN de colección cortaría
        // los artículos del último pedido.
        $qb = $this->createQueryBuilder('p')
            ->select('p.id')
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limite);

        if (\in_array($canal, [Pedido::CANAL_POS, Pedido::CANAL_WEB], true)) {
            $qb->andWhere('p.canal = :canal')->setParameter('canal', $canal);
        }
        if (null !== $estado && '' !== $estado) {
            $qb->andWhere('p.estado = :estado')->setParameter('estado', $estado);
        }
        $texto = trim((string) $texto);
        if ('' !== $texto) {
            $qb->andWhere('p.folio LIKE :t OR p.clienteNombre LIKE :t OR p.clienteTelefono LIKE :t OR p.clienteEmail LIKE :t')
                ->setParameter('t', '%'.addcslashes($texto, '%_\\').'%');
        }

        $ids = $qb->getQuery()->getSingleColumnResult();
        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('p')
            ->leftJoin('p.articulos', 'a')->addSelect('a')
            ->leftJoin('p.usuario', 'u')->addSelect('u')
            ->where('p.id IN (:ids)')->setParameter('ids', $ids)
            ->orderBy('p.id', 'DESC')
            ->getQuery()->getResult();
    }

    /**
     * Ventas no canceladas entre dos instantes, opcionalmente de un canal o
     * de un cajero.
     *
     * @return list<Pedido>
     */
    public function vendidos(\DateTimeImmutable $desde, \DateTimeImmutable $hasta, ?string $canal = null, ?Usuario $usuario = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.creadoEn >= :desde AND p.creadoEn < :hasta')
            ->andWhere('p.estado <> :cancelado')
            ->setParameter('desde', $desde)
            ->setParameter('hasta', $hasta)
            ->setParameter('cancelado', Pedido::ESTADO_CANCELADO)
            ->orderBy('p.id', 'DESC');

        if (null !== $canal) {
            $qb->andWhere('p.canal = :canal')->setParameter('canal', $canal);
        }
        if (null !== $usuario) {
            $qb->andWhere('p.usuario = :usuario')->setParameter('usuario', $usuario);
        }

        return $qb->getQuery()->getResult();
    }

    public function contarPorEstado(string $canal, string $estado): int
    {
        return (int) $this->createQueryBuilder('p')->select('COUNT(p.id)')
            ->where('p.canal = :canal AND p.estado = :estado')
            ->setParameter('canal', $canal)->setParameter('estado', $estado)
            ->getQuery()->getSingleScalarResult();
    }

    /**
     * Piezas vendidas por producto en el periodo.
     *
     * @return list<array{nombre: string, piezas: int, importe: int}>
     */
    public function masVendidos(\DateTimeImmutable $desde, int $limite = 5): array
    {
        $filas = $this->getEntityManager()->createQuery(
            'SELECT a.nombre AS nombre, SUM(a.cantidad) AS piezas, SUM(a.importe) AS importe
             FROM App\Entity\PedidoArticulo a JOIN a.pedido p
             WHERE p.creadoEn >= :desde AND p.estado <> :cancelado
             GROUP BY a.nombre ORDER BY piezas DESC'
        )->setParameters(['desde' => $desde, 'cancelado' => Pedido::ESTADO_CANCELADO])
            ->setMaxResults($limite)->getArrayResult();

        return array_map(static fn (array $f) => ['nombre' => $f['nombre'], 'piezas' => (int) $f['piezas'], 'importe' => (int) $f['importe']], $filas);
    }
}

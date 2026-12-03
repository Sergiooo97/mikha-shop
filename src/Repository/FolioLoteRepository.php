<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\FolioLote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<FolioLote> */
final class FolioLoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FolioLote::class);
    }

    /** El número de folio más alto ya apartado en una hoja (0 si no hay). */
    public function mayorApartado(): int
    {
        return (int) $this->createQueryBuilder('l')->select('MAX(l.hasta)')->getQuery()->getSingleScalarResult();
    }

    public function contiene(int $numero): bool
    {
        return (int) $this->createQueryBuilder('l')->select('COUNT(l.id)')
            ->where(':n BETWEEN l.desde AND l.hasta')->setParameter('n', $numero)
            ->getQuery()->getSingleScalarResult() > 0;
    }

    /** @return list<FolioLote> */
    public function recientes(int $limite = 20): array
    {
        return $this->createQueryBuilder('l')->orderBy('l.id', 'DESC')->setMaxResults($limite)->getQuery()->getResult();
    }
}

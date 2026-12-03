<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Folio;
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

    /** @return list<FolioLote> */
    public function recientes(bool $prueba, string $tipo = Folio::PRODUCTO, int $limite = 30): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.prueba = :prueba')->setParameter('prueba', $prueba)
            ->andWhere('l.tipo = :tipo')->setParameter('tipo', $tipo)
            ->orderBy('l.id', 'DESC')->setMaxResults($limite)
            ->getQuery()->getResult();
    }

    /** Borra todas las hojas de prueba. Devuelve cuántas. */
    public function borrarPruebas(): int
    {
        return $this->createQueryBuilder('l')->delete()->where('l.prueba = true')->getQuery()->execute();
    }
}

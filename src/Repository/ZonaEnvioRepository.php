<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ZonaEnvio;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ZonaEnvio> */
final class ZonaEnvioRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ZonaEnvio::class);
    }

    /** @return list<ZonaEnvio> */
    public function ordenadas(bool $soloActivas = false): array
    {
        return $this->findBy($soloActivas ? ['activa' => true] : [], ['orden' => 'ASC', 'nombre' => 'ASC']);
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Categoria;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Categoria> */
final class CategoriaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categoria::class);
    }

    /** @return list<Categoria> */
    public function ordenadas(bool $soloActivas = false): array
    {
        return $this->findBy($soloActivas ? ['activa' => true] : [], ['orden' => 'ASC', 'nombre' => 'ASC']);
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Folio;
use App\Entity\FolioLote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Folio> */
final class FolioRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Folio::class);
    }

    public function porCodigo(string $codigo): ?Folio
    {
        return $this->findOneBy(['codigo' => mb_strtoupper(trim($codigo))]);
    }

    /** El número más alto emitido con ese prefijo («P-», «TEST-» o «C-»); 0 si ninguno. */
    public function mayorNumero(string $prefijo): int
    {
        $codigos = $this->createQueryBuilder('f')->select('f.codigo')
            ->where('f.codigo LIKE :p')->setParameter('p', $prefijo.'%')
            ->getQuery()->getSingleColumnResult();

        return array_reduce($codigos, static fn (int $m, $c) => max($m, (int) substr((string) $c, \strlen($prefijo))), 0);
    }

    /**
     * @return list<Folio> del más nuevo al más viejo
     */
    public function lista(string $tipo, bool $prueba, ?FolioLote $lote = null, string $busqueda = '', int $limite = 1000): array
    {
        $qb = $this->createQueryBuilder('f')->leftJoin('f.lote', 'l')->addSelect('l')
            ->where('f.tipo = :tipo')->setParameter('tipo', $tipo)
            ->andWhere('f.prueba = :prueba')->setParameter('prueba', $prueba)
            ->orderBy('f.codigo', 'DESC')->setMaxResults($limite);
        if (null !== $lote) {
            $qb->andWhere('f.lote = :lote')->setParameter('lote', $lote);
        }
        if ('' !== trim($busqueda)) {
            $qb->andWhere('f.codigo LIKE :q')->setParameter('q', '%'.mb_strtoupper(trim($busqueda)).'%');
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<string> todos los códigos de una hoja que siguen existiendo */
    public function codigosDe(FolioLote $lote, bool $sinAnulados = false): array
    {
        $qb = $this->createQueryBuilder('f')->select('f.codigo')
            ->where('f.lote = :lote')->setParameter('lote', $lote)->orderBy('f.codigo', 'ASC');
        if ($sinAnulados) {
            $qb->andWhere('f.anulado = false');
        }

        return $qb->getQuery()->getSingleColumnResult();
    }

    /** @return array{total: int, anulados: int, manuales: int} */
    public function conteo(string $tipo, bool $prueba): array
    {
        $r = $this->createQueryBuilder('f')
            ->select('COUNT(f.id) AS total', 'SUM(CASE WHEN f.anulado = true THEN 1 ELSE 0 END) AS anulados', 'SUM(CASE WHEN f.lote IS NULL THEN 1 ELSE 0 END) AS manuales')
            ->where('f.tipo = :tipo')->setParameter('tipo', $tipo)
            ->andWhere('f.prueba = :prueba')->setParameter('prueba', $prueba)
            ->getQuery()->getSingleResult();

        return ['total' => (int) $r['total'], 'anulados' => (int) $r['anulados'], 'manuales' => (int) $r['manuales']];
    }

    /** @return list<string> todos los códigos de un tipo */
    public function codigos(string $tipo, bool $prueba): array
    {
        return $this->createQueryBuilder('f')->select('f.codigo')
            ->where('f.tipo = :tipo')->setParameter('tipo', $tipo)
            ->andWhere('f.prueba = :prueba')->setParameter('prueba', $prueba)
            ->getQuery()->getSingleColumnResult();
    }

    /** Borra todos los folios de prueba. Devuelve cuántos. */
    public function borrarPruebas(): int
    {
        return $this->createQueryBuilder('f')->delete()->where('f.prueba = true')->getQuery()->execute();
    }
}

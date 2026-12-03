<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ZonaEnvio;
use App\Repository\ZonaEnvioRepository;
use App\Service\DatosInvalidos;
use App\Service\Texto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Localidades de envío y su precio. Viven en la base aun con el catálogo de
 * demostración: así se pueden preparar antes de abrir la tienda.
 */
#[Route('/api/admin/envios')]
final class ZonasEnvioController extends AbstractController
{
    public function __construct(
        private readonly ZonaEnvioRepository $zonas,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function lista(): JsonResponse
    {
        return $this->json(array_map(static fn (ZonaEnvio $z) => $z->aArray(), $this->zonas->ordenadas()));
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $request): JsonResponse
    {
        $zona = new ZonaEnvio();
        $this->aplicar($zona, $request->toArray());
        $this->em->persist($zona);
        $this->em->flush();

        return $this->json($zona->aArray(), 201);
    }

    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function editar(int $id, Request $request): JsonResponse
    {
        $zona = $this->zonas->find($id) ?? throw new NotFoundHttpException();
        $this->aplicar($zona, $request->toArray());
        $this->em->flush();

        return $this->json($zona->aArray());
    }

    /** Los pedidos viejos conservan el nombre y el costo que tenían. */
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function borrar(int $id): JsonResponse
    {
        $this->em->remove($this->zonas->find($id) ?? throw new NotFoundHttpException());
        $this->em->flush();

        return $this->json(null, 204);
    }

    private function aplicar(ZonaEnvio $zona, array $d): void
    {
        $errores = [];

        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ('' === $nombre || mb_strlen($nombre) > 80) {
            $errores['nombre'] = 'Escribe la localidad (hasta 80 caracteres).';
        } else {
            // La comparación de MySQL ignora mayúsculas y acentos: «Euan» y «Euán» chocan.
            $otra = $this->zonas->findOneBy(['nombre' => $nombre]);
            if (null !== $otra && $otra !== $zona) {
                $errores['nombre'] = 'Esa localidad ya está en la lista.';
            }
        }

        $costo = Texto::entero($d['costo'] ?? null);
        if (null === $costo || $costo < 0) {
            $errores['costo'] = 'Escribe el precio del envío (0 = gratis).';
        }

        if ([] !== $errores) {
            throw new DatosInvalidos('Revisa los datos marcados.', $errores);
        }

        $zona->setNombre($nombre)
            ->setCosto((int) $costo)
            ->setActiva((bool) ($d['activa'] ?? true))
            ->setOrden((int) ($d['orden'] ?? $zona->getOrden()));
    }
}

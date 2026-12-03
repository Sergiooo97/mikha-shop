<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Categoria;
use App\Repository\CategoriaRepository;
use App\Service\DatosInvalidos;
use App\Service\Texto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin/categorias')]
final class CategoriasController extends AbstractController
{
    public function __construct(
        private readonly CategoriaRepository $categorias,
        private readonly EntityManagerInterface $em,
        private readonly FuenteCatalogo $fuente,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function lista(): JsonResponse
    {
        return $this->json($this->fuente->categorias());
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $request): JsonResponse
    {
        $categoria = new Categoria();
        $this->aplicar($categoria, $request->toArray());
        $this->em->persist($categoria);
        $this->em->flush();

        return $this->json($categoria->aArray(), 201);
    }

    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function editar(int $id, Request $request): JsonResponse
    {
        $categoria = $this->categorias->find($id) ?? throw new NotFoundHttpException();
        $this->aplicar($categoria, $request->toArray());
        $this->em->flush();

        return $this->json($categoria->aArray());
    }

    /** Sus productos quedan sin categoría (la llave foránea pone NULL). */
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function borrar(int $id): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $categoria = $this->categorias->find($id) ?? throw new NotFoundHttpException();
        $this->em->remove($categoria);
        $this->em->flush();

        return $this->json(null, 204);
    }

    private function soloConBaseDeDatos(): void
    {
        if ($this->fuente->esDemo()) {
            throw new DatosInvalidos('Modo demostración: las categorías vienen de un archivo JSON y no se editan desde el panel.');
        }
    }

    private function aplicar(Categoria $categoria, array $d): void
    {
        $this->soloConBaseDeDatos();
        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ('' === $nombre || mb_strlen($nombre) > 80) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['nombre' => 'Escribe el nombre (hasta 80 caracteres).']);
        }

        $slug = Texto::slug($nombre);
        $otra = $this->categorias->findOneBy(['slug' => $slug]);
        if (null !== $otra && $otra !== $categoria) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['nombre' => 'Ya hay una categoría con ese nombre.']);
        }

        $categoria->setNombre($nombre)
            ->setSlug($slug)
            ->setColor((string) ($d['color'] ?? 'coral'))
            ->setOrden((int) ($d['orden'] ?? 0))
            ->setActiva((bool) ($d['activa'] ?? true));
    }
}

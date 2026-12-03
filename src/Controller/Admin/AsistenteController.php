<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AsistenteProductos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** El asistente con IA que sugiere los datos de un producto a partir de sus fotos. */
#[Route('/api/admin/asistente')]
final class AsistenteController extends AbstractController
{
    public function __construct(private readonly AsistenteProductos $asistente)
    {
    }

    /** Si está configurado: sin clave, el panel no lo ofrece. */
    #[Route('', methods: ['GET'])]
    public function estado(): JsonResponse
    {
        return $this->json(['disponible' => $this->asistente->disponible()]);
    }

    /** Multipart: `fotos[]` (hasta 3) y, opcional, `codigoBarras`. */
    #[Route('/producto', methods: ['POST'])]
    public function producto(Request $request): JsonResponse
    {
        return $this->json($this->asistente->sugerir(
            array_values($request->files->all('fotos')),
            $request->request->getString('codigoBarras') ?: null,
        ));
    }
}

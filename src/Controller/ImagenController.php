<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Almacen;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ImagenController
{
    /** El nombre cambia con cada foto nueva: se puede cachear un año. */
    #[Route('/api/imagenes/{nombre}', methods: ['GET'], requirements: ['nombre' => '[a-f0-9]{20}\.(webp|jpg)'])]
    public function __invoke(string $nombre, Almacen $almacen): BinaryFileResponse
    {
        $ruta = $almacen->ruta($nombre) ?? throw new NotFoundHttpException();

        $respuesta = new BinaryFileResponse($ruta, headers: ['Content-Type' => str_ends_with($nombre, '.webp') ? 'image/webp' : 'image/jpeg']);
        $respuesta->setPublic();
        $respuesta->setMaxAge(31536000);
        $respuesta->setImmutable();

        return $respuesta;
    }
}

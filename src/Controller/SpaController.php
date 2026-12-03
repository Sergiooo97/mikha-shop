<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Las rutas del frontend (/producto/taza, /pos, /admin/pedidos...) no existen
 * en el disco: Apache las pasa a Symfony y aquí se responde con la app de Vue,
 * que decide qué pantalla mostrar. Prioridad baja: la API va antes.
 */
#[AsController]
final class SpaController
{
    #[Route('/{ruta}', name: 'spa', requirements: ['ruta' => '(?!api/|_).*'], defaults: ['ruta' => ''], methods: ['GET'], priority: -100)]
    public function __invoke(#[Autowire('%kernel.project_dir%/public/index.html')] string $indice): Response
    {
        if (!is_file($indice)) {
            throw new NotFoundHttpException('Falta compilar el frontend: npm run build en front_end/.');
        }

        return new Response((string) file_get_contents($indice), headers: [
            'Content-Type' => 'text/html; charset=UTF-8',
            // Cada build cambia los nombres de los JS: el HTML debe revisarse siempre.
            'Cache-Control' => 'no-cache',
        ]);
    }
}

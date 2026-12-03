<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Catalogo\FuenteCatalogo;
use App\Entity\FolioLote;
use App\Entity\Usuario;
use App\Repository\FolioLoteRepository;
use App\Repository\ProductoRepository;
use App\Service\DatosInvalidos;
use App\Service\Folios;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Folios de producto: hojas en blanco para imprimir y consulta al escanear. */
#[Route('/api/admin/folios')]
final class FoliosController extends AbstractController
{
    public function __construct(
        private readonly Folios $folios,
        private readonly FolioLoteRepository $lotes,
        private readonly ProductoRepository $productos,
        private readonly FuenteCatalogo $fuente,
    ) {
    }

    /** Qué es un código escaneado en «Registrar con cámara» (ver Folios::consultar). */
    #[Route('/consulta/{codigo}', methods: ['GET'], requirements: ['codigo' => '[^/]{1,200}'])]
    public function consultar(string $codigo): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json($this->folios->consultar($codigo));
    }

    /** Las últimas hojas impresas, con cuántos de sus folios ya se registraron. */
    #[Route('/lotes', methods: ['GET'])]
    public function lotes(): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json(array_map(
            fn (FolioLote $l) => $l->aArray($this->productos->cuantosConSku($l->folios())),
            $this->lotes->recientes(),
        ));
    }

    /** Aparta una hoja nueva: `{"cantidad": 60}`. */
    #[Route('/lotes', methods: ['POST'])]
    public function apartar(Request $request, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $cantidad = filter_var($request->toArray()['cantidad'] ?? null, \FILTER_VALIDATE_INT);
        if (false === $cantidad) {
            throw new DatosInvalidos('Escribe cuántos folios quieres.');
        }

        return $this->json($this->folios->apartar($cantidad, $usuario->getNombre())->aArray(), 201);
    }

    private function soloConBaseDeDatos(): void
    {
        if ($this->fuente->esDemo()) {
            throw new DatosInvalidos('Modo demostración: los folios sólo funcionan con la base de datos.');
        }
    }
}

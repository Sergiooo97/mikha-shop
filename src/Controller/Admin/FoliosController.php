<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Folio;
use App\Entity\Usuario;
use App\Service\DatosInvalidos;
use App\Service\Folios;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Panel → Folios: los folios emitidos de producto (reales o de prueba) y de
 * contenedor, las hojas en blanco y la consulta al escanear en «Registrar con
 * cámara». `?tipo=contenedor` cambia a contenedores; `?prueba=1`, al modo
 * prueba (TEST-, sólo de producto).
 */
#[Route('/api/admin/folios')]
final class FoliosController extends AbstractController
{
    private const CODIGO = '(?i)((P|TEST)-\d{5,}|C-\d{3,})';

    public function __construct(
        private readonly Folios $folios,
        private readonly FuenteCatalogo $fuente,
    ) {
    }

    /** Lista con resumen: `?tipo=producto&prueba=1&lote=3&q=P-0004`. */
    #[Route('', methods: ['GET'])]
    public function lista(Request $request): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json($this->folios->listar(
            $this->tipo($request->query->getString('tipo')),
            $request->query->getBoolean('prueba'),
            $request->query->getInt('lote') ?: null,
            $request->query->getString('q'),
        ));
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
    public function lotes(Request $request): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json($this->folios->hojas($this->tipo($request->query->getString('tipo')), $request->query->getBoolean('prueba')));
    }

    /** Aparta una hoja nueva: `{"cantidad": 32, "prueba": false, "tipo": "producto"}`. */
    #[Route('/lotes', methods: ['POST'])]
    public function apartar(Request $request, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $datos = $request->toArray();
        $cantidad = filter_var($datos['cantidad'] ?? null, \FILTER_VALIDATE_INT);
        if (false === $cantidad) {
            throw new DatosInvalidos('Escribe cuántos folios quieres.');
        }
        $lote = $this->folios->apartar($cantidad, $usuario->getNombre(), (bool) ($datos['prueba'] ?? false), $this->tipo((string) ($datos['tipo'] ?? '')));

        return $this->json($lote->aArray(), 201);
    }

    /** Anula los folios libres que quedan en una hoja real (de producto o contenedor). */
    #[Route('/lotes/{id}/anular-libres', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function anularLibres(int $id): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $n = $this->folios->anularLibresDe($id);

        return $this->json(['mensaje' => 0 === $n ? 'No quedaban folios libres en esa hoja.' : "{$n} folios libres quedaron anulados."]);
    }

    /** Lo que se borraría con «Borrar todo lo de prueba». */
    #[Route('/pruebas', methods: ['GET'])]
    public function pruebas(): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json($this->folios->cuantoHayDePrueba());
    }

    /** Borra de verdad productos, folios y hojas de prueba. */
    #[Route('/pruebas', methods: ['DELETE'])]
    public function borrarPruebas(): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json($this->folios->borrarPruebas());
    }

    /** Real libre o contenedor vacío: se anula. De prueba: se borra (con su producto, si tiene). */
    #[Route('/{codigo}', methods: ['DELETE'], requirements: ['codigo' => self::CODIGO])]
    public function quitar(string $codigo): JsonResponse
    {
        $this->soloConBaseDeDatos();

        return $this->json(['mensaje' => $this->folios->quitar($codigo)]);
    }

    #[Route('/{codigo}/reactivar', methods: ['POST'], requirements: ['codigo' => self::CODIGO])]
    public function reactivar(string $codigo): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $this->folios->reactivar($codigo);

        return $this->json(['mensaje' => mb_strtoupper($codigo).' está libre otra vez.']);
    }

    private function tipo(string $tipo): string
    {
        return Folio::CONTENEDOR === $tipo ? Folio::CONTENEDOR : Folio::PRODUCTO;
    }

    private function soloConBaseDeDatos(): void
    {
        if ($this->fuente->esDemo()) {
            throw new DatosInvalidos('Modo demostración: los folios sólo funcionan con la base de datos.');
        }
    }
}
